<?php
/**
 * ClassFlow database connection (PDO singleton).
 */
define('DB_HOST', 'sql209.infinityfree.com');
define('DB_NAME', 'if0_43642726_ifo_43642726_classflow');
define('DB_USER', 'if0_43642726');
define('DB_PASS', 'Kamaksha30308');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:40px;color:#b91c1c">'
                . '<h1>Database connection failed</h1>'
                . '<p>' . htmlspecialchars($e->getMessage()) . '</p></div>');
        }
    }
    return $pdo;
}
