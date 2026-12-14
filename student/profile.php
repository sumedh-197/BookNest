<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$ctx    = requireStudent();
$user   = $ctx['user'];
$member = $ctx['member'];
$pdo    = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $phone   = cleanText($_POST['phone'] ?? '', 25);
        $address = cleanMultiline($_POST['address'] ?? '', 400);

        $photoPath = null;
        if (isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = handleImageUpload($_FILES['photo'], 'avatars');
            if (!$upload['ok']) {
                flash('error', $upload['error']);
                redirect('student/profile.php');
            }
            $photoPath = $upload['path'];
        }

        try {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute([$phone, (int) $user['id']]);
        if ($photoPath !== null) {
            $pdo->prepare('UPDATE members SET phone = ?, address = ?, photo_path = ? WHERE id = ?')
                ->execute([$phone, $address, $photoPath, (int) $member['id']]);
        } else {
            $pdo->prepare('UPDATE members SET phone = ?, address = ? WHERE id = ?')
                ->execute([$phone, $address, (int) $member['id']]);
        }

        $pdo->commit();
        } catch(Throwable $e) {
            if($pdo->inTransaction()) $pdo->rollBack();
            if($photoPath!==null) @unlink(BOOKNEST_ROOT.'/'.$photoPath);
            flash('error','Unable to update profile.');
            redirect('student/profile.php');
        }
        flash('success', 'Your profile details have been updated.');
        redirect('student/profile.php');
    }

    if ($action === 'change_password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $user['id']]);
        $hash = (string) $stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            flash('error', 'Current password is incorrect.');
        } elseif ($err = validatePasswordStrength($newPass)) {
            flash('error', $err);
        } elseif ($newPass !== $confirm) {
            flash('error', 'New password confirmation does not match.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), (int) $user['id']]);
            logActivity((int) $user['id'], 'change_password', 'user', (int) $user['id'], 'Student updated account password');
            flash('success', 'Your password has been updated.');
        }
        redirect('student/profile.php');
    }
}

$pageTitle  = 'Profile & Security';
$activeMenu = 'profile';
require dirname(__DIR__) . '/layouts/student_layout_top.php';
?>

<div class="page-header">
  <div>
    <h1>Profile &amp; Account Security</h1>
    <p class="page-subtitle">Update your contact information, library card photo, or account password</p>
  </div>
</div>

<div class="grid-2">
  <form method="post" enctype="multipart/form-data" class="panel">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="update_profile">
    <div class="panel-header"><h2>Personal &amp; Academic Details</h2></div>

    <div class="form-grid">
      <div class="form-group">
        <label>Full Name</label>
        <input type="text" class="form-control" value="<?= e($member['full_name']) ?>" disabled>
      </div>
      <div class="form-group">
        <label>Membership No</label>
        <input type="text" class="form-control mono" value="<?= e($member['membership_no']) ?>" disabled>
      </div>
      <div class="form-group">
        <label>Enrollment No</label>
        <input type="text" class="form-control mono" value="<?= e($member['enrollment_no']) ?>" disabled>
      </div>
      <div class="form-group">
        <label>Department &amp; Class</label>
        <input type="text" class="form-control" value="<?= e($member['department'] . ' · ' . $member['class_year']) ?>" disabled>
      </div>
      <div class="form-group form-span-2">
        <label for="sp-phone">Phone Number</label>
        <input id="sp-phone" type="tel" name="phone" class="form-control" value="<?= e($member['phone'] ?? '') ?>">
      </div>
      <div class="form-group form-span-2">
        <label for="sp-addr">Residential Address</label>
        <textarea id="sp-addr" name="address" class="form-control" rows="3"><?= e($member['address'] ?? '') ?></textarea>
      </div>
      <div class="form-group form-span-2">
        <label for="sp-photo">Profile Photo for Library Card (JPG/PNG/WebP, max 2 MB)</label>
        <input id="sp-photo" type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
      </div>
    </div>
    <p class="form-hint" style="margin-top:10px;">To update your name, enrollment number, or department, please contact the library desk.</p>
    <div style="margin-top:16px;">
      <button type="submit" class="btn btn-primary">Save Profile</button>
    </div>
  </form>

  <form method="post" class="panel">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="change_password">
    <div class="panel-header"><h2>Change Password</h2></div>
    <div class="form-group">
      <label for="sp-cur">Current Password</label>
      <input id="sp-cur" type="password" name="current_password" class="form-control" required>
    </div>
    <div class="form-group">
      <label for="sp-new">New Password</label>
      <input id="sp-new" type="password" name="new_password" class="form-control" required minlength="8" placeholder="Min 8 characters, letters & numbers">
    </div>
    <div class="form-group">
      <label for="sp-cnf">Confirm New Password</label>
      <input id="sp-cnf" type="password" name="confirm_password" class="form-control" required minlength="8">
    </div>
    <button type="submit" class="btn btn-navy">Update Password</button>
  </form>
</div>

<?php require dirname(__DIR__) . '/layouts/student_layout_bottom.php'; ?>
