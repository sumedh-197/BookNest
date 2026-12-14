<?php
declare(strict_types=1);

/**
 * BookNest PDO MySQL Connection Singleton
 * Reads credentials strictly from `.env` or git-ignored `config/database.local.php`.
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $localConfigFile = __DIR__ . DIRECTORY_SEPARATOR . 'database.local.php';
    $cfg = is_file($localConfigFile) ? (require $localConfigFile) : [];

    $host    = (string) ($cfg['host'] ?? envValue('DB_HOST', '127.0.0.1'));
    $port    = (string) ($cfg['port'] ?? envValue('DB_PORT', '3306'));
    $dbname  = (string) ($cfg['dbname'] ?? envValue('DB_NAME', 'booknest_db'));
    $user    = (string) ($cfg['user'] ?? envValue('DB_USER', ''));
    $pass    = (string) ($cfg['pass'] ?? envValue('DB_PASS', ''));
    $charset = (string) ($cfg['charset'] ?? 'utf8mb4');

    // Allow XAMPP default root user only in explicit local development when .env has DB_USER=root
    if ($user === '' && APP_ENV === 'development') {
        $user = 'root';
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $dbname, $charset);

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ]);
        // Each circulation operation locks its relevant book/member rows. Read
        // committed prevents stale reservation counts after waiting for a lock.
        $pdo->exec("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED");
        $pdo->exec("SET time_zone = '+05:30'");
        return $pdo;
    } catch (PDOException $e) {
        error_log('[BookNest DB Connection Error] ' . $e->getMessage());
        http_response_code(503);
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>BookNest — Database Setup Required</title>'
            . '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#f8fafc;color:#0f172a;display:grid;place-items:center;min-height:100vh;margin:0;padding:24px}'
            . '.box{max-width:560px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:32px}'
            . 'h1{margin:0 0 12px;font-size:20px;color:#0f172a}p,li{color:#475569;line-height:1.6;font-size:14px}code{background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:13px}</style></head>'
            . '<body><div class="box"><h1>Database Connection Unavailable</h1>'
            . '<p>BookNest could not connect to MySQL. Please complete local XAMPP configuration:</p>'
            . '<ol><li>Start <strong>Apache</strong> and <strong>MySQL</strong> in the XAMPP Control Panel.</li>'
            . '<li>Copy <code>.env.example</code> to <code>.env</code> and verify <code>DB_NAME=booknest_db</code>.</li>'
            . '<li>Import <code>database/database.sql</code> and <code>database/sample_data.sql</code> in phpMyAdmin.</li></ol>'
            . '</div></body></html>';
        exit;
    }
}
