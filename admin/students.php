<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['admin']);
$root = '..';
$pdo = db();

if (($_POST['action'] ?? '') === 'add') {
    csrf_check();
    if (!filter_var(post_val('email'), FILTER_VALIDATE_EMAIL)) { flash('Invalid email.', 'error'); redirect('students.php'); }
    try {
        $hash = password_hash((string)($_POST['password'] ?: 'student123'), PASSWORD_DEFAULT);
        $st = $pdo->prepare('INSERT INTO users (name,email,password,role,batch_id) VALUES (?,?,?,"student",?)');
        $st->execute([post_val('name'), post_val('email'), $hash, (int)$_POST['batch_id']]);
        flash('Student added.');
    } catch (Throwable $e) { flash('Error: ' . $e->getMessage(), 'error'); }
    redirect('students.php');
}
if (($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $pdo->prepare('DELETE FROM users WHERE id = ? AND role = "student"')->execute([(int)$_POST['id']]);
    flash('Student deleted.');
    redirect('students.php');
}

$students = $pdo->query(
    "SELECT u.id, u.name, u.email, u.batch_id, b.name AS batch FROM users u
     LEFT JOIN batches b ON b.id = u.batch_id
     WHERE u.role='student' ORDER BY b.name, u.name"
)->fetchAll();
$batches = $pdo->query('SELECT b.*, d.code FROM batches b JOIN departments d ON d.id=b.department_id ORDER BY b.id')->fetchAll();

render_header('Students', $root, 'students.php', $user);
?>
<div class="page-head"><h2>Student Management</h2>
  <button class="btn btn-teal" data-modal="#m-stu"><i class="fas fa-plus"></i> Add student</button>
</div>

<div class="grid cols-4">
  <?php foreach ($batches as $b): ?>
  <div class="card"><div class="stat"><div class="ico teal"><i class="fas fa-users"></i></div><div>
    <div class="num" data-count="<?= (int)$b['size'] ?>">0</div><div class="lbl"><?= e($b['name']) ?> (capacity)</div></div></div></div>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="table-wrap"><table class="tbl">
    <tr><th>Name</th><th>Email</th><th>Batch</th><th></th></tr>
    <?php foreach ($students as $s): ?>
    <tr>
      <td><b><?= e($s['name']) ?></b></td>
      <td><?= e($s['email']) ?></td>
      <td><?= e($s['batch'] ?? '—') ?></td>
      <td><form method="post" style="display:inline"><?= csrf_field() ?>
        <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
        <button class="btn btn-outline btn-sm" type="submit" onclick="return confirm('Delete this student?')"><i class="fas fa-trash"></i></button></form></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>

<div class="modal-back" id="m-stu"><div class="modal">
  <h3><i class="fas fa-plus"></i> Add student</h3>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div><label>Full name</label><input class="input" name="name" required></div>
    <div><label>Email</label><input class="input" type="email" name="email" required></div>
    <div><label>Batch</label><select class="input" name="batch_id" required>
      <?php foreach ($batches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Temporary password</label><input class="input" name="password" placeholder="student123"></div>
    <div class="actions full"><button class="btn btn-outline" type="button" data-close>Cancel</button>
    <button class="btn btn-primary" type="submit">Add</button></div>
  </form>
</div></div>
<?php render_footer($root); ?>
