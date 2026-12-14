<?php
declare(strict_types=1);

/**
 * BookNest Application Configuration Loader
 * Reads key=value pairs from project `.env` (never hardcodes production secrets).
 */

define('BOOKNEST_ROOT', dirname(__DIR__));

function loadEnvFile(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        if (strlen($val) >= 2 && (
            ($val[0] === '"' && $val[strlen($val) - 1] === '"') ||
            ($val[0] === "'" && $val[strlen($val) - 1] === "'")
        )) {
            $val = substr($val, 1, -1);
        }
        if ($key !== '' && !array_key_exists($key, $_ENV) && getenv($key) === false) {
            $_ENV[$key] = $val;
            putenv($key . '=' . $val);
        }
    }
}

loadEnvFile(BOOKNEST_ROOT . DIRECTORY_SEPARATOR . '.env');

function envValue(string $key, string $default = ''): string
{
    $val = $_ENV[$key] ?? getenv($key);
    if ($val === false || $val === null) {
        return $default;
    }
    return (string) $val;
}

define('APP_ENV', envValue('APP_ENV', 'development'));
$base=rtrim(envValue('APP_BASE_URL','/booknest'),'/');
if($base!=='' && !preg_match('~^/[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*$~D',$base)) {
    http_response_code(500); exit('APP_BASE_URL must be a local path such as /booknest or empty.');
}
define('APP_BASE_URL',$base);
define('APP_TIMEZONE', envValue('APP_TIMEZONE', 'Asia/Kolkata'));
define('SESSION_LIFETIME', max(900, (int) envValue('SESSION_LIFETIME', '7200')));

date_default_timezone_set(APP_TIMEZONE);

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
}
