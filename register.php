<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Already logged in → go to dashboard
if (current_user()) {
    redirect(current_user()['role'] . '/dashboard.php');
}

$err = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';
    $batch_id = (int)($_POST['batch_id'] ?? 0);
    $role     = $_POST['role'] ?? 'student';

    // Only allow student and faculty self-registration
    if (!in_array($role, ['student', 'faculty'])) $role = 'student';

    // Validation
    if (!$name) {
        $err = 'Please enter your full name.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $err = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $err = 'Passwords do not match.';
    } elseif ($role === 'student' && !$batch_id) {
        $err = 'Please select your batch.';
    } else {
        $pdo = db();
        // Check email already exists
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) {
            $err = 'This email is already registered. Please login instead.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            if ($role === 'student') {
                $st = $pdo->prepare('INSERT INTO users (name, email, password, role, batch_id, is_active) VALUES (?,?,?,"student",?,1)');
                $st->execute([$name, $email, $hash, $batch_id]);
            } else {
                $st = $pdo->prepare('INSERT INTO users (name, email, password, role, department_id, designation, is_active) VALUES (?,?,?,"faculty",1,"Faculty",1)');
                $st->execute([$name, $email, $hash]);
            }
            $success = 'Account created successfully! You can now login.';
        }
    }
}

$pdo = db();
$batches = $pdo->query('SELECT b.*, d.code FROM batches b JOIN departments d ON d.id=b.department_id ORDER BY b.name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Account · ClassFlow</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .reg-wrap { display:grid; grid-template-columns:1.1fr 1fr; gap:40px; width:min(980px,100%); background:#fff; border-radius:24px; overflow:hidden; box-shadow:0 30px 80px rgba(0,0,0,.35); animation:rise .5s ease; }
  @media(max-width:860px){ .reg-wrap{grid-template-columns:1fr} }
  .role-selector { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:20px; }
  .role-card { border:2px solid var(--line); border-radius:12px; padding:16px; text-align:center; cursor:pointer; transition:.18s; }
  .role-card:hover { border-color:var(--teal-500); }
  .role-card.selected { border-color:var(--navy-800); background:var(--navy-800); color:#fff; }
  .role-card i { font-size:24px; display:block; margin-bottom:8px; }
  .role-card.selected i { color:var(--teal-500); }
  .batch-field { display:none; }
  .batch-field.show { display:block; }
  .strength-bar { height:4px; border-radius:4px; margin-top:6px; transition:.3s; background:var(--line); }
  .strength-bar.weak { background:var(--danger); width:33%; }
  .strength-bar.medium { background:var(--warn); width:66%; }
  .strength-bar.strong { background:var(--ok); width:100%; }
</style>
</head>
<body class="auth">
<div class="reg-wrap">
  <!-- Left hero -->
  <section class="auth-hero">
    <h1>ClassFlow</h1>
    <p class="tag">Every Lecture Matters. Every Classroom Counts.</p>
    <p style="color:#cfe0f2;max-width:420px">Create your ClassFlow account to access your personalised timetable, exam duty schedule and lecture notifications.</p>
    <ul style="margin-top:24px">
      <li><i class="fas fa-calendar-days"></i> See your daily and weekly schedule</li>
      <li><i class="fas fa-bell"></i> Get instant timetable change notifications</li>
      <li><i class="fas fa-clipboard-check"></i> Track exam duties and lecture changes</li>
      <li><i class="fas fa-door-open"></i> Know your room before you leave</li>
    </ul>
    <div style="margin-top:32px;padding:16px;background:rgba(255,255,255,.08);border-radius:12px;">
      <p style="color:#cfe0f2;font-size:14px"><i class="fas fa-shield-halved" style="color:var(--teal-500)"></i> &nbsp;Already have an account?</p>
      <a href="index.php" class="btn btn-teal" style="margin-top:10px;width:100%;justify-content:center">
        <i class="fas fa-right-to-bracket"></i> Sign in instead
      </a>
    </div>
  </section>

  <!-- Right form -->
  <section class="auth-panel">
    <h2>Create account</h2>
    <p class="sub">Join ClassFlow — it's free</p>

    <?php if ($success): ?>
    <div class="alert alert-success" style="margin-bottom:16px">
      <i class="fas fa-circle-check"></i> <?= e($success) ?>
      <br><br>
      <a href="index.php" class="btn btn-primary btn-block"><i class="fas fa-right-to-bracket"></i> Go to Login</a>
    </div>
    <?php else: ?>

    <?php if ($err): ?>
    <div class="alert alert-error" style="margin-bottom:16px">
      <i class="fas fa-circle-xmark"></i> <?= e($err) ?>
    </div>
    <?php endif; ?>

    <form method="post" id="regForm" autocomplete="off">
      <?= csrf_field() ?>

      <!-- Role selector -->
      <p style="font-size:13px;font-weight:600;color:var(--muted);margin-bottom:8px">I am a</p>
      <div class="role-selector">
        <label class="role-card selected" id="card-student">
          <input type="radio" name="role" value="student" checked style="display:none" onchange="toggleRole('student')">
          <i class="fas fa-user-graduate"></i>
          <b>Student</b>
          <div style="font-size:12px;opacity:.8;margin-top:4px">Access timetable &amp; notifications</div>
        </label>
        <label class="role-card" id="card-faculty">
          <input type="radio" name="role" value="faculty" style="display:none" onchange="toggleRole('faculty')">
          <i class="fas fa-user-tie"></i>
          <b>Faculty</b>
          <div style="font-size:12px;opacity:.8;margin-top:4px">Access schedule &amp; duties</div>
        </label>
      </div>

      <!-- Full name -->
      <div class="field">
        <label>Full name</label>
        <input class="input" type="text" name="name" placeholder="e.g. Aarav Sharma"
               value="<?= e($_POST['name'] ?? '') ?>" required>
      </div>

      <!-- Email -->
      <div class="field">
        <label>Email address</label>
        <input class="input" type="email" name="email" placeholder="your@email.com"
               value="<?= e($_POST['email'] ?? '') ?>" required>
      </div>

      <!-- Batch (students only) -->
      <div class="field batch-field show" id="batchField">
        <label>Your batch</label>
        <select class="input" name="batch_id">
          <option value="">— Select your batch —</option>
          <?php foreach ($batches as $b): ?>
          <option value="<?= (int)$b['id'] ?>" <?= (($_POST['batch_id'] ?? 0) == $b['id']) ? 'selected' : '' ?>>
            <?= e($b['name']) ?> (<?= e($b['code']) ?>)
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Password -->
      <div class="field">
        <label>Password</label>
        <input class="input" type="password" name="password" id="pwdField"
               placeholder="At least 6 characters" required oninput="checkStrength(this.value)">
        <div class="strength-bar" id="strengthBar"></div>
        <div id="strengthText" style="font-size:12px;color:var(--muted);margin-top:4px"></div>
      </div>

      <!-- Confirm password -->
      <div class="field">
        <label>Confirm password</label>
        <input class="input" type="password" name="confirm" placeholder="Re-enter your password" required>
      </div>

      <button class="btn btn-primary btn-block" type="submit" style="margin-top:4px">
        <i class="fas fa-user-plus"></i> Create account
      </button>

      <p class="auth-footer" style="margin-top:16px">
        Already have an account? <a href="index.php">Sign in</a>
      </p>
    </form>
    <?php endif; ?>
  </section>
</div>

<script>
function toggleRole(role) {
  document.getElementById('card-student').classList.toggle('selected', role === 'student');
  document.getElementById('card-faculty').classList.toggle('selected', role === 'faculty');
  var bf = document.getElementById('batchField');
  if (role === 'student') bf.classList.add('show'); else bf.classList.remove('show');
}

function checkStrength(val) {
  var bar = document.getElementById('strengthBar');
  var txt = document.getElementById('strengthText');
  if (!val) { bar.className = 'strength-bar'; txt.textContent = ''; return; }
  var score = 0;
  if (val.length >= 6) score++;
  if (val.length >= 10) score++;
  if (/[A-Z]/.test(val) && /[0-9]/.test(val)) score++;
  if (score === 1) { bar.className = 'strength-bar weak'; txt.textContent = 'Weak'; }
  else if (score === 2) { bar.className = 'strength-bar medium'; txt.textContent = 'Medium'; }
  else { bar.className = 'strength-bar strong'; txt.textContent = 'Strong'; }
}

// Sync radio clicks on card click
document.querySelectorAll('.role-card').forEach(function(card) {
  card.addEventListener('click', function() {
    var radio = card.querySelector('input[type=radio]');
    if (radio) { radio.checked = true; toggleRole(radio.value); }
  });
});
</script>
</body>
</html>
