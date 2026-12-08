<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['student']);
$root = '..';
$pdo = db();

// batch of this student
$st = $pdo->prepare('SELECT b.* FROM users u JOIN batches b ON b.id = u.batch_id WHERE u.id = ?');
$st->execute([$user['id']]);
$batch = $st->fetch();
if (!$batch) { flash('You are not assigned to a batch yet.', 'error'); redirect('../index.php'); }
$bid = (int)$batch['id'];

$today = (int)date('N') <= 5 ? (int)date('N') : 1;
$st = $pdo->prepare(
    "SELECT t.*, s.code, s.name AS subject, s.needs_wifi, f.name AS faculty, c.room_no
     FROM timetable t JOIN subjects s ON s.id=t.subject_id JOIN users f ON f.id=t.faculty_id
     JOIN classrooms c ON c.id=t.classroom_id
     WHERE t.batch_id = ? AND t.day_of_week = ? AND t.status='active' ORDER BY t.start_time"
);
$st->execute([$bid, $today]);
$todayLectures = $st->fetchAll();

$notifs = my_notifications($user, 6);
$changes = $pdo->prepare(
    "SELECT lc.*, s.name AS subject, s.code, t.day_of_week, t.start_time, t.end_time
     FROM lecture_changes lc JOIN timetable t ON t.id = lc.timetable_id JOIN subjects s ON s.id = t.subject_id
     WHERE t.batch_id = ? AND lc.status IN ('approved','pending') ORDER BY lc.id DESC LIMIT 5"
);
$changes->execute([$bid]);
$changes = $changes->fetchAll();

render_header('Dashboard', $root, 'dashboard.php', $user);
?>
<div class="page-head"><h2>Hi, <?= e(explode(' ', $user['name'])[0]) ?></h2><span class="muted"><?= e($batch['name']) ?> · <?= date('l, d M Y') ?></span></div>

<div class="grid cols-3">
  <div class="card"><div class="stat"><div class="ico navy"><i class="fas fa-calendar-day"></i></div><div><div class="num" data-count="<?= count($todayLectures) ?>">0</div><div class="lbl">Lectures today</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico blue"><i class="fas fa-arrows-rotate"></i></div><div><div class="num" data-count="<?= count($changes) ?>">0</div><div class="lbl">Recent changes</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico teal"><i class="fas fa-bell"></i></div><div><div class="num" data-count="<?= count($notifs) ?>">0</div><div class="lbl">Notifications</div></div></div></div>
</div>

<div class="grid cols-2">
  <div class="card">
    <h3><i class="fas fa-calendar-day"></i> Today (<?= day_name($today) ?>)</h3>
    <?php if (!$todayLectures): ?><div class="empty"><i class="fas fa-mug-hot"></i>No lectures today.</div><?php endif; ?>
    <?php foreach ($todayLectures as $l): $ci = ((int)$l['subject_id'] % 5) + 1; ?>
    <div class="lecture l<?= $ci ?>" style="margin-bottom:8px">
      <b><?= fmt_time($l['start_time']) ?>–<?= fmt_time($l['end_time']) ?> · <?= e($l['code']) ?></b>
      <div class="meta"><?= e($l['subject']) ?> · <?= e($l['faculty']) ?></div>
      <div class="meta"><i class="fas fa-location-dot"></i> <?= e($l['room_no']) ?><?= $l['needs_wifi'] ? ' · Wi-Fi lab' : '' ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <h3><i class="fas fa-arrows-rotate"></i> Lecture changes for your batch</h3>
    <?php if (!$changes): ?><div class="empty"><i class="fas fa-circle-check"></i>No changes — timetable stable.</div><?php endif; ?>
    <?php foreach ($changes as $ch): ?>
    <div class="notif">
      <div class="ico" style="background:var(--info-bg);color:var(--info)"><i class="fas fa-pen"></i></div>
      <div>
        <h4><?= e($ch['code']) ?> — <?= e($ch['subject']) ?> <span class="pill <?= e($ch['status']) ?>"><?= e($ch['status']) ?></span></h4>
        <p><?= e($ch['reason']) ?></p>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <h3><i class="fas fa-bell"></i> Notifications</h3>
  <?php foreach ($notifs as $n): ?>
  <div class="notif">
    <div class="ico"><i class="fas fa-bullhorn"></i></div>
    <div><h4><?= e($n['title']) ?></h4><p><?= e($n['message']) ?></p><time><?= date('d M H:i', strtotime($n['created_at'])) ?></time></div>
  </div>
  <?php endforeach; ?>
</div>
<?php render_footer($root); ?>
