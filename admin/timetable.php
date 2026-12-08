<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['admin']);
$root = '..';
$pdo = db();

$batches = $pdo->query('SELECT b.*, d.code AS dept FROM batches b JOIN departments d ON d.id=b.department_id ORDER BY b.id')->fetchAll();
$bid = (int)($_GET['batch'] ?? ($batches[0]['id'] ?? 0));

// ---------- Add lecture ----------
if (($_POST['action'] ?? '') === 'add') {
    csrf_check();
    $day = (int)$_POST['day']; $start = post_val('start'); $end = post_val('end');
    $fid = (int)$_POST['faculty_id']; $rid = (int)$_POST['classroom_id']; $sid = (int)$_POST['subject_id'];
    try {
        $st = $pdo->prepare('INSERT INTO timetable (batch_id, subject_id, faculty_id, classroom_id, day_of_week, start_time, end_time) VALUES (?,?,?,?,?,?,?)');
        $st->execute([$bid, $sid, $fid, $rid, $day, $start, $end]);
        flash('Lecture added.');
    } catch (Throwable $e) { flash('Could not add: ' . $e->getMessage(), 'error'); }
    redirect('timetable.php?batch=' . $bid);
}

// ---------- Update lecture ----------
if (($_POST['action'] ?? '') === 'update') {
    csrf_check();
    $id = (int)$_POST['id'];
    try {
        $st = $pdo->prepare('UPDATE timetable SET subject_id=?, faculty_id=?, classroom_id=?, day_of_week=?, start_time=?, end_time=? WHERE id=?');
        $st->execute([(int)$_POST['subject_id'], (int)$_POST['faculty_id'], (int)$_POST['classroom_id'], (int)$_POST['day'], post_val('start'), post_val('end'), $id]);
        flash('Lecture updated.');
    } catch (Throwable $e) { flash('Could not update: ' . $e->getMessage(), 'error'); }
    redirect('timetable.php?batch=' . $bid);
}

// ---------- Delete / restore ----------
if (($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $pdo->prepare('DELETE FROM timetable WHERE id = ?')->execute([(int)$_POST['id']]);
    flash('Lecture removed.');
    redirect('timetable.php?batch=' . $bid);
}
if (($_POST['action'] ?? '') === 'restore') {
    csrf_check();
    $pdo->prepare('UPDATE timetable SET status="active" WHERE id = ?')->execute([(int)$_POST['id']]);
    flash('Lecture restored to active.');
    redirect('timetable.php?batch=' . $bid);
}

$subjects   = $pdo->query('SELECT * FROM subjects ORDER BY code')->fetchAll();
$faculties  = $pdo->query("SELECT id, name FROM users WHERE role='faculty' AND is_active=1 ORDER BY name")->fetchAll();
$classrooms = $pdo->query('SELECT * FROM classrooms ORDER BY room_no')->fetchAll();

$st = $pdo->prepare(
    "SELECT t.*, s.code, s.name AS subject, s.needs_wifi, f.name AS faculty, c.room_no
     FROM timetable t JOIN subjects s ON s.id=t.subject_id JOIN users f ON f.id=t.faculty_id
     JOIN classrooms c ON c.id=t.classroom_id WHERE t.batch_id = ? ORDER BY t.day_of_week, t.start_time"
);
$st->execute([$bid]);
$lectures = $st->fetchAll();

render_header('Timetable', $root, 'timetable.php', $user);
?>
<div class="page-head">
  <h2>Timetable</h2>
  <div class="actions-row">
    <?php foreach ($batches as $b): ?>
      <a class="btn <?= ((int)$b['id'] === $bid) ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="timetable.php?batch=<?= (int)$b['id'] ?>"><?= e($b['name']) ?></a>
    <?php endforeach; ?>
    <button class="btn btn-teal btn-sm" data-modal="#m-add"><i class="fas fa-plus"></i> Add lecture</button>
  </div>
</div>

<div class="card">
  <h3><i class="fas fa-calendar-days"></i> Weekly grid — <?= e($batches ? array_values(array_filter($batches, fn($b) => (int)$b['id'] === $bid))[0]['name'] : '') ?></h3>
  <?php
  ?>
  <div class="tt-grid">
    <div class="tt-head"></div>
    <?php foreach (slots() as $slot): ?><div class="tt-head"><?= $slot[0] ?><br><?= $slot[1] ?></div><?php endforeach; ?>
    <?php foreach (days() as $d => $dname): ?>
      <div class="tt-head"><?= substr($dname, 0, 3) ?></div>
      <?php foreach (slots() as $slot):
          $hits = array_values(array_filter($lectures, fn($l) => (int)$l['day_of_week'] === $d && substr($l['start_time'], 0, 5) === $slot[0]));
      ?>
      <div class="tt-cell">
        <?php foreach ($hits as $l): $ci = ((int)$l['subject_id'] % 5) + 1; ?>
        <div class="lecture l<?= $ci ?> <?= $l['note'] ? 'changed' : '' ?>" title="<?= e($l['faculty']) ?> · <?= e($l['room_no']) ?>">
          <b><?= e($l['code']) ?></b>
          <div class="meta"><?= e($l['faculty']) ?></div>
          <div class="meta"><i class="fas fa-door-open"></i> <?= e($l['room_no']) ?><?= $l['status'] !== 'active' ? ' · ' . e($l['status']) : '' ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </div>
  <p class="muted" style="margin-top:10px;font-size:12.5px">Teal outline = rescheduled by ClassFlow. Room codes: L = lecture hall, LAB = computer lab.</p>
</div>

<div class="card">
  <h3><i class="fas fa-list"></i> All lectures (<?= count($lectures) ?>)</h3>
  <div class="table-wrap"><table class="tbl">
    <tr><th>Day</th><th>Time</th><th>Subject</th><th>Faculty</th><th>Room</th><th>Status</th><th></th></tr>
    <?php foreach ($lectures as $l): ?>
    <tr>
      <td><?= day_name((int)$l['day_of_week']) ?></td>
      <td><?= fmt_time($l['start_time']) ?>–<?= fmt_time($l['end_time']) ?></td>
      <td><b><?= e($l['code']) ?></b> <?= e($l['subject']) ?></td>
      <td><?= e($l['faculty']) ?></td>
      <td><?= e($l['room_no']) ?> <?= $l['needs_wifi'] ? '<span class="pill wifi">Wi-Fi</span>' : '' ?></td>
      <td><span class="pill <?= e($l['status']) ?>"><?= e($l['status']) ?></span></td>
      <td class="actions-row">
        <button class="btn btn-outline btn-sm" data-modal="#m-edit" data-edit='{"id":"<?= (int)$l['id'] ?>","subject_id":"<?= (int)$l['subject_id'] ?>","faculty_id":"<?= (int)$l['faculty_id'] ?>","classroom_id":"<?= (int)$l['classroom_id'] ?>","day":"<?= (int)$l['day_of_week'] ?>","start":"<?= substr($l['start_time'],0,5) ?>"}'><i class="fas fa-pen"></i></button>
        <?php if ($l['status'] === 'active'): ?>
        <form method="post" style="display:inline"><?= csrf_field() ?>
          <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
          <button class="btn btn-outline btn-sm" onclick="return confirm('Remove this lecture?')" type="submit"><i class="fas fa-trash"></i></button>
        </form>
        <?php else: ?>
        <form method="post" style="display:inline"><?= csrf_field() ?>
          <input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
          <button class="btn btn-outline btn-sm" type="submit"><i class="fas fa-arrow-rotate-left"></i></button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>

<!-- Add modal -->
<div class="modal-back" id="m-add"><div class="modal">
  <h3><i class="fas fa-plus"></i> Add lecture</h3>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div><label>Subject</label><select class="input" name="subject_id" required>
      <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['code']) ?> — <?= e($s['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Faculty</label><select class="input" name="faculty_id" required>
      <?php foreach ($faculties as $f): ?><option value="<?= (int)$f['id'] ?>"><?= e($f['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Classroom</label><select class="input" name="classroom_id" required>
      <?php foreach ($classrooms as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['room_no']) ?> (<?= (int)$c['capacity'] ?>, <?= $c['has_wifi'] ? 'Wi-Fi' : 'no Wi-Fi' ?>)</option><?php endforeach; ?>
    </select></div>
    <div><label>Day</label><select class="input" name="day" required>
      <?php foreach (days() as $d => $n): ?><option value="<?= $d ?>"><?= $n ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Start</label><select class="input" name="start" required>
      <?php foreach (slots() as $sl): ?><option value="<?= $sl[0] ?>"><?= $sl[0] ?></option><?php endforeach; ?>
    </select></div>
    <div><label>End time</label><select class="input" name="end" required>
      <?php foreach (['10:00','11:00','12:15','13:15','15:00','16:00','17:00'] as $t): ?><option value="<?= $t ?>"><?= $t ?></option><?php endforeach; ?>
    </select></div>
    <div class="actions"><button class="btn btn-outline" type="button" data-close>Cancel</button>
    <button class="btn btn-primary" type="submit">Add</button></div>
  </form>
</div></div>

<!-- Edit modal -->
<div class="modal-back" id="m-edit"><div class="modal">
  <h3><i class="fas fa-pen"></i> Edit lecture</h3>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="id" value="">
    <div><label>Subject</label><select class="input" name="subject_id" required>
      <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['code']) ?> — <?= e($s['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Faculty</label><select class="input" name="faculty_id" required>
      <?php foreach ($faculties as $f): ?><option value="<?= (int)$f['id'] ?>"><?= e($f['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Classroom</label><select class="input" name="classroom_id" required>
      <?php foreach ($classrooms as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['room_no']) ?> (<?= (int)$c['capacity'] ?>)</option><?php endforeach; ?>
    </select></div>
    <div><label>Day</label><select class="input" name="day" required>
      <?php foreach (days() as $d => $n): ?><option value="<?= $d ?>"><?= $n ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Start time</label><select class="input" name="start" required>
      <?php foreach (slots() as $sl): ?><option value="<?= $sl[0] ?>"><?= $sl[0] ?></option><?php endforeach; ?>
    </select></div>
    <div class="actions"><button class="btn btn-outline" type="button" data-close>Cancel</button>
    <button class="btn btn-primary" type="submit">Save</button></div>
  </form>
</div></div>
<?php render_footer($root); ?>
