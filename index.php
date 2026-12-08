<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$err = $_GET['err'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $res = attempt_login(post_val('email'), (string)($_POST['password'] ?? ''));
    if ($res['ok']) {
        $dest = match ($res['role']) {
            'admin'   => 'admin/dashboard.php',
            'faculty' => 'faculty/dashboard.php',
            default   => 'student/dashboard.php',
        };
        redirect($dest);
    }
    $err = 'Invalid email or password. Please check your credentials.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign in · ClassFlow</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth">
<div class="auth-wrap">
  <section class="auth-hero">
    <h1>ClassFlow</h1>
    <p class="tag">Every Lecture Matters. Every Classroom Counts.</p>
    <p style="color:#cfe0f2;max-width:420px">Intelligent Campus Lecture Continuity System — when faculty are pulled to examination duties, ClassFlow automatically finds the right substitute, room and time slot.</p>
    <ul>
      <li><i class="fas fa-bolt"></i> Automatic exam-duty conflict detection</li>
      <li><i class="fas fa-user-check"></i> Ranked substitute-faculty suggestions</li>
      <li><i class="fas fa-wifi"></i> Wi-Fi &amp; capacity aware room matching</li>
      <li><i class="fas fa-bell"></i> Instant student &amp; faculty notifications</li>
      <li><i class="fas fa-chart-line"></i> Recovery analytics</li>
    </ul>
  </section>
  <section class="auth-panel">
    <h2>Welcome back</h2>
    <p class="sub">Sign in to your ClassFlow account</p>

    <?php if ($err): ?>
    <div class="alert alert-error" style="margin-bottom:16px"><?= e($err) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <div class="field">
        <label>Email address</label>
        <input class="input" type="email" name="email" id="email" placeholder="Enter your email" required autofocus>
      </div>
      <div class="field">
        <label>Password</label>
        <input class="input" type="password" name="password" id="password" placeholder="Enter your password" required>
      </div>
      <button class="btn btn-primary btn-block" type="submit">
        <i class="fas fa-right-to-bracket"></i> Sign in
      </button>
    </form>

    <p class="auth-footer" style="margin-top:24px">ClassFlow · Intelligent Campus Lecture Continuity System</p>
    <p class="auth-footer" style="margin-top:8px">New user? <a href="register.php" style="color:var(--teal-600);font-weight:600"><i class="fas fa-user-plus"></i> Create account</a></p>
  </section>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
