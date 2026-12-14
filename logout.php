<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

requireCsrf();
$user = currentUser();
if ($user) {
    logActivity((int) $user['id'], 'logout', 'user', (int) $user['id'], $user['full_name'] . ' signed out');
}
logoutUser();
startSecureSession();
flash('info', 'You have been signed out securely.');
redirect('index.php');
