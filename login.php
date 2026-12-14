<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (isStudent()) {
    redirect('student/dashboard.php');
}
if (isAdmin()) {
    redirect('admin/dashboard.php');
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $identifier = cleanText($_POST['identifier'] ?? '', 150);
    $password   = (string) ($_POST['password'] ?? '');

    $result = attemptLogin($identifier, $password, 'student');
    if ($result['ok']) {
        flash('success', 'Welcome back, ' . $result['user']['full_name'] . '.');
        redirect('student/dashboard.php');
    }
    $error = $result['message'];
}

$pageTitle = 'Student Sign In';
$activeNav = '';
require __DIR__ . '/layouts/public_header.php';
?>

<div class="auth-shell">
  <div class="auth-card">
    <h1>Student Sign In</h1>
    <p class="auth-subtitle">Access your borrowed books, reservations, fines, and digital library card.</p>

    <?php if ($error !== ''): ?>
      <div class="alert-box alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="on">
      <?= csrfField() ?>
      <div class="form-group">
        <label for="stu-id">Email or Username</label>
        <input id="stu-id" type="text" name="identifier" class="form-control" required autofocus value="<?= e($identifier) ?>" placeholder="student@college.edu">
      </div>
      <div class="form-group">
        <label for="stu-pass">Password</label>
        <input id="stu-pass" type="password" name="password" class="form-control" required placeholder="Enter your password">
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;margin-top:8px;">Sign In to Student Portal</button>
    </form>

    <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border-color);font-size:0.85rem;display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;">
      <span>New student? <a href="<?= e(url('register.php')) ?>" style="font-weight:600;">Register here</a></span>
      <a href="<?= e(url('admin-login.php')) ?>" class="text-muted">Admin Login &rarr;</a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/layouts/public_footer.php'; ?>
