<?php
declare(strict_types=1);

/**
 * Server-Side Input Validation & Secure Image Upload Helpers
 */

function cleanText(mixed $value, int $maxLength = 255): string
{
    $str = trim((string) ($value ?? ''));
    $str = preg_replace('/\s+/u', ' ', $str) ?? $str;
    return mb_substr($str, 0, $maxLength);
}

function cleanMultiline(mixed $value, int $maxLength = 3000): string
{
    $str = trim((string) ($value ?? ''));
    return mb_substr($str, 0, $maxLength);
}

function isValidEmail(string $email): bool
{
    return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePasswordStrength(string $password): ?string
{
    if (strlen($password) > 72) {
        return 'Password must not exceed 72 bytes.';
    }
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Password must include both letters and numbers.';
    }
    return null;
}

/**
 * Securely validate and move an uploaded image (book cover or profile photo).
 * Enforces real MIME check via finfo, strict extension allowlist, max 2 MB, and directory confinement.
 */
function handleImageUpload(array $file, string $subDir = 'covers', int $maxBytes = 2097152): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed. Please try again.'];
    }

    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'Image size must be under 2 MB.'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'Invalid file upload request.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($tmpName);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, and WebP images are permitted.'];
    }

    // Verify image header dimensions
    $imgInfo = @getimagesize($tmpName);
    if ($imgInfo === false || $imgInfo[0] > 5000 || $imgInfo[1] > 5000) {
        return ['ok' => false, 'error' => 'Uploaded file is not a valid image.'];
    }

    $safeSubDir = in_array($subDir, ['covers', 'avatars'], true) ? $subDir : 'covers';
    $baseDir = BOOKNEST_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $safeSubDir;
    if (!is_dir($baseDir)) {
        mkdir($baseDir, 0755, true);
    }

    $realBase = realpath($baseDir);
    if ($realBase === false) {
        return ['ok' => false, 'error' => 'Upload storage directory is not accessible.'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $destPath = $realBase . DIRECTORY_SEPARATOR . $filename;

    if (!str_starts_with($destPath, $realBase . DIRECTORY_SEPARATOR)) {
        return ['ok' => false, 'error' => 'Invalid upload destination path.'];
    }

    if (!move_uploaded_file($tmpName, $destPath)) {
        return ['ok' => false, 'error' => 'Unable to store uploaded image on server.'];
    }

    return ['ok' => true, 'path' => 'uploads/' . $safeSubDir . '/' . $filename];
}
