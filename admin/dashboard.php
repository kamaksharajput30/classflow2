<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../engine/scheduler.php';
$user = require_role(['admin']);
$root = '..';

$pdo = db();
$conflicts = detect_conflicts($pdo);
$stats = [
    'faculty'   => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='faculty' AND is_active=1")->fetchColumn(),
    'students'  => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn(),
    'subjects'  => (int)$pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn(),
    'rooms'      => (int)$pdo->query('SELECT COUNT(*) FROM classrooms WHERE is_available=1')->fetchColumn(),
    'lectures'   => (int)$pdo->query("SELECT COUNT(*) FROM timetable WHERE status='active'")->fetchColumn(),
    'duties'     => (int)$pdo->query("SELECT COUNT(*) FROM exam_duties WHERE status='active' AND duty_date >= CURDATE()")->fetchColumn(),
];
$recentChanges = $pdo->query(
    "SELECT lc.*, s.name AS subject, b.name AS batch, t.day_of_week
     FROM lecture_changes lc
     JOIN timetable t ON t.id = lc.timetable_id
     JOIN subjects s ON s.id = t.subject_id
     JOIN batches b ON b.id = t.batch_id
     ORDER BY lc.id DESC LIMIT 6"
)->fetchAll();

render_header('Dashboard', $root, 'dashboard.php', $user);
?>
<div class="page-head"><h2>Overview</h2><span class="muted"><?= date('l, d M Y') ?></span></div>

<div class="grid cols-4">
  <div class="card"><div class="stat"><div class="ico navy"><i class="fas fa-user-tie"></i></div><div><div class="num" data-count="<?= $stats['faculty'] ?>">0</div><div class="lbl">Active Faculty</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico teal"><i class="fas fa-user-graduate"></i></div><div><div class="num" data-count="<?= $stats['students'] ?>">0</div><div class="lbl">Students</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico blue"><i class="fas fa-calendar-days"></i></div><div><div class="num" data-count="<?= $stats['lectures'] ?>">0</div><div class="lbl">Active Lectures</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico amber"><i class="fas fa-clipboard-check"></i></div><div><div class="num" data-count="<?= $stats['duties'] ?>">0</div><div class="lbl">Upcoming Exam Duties</div></div></div></div>
</div>

<?php if ($conflicts): ?>
<div class="card" style="border-left:4px solid var(--danger)">
  <h3><i class="fas fa-triangle-exclamation"></i> Conflicts needing attention (<?= count($conflicts) ?>)</h3>
  <div class="table-wrap"><table class="tbl">
    <tr><th>Lecture</th><th>Batch</th><th>Faculty</th><th>Slot</th><th>Clashing Duty</th><th></th></tr>
    <?php foreach ($conflicts as $c): ?>
    <tr>
      <td><b><?= e($c['subject_code']) ?></b> <?= e($c['subject_name']) ?></td>
      <td><?= e($c['batch_name']) ?></td>
      <td><?= e($c['faculty_name']) ?></td>
      <td><?= day_name((int)$c['day_of_week']) ?> <?= fmt_time($c['start_time']) ?>–<?= fmt_time($c['end_time']) ?> · <?= e($c['room_no']) ?></td>
      <td><?= e($c['exam_name']) ?><br><span class="muted"><?= date('d M', strtotime($c['duty_date'])) ?> <?= fmt_time($c['duty_start']) ?>–<?= fmt_time($c['duty_end']) ?> · <?= e($c['venue']) ?></span></td>
      <td><a class="btn btn-teal btn-sm" href="conflicts.php#c<?= (int)$c['id'] ?>">Resolve <i class="fas fa-arrow-right"></i></a></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>
<?php else: ?>
<div class="card"><div class="empty"><i class="fas fa-circle-check"></i>No timetable conflicts right now. The campus flows.</div></div>
<?php endif; ?>

<div class="grid cols-2">
  <div class="card">
    <h3><i class="fas fa-rotate-right"></i> Recent lecture changes</h3>
    <?php if (!$recentChanges): ?><div class="empty"><i class="fas fa-inbox"></i>Nothing yet.</div><?php endif; ?>
    <?php foreach ($recentChanges as $ch): ?>
      <div class="notif">
        <div class="ico"><i class="fas fa-pen"></i></div>
        <div>
          <h4><?= e($ch['subject']) ?> — <?= e($ch['batch']) ?> <span class="pill <?= e($ch['status']) ?>"><?= e($ch['status']) ?></span></h4>
          <p><?= e($ch['reason']) ?></p>
          <time><?= date('d M Y H:i', strtotime($ch['created_at'])) ?></time>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <h3><i class="fas fa-chart-column"></i> Quick analytics</h3>
    <?php
      $cancelled = (int)$pdo->query("SELECT COUNT(*) FROM lecture_changes WHERE status IN ('approved','completed')")->fetchColumn();
      $recov = (int)$pdo->query("SELECT COUNT(*) FROM lecture_changes WHERE status='completed'")->fetchColumn();
      $max = max(1, $stats['lectures']);
    ?>
    <div class="bar-row"><span>Subjects</span><div class="bar-track"><div class="bar-fill" style="width:<?= min(100, $stats['subjects'] * 10) ?>%"></div></div><span><?= $stats['subjects'] ?></span></div>
    <div class="bar-row"><span>Rooms available</span><div class="bar-track"><div class="bar-fill" style="width:<?= min(100, $stats['rooms'] * 16) ?>%"></div></div><span><?= $stats['rooms'] ?></span></div>
    <div class="bar-row"><span>Lectures changed</span><div class="bar-track"><div class="bar-fill" style="width:<?= min(100, $cancelled * 20) ?>%"></div></div><span><?= $cancelled ?></span></div>
    <div class="bar-row"><span>Lectures recovered</span><div class="bar-track"><div class="bar-fill" style="width:<?= min(100, $recov * 20) ?>%"></div></div><span><?= $recov ?></span></div>
    <a class="btn btn-outline btn-sm" href="analytics.php"><i class="fas fa-arrow-right"></i> Full analytics</a>
  </div>
</div>
<?php render_footer($root); ?>
