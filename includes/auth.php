<?php
/**
 * ClassFlow authentication & authorization.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(string $base = '..'): array {
    $u = current_user();
    if (!$u) {
        header('Location: ' . $base . '/index.php');
        exit;
    }
    return $u;
}

function require_role(array $roles, string $base = '..'): array {
    $u = require_login($base);
    if (!in_array($u['role'], $roles, true)) {
        header('Location: ' . $base . '/index.php?err=' . urlencode('Access denied for your role.'));
        exit;
    }
    return $u;
}

function attempt_login(string $email, string $password): array {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'    => (int)$user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];
        return ['ok' => true, 'role' => $user['role']];
    }
    return ['ok' => false];
}

function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
