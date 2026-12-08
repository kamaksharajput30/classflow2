<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['admin']);
$root = '..';
$pdo = db();

$q = fn(string $sql) => (int)$pdo->query($sql)->fetchColumn();

$totalLectures  = $q("SELECT COUNT(*) FROM timetable");
$activeLectures = $q("SELECT COUNT(*) FROM timetable WHERE status='active'");
$cancelled      = $q("SELECT COUNT(*) FROM timetable WHERE status='cancelled'");
$completed      = $q("SELECT COUNT(*) FROM timetable WHERE status='completed'");
$changes        = $q("SELECT COUNT(*) FROM lecture_changes WHERE status IN ('approved','completed')");
$recovered      = $q("SELECT COUNT(*) FROM lecture_changes WHERE status='completed'");
$duties         = $q("SELECT COUNT(*) FROM exam_duties");
$rooms          = $q("SELECT COUNT(*) FROM classrooms");
$freeRooms      = $q("SELECT COUNT(*) FROM classrooms WHERE is_available=1");
$wifiRooms      = $q("SELECT COUNT(*) FROM classrooms WHERE has_wifi=1");

$facultyDuties = $pdo->query(
    "SELECT u.name, COUNT(d.id) AS duties FROM users u
     LEFT JOIN exam_duties d ON d.faculty_id = u.id
     WHERE u.role='faculty' GROUP BY u.id ORDER BY duties DESC, u.name"
)->fetchAll();

$facultyLoad = $pdo->query(
    "SELECT u.name, COUNT(t.id) AS load_ FROM users u
     LEFT JOIN timetable t ON t.faculty_id = u.id AND t.status='active'
     WHERE u.role='faculty' GROUP BY u.id ORDER BY load_ DESC, u.name"
)->fetchAll();

$bySubject = $pdo->query(
    "SELECT s.code, s.name, COUNT(t.id) AS n FROM subjects s
     LEFT JOIN timetable t ON t.subject_id = s.id AND t.status='active'
     GROUP BY s.id ORDER BY n DESC"
)->fetchAll();
$maxSub = max(1, ...array_map(fn($r) => (int)$r['n'], $bySubject));

render_header('Analytics', $root, 'analytics.php', $user);
?>
<div class="page-head"><h2>Analytics</h2></div>

<div class="grid cols-4">
  <div class="card"><div class="stat"><div class="ico navy"><i class="fas fa-calendar-days"></i></div><div><div class="num" data-count="<?= $totalLectures ?>">0</div><div class="lbl">Total lectures</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico red"><i class="fas fa-ban"></i></div><div><div class="num" data-count="<?= $cancelled + $changes ?>">0</div><div class="lbl">Lectures disrupted</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico teal"><i class="fas fa-rotate-right"></i></div><div><div class="num" data-count="<?= $recovered ?>">0</div><div class="lbl">Lectures recovered</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico blue"><i class="fas fa-clipboard-check"></i></div><div><div class="num" data-count="<?= $duties ?>">0</div><div class="lbl">Exam duties tracked</div></div></div></div>
</div>

<div class="grid cols-2">
  <div class="card">
    <h3><i class="fas fa-chart-column"></i> Lectures by subject</h3>
    <?php foreach ($bySubject as $s): ?>
    <div class="bar-row"><span title="<?= e($s['name']) ?>"><?= e($s['code']) ?></span>
      <div class="bar-track"><div class="bar-fill" style="width:<?= (int)round($s['n'] / $maxSub * 100) ?>%"></div></div>
      <span><?= (int)$s['n'] ?></span></div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <h3><i class="fas fa-user-tie"></i> Faculty teaching load (active lectures)</h3>
    <?php $maxL = max(1, ...array_map(fn($r) => (int)$r['load_'], $facultyLoad)); ?>
    <?php foreach ($facultyLoad as $f): ?>
    <div class="bar-row"><span><?= e($f['name']) ?></span>
      <div class="bar-track"><div class="bar-fill" style="width:<?= (int)round($f['load_'] / $maxL * 100) ?>%"></div></div>
      <span><?= (int)$f['load_'] ?></span></div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <h3><i class="fas fa-clipboard-check"></i> Exam duties per faculty</h3>
    <?php $maxD = max(1, ...array_map(fn($r) => (int)$r['duties'], $facultyDuties)); ?>
    <?php foreach ($facultyDuties as $f): ?>
    <div class="bar-row"><span><?= e($f['name']) ?></span>
      <div class="bar-track"><div class="bar-fill" style="width:<?= (int)round($f['duties'] / $maxD * 100) ?>%"></div></div>
      <span><?= (int)$f['duties'] ?></span></div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <h3><i class="fas fa-door-open"></i> Room utilisation</h3>
    <?php
    $roomUse = $pdo->query(
        "SELECT c.room_no, c.capacity, c.has_wifi, COUNT(t.id) n
         FROM classrooms c LEFT JOIN timetable t ON t.classroom_id = c.id AND t.status='active'
         GROUP BY c.id ORDER BY n DESC"
    )->fetchAll();
    $maxU = max(1, ...array_map(fn($r) => (int)$r['n'], $roomUse));
    ?>
    <?php foreach ($roomUse as $r): ?>
    <div class="bar-row"><span><?= e($r['room_no']) ?> <?= $r['has_wifi'] ? '📶' : '✕' ?></span>
      <div class="bar-track"><div class="bar-fill" style="width:<?= (int)round($r['n'] / $maxU * 100) ?>%"></div></div>
      <span><?= (int)$r['n'] ?></span></div>
    <?php endforeach; ?>
    <p class="muted" style="font-size:12.5px;margin-top:8px"><?= $freeRooms ?> of <?= $rooms ?> rooms available · <?= $wifiRooms ?> Wi-Fi enabled · <?= $activeLectures ?> active weekly lectures · <?= $completed ?> completed.</p>
  </div>
</div>
<?php render_footer($root); ?>
