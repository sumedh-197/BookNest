<?php
declare(strict_types=1);

/**
 * CSRF Token Generation & Constant-Time Verification
 */
function csrfToken(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(?string $token = null): bool
{
    $submitted = $token ?? (string) ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected  = (string) ($_SESSION['_csrf_token'] ?? '');
    if ($submitted === '' || $expected === '') {
        return false;
    }
    return hash_equals($expected, $submitted);
}

function requireCsrf(): void
{
    if (!verifyCsrf()) {
        flash('error', 'Your session security token expired. Please try submitting the form again.');
        // Never trust a browser-supplied Referer as a redirect target.
        $path = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        $app = APP_BASE_URL . '/';
        if (str_starts_with($path, $app) && preg_match('~^[A-Za-z0-9/_-]+\.php$~D', $path)) {
            header('Location: ' . $path, true, 303);
        } else {
            header('Location: ' . url(), true, 303);
        }
        exit;
    }
}
