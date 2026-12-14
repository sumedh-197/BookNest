<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$admin = requireAdmin();
$pdo   = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_settings') {
        $pairs = [
            'college_name'             => cleanText($_POST['college_name'] ?? '', 180),
            'library_name'             => cleanText($_POST['library_name'] ?? '', 160),
            'library_tagline'          => cleanText($_POST['library_tagline'] ?? '', 200),
            'contact_email'            => cleanText($_POST['contact_email'] ?? '', 150),
            'contact_phone'            => cleanText($_POST['contact_phone'] ?? '', 50),
            'library_address'          => cleanText($_POST['library_address'] ?? '', 255),
            'opening_hours'            => cleanText($_POST['opening_hours'] ?? '', 200),
            'max_books_per_student'    => (string) max(1, min(20, (int) ($_POST['max_books_per_student'] ?? 3))),
            'borrowing_duration_days'  => (string) max(1, min(90, (int) ($_POST['borrowing_duration_days'] ?? 14))),
            'daily_overdue_fine'       => number_format(max(0.0, min(500.0, (float) ($_POST['daily_overdue_fine'] ?? 2.0))), 2, '.', ''),
            'max_renewals'             => (string) max(0, min(10, (int) ($_POST['max_renewals'] ?? 2))),
            'renewal_duration_days'    => (string) max(1, min(60, (int) ($_POST['renewal_duration_days'] ?? 7))),
            'reservation_expiry_hours' => (string) max(1, min(336, (int) ($_POST['reservation_expiry_hours'] ?? 48))),
        ];

        $stmt = $pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        try {
            $pdo->beginTransaction();
            foreach ($pairs as $k => $v) {
                if ($v !== '') $stmt->execute([$k, $v]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if($pdo->inTransaction()) $pdo->rollBack();
            flash('error','Unable to save settings.');
            redirect('admin/settings.php');
        }
        getAllSettings(true);
        logActivity((int) $admin['id'], 'update_settings', 'settings', null, 'Updated library branding and circulation rules');
        flash('success', 'Library configuration and borrowing rules saved.');
        redirect('admin/settings.php');
    }

    if ($action === 'update_profile') {
        $fullName = cleanText($_POST['full_name'] ?? '', 120);
        $email    = cleanText($_POST['email'] ?? '', 150);
        $phone    = cleanText($_POST['phone'] ?? '', 25);

        if ($fullName === '' || !isValidEmail($email)) {
            flash('error', 'Please enter a valid name and email address.');
            redirect('admin/settings.php');
        }
        try {
            $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?')
                ->execute([$fullName, $email, $phone, (int) $admin['id']]);
            flash('success', 'Administrator profile updated.');
        } catch (PDOException $e) {
            flash('error', 'That email address is already in use.');
        }
        redirect('admin/settings.php');
    }

    if ($action === 'change_password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $admin['id']]);
        $hash = (string) $stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            flash('error', 'Current password is incorrect.');
        } elseif ($err = validatePasswordStrength($newPass)) {
            flash('error', $err);
        } elseif ($newPass !== $confirm) {
            flash('error', 'New password confirmation does not match.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), (int) $admin['id']]);
            logActivity((int) $admin['id'], 'change_password', 'user', (int) $admin['id'], 'Administrator changed account password');
            flash('success', 'Password changed successfully.');
        }
        redirect('admin/settings.php');
    }
}

$cfg = getAllSettings(true);

$pageTitle  = 'Library Settings';
$activeMenu = 'settings';
require dirname(__DIR__) . '/layouts/admin_layout_top.php';
?>

<div class="page-header">
  <div>
    <h1>Library Settings &amp; Rules</h1>
    <p class="page-subtitle">Configure college branding, borrowing limits, overdue fine rates, and administrator credentials</p>
  </div>
</div>

<form method="post" class="panel">
  <?= csrfField() ?>
  <input type="hidden" name="action" value="save_settings">

  <div class="panel-header">
    <h2>Library Branding &amp; Contact Information</h2>
  </div>
  <div class="form-grid">
    <div class="form-group">
      <label for="st-college">College / Institution Name</label>
      <input id="st-college" type="text" name="college_name" class="form-control" required value="<?= e($cfg['college_name']) ?>">
    </div>
    <div class="form-group">
      <label for="st-lib">Library Name</label>
      <input id="st-lib" type="text" name="library_name" class="form-control" required value="<?= e($cfg['library_name']) ?>">
    </div>
    <div class="form-group form-span-2">
      <label for="st-tag">Tagline</label>
      <input id="st-tag" type="text" name="library_tagline" class="form-control" value="<?= e($cfg['library_tagline']) ?>">
    </div>
    <div class="form-group">
      <label for="st-email">Contact Email</label>
      <input id="st-email" type="email" name="contact_email" class="form-control" required value="<?= e($cfg['contact_email']) ?>">
    </div>
    <div class="form-group">
      <label for="st-phone">Contact Phone</label>
      <input id="st-phone" type="text" name="contact_phone" class="form-control" value="<?= e($cfg['contact_phone']) ?>">
    </div>
    <div class="form-group">
      <label for="st-addr">Library Address</label>
      <input id="st-addr" type="text" name="library_address" class="form-control" value="<?= e($cfg['library_address']) ?>">
    </div>
    <div class="form-group">
      <label for="st-hours">Opening Hours</label>
      <input id="st-hours" type="text" name="opening_hours" class="form-control" value="<?= e($cfg['opening_hours']) ?>">
    </div>
  </div>

  <div class="panel-header" style="margin-top:26px;">
    <h2>Circulation &amp; Fine Rules</h2>
  </div>
  <div class="form-grid-3">
    <div class="form-group">
      <label for="st-maxb">Max Issued Books / Student</label>
      <input id="st-maxb" type="number" name="max_books_per_student" class="form-control" min="1" max="20" required value="<?= e($cfg['max_books_per_student']) ?>">
    </div>
    <div class="form-group">
      <label for="st-days">Borrowing Duration (Days)</label>
      <input id="st-days" type="number" name="borrowing_duration_days" class="form-control" min="1" max="90" required value="<?= e($cfg['borrowing_duration_days']) ?>">
    </div>
    <div class="form-group">
      <label for="st-fine">Daily Overdue Fine (<?= e($cfg['currency_symbol']) ?>)</label>
      <input id="st-fine" type="number" step="0.50" min="0" name="daily_overdue_fine" class="form-control" required value="<?= e($cfg['daily_overdue_fine']) ?>">
    </div>
    <div class="form-group">
      <label for="st-maxr">Maximum Renewals</label>
      <input id="st-maxr" type="number" name="max_renewals" class="form-control" min="0" max="10" required value="<?= e($cfg['max_renewals']) ?>">
    </div>
    <div class="form-group">
      <label for="st-rdays">Renewal Extension (Days)</label>
      <input id="st-rdays" type="number" name="renewal_duration_days" class="form-control" min="1" max="60" required value="<?= e($cfg['renewal_duration_days']) ?>">
    </div>
    <div class="form-group">
      <label for="st-hold">Reservation Hold Window (Hours)</label>
      <input id="st-hold" type="number" name="reservation_expiry_hours" class="form-control" min="1" max="336" required value="<?= e($cfg['reservation_expiry_hours']) ?>">
    </div>
  </div>

  <div style="margin-top:20px;display:flex;justify-content:flex-end;">
    <button type="submit" class="btn btn-primary">Save Library Settings</button>
  </div>
</form>

<div class="grid-2">
  <form method="post" class="panel">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="update_profile">
    <div class="panel-header"><h2>Admin Profile</h2></div>
    <div class="form-group">
      <label for="ap-name">Full Name</label>
      <input id="ap-name" type="text" name="full_name" class="form-control" required value="<?= e($admin['full_name']) ?>">
    </div>
    <div class="form-group">
      <label for="ap-email">Email</label>
      <input id="ap-email" type="email" name="email" class="form-control" required value="<?= e($admin['email']) ?>">
    </div>
    <div class="form-group">
      <label for="ap-phone">Phone</label>
      <input id="ap-phone" type="tel" name="phone" class="form-control" value="<?= e($admin['phone'] ?? '') ?>">
    </div>
    <button type="submit" class="btn btn-secondary">Update Profile</button>
  </form>

  <form method="post" class="panel">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="change_password">
    <div class="panel-header"><h2>Change Admin Password</h2></div>
    <div class="form-group">
      <label for="ap-cur">Current Password</label>
      <input id="ap-cur" type="password" name="current_password" class="form-control" required>
    </div>
    <div class="form-group">
      <label for="ap-new">New Password</label>
      <input id="ap-new" type="password" name="new_password" class="form-control" required minlength="8">
    </div>
    <div class="form-group">
      <label for="ap-cnf">Confirm New Password</label>
      <input id="ap-cnf" type="password" name="confirm_password" class="form-control" required minlength="8">
    </div>
    <button type="submit" class="btn btn-navy">Change Password</button>
  </form>
</div>

<?php require dirname(__DIR__) . '/layouts/admin_layout_bottom.php'; ?>
