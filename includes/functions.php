<?php
/**
 * ClassFlow shared helpers.
 */
require_once __DIR__ . '/../config/db.php';

function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function days(): array {
    return [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday'];
}

function day_name(int $d): string {
    return days()[$d] ?? 'Unknown';
}

function fmt_time(string $t): string {
    return date('H:i', strtotime($t));
}

/** Canonical lecture slots used by the scheduler. */
function slots(): array {
    return [
        ['09:00', '10:00'],
        ['10:00', '11:00'],
        ['11:15', '12:15'],
        ['12:15', '13:15'],
        ['14:00', '15:00'],
        ['15:00', '16:00'],
    ];
}

function overlaps(string $aStart, string $aEnd, string $bStart, string $bEnd): bool {
    return $aStart < $bEnd && $bStart < $aEnd;
}

function flash(string $msg, string $type = 'success'): void {
    $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type];
}

function flashes(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function post_val(string $key, string $default = ''): string {
    return trim((string)($_POST[$key] ?? $default));
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void {
    if (($_POST['_csrf'] ?? '') !== ($_SESSION['csrf'] ?? null)) {
        http_response_code(400);
        die('Invalid CSRF token.');
    }
}

/** Notifications for the signed-in user. */
function my_notifications(array $user, int $limit = 15): array {
    $pdo = db();
    if ($user['role'] === 'student') {
        $batchId = $pdo->prepare('SELECT batch_id FROM users WHERE id = ?');
        $batchId->execute([$user['id']]);
        $bid = (int)$batchId->fetchColumn();
        $st = $pdo->prepare("SELECT * FROM notifications WHERE audience='all' OR (audience='batch' AND ref_id = ?)
                             OR (audience='student' AND ref_id = ?) ORDER BY id DESC LIMIT " . (int)$limit);
        $st->execute([$bid, $user['id']]);
        return $st->fetchAll();
    }
    if ($user['role'] === 'faculty') {
        $st = $pdo->prepare("SELECT * FROM notifications WHERE audience='all'
                             OR (audience='faculty' AND ref_id = ?) ORDER BY id DESC LIMIT " . (int)$limit);
        $st->execute([$user['id']]);
        return $st->fetchAll();
    }
    $st = $pdo->query('SELECT * FROM notifications ORDER BY id DESC LIMIT ' . (int)$limit);
    return $st->fetchAll();
}

function notify(string $audience, ?int $refId, string $title, string $message, ?string $link = null): void {
    $st = db()->prepare('INSERT INTO notifications (audience, ref_id, title, message, link) VALUES (?,?,?,?,?)');
    $st->execute([$audience, $refId, $title, $message, $link]);
}
