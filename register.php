<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (isStudent()) {
    redirect('student/dashboard.php');
}
if (isAdmin()) {
    redirect('admin/students.php');
}

$errors = [];
$form = [
    'full_name'     => '',
    'enrollment_no' => '',
    'username'      => '',
    'email'         => '',
    'phone'         => '',
    'department'    => '',
    'course'        => '',
    'class_year'    => '',
    'gender'        => '',
    'address'       => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $limits = ['full_name'=>120,'enrollment_no'=>50,'username'=>60,'email'=>150,'phone'=>25,'department'=>100,'course'=>100,'class_year'=>40,'gender'=>30];
    foreach (array_keys($form) as $field) {
        $form[$field] = $field === 'address'
            ? cleanMultiline($_POST[$field] ?? '', 400)
            : cleanText($_POST[$field] ?? '', $limits[$field] ?? 150);
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');

    if ($form['full_name'] === '') $errors[] = 'Full name is required.';
    if ($form['enrollment_no'] === '') $errors[] = 'College enrollment number is required.';
    if ($form['username'] === '' || !preg_match('/^[A-Za-z0-9._-]{3,40}$/', $form['username'])) {
        $errors[] = 'Username must be 3–40 characters (letters, numbers, dots, underscores, hyphens).';
    }
    if (!isValidEmail($form['email'])) $errors[] = 'A valid email address is required.';
    if ($form['department'] === '' || $form['course'] === '' || $form['class_year'] === '') {
        $errors[] = 'Department, course, and class/year are required.';
    }
    if ($pwErr = validatePasswordStrength($password)) {
        $errors[] = $pwErr;
    }
    if ($password !== $confirm) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (empty($errors)) {
        $pdo = getDB();
        // Check uniqueness
        $chkUser = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
        $chkUser->execute([$form['email'], $form['username']]);
        if ($chkUser->fetchColumn()) {
            $errors[] = 'An account with this email or username already exists.';
        }

        $chkEnr = $pdo->prepare('SELECT id FROM members WHERE enrollment_no = ? LIMIT 1');
        $chkEnr->execute([$form['enrollment_no']]);
        if ($chkEnr->fetchColumn()) {
            $errors[] = 'This college enrollment number is already registered.';
        }
    }

    if (empty($errors)) {
        $pdo = getDB();
        try {
            $pdo->beginTransaction();

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insUser = $pdo->prepare(
                "INSERT INTO users (username, email, password_hash, role, full_name, phone, status)
                 VALUES (?, ?, ?, 'student', ?, ?, 'pending')"
            );
            $insUser->execute([$form['username'], $form['email'], $hash, $form['full_name'], $form['phone']]);
            $userId = (int) $pdo->lastInsertId();

            $membershipNo = LibraryService::generateCode($pdo, 'members', 'membership_no', 'BN-MEM');
            $gender = in_array($form['gender'], ['Male', 'Female', 'Other', 'Prefer not to say'], true) ? $form['gender'] : null;

            $insMem = $pdo->prepare(
                "INSERT INTO members
                    (user_id, membership_no, enrollment_no, full_name, email, phone, department, course, class_year, address, gender, membership_status, joined_date, expiry_date)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 YEAR))"
            );
            $insMem->execute([
                $userId,
                $membershipNo,
                $form['enrollment_no'],
                $form['full_name'],
                $form['email'],
                $form['phone'],
                $form['department'],
                $form['course'],
                $form['class_year'],
                $form['address'],
                $gender,
            ]);
            $memberId = (int) $pdo->lastInsertId();

            $pdo->commit();
            logActivity($userId, 'student_register', 'member', $memberId, 'New student registration submitted by ' . $form['full_name'] . ' (' . $form['enrollment_no'] . ')');

            flash('success', 'Registration submitted! Your membership ID is ' . $membershipNo . '. An administrator will review and activate your account shortly.');
            redirect('login.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[BookNest Registration Error] ' . $e->getMessage());
            $errors[] = 'Could not complete registration right now. Please try again.';
        }
    }
}

$pageTitle = 'Student Registration';
$activeNav = '';
require __DIR__ . '/layouts/public_header.php';
?>

<div class="auth-shell">
  <div class="auth-card auth-card-wide">
    <h1>Student Library Registration</h1>
    <p class="auth-subtitle">Apply for your college library membership. Accounts become active upon librarian approval.</p>

    <?php if (!empty($errors)): ?>
      <div class="alert-box alert-error">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post">
      <?= csrfField() ?>
      <div class="form-grid">
        <div class="form-group">
          <label for="r-name">Full Name</label>
          <input id="r-name" type="text" name="full_name" class="form-control" required value="<?= e($form['full_name']) ?>">
        </div>
        <div class="form-group">
          <label for="r-enr">College Enrollment Number</label>
          <input id="r-enr" type="text" name="enrollment_no" class="form-control" required value="<?= e($form['enrollment_no']) ?>" placeholder="e.g. ENR2025CS104">
        </div>
        <div class="form-group">
          <label for="r-user">Username</label>
          <input id="r-user" type="text" name="username" class="form-control" required value="<?= e($form['username']) ?>" placeholder="e.g. aarav.sharma">
        </div>
        <div class="form-group">
          <label for="r-email">College Email</label>
          <input id="r-email" type="email" name="email" class="form-control" required value="<?= e($form['email']) ?>">
        </div>
        <div class="form-group">
          <label for="r-phone">Phone Number</label>
          <input id="r-phone" type="tel" name="phone" class="form-control" value="<?= e($form['phone']) ?>">
        </div>
        <div class="form-group">
          <label for="r-gender">Gender</label>
          <select id="r-gender" name="gender" class="form-control">
            <option value="">Select…</option>
            <?php foreach (['Male', 'Female', 'Other', 'Prefer not to say'] as $g): ?>
              <option value="<?= e($g) ?>" <?= $form['gender'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="r-dept">Department</label>
          <input id="r-dept" type="text" name="department" class="form-control" required value="<?= e($form['department']) ?>" placeholder="e.g. Computer Science">
        </div>
        <div class="form-group">
          <label for="r-course">Course / Program</label>
          <input id="r-course" type="text" name="course" class="form-control" required value="<?= e($form['course']) ?>" placeholder="e.g. B.Tech Computer Science">
        </div>
        <div class="form-group">
          <label for="r-class">Class / Semester</label>
          <input id="r-class" type="text" name="class_year" class="form-control" required value="<?= e($form['class_year']) ?>" placeholder="e.g. SY - Sem 4">
        </div>
        <div class="form-group">
          <label for="r-addr">Address</label>
          <input id="r-addr" type="text" name="address" class="form-control" value="<?= e($form['address']) ?>">
        </div>
        <div class="form-group">
          <label for="r-pass">Password</label>
          <input id="r-pass" type="password" name="password" class="form-control" required minlength="8" placeholder="Min 8 chars, letters & numbers">
        </div>
        <div class="form-group">
          <label for="r-pass2">Confirm Password</label>
          <input id="r-pass2" type="password" name="password_confirm" class="form-control" required minlength="8">
        </div>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;margin-top:18px;">Submit Registration</button>
    </form>

    <div style="margin-top:18px;text-align:center;font-size:0.85rem;">
      Already registered? <a href="<?= e(url('login.php')) ?>" style="font-weight:600;">Sign in to Student Portal</a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/layouts/public_footer.php'; ?>
