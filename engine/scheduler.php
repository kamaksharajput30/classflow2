<?php
/**
 * ClassFlow Smart Scheduling Engine.
 * Detects exam-duty clashes, then ranks substitute-faculty / alternate-room /
 * alternate-slot suggestions with reasons.
 */
require_once __DIR__ . '/../includes/functions.php';

/**
 * Find timetable lectures whose faculty has an exam duty at the same date & time.
 * @return array[] conflicts: ['lecture' => joined row, 'duty' => row]
 */
function detect_conflicts(PDO $pdo): array {
    $rows = $pdo->query(
        "SELECT t.*, s.name AS subject_name, s.code AS subject_code, s.is_lab, s.needs_wifi,
                s.department_id AS subj_dept,
                f.name AS faculty_name, f.department_id AS f_dept,
                c.room_no, b.name AS batch_name, b.size AS batch_size,
                d.id AS duty_id, d.duty_date, d.start_time AS duty_start, d.end_time AS duty_end,
                d.exam_name, d.venue
         FROM timetable t
         JOIN subjects s ON s.id = t.subject_id
         JOIN users f ON f.id = t.faculty_id
         JOIN classrooms c ON c.id = t.classroom_id
         JOIN batches b ON b.id = t.batch_id
         JOIN exam_duties d ON d.faculty_id = t.faculty_id
             AND d.status = 'active'
             AND DAYOFWEEK(d.duty_date) - 1 = t.day_of_week
             AND d.duty_date >= CURDATE()
             AND d.duty_date <= DATE_ADD(CURDATE(), INTERVAL 11 DAY)
         WHERE t.status = 'active'
           AND t.start_time < d.end_time
           AND d.start_time < t.end_time
         ORDER BY d.duty_date, t.start_time"
    )->fetchAll();

    // Ignore lectures that already have a pending/approved change in flight.
    $ids = array_column($rows, 'id');
    $inFlight = [];
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT timetable_id FROM lecture_changes WHERE status IN ('pending','approved') AND timetable_id IN ($in)");
        $st->execute($ids);
        $inFlight = $st->fetchAll(PDO::FETCH_COLUMN);
    }
    return array_values(array_filter($rows, fn($r) => !in_array($r['id'], $inFlight)));
}

/** Is a faculty member free of lectures and duties during this day/slot/date? */
function faculty_free(PDO $pdo, int $facultyId, int $day, string $start, string $end, ?string $date, array $excludeTt = []): bool {
    $in = count($excludeTt) ? ' AND t.id NOT IN (' . implode(',', array_map('intval', $excludeTt)) . ')' : '';
    $st = $pdo->prepare("SELECT COUNT(*) FROM timetable t
        WHERE t.faculty_id = ? AND t.status = 'active' AND t.day_of_week = ?
        AND t.start_time < ? AND ? < t.end_time $in");
    $st->execute([$facultyId, $day, $end, $start]);
    if ((int)$st->fetchColumn() > 0) return false;

    if ($date) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM exam_duties
            WHERE faculty_id = ? AND status = 'active' AND duty_date = ?
            AND start_time < ? AND ? < end_time");
        $st->execute([$facultyId, $date, $end, $start]);
        if ((int)$st->fetchColumn() > 0) return false;
    }
    return true;
}

/** Is a batch free during this day/slot? */
function batch_free(PDO $pdo, int $batchId, int $day, string $start, string $end, array $excludeTt = []): bool {
    $in = count($excludeTt) ? ' AND t.id NOT IN (' . implode(',', array_map('intval', $excludeTt)) . ')' : '';
    $st = $pdo->prepare("SELECT COUNT(*) FROM timetable t
        WHERE t.batch_id = ? AND t.status = 'active' AND t.day_of_week = ?
        AND t.start_time < ? AND ? < t.end_time $in");
    $st->execute([$batchId, $day, $end, $start]);
    return (int)$st->fetchColumn() === 0;
}

/** Is a room free during this day/slot and does it satisfy wifi/capacity constraints? */
function room_suitable(PDO $pdo, int $roomId, int $day, string $start, string $end, int $batchSize, bool $needsWifi, array $excludeTt = []): array {
    $in = count($excludeTt) ? ' AND t.id NOT IN (' . implode(',', array_map('intval', $excludeTt)) . ')' : '';
    $st = $pdo->prepare("SELECT COUNT(*) FROM timetable t
        WHERE t.classroom_id = ? AND t.status = 'active' AND t.day_of_week = ?
        AND t.start_time < ? AND ? < t.end_time $in");
    $st->execute([$roomId, $day, $end, $start]);
    if ((int)$st->fetchColumn() > 0) return ['ok' => false, 'why' => 'busy'];

    $st = $pdo->prepare('SELECT * FROM classrooms WHERE id = ?');
    $st->execute([$roomId]);
    $room = $st->fetch();
    if ((int)$room['capacity'] < $batchSize) return ['ok' => false, 'why' => 'capacity'];
    if ($needsWifi && !(int)$room['has_wifi']) return ['ok' => false, 'why' => 'wifi'];
    return ['ok' => true, 'room' => $room];
}

/** First free, constraint-satisfying room for the slot (optionally excluding a room). */
function find_free_room(PDO $pdo, int $day, string $start, string $end, int $batchSize, bool $needsWifi, bool $labOnly, array $excludeTt = [], array $excludeIds = []): ?array {
    $rooms = $pdo->query('SELECT * FROM classrooms WHERE is_available = 1 ORDER BY capacity ASC')->fetchAll();
    foreach ($rooms as $room) {
        if (in_array((int)$room['id'], $excludeIds, true)) continue;
        if ($labOnly && $room['type'] !== 'Lab') continue;
        if ((int)$room['capacity'] < $batchSize) continue;
        if ($needsWifi && !(int)$room['has_wifi']) continue;
        $in = count($excludeTt) ? ' AND t.id NOT IN (' . implode(',', array_map('intval', $excludeTt)) . ')' : '';
        $st = $pdo->prepare("SELECT COUNT(*) FROM timetable t
            WHERE t.classroom_id = ? AND t.status = 'active' AND t.day_of_week = ?
            AND t.start_time < ? AND ? < t.end_time $in");
        $st->execute([$room['id'], $day, $end, $start]);
        if ((int)$st->fetchColumn() === 0) return $room;
    }
    return null;
}

/**
 * Build ranked suggestions for a conflicted lecture.
 * @return array[] options: each ['score','label','type','faculty_id','classroom_id','day','start','end','reason']
 */
function generate_suggestions(PDO $pdo, array $L): array {
    $ttId      = (int)$L['id'];
    $exclude   = [$ttId];
    $batchId   = (int)$L['batch_id'];
    $subjectId = (int)$L['subject_id'];
    $day       = (int)$L['day_of_week'];
    $start     = substr($L['start_time'], 0, 5);
    $end       = substr($L['end_time'], 0, 5);
    $batchSize = (int)$L['batch_size'];
    $needsWifi = (bool)$L['needs_wifi'];
    $isLab     = (bool)$L['is_lab'];
    $origRoom  = (int)$L['classroom_id'];
    $dutyDate  = $L['duty_date'];
    $options   = [];

    // ---------- Option type 1: substitute faculty in the SAME slot ----------
    $faculties = $pdo->query(
        "SELECT u.*, d.name AS dept_name FROM users u
         LEFT JOIN departments d ON d.id = u.department_id
         WHERE u.role = 'faculty' AND u.is_active = 1 AND u.id != " . (int)$L['faculty_id']
    )->fetchAll();

    foreach ($faculties as $f) {
        $expertise = json_decode($f['expertise'] ?? '[]', true) ?: [];
        $hasExpertise = in_array($subjectId, array_map('intval', $expertise), true);
        if (!faculty_free($pdo, (int)$f['id'], $day, $start, $end, $dutyDate, $exclude)) continue;

        // Room: keep original if suitable, else find a free suitable one.
        $room = null; $roomKept = false;
        $orig = room_suitable($pdo, $origRoom, $day, $start, $end, $batchSize, $needsWifi, $exclude);
        if ($orig['ok']) { $room = $orig['room']; $roomKept = true; }
        else { $room = find_free_room($pdo, $day, $start, $end, $batchSize, $needsWifi, $isLab, $exclude); }
        if (!$room) continue;

        $score = 55;
        $reasons = [];
        if ($hasExpertise) { $score += 25; $reasons[] = 'has subject expertise'; }
        if ((int)$f['department_id'] === (int)$L['subj_dept']) { $score += 5; $reasons[] = 'same department'; }
        if ($roomKept) { $score += 8; $reasons[] = 'keeps the existing room ' . $room['room_no']; }
        else { $score += 2; $reasons[] = 'moves to free room ' . $room['room_no']; }
        if ($needsWifi && (int)$room['has_wifi']) { $score += 4; $reasons[] = 'Wi-Fi enabled room for the lab'; }
        if (!$reasons) $reasons[] = 'free at the lecture slot';

        $options[] = [
            'type' => 'faculty',
            'score' => $score,
            'label' => $f['name'] . ' takes ' . $L['subject_code'] . ' ' . day_name($day) . ' ' . $start . '-' . $end . ' in ' . $room['room_no'],
            'faculty_id' => (int)$f['id'],
            'faculty_name' => $f['name'],
            'classroom_id' => (int)$room['id'],
            'room_no' => $room['room_no'],
            'day' => $day, 'start' => $start, 'end' => $end,
            'reason' => $f['name'] . ' is free at this slot and ' . implode(', ', $reasons) . '.',
        ];
    }

    // ---------- Option type 2: reschedule the SAME faculty to another slot ----------
    foreach (slots() as $slot) {
        foreach ([0, 1, 2, 3, 4] as $dOff) {
            $d = $day + $dOff;
            if ($d > 5) break;
            if ($d == $day && $slot[0] === $start) continue;
            // duty applies to a concrete date: only same weekday clashes for the conflicting day
            if (!faculty_free($pdo, (int)$L['faculty_id'], $d, $slot[0], $slot[1], $d == $day ? $dutyDate : null, $exclude)) continue;
            if (!batch_free($pdo, $batchId, $d, $slot[0], $slot[1], $exclude)) continue;

            $room = null;
            $orig = room_suitable($pdo, $origRoom, $d, $slot[0], $slot[1], $batchSize, $needsWifi, $exclude);
            if ($orig['ok']) $room = $orig['room'];
            else $room = find_free_room($pdo, $d, $slot[0], $slot[1], $batchSize, $needsWifi, $isLab, $exclude);
            if (!$room) continue;

            $score = 50 + ($d == $day ? 10 : 0) + ($orig['ok'] ? 8 : 2) + (6 - array_search($slot, slots(), true));
            $reasons = ['original faculty available', 'batch free', $orig['ok'] ? 'same room ' . $room['room_no'] : 'free room ' . $room['room_no']];
            if ($d != $day) $reasons[] = 'moved to ' . day_name($d);

            $options[] = [
                'type' => 'slot',
                'score' => $score,
                'label' => 'Reschedule to ' . day_name($d) . ' ' . $slot[0] . '-' . $slot[1] . ' in ' . $room['room_no'] . ' (same faculty)',
                'faculty_id' => (int)$L['faculty_id'],
                'faculty_name' => $L['faculty_name'],
                'classroom_id' => (int)$room['id'],
                'room_no' => $room['room_no'],
                'day' => $d, 'start' => $slot[0], 'end' => $slot[1],
                'reason' => 'No clash for students, faculty or room; ' . implode(', ', $reasons) . '.',
            ];
            if (count(array_filter($options, fn($o) => $o['type'] === 'slot')) >= 2) break 2;
        }
    }

    usort($options, fn($a, $b) => $b['score'] <=> $a['score']);
    return array_slice($options, 0, 4);
}

/**
 * Apply an approved suggestion: update timetable, log the change, notify.
 * $opt = one option array from generate_suggestions().
 */
function apply_suggestion(PDO $pdo, array $L, array $opt, int $adminId): void {
    $pdo->beginTransaction();
    try {
        $suggestions = generate_suggestions($pdo, $L);
        $st = $pdo->prepare(
            'INSERT INTO lecture_changes (timetable_id, reason, suggestions, chosen_option, status,
             new_faculty_id, new_classroom_id, new_day, new_start, new_end, decided_by, decided_at)
             VALUES (?,?,?,?,"approved",?,?,?,?,?,?,NOW())'
        );
        $st->execute([
            $L['id'],
            'Exam duty: ' . $L['exam_name'] . ' (' . $L['duty_date'] . ' ' . fmt_time($L['duty_start']) . '-' . fmt_time($L['duty_end']) . ', ' . $L['venue'] . ')',
            json_encode($suggestions),
            json_encode($opt),
            $opt['faculty_id'],
            $opt['classroom_id'],
            $opt['day'],
            $opt['start'] . ':00',
            $opt['end'] . ':00',
            $adminId,
        ]);

        $st = $pdo->prepare('UPDATE timetable SET faculty_id = ?, classroom_id = ?, day_of_week = ?, start_time = ?, end_time = ?, status = "active", note = "Rescheduled by ClassFlow" WHERE id = ?');
        $st->execute([$opt['faculty_id'], $opt['classroom_id'], $opt['day'], $opt['start'] . ':00', $opt['end'] . ':00', $L['id']]);

        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }

    // ---- notifications ----
    $slotDesc = day_name($opt['day']) . ' ' . $opt['start'] . '-' . $opt['end'];
    $oldDesc  = day_name((int)$L['day_of_week']) . ' ' . fmt_time($L['start_time']) . '-' . fmt_time($L['end_time']);
    $msg = "{$L['subject_name']} for {$L['batch_name']} was {$oldDesc} with {$L['faculty_name']} (on exam duty \"{$L['exam_name']}\"). "
         . "Approved change: {$slotDesc} with {$opt['faculty_name']} in room {$opt['room_no']}.";
    notify('batch', (int)$L['batch_id'], 'Lecture change: ' . $L['subject_name'], $msg, 'student/timetable.php');
    notify('faculty', (int)$L['faculty_id'], 'Your lecture was reassigned', $msg, 'faculty/schedule.php');
    notify('faculty', (int)$opt['faculty_id'], 'You were assigned a substitute lecture', $msg, 'faculty/schedule.php');
}
