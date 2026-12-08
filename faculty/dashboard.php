<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['faculty']);
$root = '..';
$pdo = db();

$today = (int)date('N') <= 5 ? (int)date('N') : 1;

// ---- Today's lectures ----
$st = $pdo->prepare(
    "SELECT t.*, s.code, s.name AS subject, b.name AS batch, c.room_no
     FROM timetable t JOIN subjects s ON s.id=t.subject_id JOIN batches b ON b.id=t.batch_id
     JOIN classrooms c ON c.id=t.classroom_id
     WHERE t.faculty_id = ? AND t.day_of_week = ? AND t.status='active' ORDER BY t.start_time"
);
$st->execute([$user['id'], $today]);
$todayLectures = $st->fetchAll();

// ---- Today's duties (real date) ----
$st = $pdo->prepare(
    "SELECT * FROM exam_duties WHERE faculty_id = ? AND duty_date = CURDATE() AND status='active'"
);
$st->execute([$user['id']]);
$todayDuties = $st->fetchAll();

// ---- Upcoming duties ----
$st = $pdo->prepare(
    "SELECT * FROM exam_duties
     WHERE faculty_id = ? AND status='active' AND duty_date >= CURDATE()
     ORDER BY duty_date, start_time LIMIT 5"
);
$st->execute([$user['id']]);
$duties = $st->fetchAll();

// ---- Whole week for the "week at a glance" strip ----
$st = $pdo->prepare(
    "SELECT t.*, s.code, b.name AS batch, c.room_no
     FROM timetable t JOIN subjects s ON s.id=t.subject_id JOIN batches b ON b.id=t.batch_id
     JOIN classrooms c ON c.id=t.classroom_id
     WHERE t.faculty_id = ? AND t.status='active' ORDER BY t.day_of_week, t.start_time"
);
$st->execute([$user['id']]);
$week = $st->fetchAll();

// ---- duty map by weekday (next 14 days) for clash marking ----
$st = $pdo->prepare(
    "SELECT * FROM exam_duties
     WHERE faculty_id = ? AND status='active' AND duty_date >= CURDATE()
       AND duty_date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY)"
);
$st->execute([$user['id']]);
$dutyByDay = [];
foreach ($st->fetchAll() as $d) {
    $wd = (int)date('N', strtotime($d['duty_date']));
    if ($wd <= 5) $dutyByDay[$wd][] = $d;
}
$clash = function (array $l) use ($dutyByDay): bool {
    foreach ($dutyByDay[(int)$l['day_of_week']] ?? [] as $d) {
        if (overlaps(substr($l['start_time'], 0, 5), substr($l['end_time'], 0, 5), substr($d['start_time'], 0, 5), substr($d['end_time'], 0, 5))) return true;
    }
    return false;
};

$weekly = count($week);
$notifs = my_notifications($user, 5);

render_header('Dashboard', $root, 'dashboard.php', $user);
?>
<div class="page-head"><h2>Good day, <?= e(explode(' ', trim($user['name']))[0]) ?></h2><span class="muted"><?= date('l, d M Y') ?></span></div>

<div class="grid cols-4">
  <div class="card"><div class="stat"><div class="ico navy"><i class="fas fa-calendar-day"></i></div><div><div class="num" data-count="<?= count($todayLectures) ?>">0</div><div class="lbl">Lectures today</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico teal"><i class="fas fa-calendar-week"></i></div><div><div class="num" data-count="<?= $weekly ?>">0</div><div class="lbl">Lectures this week</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico amber"><i class="fas fa-clipboard-check"></i></div><div><div class="num" data-count="<?= count($duties) ?>">0</div><div class="lbl">Upcoming duties</div></div></div></div>
  <div class="card"><div class="stat"><div class="ico red"><i class="fas fa-triangle-exclamation"></i></div><div><div class="num"><?php
      $nClashes = 0;
      foreach ($week as $l) if ($clash($l)) $nClashes++;
      echo $nClashes;
  ?></div><div class="lbl">Duty clashes to resolve</div></div></div></div>
</div>

<?php if ($todayDuties): ?>
<div class="alert alert-warn" style="border-radius:12px">
  <i class="fas fa-clipboard-check"></i> <b>You have exam supervision duty today:</b>
  <?php foreach ($todayDuties as $td): ?>
  <?= e($td['exam_name']) ?> (<?= fmt_time($td['start_time']) ?>–<?= fmt_time($td['end_time']) ?>, <?= e($td['venue']) ?>)
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($nClashes): ?>
<div class="alert alert-danger" style="border-radius:12px">
  <i class="fas fa-triangle-exclamation"></i> <b><?= $nClashes ?> lecture<?= $nClashes > 1 ? 's' : '' ?> clash with your exam duties.</b>
  The administration has been alerted. Check <a href="<?= $root ?>/faculty/schedule.php">My Schedule</a> for details.
</div>
<?php endif; ?>

<div class="grid cols-2">
  <div class="card">
    <h3><i class="fas fa-calendar-day"></i> Today (<?= day_name($today) ?>)</h3>
    <?php if (!$todayLectures): ?><div class="empty"><i class="fas fa-mug-hot"></i>No lectures today.</div><?php endif; ?>
    <?php foreach ($todayLectures as $l): $ci = ((int)$l['subject_id'] % 5) + 1; $cl = $clash($l); ?>
    <div class="lecture l<?= $ci ?> <?= $cl ? 'changed' : '' ?>" style="margin-bottom:8px">
      <b><?= fmt_time($l['start_time']) ?>–<?= fmt_time($l['end_time']) ?> · <?= e($l['code']) ?><?= $cl ? ' <span style="color:#fde047">⚠ DUTY CLASH</span>' : '' ?></b>
      <div class="meta"><?= e($l['subject']) ?></div>
      <div class="meta"><?= e($l['batch']) ?> · <i class="fas fa-door-open"></i> <?= e($l['room_no']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <h3><i class="fas fa-clipboard-check"></i> Upcoming exam duties</h3>
    <?php if (!$duties): ?><div class="empty"><i class="fas fa-circle-check"></i>No duties scheduled.</div><?php endif; ?>
    <?php foreach ($duties as $d): ?>
    <div class="notif">
      <div class="ico" style="background:var(--warn-bg);color:var(--warn)"><i class="fas fa-clipboard"></i></div>
      <div><h4><?= e($d['exam_name']) ?></h4>
        <p><?= date('D, d M Y', strtotime($d['duty_date'])) ?> · <?= fmt_time($d['start_time']) ?>–<?= fmt_time($d['end_time']) ?> · <?= e($d['venue']) ?></p></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <h3><i class="fas fa-table-cells"></i> My week at a glance</h3>
  <div class="table-wrap"><table class="tbl">
    <tr><th>Day</th><th>Morning (09:00–12:15)</th><th>Afternoon (12:15 onwards)</th></tr>
    <?php foreach (days() as $d => $dname):
        $am = array_values(array_filter($week, fn($l) => (int)$l['day_of_week'] === $d && $l['start_time'] < '12:15:00'));
        $pm = array_values(array_filter($week, fn($l) => (int)$l['day_of_week'] === $d && $l['start_time'] >= '12:15:00'));
        $hasDuty = !empty($dutyByDay[$d]); ?>
    <tr style="<?= (int)date('N') === $d ? 'background:#f0fdfa' : '' ?>">
      <td><b><?= $dname ?></b><?= $hasDuty ? '<br><span class="pill pending">duty</span>' : '' ?></td>
      <td>
        <?php foreach ($am as $l): ?>
          <span class="pill <?= $clash($l) ? 'cancelled' : 'wifi' ?>" style="margin:2px">
            <?= fmt_time($l['start_time']) ?> <?= e($l['code']) ?> · <?= e($l['room_no']) ?><?= $clash($l) ? ' ⚠' : '' ?>
          </span>
        <?php endforeach; ?>
        <?php if (!$am): ?><span class="muted">—</span><?php endif; ?>
      </td>
      <td>
        <?php foreach ($pm as $l): ?>
          <span class="pill <?= $clash($l) ? 'cancelled' : 'wifi' ?>" style="margin:2px">
            <?= fmt_time($l['start_time']) ?> <?= e($l['code']) ?> · <?= e($l['room_no']) ?><?= $clash($l) ? ' ⚠' : '' ?>
          </span>
        <?php endforeach; ?>
        <?php if (!$pm): ?><span class="muted">—</span><?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>

<div class="card">
  <h3><i class="fas fa-bell"></i> Latest notifications</h3>
  <?php if (!$notifs): ?><div class="empty"><i class="fas fa-bell-slash"></i>No notifications.</div><?php endif; ?>
  <?php foreach ($notifs as $n): ?>
  <div class="notif">
    <div class="ico"><i class="fas fa-info"></i></div>
    <div><h4><?= e($n['title']) ?></h4><p><?= e($n['message']) ?></p><time><?= date('d M H:i', strtotime($n['created_at'])) ?></time></div>
  </div>
  <?php endforeach; ?>
</div>
<?php render_footer($root); ?>
