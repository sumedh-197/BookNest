<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$admin = requireAdmin();
$pdo   = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_status') {
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $newStatus = (string) ($_POST['new_status'] ?? '');
        if (!in_array($newStatus, ['active', 'inactive', 'suspended', 'rejected'], true)) {
            flash('error', 'Invalid account status.');
            redirect('admin/students.php');
        }

        $stmt = $pdo->prepare('SELECT id, user_id, full_name FROM members WHERE id = ? LIMIT 1');
        $stmt->execute([$memberId]);
        $m = $stmt->fetch();
        if (!$m) {
            flash('error', 'Student record not found.');
            redirect('admin/students.php');
        }

        try {
            $pdo->beginTransaction();
            if ($newStatus === 'active') {
                $pdo->prepare(
                    'UPDATE members SET membership_status = ?, approved_by = COALESCE(approved_by, ?), approved_at = COALESCE(approved_at, NOW()) WHERE id = ?'
                )->execute([$newStatus, (int) $admin['id'], $memberId]);
            } else {
                $pdo->prepare('UPDATE members SET membership_status = ? WHERE id = ?')->execute([$newStatus, $memberId]);
            }
            $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$newStatus, (int) $m['user_id']]);
            $pdo->commit();
            LibraryService::syncOverdueAndExpirations($pdo);

            logActivity((int) $admin['id'], 'student_' . $newStatus, 'member', $memberId, 'Updated student ' . $m['full_name'] . ' status to ' . $newStatus);
            flash('success', $m['full_name'] . ' is now marked as ' . $newStatus . '.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', 'Unable to update student status.');
        }
        redirect('admin/students.php');
    }

    if ($action === 'save_student') {
        $memberId   = (int) ($_POST['member_id'] ?? 0);
        $fullName   = cleanText($_POST['full_name'] ?? '', 120);
        $enrollment = cleanText($_POST['enrollment_no'] ?? '', 50);
        $email      = cleanText($_POST['email'] ?? '', 150);
        $username   = cleanText($_POST['username'] ?? '', 60);
        $phone      = cleanText($_POST['phone'] ?? '', 25);
        $department = cleanText($_POST['department'] ?? '', 100);
        $course     = cleanText($_POST['course'] ?? '', 100);
        $classYear  = cleanText($_POST['class_year'] ?? '', 40);
        $address    = cleanMultiline($_POST['address'] ?? '', 400);
        $password   = (string) ($_POST['password'] ?? '');

        if ($fullName === '' || $enrollment === '' || !isValidEmail($email) || $department === '' || $course === '' || $classYear === '') {
            flash('error', 'Please complete all required student fields.');
            redirect('admin/students.php' . ($memberId > 0 ? '?edit=' . $memberId : '?new=1'));
        }

        try {
            $pdo->beginTransaction();
            if ($memberId > 0) {
                $mStmt = $pdo->prepare('SELECT user_id FROM members WHERE id = ? LIMIT 1');
                $mStmt->execute([$memberId]);
                $userId = (int) $mStmt->fetchColumn();
                if($userId<=0) {
                    $pdo->rollBack();
                    flash('error','Student record not found.');
                    redirect('admin/students.php');
                }

                $pdo->prepare(
                    'UPDATE members SET full_name = ?, enrollment_no = ?, email = ?, phone = ?, department = ?, course = ?, class_year = ?, address = ? WHERE id = ?'
                )->execute([$fullName, $enrollment, $email, $phone, $department, $course, $classYear, $address, $memberId]);

                $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?')
                    ->execute([$fullName, $email, $phone, $userId]);

                if ($password !== '') {
                    if ($pwErr = validatePasswordStrength($password)) {
                        $pdo->rollBack();
                        flash('error', $pwErr);
                        redirect('admin/students.php?edit=' . $memberId);
                    }
                    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                        ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
                }

                $pdo->commit();
                logActivity((int) $admin['id'], 'update_student', 'member', $memberId, 'Updated student record for ' . $fullName);
                flash('success', 'Student record updated.');
            } else {
                if ($username === '') {
                    $username = substr(strtolower(preg_replace('/[^a-zA-Z0-9]+/', '.', $fullName) ?? 'student'),0,30) . random_int(100,999);
                }
                if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/D',$username)) {
                    $pdo->rollBack(); flash('error','Username must be 3–40 letters, numbers, dots, underscores or hyphens.'); redirect('admin/students.php?new=1');
                }
                if ($pwErr = validatePasswordStrength($password)) {
                    $pdo->rollBack();
                    flash('error', $pwErr);
                    redirect('admin/students.php?new=1');
                }
                $pdo->prepare(
                    "INSERT INTO users (username, email, password_hash, role, full_name, phone, status)
                     VALUES (?, ?, ?, 'student', ?, ?, 'active')"
                )->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $fullName, $phone]);
                $userId = (int) $pdo->lastInsertId();

                $memNo = LibraryService::generateCode($pdo, 'members', 'membership_no', 'BN-MEM');
                $pdo->prepare(
                    "INSERT INTO members
                        (user_id, membership_no, enrollment_no, full_name, email, phone, department, course, class_year, address, membership_status, approved_by, approved_at, joined_date, expiry_date)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW(), CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 YEAR))"
                )->execute([$userId, $memNo, $enrollment, $fullName, $email, $phone, $department, $course, $classYear, $address, (int) $admin['id']]);
                $newMemId = (int) $pdo->lastInsertId();

                $pdo->commit();
                logActivity((int) $admin['id'], 'create_student', 'member', $newMemId, 'Created active student ' . $fullName . ' (' . $memNo . ')');
                flash('success', "Student {$fullName} created with membership ID {$memNo}.");
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', 'Duplicate email, username, or enrollment number detected.');
        }
        redirect('admin/students.php');
    }
}

$editStudent = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT m.*, u.username FROM members m INNER JOIN users u ON u.id = m.user_id WHERE m.id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $editStudent = $stmt->fetch() ?: null;
}
$showForm = $editStudent !== null || isset($_GET['new']);

$q      = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? 'all');
$dept   = trim((string) ($_GET['department'] ?? ''));
$page   = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;

$where  = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(m.full_name LIKE ? OR m.membership_no LIKE ? OR m.enrollment_no LIKE ? OR m.email LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($status, ['pending', 'active', 'inactive', 'suspended', 'rejected'], true)) {
    $where[] = 'm.membership_status = ?';
    $params[] = $status;
}
if ($dept !== '') {
    $where[] = 'm.department = ?';
    $params[] = $dept;
}

$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM members m WHERE {$whereSql}");
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT m.*,
            (SELECT COUNT(*) FROM issue_records ir WHERE ir.member_id = m.id AND ir.status IN ('issued', 'overdue')) AS active_loans,
            (SELECT COALESCE(SUM(ir.fine_amount - ir.fine_paid), 0) FROM issue_records ir WHERE ir.member_id = m.id AND ir.fine_status IN ('unpaid', 'partial')) AS unpaid_fines
     FROM members m
     WHERE {$whereSql}
     ORDER BY FIELD(m.membership_status, 'pending', 'active', 'suspended', 'inactive', 'rejected'), m.id DESC
     LIMIT {$perPage} OFFSET {$offset}"
);
$stmt->execute($params);
$students = $stmt->fetchAll();

$departments = $pdo->query('SELECT DISTINCT department FROM members ORDER BY department ASC')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle  = 'Student Management';
$activeMenu = 'students';
require dirname(__DIR__) . '/layouts/admin_layout_top.php';
?>

<div class="page-header">
  <div>
    <h1>Student Management</h1>
    <p class="page-subtitle tabular"><?= number_format($totalRows) ?> student records</p>
  </div>
  <div class="page-actions">
    <a href="<?= e(url('admin/students.php?status=pending')) ?>" class="btn btn-secondary btn-sm">Pending Approvals</a>
    <a href="<?= e(url('admin/students.php?new=1')) ?>" class="btn btn-primary btn-sm">Add Student</a>
  </div>
</div>

<?php if ($showForm): ?>
  <div class="panel">
    <div class="panel-header">
      <h2><?= $editStudent ? 'Edit Student Record' : 'Add New Student Member' ?></h2>
      <a href="<?= e(url('admin/students.php')) ?>" class="btn btn-ghost btn-sm">Close Form</a>
    </div>
    <form method="post">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="save_student">
      <input type="hidden" name="member_id" value="<?= (int) ($editStudent['id'] ?? 0) ?>">

      <div class="form-grid-3">
        <div class="form-group">
          <label for="s-name">Full Name</label>
          <input id="s-name" type="text" name="full_name" class="form-control" required value="<?= e($editStudent['full_name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="s-enr">Enrollment No</label>
          <input id="s-enr" type="text" name="enrollment_no" class="form-control" required value="<?= e($editStudent['enrollment_no'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="s-email">Email</label>
          <input id="s-email" type="email" name="email" class="form-control" required value="<?= e($editStudent['email'] ?? '') ?>">
        </div>
        <?php if (!$editStudent): ?>
          <div class="form-group">
            <label for="s-user">Username</label>
            <input id="s-user" type="text" name="username" class="form-control" placeholder="Auto-generated if blank">
          </div>
        <?php endif; ?>
        <div class="form-group">
          <label for="s-phone">Phone</label>
          <input id="s-phone" type="tel" name="phone" class="form-control" value="<?= e($editStudent['phone'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="s-dept">Department</label>
          <input id="s-dept" type="text" name="department" class="form-control" required value="<?= e($editStudent['department'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="s-course">Course</label>
          <input id="s-course" type="text" name="course" class="form-control" required value="<?= e($editStudent['course'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="s-class">Class / Semester</label>
          <input id="s-class" type="text" name="class_year" class="form-control" required value="<?= e($editStudent['class_year'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="s-pass"><?= $editStudent ? 'Reset Password (optional)' : 'Initial Password' ?></label>
          <input id="s-pass" type="password" name="password" class="form-control" <?= $editStudent ? '' : 'required minlength="8"' ?> placeholder="Min 8 chars, letters & numbers">
        </div>
        <div class="form-group form-span-3">
          <label for="s-addr">Address</label>
          <input id="s-addr" type="text" name="address" class="form-control" value="<?= e($editStudent['address'] ?? '') ?>">
        </div>
      </div>

      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
        <a href="<?= e(url('admin/students.php')) ?>" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary"><?= $editStudent ? 'Save Changes' : 'Create Active Student' ?></button>
      </div>
    </form>
  </div>
<?php endif; ?>

<div class="panel">
  <form method="get" class="table-toolbar">
    <div class="toolbar-filters">
      <input type="search" name="q" class="form-control" style="max-width:260px;" value="<?= e($q) ?>" placeholder="Search name, enrollment, ID, email…">
      <select name="status" class="form-control" style="max-width:160px;">
        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Statuses</option>
        <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending Approval</option>
        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
      </select>
      <select name="department" class="form-control" style="max-width:200px;">
        <option value="">All Departments</option>
        <?php foreach ($departments as $d): ?>
          <option value="<?= e($d) ?>" <?= $dept === $d ? 'selected' : '' ?>><?= e($d) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
    </div>
  </form>

  <?php if (empty($students)): ?>
    <?= renderEmptyState('No student records found', 'Adjust filters or add a new student member.') ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Student</th>
            <th>Membership / Enrollment</th>
            <th>Department &amp; Class</th>
            <th class="num text-right">Loans</th>
            <th class="num text-right">Unpaid Fine</th>
            <th>Status</th>
            <th class="text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $s): ?>
            <tr>
              <td>
                <a href="<?= e(url('admin/student-profile.php?id=' . $s['id'])) ?>" style="font-weight:700;color:var(--text-primary);"><?= e($s['full_name']) ?></a><br>
                <span class="text-muted" style="font-size:0.8rem;"><?= e($s['email']) ?></span>
              </td>
              <td class="mono">
                <?= e($s['membership_no']) ?><br>
                <span class="text-muted"><?= e($s['enrollment_no']) ?></span>
              </td>
              <td>
                <?= e($s['department']) ?><br>
                <span class="text-muted" style="font-size:0.8rem;"><?= e($s['course']) ?> &middot; <?= e($s['class_year']) ?></span>
              </td>
              <td class="num text-right"><?= (int) $s['active_loans'] ?></td>
              <td class="num text-right <?= (float) $s['unpaid_fines'] > 0 ? 'text-danger' : 'text-muted' ?>"><?= e(formatCurrency($s['unpaid_fines'])) ?></td>
              <td><?= renderStatus($s['membership_status']) ?></td>
              <td class="text-right">
                <div class="table-actions">
                  <?php if ($s['membership_status'] === 'pending'): ?>
                    <form method="post">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="update_status">
                      <input type="hidden" name="member_id" value="<?= (int) $s['id'] ?>">
                      <input type="hidden" name="new_status" value="active">
                      <button type="submit" class="btn btn-success btn-sm">Approve</button>
                    </form>
                    <form method="post" data-confirm="Reject registration for <?= e($s['full_name']) ?>?">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="update_status">
                      <input type="hidden" name="member_id" value="<?= (int) $s['id'] ?>">
                      <input type="hidden" name="new_status" value="rejected">
                      <button type="submit" class="btn btn-ghost btn-sm text-danger">Reject</button>
                    </form>
                  <?php else: ?>
                    <a href="<?= e(url('admin/student-profile.php?id=' . $s['id'])) ?>" class="btn btn-secondary btn-sm">Profile</a>
                    <a href="<?= e(url('admin/students.php?edit=' . $s['id'])) ?>" class="btn btn-ghost btn-sm">Edit</a>
                    <?php if ($s['membership_status'] === 'active'): ?>
                      <form method="post" data-confirm="Suspend <?= e($s['full_name']) ?>'s library account?">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="member_id" value="<?= (int) $s['id'] ?>">
                        <input type="hidden" name="new_status" value="suspended">
                        <button type="submit" class="btn btn-ghost btn-sm text-danger">Suspend</button>
                      </form>
                    <?php else: ?>
                      <form method="post">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="member_id" value="<?= (int) $s['id'] ?>">
                        <input type="hidden" name="new_status" value="active">
                        <button type="submit" class="btn btn-ghost btn-sm text-success">Activate</button>
                      </form>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= renderPagination($page, $totalPages, $_GET) ?>
  <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/layouts/admin_layout_bottom.php'; ?>
