<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../engine/scheduler.php';
$user = require_role(['faculty']);
$root = '..';
$pdo = db();

$st = $pdo->prepare("SELECT * FROM exam_duties WHERE faculty_id = ? ORDER BY duty_date DESC");
$st->execute([$user['id']]);
$duties = $st->fetchAll();

// Which of my lectures clash with my duties?
$clashes = [];
$all = $pdo->query(
    "SELECT t.*, s.code, s.name AS subject, b.name AS batch, c.room_no
     FROM timetable t JOIN subjects s ON s.id=t.subject_id JOIN batches b ON b.id=t.batch_id
     JOIN classrooms c ON c.id=t.classroom_id WHERE t.faculty_id = " . (int)$user['id'] . " AND t.status='active'"
)->fetchAll();
foreach ($duties as $duty) {
    foreach ($all as $l) {
        $weekday = (int)date('N', strtotime($duty['duty_date']));
        if ($weekday === (int)$l['day_of_week']
            && $duty['status'] === 'active'
            && overlaps(substr($l['start_time'],0,5), substr($l['end_time'],0,5), substr($duty['start_time'],0,5), substr($duty['end_time'],0,5))) {
            $clashes[] = ['lecture' => $l, 'duty' => $duty];
        }
    }
}

render_header('Exam Duties', $root, 'duties.php', $user);
?>
<div class="page-head"><h2>My Examination Duties</h2></div>

<?php if ($clashes): ?>
<div class="card" style="border-left:4px solid var(--warn)">
  <h3><i class="fas fa-triangle-exclamation"></i> These lectures clash with your duties</h3>
  <p class="muted">ClassFlow has notified the administration. Substitute arrangements will appear here once approved.</p>
  <div class="table-wrap"><table class="tbl">
    <tr><th>Lecture</th><th>Slot</th><th>Clashing duty</th></tr>
    <?php foreach ($clashes as $cl): ?>
    <tr>
      <td><b><?= e($cl['lecture']['code']) ?></b> <?= e($cl['lecture']['subject']) ?> (<?= e($cl['lecture']['batch']) ?>)</td>
      <td><?= day_name((int)$cl['lecture']['day_of_week']) ?> <?= fmt_time($cl['lecture']['start_time']) ?> · <?= e($cl['lecture']['room_no']) ?></td>
      <td><?= e($cl['duty']['exam_name']) ?> — <?= date('d M', strtotime($cl['duty']['duty_date'])) ?> <?= fmt_time($cl['duty']['start_time']) ?>–<?= fmt_time($cl['duty']['end_time']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>
<?php endif; ?>

<div class="card">
  <h3><i class="fas fa-clipboard-check"></i> All my duties</h3>
  <div class="table-wrap"><table class="tbl">
    <tr><th>Date</th><th>Time</th><th>Examination</th><th>Venue</th><th>Status</th></tr>
    <?php foreach ($duties as $d): ?>
    <tr>
      <td><?= date('D, d M Y', strtotime($d['duty_date'])) ?></td>
      <td><?= fmt_time($d['start_time']) ?>–<?= fmt_time($d['end_time']) ?></td>
      <td><?= e($d['exam_name']) ?></td>
      <td><?= e($d['venue']) ?></td>
      <td><span class="pill <?= $d['status'] === 'active' && strtotime($d['duty_date']) >= strtotime('today') ? 'active' : 'completed' ?>">
        <?= $d['status'] === 'active' && strtotime($d['duty_date']) >= strtotime('today') ? 'upcoming' : 'past' ?></span></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$duties): ?><tr><td colspan="5" class="empty"><i class="fas fa-circle-check"></i>No duties assigned.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php render_footer($root); ?>
