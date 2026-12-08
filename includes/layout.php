<?php
/**
 * ClassFlow layout: header + sidebar + footer.
 * Usage:  $root = '..'; render_header('Title', $root, 'dashboard', $user);  ... page ...  render_footer($root);
 */

function nav_items(string $role): array {
    switch ($role) {
        case 'admin':
            return [
                ['admin/dashboard.php', 'Dashboard', 'fas fa-gauge-high'],
                ['admin/conflicts.php', 'Conflicts & Suggestions', 'fas fa-triangle-exclamation'],
                ['admin/timetable.php', 'Timetable', 'fas fa-calendar-days'],
                ['admin/exam_duties.php', 'Exam Duties', 'fas fa-clipboard-check'],
                ['admin/faculty.php', 'Faculty', 'fas fa-user-tie'],
                ['admin/students.php', 'Students', 'fas fa-user-graduate'],
                ['admin/subjects.php', 'Subjects', 'fas fa-book-open'],
                ['admin/classrooms.php', 'Classrooms', 'fas fa-door-open'],
                ['admin/recovery.php', 'Lecture Recovery', 'fas fa-rotate-right'],
                ['admin/analytics.php', 'Analytics', 'fas fa-chart-column'],
            ];
        case 'faculty':
            return [
                ['faculty/dashboard.php', 'Dashboard', 'fas fa-gauge-high'],
                ['faculty/schedule.php', 'My Schedule', 'fas fa-calendar-days'],
                ['faculty/duties.php', 'Exam Duties', 'fas fa-clipboard-check'],
                ['faculty/notifications.php', 'Notifications', 'fas fa-bell'],
            ];
        default:
            return [
                ['student/dashboard.php', 'Dashboard', 'fas fa-gauge-high'],
                ['student/timetable.php', 'My Timetable', 'fas fa-calendar-days'],
                ['student/notifications.php', 'Notifications', 'fas fa-bell'],
            ];
    }
}

function render_header(string $title, string $root, string $active, array $user): void {
    $roleLabel = ucfirst($user['role']);
    $initial = strtoupper(mb_substr($user['name'], 0, 1));
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> · ClassFlow</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= $root ?>/assets/css/style.css">
</head>
<body class="app">
<div class="layout">
  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <span class="brand-mark">CF</span>
      <div>
        <div class="brand-name">ClassFlow</div>
        <div class="brand-tag">Lecture Continuity</div>
      </div>
    </div>
    <nav class="nav">
      <?php foreach (nav_items($user['role']) as [$url, $label, $icon]):
          $on = basename($url) === $active; ?>
      <a class="nav-link <?= $on ? 'active' : '' ?>" href="<?= $root ?>/<?= $url ?>">
        <i class="<?= $icon ?>"></i><span><?= e($label) ?></span>
      </a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <a class="nav-link logout" href="<?= $root ?>/logout.php"><i class="fas fa-arrow-right-from-bracket"></i><span>Sign out</span></a>
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="icon-btn" id="sidebarToggle" aria-label="Toggle menu"><i class="fas fa-bars"></i></button>
      <div class="topbar-title"><?= e($title) ?></div>
      <div class="topbar-right">
        <span class="badge badge-<?= e($user['role']) ?>"><?= e($roleLabel) ?></span>
        <div class="avatar"><?= $initial ?></div>
        <span class="topbar-name"><?= e($user['name']) ?></span>
      </div>
    </header>
    <main class="content">
    <?php foreach (flashes() as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
<?php
}

function render_footer(string $root): void {
    ?>
    </main>
    <footer class="app-footer">ClassFlow · Intelligent Campus Lecture Continuity System — Every Lecture Matters. Every Classroom Counts.</footer>
  </div>
</div>
<script src="<?= $root ?>/assets/js/app.js"></script>
</body>
</html>
<?php
}
