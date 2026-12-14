<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (isAdmin()) {
    redirect('admin/dashboard.php');
}
if (isStudent()) {
    redirect('student/dashboard.php');
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $identifier = cleanText($_POST['identifier'] ?? '', 150);
    $password   = (string) ($_POST['password'] ?? '');

    $result = attemptLogin($identifier, $password, 'admin');
    if ($result['ok']) {
        flash('success', 'Signed in to BookNest Administration.');
        redirect('admin/dashboard.php');
    }
    $error = $result['message'];
}

$pageTitle = 'Administrator Sign In';
$activeNav = '';
require __DIR__ . '/layouts/public_header.php';
?>

<div class="auth-shell">
  <div class="auth-card">
    <h1>Administrator Sign In</h1>
    <p class="auth-subtitle">Librarian &amp; administrative console access for <?= e(setting('library_name')) ?>.</p>

    <?php if ($error !== ''): ?>
      <div class="alert-box alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="on">
      <?= csrfField() ?>
      <div class="form-group">
        <label for="adm-id">Admin Email or Username</label>
        <input id="adm-id" type="text" name="identifier" class="form-control" required autofocus value="<?= e($identifier) ?>" placeholder="admin@booknest.edu">
      </div>
      <div class="form-group">
        <label for="adm-pass">Password</label>
        <input id="adm-pass" type="password" name="password" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-navy" style="width:100%;margin-top:8px;">Sign In to Admin Panel</button>
    </form>

    <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border-color);font-size:0.85rem;text-align:center;">
      Looking for student access? <a href="<?= e(url('login.php')) ?>" style="font-weight:600;">Student Sign In</a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/layouts/public_footer.php'; ?>
