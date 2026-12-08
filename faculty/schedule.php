<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['faculty']);
$root = '..';
$pdo = db();

// lectures
$st = $pdo->prepare(
    "SELECT t.*, s.code, s.name AS subject, s.needs_wifi, b.name AS batch, c.room_no
     FROM timetable t JOIN subjects s ON s.id=t.subject_id JOIN batches b ON b.id=t.batch_id
     JOIN classrooms c ON c.id=t.classroom_id
     WHERE t.faculty_id = ? AND t.status IN ('active','rescheduled') ORDER BY t.day_of_week, t.start_time"
);
$st->execute([$user['id']]);
$lectures = $st->fetchAll();

// upcoming exam duties (next 2 weeks)
$st = $pdo->prepare(
    "SELECT * FROM exam_duties
     WHERE faculty_id = ? AND status = 'active' AND duty_date >= CURDATE()
       AND duty_date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY)
     ORDER BY duty_date, start_time"
);
$st->execute([$user['id']]);
$duties = $st->fetchAll();

// map weekday -> duties
$dutyByDay = [];
foreach ($duties as $d) {
    $wd = (int)date('N', strtotime($d['duty_date']));
    if ($wd <= 5) {
        $dutyByDay[$wd][] = $d + ['date_str' => date('d M', strtotime($d['duty_date']))];
    }
}

// clash detection: duty overlaps a lecture on the same weekday
$clash = function (array $l) use ($dutyByDay): ?array {
    foreach ($dutyByDay[(int)$l['day_of_week']] ?? [] as $d) {
        if (overlaps(substr($l['start_time'], 0, 5), substr($l['end_time'], 0, 5), substr($d['start_time'], 0, 5), substr($d['end_time'], 0, 5))) {
            return $d;
        }
    }
    return null;
};

render_header('My Schedule', $root, 'schedule.php', $user);
?>
<div class="page-head"><h2>My Week — Lectures &amp; Exam Duties</h2>
  <span class="muted"><?= count($lectures) ?> lectures · <?= count($duties) ?> exam duties</span>
</div>

<?php
// summary strip: upcoming duties
if ($duties): ?>
<div class="card" style="border-left:4px solid var(--warn)">
  <h3><i class="fas fa-clipboard-check"></i> My upcoming exam duties</h3>
  <div class="table-wrap"><table class="tbl">
    <tr><th>Date</th><th>Time</th><th>Examination</th><th>Venue</th></tr>
    <?php foreach ($duties as $d): ?>
    <tr>
      <td><b><?= date('D, d M Y', strtotime($d['duty_date'])) ?></b></td>
      <td><?= fmt_time($d['start_time']) ?>–<?= fmt_time($d['end_time']) ?></td>
      <td><?= e($d['exam_name']) ?></td>
      <td><?= e($d['venue']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>
<?php endif; ?>

<div class="grid cols-2">
  <?php foreach (days() as $d => $dname):
      $dayLectures = array_values(array_filter($lectures, fn($l) => (int)$l['day_of_week'] === $d));
      $dayDuties   = $dutyByDay[$d] ?? [];
      $isToday = (int)date('N') === $d; ?>
  <div class="card" style="<?= $isToday ? 'border-top:3px solid var(--teal-500)' : '' ?>">
    <h3><i class="fas fa-calendar-day"></i> <?= $dname ?><?= $isToday ? ' · today' : '' ?>
      <?php if ($dayDuties): ?><span class="pill pending" style="margin-left:6px"><?= count($dayDuties) ?> duty</span><?php endif; ?>
    </h3>
    <?php if (!$dayLectures && !$dayDuties): ?><div class="empty"><i class="fas fa-mug-hot"></i>Free</div><?php endif; ?>

    <?php foreach ($dayDuties as $duty): ?>
    <div style="margin-bottom:8px;border-radius:10px;padding:10px;color:#fff;background:linear-gradient(140deg,#b45309,#d97706)">
      <b><i class="fas fa-clipboard-check"></i> EXAM DUTY · <?= $duty['date_str'] ?> · <?= fmt_time($duty['start_time']) ?>–<?= fmt_time($duty['end_time']) ?></b>
      <div class="meta"><?= e($duty['exam_name']) ?> · <?= e($duty['venue']) ?></div>
    </div>
    <?php endforeach; ?>

    <?php foreach ($dayLectures as $l): $ci = ((int)$l['subject_id'] % 5) + 1; $cl = $clash($l); ?>
    <div class="lecture l<?= $ci ?> <?= $cl ? 'changed' : '' ?>" style="margin-bottom:8px" title="<?= $cl ? 'CLASH with exam duty!' : '' ?>">
      <b><?= fmt_time($l['start_time']) ?>–<?= fmt_time($l['end_time']) ?> · <?= e($l['code']) ?><?= $cl ? ' <span style="color:#fde047">⚠ DUTY CLASH</span>' : '' ?></b>
      <div class="meta"><?= e($l['subject']) ?></div>
      <div class="meta"><?= e($l['batch']) ?> · <i class="fas fa-door-open"></i> <?= e($l['room_no']) ?><?= $l['needs_wifi'] ? ' · Wi-Fi lab' : '' ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <h3><i class="fas fa-table-cells"></i> Week grid</h3>
  <div class="tt-grid">
    <div class="tt-head"></div>
    <?php foreach (slots() as $slot): ?><div class="tt-head"><?= $slot[0] ?></div><?php endforeach; ?>
    <?php foreach (days() as $d => $dname): ?>
      <div class="tt-head"><?= substr($dname, 0, 3) ?></div>
      <?php foreach (slots() as $slot): ?>
      <div class="tt-cell">
        <?php foreach (($dutyByDay[$d] ?? []) as $duty):
            if (!overlaps($slot[0], $slot[1], substr($duty['start_time'], 0, 5), substr($duty['end_time'], 0, 5))) continue; ?>
        <div style="border-radius:8px;padding:8px;color:#fff;background:linear-gradient(140deg,#b45309,#d97706);font-size:11px">
          <b><i class="fas fa-clipboard"></i> DUTY</b>
          <div><?= e($duty['exam_name']) ?></div>
          <div><?= $duty['date_str'] ?> · <?= e($duty['venue']) ?></div>
        </div>
        <?php endforeach; ?>
        <?php $hits = array_values(array_filter($lectures, fn($l) => (int)$l['day_of_week'] === $d && substr($l['start_time'], 0, 5) === $slot[0])); ?>
        <?php foreach ($hits as $l): $ci = ((int)$l['subject_id'] % 5) + 1; $cl = $clash($l); ?>
        <div class="lecture l<?= $ci ?> <?= $cl ? 'changed' : '' ?>">
          <b><?= e($l['code']) ?></b><div class="meta"><?= e($l['room_no']) ?></div><div class="meta"><?= e($l['batch']) ?></div>
          <?php if ($cl): ?><div class="meta" style="color:#fde047">⚠ duty clash</div><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </div>
  <p class="muted" style="margin-top:10px;font-size:12.5px">Orange blocks are exam supervision duties. A teal outline with ⚠ marks a lecture that clashes with a duty — ClassFlow asks the admin for a substitute.</p>
</div>
<?php render_footer($root); ?>
