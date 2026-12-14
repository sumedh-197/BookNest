<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';

/**
 * Start hardened PHP session.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME);

    session_name('BOOKNEST_SESSID');
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    // Enforce idle session timeout
    if (isset($_SESSION['_last_activity']) && (time() - (int) $_SESSION['_last_activity']) > SESSION_LIFETIME) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['_last_activity'] = time();

    // Periodic session ID regeneration to reduce fixation risk
    if (!isset($_SESSION['_created_at'])) {
        $_SESSION['_created_at'] = time();
    } elseif ((time() - (int) $_SESSION['_created_at']) > 1800) {
        session_regenerate_id(true);
        $_SESSION['_created_at'] = time();
    }
}

startSecureSession();
header("Cache-Control: no-store");

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/validator.php';
require_once __DIR__ . '/components.php';
require_once dirname(__DIR__) . '/services/LibraryService.php';

/**
 * Escape string safely for HTML output (XSS protection).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build an application-relative URL cleanly.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    $base = APP_BASE_URL;
    if ($clean === '') {
        return $base !== '' ? $base . '/' : '/';
    }
    return ($base !== '' ? $base : '') . '/' . $clean;
}

/**
 * Safe redirect helper.
 */
function redirect(string $path): never
{
    $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
        ? $path
        : url($path);
    header('Location: ' . $target, true, 302);
    exit;
}

/**
 * Flash message helpers (rendered as toast notifications).
 */
function flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = [
        'type'    => in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info',
        'message' => $message,
    ];
}

function getFlashes(): array
{
    $messages = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return is_array($messages) ? $messages : [];
}

/**
 * Cached settings lookup from MySQL `settings` table.
 */
function getAllSettings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }

    $defaults = [
        'college_name'             => 'College Library',
        'library_name'             => 'BookNest Central Library',
        'library_tagline'          => 'Academic Knowledge Repository & Circulation Portal',
        'contact_email'            => 'library@example.test',
        'contact_phone'            => 'Not configured',
        'library_address'          => 'Set your library address in Admin Settings',
        'opening_hours'            => 'Mon – Fri: 08:30 AM – 07:30 PM | Sat: 09:00 AM – 04:00 PM',
        'currency_symbol'          => '₹',
        'max_books_per_student'    => '3',
        'borrowing_duration_days'  => '14',
        'daily_overdue_fine'       => '2.00',
        'max_renewals'             => '2',
        'renewal_duration_days'    => '7',
        'reservation_expiry_hours' => '48',
    ];

    try {
        $stmt = getDB()->query('SELECT setting_key, setting_value FROM settings');
        $rows = $stmt->fetchAll();
        foreach ($rows as $row) {
            $defaults[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
        error_log('[BookNest Settings Error] ' . $e->getMessage());
    }

    $cache = $defaults;
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $all = getAllSettings();
    return (string) ($all[$key] ?? $default);
}

function formatCurrency(float|int|string $amount): string
{
    return setting('currency_symbol', '₹') . number_format((float) $amount, 2);
}

function formatDate(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : e($date);
}

function formatDateTime(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    $ts = strtotime($dt);
    return $ts ? date('d M Y, h:i A', $ts) : e($dt);
}

function daysUntil(?string $dueDate): int
{
    if (!$dueDate) {
        return 0;
    }
    $today = new DateTimeImmutable('today');
    $due = new DateTimeImmutable($dueDate);
    return (int) $today->diff($due)->format('%r%a');
}

function slugify(string $text): string
{
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $text) ?? '', '-'));
    return $slug !== '' ? $slug : 'category-' . bin2hex(random_bytes(3));
}

function clientIp(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
}

// Keep overdue fines & reservation expirations up to date (throttled per session every 60s)
if (!isset($_SESSION['_last_sync']) || (time() - (int) $_SESSION['_last_sync']) > 60) {
    try {
        LibraryService::syncOverdueAndExpirations(getDB());
        $_SESSION['_last_sync'] = time();
    } catch (Throwable $e) {
        error_log('[BookNest Sync Warning] ' . $e->getMessage());
    }
}
