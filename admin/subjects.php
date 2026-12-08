<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['admin']);
$root = '..';
$pdo = db();

if (($_POST['action'] ?? '') === 'add') {
    csrf_check();
    try {
        $st = $pdo->prepare('INSERT INTO subjects (code,name,department_id,semester,is_lab,needs_wifi) VALUES (?,?,?,?,?,?)');
        $st->execute([strtoupper(post_val('code')), post_val('name'), (int)$_POST['department_id'], (int)$_POST['semester'], isset($_POST['is_lab']) ? 1 : 0, isset($_POST['needs_wifi']) ? 1 : 0]);
        flash('Subject added.');
    } catch (Throwable $e) { flash('Error: ' . $e->getMessage(), 'error'); }
    redirect('subjects.php');
}
if (($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    try { $pdo->prepare('DELETE FROM subjects WHERE id = ?')->execute([(int)$_POST['id']]); flash('Subject deleted.'); }
    catch (Throwable $e) { flash('Cannot delete: lectures reference it.', 'error'); }
    redirect('subjects.php');
}

$subjects = $pdo->query(
    'SELECT s.*, d.code AS dept FROM subjects s JOIN departments d ON d.id = s.department_id ORDER BY s.semester, s.code'
)->fetchAll();

render_header('Subjects', $root, 'subjects.php', $user);
?>
<div class="page-head"><h2>Subject &amp; Department Management</h2>
  <button class="btn btn-teal" data-modal="#m-sub"><i class="fas fa-plus"></i> Add subject</button>
</div>

<div class="card">
  <div class="table-wrap"><table class="tbl">
    <tr><th>Code</th><th>Subject</th><th>Dept</th><th>Sem</th><th>Type</th><th>Needs Wi-Fi room</th><th></th></tr>
    <?php foreach ($subjects as $s): ?>
    <tr>
      <td><b><?= e($s['code']) ?></b></td>
      <td><?= e($s['name']) ?></td>
      <td><?= e($s['dept']) ?></td>
      <td><?= (int)$s['semester'] ?></td>
      <td><span class="pill <?= $s['is_lab'] ? 'wifi' : 'pending' ?>"><?= $s['is_lab'] ? 'Lab' : 'Theory' ?></span></td>
      <td><?= $s['needs_wifi'] ? '<span class="pill wifi">Yes</span>' : '<span class="muted">No</span>' ?></td>
      <td><form method="post" style="display:inline"><?= csrf_field() ?>
        <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
        <button class="btn btn-outline btn-sm" type="submit" onclick="return confirm('Delete subject?')"><i class="fas fa-trash"></i></button></form></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>

<div class="card">
  <h3><i class="fas fa-sitemap"></i> Departments</h3>
  <div class="table-wrap"><table class="tbl">
    <tr><th>Department</th><th>Code</th><th>Subjects</th></tr>
    <?php foreach ($pdo->query('SELECT d.*, (SELECT COUNT(*) FROM subjects s WHERE s.department_id=d.id) n FROM departments d') as $d): ?>
    <tr><td><?= e($d['name']) ?></td><td><b><?= e($d['code']) ?></b></td><td><?= (int)$d['n'] ?></td></tr>
    <?php endforeach; ?>
  </table></div>
</div>

<div class="modal-back" id="m-sub"><div class="modal">
  <h3><i class="fas fa-plus"></i> Add subject</h3>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div><label>Code</label><input class="input" name="code" required placeholder="MCA206"></div>
    <div><label>Name</label><input class="input" name="name" required placeholder="Software Engineering"></div>
    <div><label>Department</label><select class="input" name="department_id">
      <?php foreach ($pdo->query('SELECT * FROM departments') as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Semester</label><select class="input" name="semester">
      <?php for ($i = 1; $i <= 4; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?>
    </select></div>
    <div><label><input type="checkbox" name="is_lab"> Lab subject</label></div>
    <div><label><input type="checkbox" name="needs_wifi" checked> Requires Wi-Fi room</label></div>
    <div class="actions full"><button class="btn btn-outline" type="button" data-close>Cancel</button>
    <button class="btn btn-primary" type="submit">Add</button></div>
  </form>
</div></div>
<?php render_footer($root); ?>
