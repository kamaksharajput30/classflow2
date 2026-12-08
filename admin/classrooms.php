<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['admin']);
$root = '..';
$pdo = db();

if (($_POST['action'] ?? '') === 'add') {
    csrf_check();
    try {
        $st = $pdo->prepare('INSERT INTO classrooms (room_no,type,capacity,has_wifi,equipment) VALUES (?,?,?,?,?)');
        $st->execute([strtoupper(post_val('room_no')), post_val('type'), (int)$_POST['capacity'], isset($_POST['has_wifi']) ? 1 : 0, post_val('equipment')]);
        flash('Classroom added.');
    } catch (Throwable $e) { flash('Error: ' . $e->getMessage(), 'error'); }
    redirect('classrooms.php');
}
if (($_POST['action'] ?? '') === 'toggle') {
    csrf_check();
    $pdo->prepare('UPDATE classrooms SET is_available = 1 - is_available WHERE id = ?')->execute([(int)$_POST['id']]);
    flash('Room availability updated.');
    redirect('classrooms.php');
}
if (($_POST['action'] ?? '') === 'delete') {
    try { $pdo->prepare('DELETE FROM classrooms WHERE id = ?')->execute([(int)$_POST['id']]); flash('Room deleted.'); }
    catch (Throwable $e) { flash('Cannot delete: timetable references it.', 'error'); }
    redirect('classrooms.php');
}

$rooms = $pdo->query('SELECT * FROM classrooms ORDER BY room_no')->fetchAll();
// usage count per room
$use = [];
foreach ($pdo->query("SELECT classroom_id, COUNT(*) c FROM timetable WHERE status='active' GROUP BY classroom_id") as $r) $use[$r['classroom_id']] = $r['c'];

render_header('Classrooms', $root, 'classrooms.php', $user);
?>
<div class="page-head"><h2>Classroom Management</h2>
  <button class="btn btn-teal" data-modal="#m-room"><i class="fas fa-plus"></i> Add classroom</button>
</div>

<div class="card">
  <div class="table-wrap"><table class="tbl">
    <tr><th>Room</th><th>Type</th><th>Capacity</th><th>Wi-Fi</th><th>Equipment</th><th>Weekly use</th><th>Status</th><th></th></tr>
    <?php foreach ($rooms as $r): ?>
    <tr>
      <td><b><?= e($r['room_no']) ?></b></td>
      <td><?= e($r['type']) ?></td>
      <td><?= (int)$r['capacity'] ?></td>
      <td><?= $r['has_wifi'] ? '<span class="pill wifi">Wi-Fi</span>' : '<span class="pill nowifi">No Wi-Fi</span>' ?></td>
      <td class="muted"><?= e($r['equipment'] ?: '—') ?></td>
      <td><?= (int)($use[$r['id']] ?? 0) ?> lectures</td>
      <td><span class="pill <?= $r['is_available'] ? 'active' : 'cancelled' ?>"><?= $r['is_available'] ? 'available' : 'blocked' ?></span></td>
      <td class="actions-row">
        <form method="post" style="display:inline"><?= csrf_field() ?>
          <input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-outline btn-sm" type="submit"><?= $r['is_available'] ? 'Block' : 'Unblock' ?></button></form>
        <form method="post" style="display:inline"><?= csrf_field() ?>
          <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-outline btn-sm" type="submit" onclick="return confirm('Delete room?')"><i class="fas fa-trash"></i></button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <p class="muted" style="margin-top:10px;font-size:12.5px">Wi-Fi status matters: labs without internet (like some campus labs) are skipped by the scheduler for Wi-Fi subjects.</p>
</div>

<div class="modal-back" id="m-room"><div class="modal">
  <h3><i class="fas fa-plus"></i> Add classroom</h3>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div><label>Room number</label><input class="input" name="room_no" required placeholder="L202"></div>
    <div><label>Type</label><select class="input" name="type"><option>Lecture</option><option>Lab</option></select></div>
    <div><label>Capacity</label><input class="input" type="number" name="capacity" required value="60" min="10" max="300"></div>
    <div><label><input type="checkbox" name="has_wifi" checked> Wi-Fi available</label></div>
    <div class="full"><label>Equipment</label><input class="input" name="equipment" placeholder="Projector, 60 PCs, Smart Board"></div>
    <div class="actions full"><button class="btn btn-outline" type="button" data-close>Cancel</button>
    <button class="btn btn-primary" type="submit">Add</button></div>
  </form>
</div></div>
<?php render_footer($root); ?>
