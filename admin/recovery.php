<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['admin']);
$root = '..';
$pdo = db();

// Mark an approved change as delivered (lecture completed)
if (($_POST['action'] ?? '') === 'complete') {
    csrf_check();
    $lcId = (int)$_POST['id'];
    $st = $pdo->prepare('SELECT lc.*, t.batch_id FROM lecture_changes lc JOIN timetable t ON t.id = lc.timetable_id WHERE lc.id = ?');
    $st->execute([$lcId]);
    $lc = $st->fetch();
    if ($lc && $lc['status'] === 'approved') {
        $pdo->prepare("UPDATE lecture_changes SET status='completed', decided_at=NOW() WHERE id = ?")->execute([$lcId]);
        $pdo->prepare("UPDATE timetable SET status='completed' WHERE id = ?")->execute([(int)$lc['timetable_id']]);
        notify('batch', (int)$lc['batch_id'], 'Recovered lecture completed',
            'The pending lecture has been delivered. Your timetable is back on track.', 'student/timetable.php');
        flash('Lecture marked as completed — recovery recorded.');
    }
    redirect('recovery.php');
}

$changes = $pdo->query(
    "SELECT lc.*, s.name AS subject, s.code, b.name AS batch,
            t.day_of_week, t.start_time, t.end_time,
            nf.name AS new_faculty, cr.room_no AS new_room
     FROM lecture_changes lc
     JOIN timetable t ON t.id = lc.timetable_id
     JOIN subjects s ON s.id = t.subject_id
     JOIN batches b ON b.id = t.batch_id
     LEFT JOIN users nf ON nf.id = lc.new_faculty_id
     LEFT JOIN classrooms cr ON cr.id = lc.new_classroom_id
     ORDER BY FIELD(lc.status,'pending','approved','completed','rejected'), lc.id DESC"
)->fetchAll();

$cnt = fn($s) => (int)$pdo->query("SELECT COUNT(*) FROM lecture_changes WHERE status='$s'")->fetchColumn();
$p = $cnt('pending'); $a = $cnt('approved'); $c = $cnt('completed'); $rj = $cnt('rejected');

render_header('Lecture Recovery', $root, 'recovery.php', $user);
?>
<div class="page-head"><h2>Missed Lecture Recovery</h2></div>

<div class="grid cols-4">
  <div class="card"><div class="stat"><div class="ico amber"><i class="fas fa-hourglass-half"></i></div><div><div class="num"><?= $p ?></div><div class="lbl">Pending</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico blue"><i class="fas fa-arrows-rotate"></i></div><div><div class="num"><?= $a ?></div><div class="lbl">Rescheduled</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico teal"><i class="fas fa-circle-check"></i></div><div><div class="num"><?= $c ?></div><div class="lbl">Recovered</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico red"><i class="fas fa-xmark"></i></div><div><div class="num"><?= $rj ?></div><div class="lbl">Rejected</div></div></div></div>
</div>

<div class="card">
  <h3><i class="fas fa-rotate-right"></i> All lecture changes</h3>
  <div class="table-wrap"><table class="tbl">
    <tr><th>Subject</th><th>Batch</th><th>Original slot</th><th>New arrangement</th><th>Reason</th><th>Status</th><th></th></tr>
    <?php foreach ($changes as $ch): ?>
    <tr>
      <td><b><?= e($ch['code']) ?></b> <?= e($ch['subject']) ?></td>
      <td><?= e($ch['batch']) ?></td>
      <td><?= day_name((int)$ch['day_of_week']) ?> <?= fmt_time($ch['start_time']) ?></td>
      <td>
        <?php if ($ch['status'] === 'pending'): ?>
          <span class="muted">awaiting approval</span>
        <?php else:
            $nw = $ch['new_day'] ? day_name((int)$ch['new_day']) . ' ' . substr($ch['new_start'], 0, 5) . '–' . substr($ch['new_end'], 0, 5) : '';
            $who = $ch['new_faculty'] ?: 'same faculty';
        ?>
          <?= $nw ?> · <?= e($who) ?> · <?= e($ch['new_room'] ?? '—') ?>
        <?php endif; ?>
      </td>
      <td class="muted" style="max-width:260px"><?= e($ch['reason']) ?></td>
      <td><span class="pill <?= e($ch['status']) ?>"><?= e($ch['status']) ?></span></td>
      <td>
        <?php if ($ch['status'] === 'approved'): ?>
        <form method="post" style="display:inline"><?= csrf_field() ?>
          <input type="hidden" name="action" value="complete"><input type="hidden" name="id" value="<?= (int)$ch['id'] ?>">
          <button class="btn btn-teal btn-sm" type="submit"><i class="fas fa-check"></i> Mark delivered</button></form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>
<?php render_footer($root); ?>
