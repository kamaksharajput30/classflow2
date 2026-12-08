<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['student']);
$root = '..';
$pdo = db();

$st = $pdo->prepare('SELECT b.* FROM users u JOIN batches b ON b.id = u.batch_id WHERE u.id = ?');
$st->execute([$user['id']]);
$batch = $st->fetch();
$bid = (int)$batch['id'];

$st = $pdo->prepare(
    "SELECT t.*, s.code, s.name AS subject, s.needs_wifi, f.name AS faculty, c.room_no, c.has_wifi
     FROM timetable t JOIN subjects s ON s.id=t.subject_id JOIN users f ON f.id=t.faculty_id
     JOIN classrooms c ON c.id=t.classroom_id
     WHERE t.batch_id = ? AND t.status='active' ORDER BY t.day_of_week, t.start_time"
);
$st->execute([$bid]);
$lectures = $st->fetchAll();

$st = $pdo->prepare(
    "SELECT lc.*, s.code, s.name AS subject, nf.name AS new_faculty, cr.room_no AS new_room
     FROM lecture_changes lc JOIN timetable t ON t.id = lc.timetable_id JOIN subjects s ON s.id = t.subject_id
     LEFT JOIN users nf ON nf.id = lc.new_faculty_id LEFT JOIN classrooms cr ON cr.id = lc.new_classroom_id
     WHERE t.batch_id = ? AND lc.status IN ('approved','completed') ORDER BY lc.id DESC"
);
$st->execute([$bid]);
$applied = $st->fetchAll();

render_header('My Timetable', $root, 'timetable.php', $user);
?>
<div class="page-head"><h2>My Timetable — <?= e($batch['name']) ?></h2></div>

<div class="card">
  <h3><i class="fas fa-calendar-days"></i> Weekly grid</h3>
  <div class="tt-grid">
    <div class="tt-head"></div>
    <?php foreach (slots() as $slot): ?><div class="tt-head"><?= $slot[0] ?><br><?= $slot[1] ?></div><?php endforeach; ?>
    <?php foreach (days() as $d => $dname): ?>
      <div class="tt-head"><?= substr($dname, 0, 3) ?></div>
      <?php foreach (slots() as $slot): $hits = array_values(array_filter($lectures, fn($l) => (int)$l['day_of_week'] === $d && substr($l['start_time'], 0, 5) === $slot[0])); ?>
      <div class="tt-cell">
        <?php foreach ($hits as $l): $ci = ((int)$l['subject_id'] % 5) + 1; ?>
        <div class="lecture l<?= $ci ?> <?= $l['note'] ? 'changed' : '' ?>"
             title="<?= e($l['faculty']) ?> · <?= e($l['room_no']) ?>">
          <b><?= e($l['code']) ?></b>
          <div class="meta"><?= e($l['faculty']) ?></div>
          <div class="meta"><?= e($l['room_no']) ?><?= $l['needs_wifi'] ? ' · 📶' : '' ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </div>
</div>

<div class="grid cols-2">
  <div class="card">
    <h3><i class="fas fa-list"></i> Detailed list</h3>
    <div class="table-wrap"><table class="tbl">
      <tr><th>Day</th><th>Time</th><th>Subject</th><th>Faculty</th><th>Room</th></tr>
      <?php foreach ($lectures as $l): ?>
      <tr>
        <td><?= day_name((int)$l['day_of_week']) ?></td>
        <td><?= fmt_time($l['start_time']) ?>–<?= fmt_time($l['end_time']) ?></td>
        <td><b><?= e($l['code']) ?></b> <?= e($l['subject']) ?></td>
        <td><?= e($l['faculty']) ?></td>
        <td><?= e($l['room_no']) ?> <?= $l['needs_wifi'] ? '<span class="pill wifi">Wi-Fi</span>' : '' ?></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
  </div>

  <div class="card">
    <h3><i class="fas fa-clock-rotate-left"></i> Changes applied to my batch</h3>
    <?php if (!$applied): ?><div class="empty"><i class="fas fa-circle-check"></i>No changes so far.</div><?php endif; ?>
    <?php foreach ($applied as $ch): ?>
    <div class="notif">
      <div class="ico" style="background:var(--info-bg);color:var(--info)"><i class="fas fa-arrows-rotate"></i></div>
      <div>
        <h4><?= e($ch['code']) ?> — <?= e($ch['subject']) ?> <span class="pill <?= e($ch['status']) ?>"><?= e($ch['status']) ?></span></h4>
        <p>New slot: <?= $ch['new_day'] ? day_name((int)$ch['new_day']) . ' ' . substr($ch['new_start'], 0, 5) . '–' . substr($ch['new_end'], 0, 5) : 'see timetable' ?>
           · <?= e($ch['new_faculty'] ?? 'same faculty') ?> · Room <?= e($ch['new_room'] ?? '—') ?></p>
        <p class="muted" style="font-size:12.5px"><?= e($ch['reason']) ?></p>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php render_footer($root); ?>
