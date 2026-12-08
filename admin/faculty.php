<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['admin']);
$root = '..';
$pdo = db();

if (($_POST['action'] ?? '') === 'add') {
    csrf_check();
    if (!filter_var(post_val('email'), FILTER_VALIDATE_EMAIL)) { flash('Invalid email.', 'error'); redirect('faculty.php'); }
    try {
        $hash = password_hash((string)($_POST['password'] ?: 'faculty123'), PASSWORD_DEFAULT);
        $st = $pdo->prepare('INSERT INTO users (name,email,password,role,department_id,designation,expertise) VALUES (?,?,?,"faculty",?,?,?)');
        $st->execute([post_val('name'), post_val('email'), $hash, (int)$_POST['department_id'], post_val('designation'), json_encode(array_map('intval', $_POST['expertise'] ?? []))]);
        flash('Faculty added.');
    } catch (Throwable $e) { flash('Error: ' . $e->getMessage(), 'error'); }
    redirect('faculty.php');
}

if (($_POST['action'] ?? '') === 'toggle') {
    csrf_check();
    $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ? AND role = "faculty"')->execute([(int)$_POST['id']]);
    flash('Faculty status updated.');
    redirect('faculty.php');
}
if (($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $pdo->prepare('DELETE FROM users WHERE id = ? AND role = "faculty"')->execute([(int)$_POST['id']]);
    flash('Faculty deleted (their timetable/duties are removed too).');
    redirect('faculty.php');
}

$list = $pdo->query(
    "SELECT u.*, d.code AS dept, d2.name AS deptname FROM users u
     LEFT JOIN departments d ON d.id = u.department_id
     LEFT JOIN departments d2 ON d2.id = u.department_id
     WHERE u.role='faculty' ORDER BY u.name"
)->fetchAll();
$subjects = $pdo->query('SELECT * FROM subjects ORDER BY code')->fetchAll();

// Workload: active lectures per faculty
$wl = [];
foreach ($pdo->query("SELECT faculty_id, COUNT(*) c FROM timetable WHERE status='active' GROUP BY faculty_id") as $r) $wl[$r['faculty_id']] = $r['c'];

render_header('Faculty', $root, 'faculty.php', $user);
?>
<div class="page-head"><h2>Faculty Management</h2>
  <button class="btn btn-teal" data-modal="#m-fac"><i class="fas fa-plus"></i> Add faculty</button>
</div>

<div class="card">
  <div class="table-wrap"><table class="tbl">
    <tr><th>Name</th><th>Email</th><th>Designation</th><th>Expertise</th><th>Load</th><th>Status</th><th></th></tr>
    <?php foreach ($list as $f): $exp = json_decode($f['expertise'] ?: '[]', true) ?: []; ?>
    <tr>
      <td><b><?= e($f['name']) ?></b><div class="muted" style="font-size:12px"><?= e($f['dept']) ?></div></td>
      <td><?= e($f['email']) ?></td>
      <td><?= e($f['designation']) ?></td>
      <td><?php foreach ($exp as $sid): $s = array_values(array_filter($subjects, fn($x) => (int)$x['id'] === (int)$sid))[0] ?? null; ?>
          <span class="pill wifi"><?= $s ? e($s['code']) : '?' ?></span> <?php endforeach; ?></td>
      <td><?= (int)($wl[$f['id']] ?? 0) ?> lectures/wk</td>
      <td><span class="pill <?= $f['is_active'] ? 'active' : 'cancelled' ?>"><?= $f['is_active'] ? 'active' : 'inactive' ?></span></td>
      <td class="actions-row">
        <form method="post" style="display:inline"><?= csrf_field() ?>
          <input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
          <button class="btn btn-outline btn-sm" type="submit"><?= $f['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
        <form method="post" style="display:inline"><?= csrf_field() ?>
          <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
          <button class="btn btn-outline btn-sm" type="submit" onclick="return confirm('Delete this faculty member?')"><i class="fas fa-trash"></i></button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>

<div class="modal-back" id="m-fac"><div class="modal">
  <h3><i class="fas fa-plus"></i> Add faculty</h3>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div><label>Full name</label><input class="input" name="name" required></div>
    <div><label>Email</label><input class="input" type="email" name="email" required></div>
    <div><label>Designation</label><select class="input" name="designation">
      <option>Professor</option><option>Associate Professor</option><option>Assistant Professor</option>
    </select></div>
    <div><label>Department</label><select class="input" name="department_id">
      <?php foreach ($pdo->query('SELECT * FROM departments') as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Temporary password</label><input class="input" name="password" placeholder="faculty123"></div>
    <div class="full"><label>Subject expertise (used by the smart scheduler)</label>
      <?php foreach ($subjects as $s): ?>
        <label style="display:inline-flex;gap:6px;margin:4px 10px 4px 0;font-weight:500">
          <input type="checkbox" name="expertise[]" value="<?= (int)$s['id'] ?>"> <?= e($s['code']) ?>
        </label>
      <?php endforeach; ?>
    </div>
    <div class="actions full"><button class="btn btn-outline" type="button" data-close>Cancel</button>
    <button class="btn btn-primary" type="submit">Add</button></div>
  </form>
</div></div>
<?php render_footer($root); ?>
