<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../engine/scheduler.php';
$user = require_role(['admin']);
$root = '..';
$pdo = db();

// ---- Approve a suggestion ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'approve') {
    csrf_check();
    $ttId = (int)($_POST['timetable_id'] ?? 0);
    $optIndex = (int)($_POST['option'] ?? 0);
    // Reload the lecture from the DB through the conflict detector so $L has duty info
    foreach (detect_conflicts($pdo) as $c) {
        if ((int)$c['id'] === $ttId) {
            $opts = generate_suggestions($pdo, $c);
            if (isset($opts[$optIndex])) {
                try {
                    apply_suggestion($pdo, $c, $opts[$optIndex], (int)$user['id']);
                    flash('Change approved and published. Students and faculty were notified.');
                } catch (Throwable $ex) {
                    flash('Could not approve: ' . $ex->getMessage(), 'error');
                }
            } else {
                flash('Suggestion no longer valid — please retry.', 'error');
            }
            break;
        }
    }
    redirect('conflicts.php');
}

// ---- Reject / cancel a pending change request ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reject') {
    csrf_check();
    $ttId = (int)($_POST['timetable_id'] ?? 0);
    $st = $pdo->prepare('UPDATE lecture_changes SET status = "rejected", decided_by = ?, decided_at = NOW() WHERE timetable_id = ? AND status = "pending"');
    $st->execute([(int)$user['id'], $ttId]);
    flash('Marked as cancelled. The lecture stays as-is.');
    redirect('conflicts.php');
}

$conflicts = detect_conflicts($pdo);
$pending = $pdo->query(
    "SELECT lc.id, lc.timetable_id, lc.reason, lc.status, lc.created_at, s.name AS subject, s.code, b.name AS batch,
            t.day_of_week, t.start_time, t.end_time
     FROM lecture_changes lc
     JOIN timetable t ON t.id = lc.timetable_id
     JOIN subjects s ON s.id = t.subject_id
     JOIN batches b ON b.id = t.batch_id
     WHERE lc.status = 'pending' ORDER BY lc.id DESC"
)->fetchAll();

render_header('Conflicts & Suggestions', $root, 'conflicts.php', $user);
?>
<div class="page-head"><h2>Conflicts &amp; Smart Suggestions</h2></div>

<?php if (!$conflicts): ?>
<div class="card"><div class="empty"><i class="fas fa-circle-check"></i>No exam-duty conflicts detected for the coming week.</div></div>
<?php endif; ?>

<?php $i = 0; foreach ($conflicts as $c): $i++; $opts = generate_suggestions($pdo, $c); ?>
<div class="card" id="c<?= (int)$c['id'] ?>" style="border-left:4px solid var(--danger)">
  <h3><i class="fas fa-triangle-exclamation"></i> Conflict #<?= $i ?> — <?= e($c['subject_code']) ?> <?= e($c['subject_name']) ?>
      <span class="pill cancelled">Needs action</span></h3>
  <div class="grid cols-2" style="margin-bottom:16px">
    <div>
      <p class="muted" style="font-size:13px">AFFECTED LECTURE</p>
      <p><b><?= e($c['batch_name']) ?></b> — <?= day_name((int)$c['day_of_week']) ?> <?= fmt_time($c['start_time']) ?>–<?= fmt_time($c['end_time']) ?><br>
      Faculty: <b><?= e($c['faculty_name']) ?></b> · Room: <b><?= e($c['room_no']) ?></b><?= $c['needs_wifi'] ? ' · lab / Wi-Fi required' : '' ?></p>
    </div>
    <div>
      <p class="muted" style="font-size:13px">WHY IT CLASHES</p>
      <p><?= e($c['faculty_name']) ?> is on examination supervision duty for <b><?= e($c['exam_name']) ?></b> at <?= e($c['venue']) ?>
      on <?= date('l d M Y', strtotime($c['duty_date'])) ?>, <?= fmt_time($c['duty_start']) ?>–<?= fmt_time($c['duty_end']) ?>.</p>
    </div>
  </div>

  <h3 style="margin-top:6px"><i class="fas fa-wand-magic-sparkles"></i> Smart suggestions (ranked)</h3>
  <?php if (!$opts): ?>
    <div class="alert alert-warn">No feasible suggestion found for this lecture. Reschedule manually from the Timetable module.</div>
  <?php endif; ?>
  <?php foreach ($opts as $idx => $opt): ?>
  <form method="post" class="suggestion">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="approve">
    <input type="hidden" name="timetable_id" value="<?= (int)$c['id'] ?>">
    <input type="hidden" name="option" value="<?= $idx ?>">
    <span class="score">Score <?= (int)$opt['score'] ?></span>
    <span class="kind"><?= $opt['type'] === 'faculty' ? 'Substitute faculty · same slot' : 'Alternate time slot · same faculty' ?></span>
    <div class="label"><?= e($opt['label']) ?></div>
    <div class="why"><i class="fas fa-lightbulb"></i> <?= e($opt['reason']) ?></div>
    <div><button class="btn btn-teal btn-sm" type="submit"><i class="fas fa-check"></i> Approve &amp; publish</button></div>
  </form>
  <?php endforeach; ?>
</div>
<?php endforeach; ?>

<div class="card">
  <h3><i class="fas fa-hourglass-half"></i> Pending change requests</h3>
  <?php if (!$pending): ?><div class="empty"><i class="fas fa-inbox"></i>No pending requests.</div><?php endif; ?>
  <?php foreach ($pending as $p): ?>
  <form method="post" style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid #eef2f7">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="reject">
    <input type="hidden" name="timetable_id" value="<?= (int)$p['timetable_id'] ?? 0 ?>">
    <div>
      <b><?= e($p['subject']) ?></b> · <?= e($p['batch']) ?> — <?= e($p['reason']) ?>
      <div class="muted" style="font-size:12.5px">requested <?= date('d M H:i', strtotime($p['created_at'])) ?></div>
    </div>
    <div class="actions-row">
      <span class="pill pending"><?= e($p['status']) ?></span>
      <button class="btn btn-outline btn-sm" type="submit"><i class="fas fa-xmark"></i> Cancel</button>
    </div>
  </form>
  <?php endforeach; ?>
</div>
<?php render_footer($root); ?>
