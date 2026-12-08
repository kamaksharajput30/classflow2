<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['admin']);
$root = '..';
$pdo = db();

if (($_POST['action'] ?? '') === 'add') {
    csrf_check();
    try {
        $st = $pdo->prepare('INSERT INTO exam_duties (faculty_id, duty_date, start_time, end_time, exam_name, venue) VALUES (?,?,?,?,?,?)');
        $st->execute([(int)$_POST['faculty_id'], post_val('duty_date'), post_val('start') . ':00', post_val('end') . ':00', post_val('exam_name'), post_val('venue')]);
        // Alert the faculty immediately
        notify('faculty', (int)$_POST['faculty_id'], 'New exam duty assigned',
            'You are on supervision duty for "' . post_val('exam_name') . '" on ' . post_val('duty_date') . ' (' . post_val('start') . '-' . post_val('end') . ') at ' . post_val('venue') . '.', 'faculty/duties.php');
        flash('Duty assigned. ClassFlow will flag any lecture clash automatically.');
    } catch (Throwable $e) { flash('Error: ' . $e->getMessage(), 'error'); }
    redirect('exam_duties.php');
}

if (($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $pdo->prepare('DELETE FROM exam_duties WHERE id = ?')->execute([(int)$_POST['id']]);
    flash('Duty removed.');
    redirect('exam_duties.php');
}
if (($_POST['action'] ?? '') === 'complete') {
    csrf_check();
    $pdo->prepare("UPDATE exam_duties SET status='completed' WHERE id = ?")->execute([(int)$_POST['id']]);
    flash('Duty marked completed.');
    redirect('exam_duties.php');
}

$duties = $pdo->query(
    "SELECT d.*, u.name AS faculty, u.id AS fid FROM exam_duties d
     JOIN users u ON u.id = d.faculty_id ORDER BY d.duty_date, d.start_time"
)->fetchAll();
$faculties = $pdo->query("SELECT id, name FROM users WHERE role='faculty' AND is_active=1 ORDER BY name")->fetchAll();

render_header('Exam Duties', $root, 'exam_duties.php', $user);
?>
<div class="page-head"><h2>Examination Supervision Duties</h2>
  <button class="btn btn-teal" data-modal="#m-duty"><i class="fas fa-plus"></i> Assign duty</button>
</div>

<div class="card">
  <h3><i class="fas fa-clipboard-check"></i> All duties (<?= count($duties) ?>)</h3>
  <div class="table-wrap"><table class="tbl">
    <tr><th>Date</th><th>Time</th><th>Faculty</th><th>Examination</th><th>Venue</th><th>Status</th><th></th></tr>
    <?php foreach ($duties as $d): ?>
    <tr>
      <td><?= date('D, d M Y', strtotime($d['duty_date'])) ?></td>
      <td><?= fmt_time($d['start_time']) ?>–<?= fmt_time($d['end_time']) ?></td>
      <td><?= e($d['faculty']) ?></td>
      <td><?= e($d['exam_name']) ?></td>
      <td><?= e($d['venue']) ?></td>
      <td><span class="pill <?= $d['status'] === 'active' ? 'active' : 'completed' ?>"><?= e($d['status']) ?></span></td>
      <td class="actions-row">
        <?php if ($d['status'] === 'active'): ?>
        <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="complete"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
          <button class="btn btn-outline btn-sm" type="submit"><i class="fas fa-check-double"></i></button></form>
        <?php endif; ?>
        <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
          <button class="btn btn-outline btn-sm" type="submit" onclick="return confirm('Delete this duty?')"><i class="fas fa-trash"></i></button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <p class="muted" style="margin-top:10px;font-size:12.5px">Any active duty that overlaps a faculty lecture triggers a conflict on the <a href="conflicts.php">Conflicts &amp; Suggestions</a> page.</p>
</div>

<div class="modal-back" id="m-duty"><div class="modal">
  <h3><i class="fas fa-plus"></i> Assign supervision duty</h3>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="full"><label>Faculty</label><select class="input" name="faculty_id" required>
      <?php foreach ($faculties as $f): ?><option value="<?= (int)$f['id'] ?>"><?= e($f['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Date</label><input class="input" type="date" name="duty_date" required value="<?= date('Y-m-d', strtotime('next monday')) ?>"></div>
    <div><label>Examination</label><input class="input" name="exam_name" required placeholder="MCA Mid-Semester Exam"></div>
    <div><label>Start</label><select class="input" name="start" required>
      <?php foreach (['09:00','09:30','10:00','11:00','12:00','14:00'] as $t): ?><option value="<?= $t ?>"><?= $t ?></option><?php endforeach; ?>
    </select></div>
    <div><label>End</label><select class="input" name="end" required>
      <?php foreach (['11:00','12:00','12:30','13:00','16:00'] as $t): ?><option value="<?= $t ?>"><?= $t ?></option><?php endforeach; ?>
    </select></div>
    <div class="full"><label>Venue</label><input class="input" name="venue" required placeholder="Examination Hall A"></div>
    <div class="actions full"><button class="btn btn-outline" type="button" data-close>Cancel</button>
    <button class="btn btn-primary" type="submit">Assign</button></div>
  </form>
</div></div>
<?php render_footer($root); ?>
