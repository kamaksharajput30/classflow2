<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['student']);
$root = '..';
$notifs = my_notifications($user, 50);

render_header('Notifications', $root, 'notifications.php', $user);
?>
<div class="page-head"><h2>Notifications</h2></div>
<div class="card">
  <?php if (!$notifs): ?><div class="empty"><i class="fas fa-bell-slash"></i>No notifications yet.</div><?php endif; ?>
  <?php foreach ($notifs as $n): ?>
  <div class="notif">
    <div class="ico"><i class="fas fa-bullhorn"></i></div>
    <div>
      <h4><?= e($n['title']) ?></h4>
      <p><?= e($n['message']) ?></p>
      <time><?= date('d M Y, H:i', strtotime($n['created_at'])) ?></time>
      <?php if ($n['link']): ?> · <a href="<?= $root ?>/<?= e($n['link']) ?>">View timetable</a><?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php render_footer($root); ?>
