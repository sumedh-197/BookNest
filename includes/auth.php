<?php
declare(strict_types=1);

/**
 * Authentication, Rate Limiting, RBAC & Audit Logging
 */

function currentUser(): ?array
{
    static $cachedUser = false;
    if ($cachedUser !== false) {
        return $cachedUser;
    }

    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        $cachedUser = null;
        return null;
    }

    $stmt = getDB()->prepare(
        'SELECT id, username, email, role, full_name, phone, avatar_path, status, last_login_at, created_at
         FROM users WHERE id = ? LIMIT 1'
    );
    $stmt->execute([(int) $userId]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['user_id'], $_SESSION['user_role']);
        $cachedUser = null;
        return null;
    }

    $cachedUser = $user;
    return $cachedUser;
}

function currentMember(): ?array
{
    static $cachedMember = false;
    if ($cachedMember !== false) {
        return $cachedMember;
    }

    $user = currentUser();
    if (!$user || $user['role'] !== 'student') {
        $cachedMember = null;
        return null;
    }

    $stmt = getDB()->prepare('SELECT * FROM members WHERE user_id = ? LIMIT 1');
    $stmt->execute([(int) $user['id']]);
    $member = $stmt->fetch();
    $cachedMember = $member ?: null;
    return $cachedMember;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function isAdmin(): bool
{
    $user = currentUser();
    return $user !== null && $user['role'] === 'admin';
}

function isStudent(): bool
{
    $user = currentUser();
    return $user !== null && $user['role'] === 'student';
}

function requireAdmin(): array
{
    $user = currentUser();
    if (!$user) {
        flash('warning', 'Please sign in with an administrator account.');
        redirect('admin-login.php');
    }
    if ($user['role'] !== 'admin') {
        flash('error', 'Access denied. Administrator privileges are required.');
        redirect('student/dashboard.php');
    }
    return $user;
}

function requireStudent(): array
{
    $user = currentUser();
    if (!$user) {
        flash('warning', 'Please sign in to access your student library account.');
        redirect('login.php');
    }
    if ($user['role'] !== 'student') {
        redirect('admin/dashboard.php');
    }
    $member = currentMember();
    if (!$member || $member['membership_status'] !== 'active' || (!empty($member['expiry_date']) && $member['expiry_date'] < date('Y-m-d'))) {
        logoutUser();
        startSecureSession();
        flash('error', 'Your student membership is not currently active. Please contact the library desk.');
        redirect('login.php');
    }
    return ['user' => $user, 'member' => $member];
}

/**
 * Login rate limiting: max 5 failed attempts per 15 minutes per identifier or IP.
 */
function isLoginRateLimited(string $identifier): bool
{
    $pdo = getDB();
    $ip = clientIp();
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE is_success = 0
           AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
           AND (identifier = ? OR ip_address = ?)'
    );
    $stmt->execute([strtolower(trim($identifier)), $ip]);
    return ((int) $stmt->fetchColumn()) >= 5;
}

function recordLoginAttempt(string $identifier, bool $success): void
{
    try {
        $stmt = getDB()->prepare(
            'INSERT INTO login_attempts (identifier, ip_address, is_success) VALUES (?, ?, ?)'
        );
        $stmt->execute([strtolower(trim($identifier)), clientIp(), $success ? 1 : 0]);
    } catch (Throwable $e) {
        error_log('[BookNest Login Attempt Log] ' . $e->getMessage());
    }
}

function clearLoginAttempts(string $identifier): void
{
    try {
        $stmt = getDB()->prepare(
            'DELETE FROM login_attempts WHERE identifier = ? AND is_success = 0'
        );
        $stmt->execute([strtolower(trim($identifier))]);
    } catch (Throwable $e) {
        error_log('[BookNest Clear Login Attempts] ' . $e->getMessage());
    }
}

/**
 * Authenticate a user strictly for the expected role ('admin' or 'student').
 */
function attemptLogin(string $identifier, string $password, string $expectedRole): array
{
    $identifier = trim($identifier);
    if ($identifier === '' || strlen($identifier) > 150 || $password === '' || strlen($password) > 72) {
        return ['ok' => false, 'message' => 'Please enter both your email/username and password.'];
    }

    if (isLoginRateLimited($identifier)) {
        return ['ok' => false, 'message' => 'Too many failed login attempts. Please wait 15 minutes before trying again.'];
    }

    $pdo = getDB();
    $stmt = $pdo->prepare(
        'SELECT * FROM users WHERE (email = ? OR username = ?) AND role = ? LIMIT 1'
    );
    $stmt->execute([$identifier, $identifier, $expectedRole]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        recordLoginAttempt($identifier, false);
        return ['ok' => false, 'message' => 'Invalid credentials. Please verify your email/username and password.'];
    }

    if ($user['status'] === 'pending') {
        return ['ok' => false, 'message' => 'Your registration is pending administrator approval. You will be able to sign in once approved.'];
    }
    if ($user['status'] === 'rejected') {
        return ['ok' => false, 'message' => 'Your library registration was not approved. Please contact the library desk.'];
    }
    if ($user['status'] === 'suspended') {
        return ['ok' => false, 'message' => 'Your account has been suspended. Please resolve any pending issues with the librarian.'];
    }
    if ($user['status'] !== 'active') {
        return ['ok' => false, 'message' => 'Your account is currently inactive. Please contact the library administrator.'];
    }

    if ($expectedRole==='student') {
        $s=$pdo->prepare("SELECT 1 FROM members WHERE user_id=? AND membership_status='active' AND (expiry_date IS NULL OR expiry_date>=CURDATE())");
        $s->execute([$user['id']]);
        if(!$s->fetchColumn()) return ['ok'=>false,'message'=>'Your library membership is not currently active.'];
    }

    // Rehash password automatically if PHP default algorithm cost increases
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$newHash, $user['id']]);
    }

    if (APP_ENV === 'production' && $password === 'password') {
        return ['ok' => false, 'message' => 'Development demo credentials are disabled in production. Contact your administrator.'];
    }
    session_regenerate_id(true);
    unset($_SESSION['_csrf_token']);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['_created_at'] = time();

    $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
    clearLoginAttempts($identifier);
    recordLoginAttempt($identifier, true);
    logActivity((int) $user['id'], 'login', 'user', (int) $user['id'], $user['full_name'] . ' signed in (' . $user['role'] . ')');

    return ['ok' => true, 'user' => $user];
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    session_destroy();
}

function logActivity(?int $userId, string $action, ?string $entityType, ?int $entityId, string $description): void
{
    try {
        $stmt = getDB()->prepare(
            'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $action, $entityType, $entityId, mb_substr($description, 0, 255), clientIp()]);
    } catch (Throwable $e) {
        error_log('[BookNest Activity Log] ' . $e->getMessage());
    }
}
