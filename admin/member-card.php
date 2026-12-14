<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireAdmin();
$pdo = getDB();
$id  = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM members WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$member = $stmt->fetch();
if (!$member) {
    flash('error', 'Student member not found.');
    redirect('admin/students.php');
}

$pageTitle  = 'Library Membership Card';
$activeMenu = 'students';
require dirname(__DIR__) . '/layouts/admin_layout_top.php';
$initials = strtoupper(mb_substr($member['full_name'], 0, 1));
?>

<div class="page-header no-print">
  <div>
    <h1>Printable Library Membership Card</h1>
    <p class="page-subtitle"><?= e($member['full_name']) ?> &middot; <span class="mono"><?= e($member['membership_no']) ?></span></p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print / Save PDF</button>
    <a href="<?= e(url('admin/student-profile.php?id=' . $member['id'])) ?>" class="btn btn-secondary btn-sm">&larr; Back to Profile</a>
  </div>
</div>

<div class="library-card">
  <div class="library-card-banner">
    <div>
      <div style="font-size:0.72rem;color:#a5b4fc;"><?= e(setting('college_name')) ?></div>
      <strong style="font-size:1.05rem;color:#ffffff;"><?= e(setting('library_name')) ?></strong>
    </div>
    <span class="mono" style="font-size:0.78rem;color:#e2e8f0;">MEMBER ID</span>
  </div>

  <div class="library-card-body">
    <div class="library-card-photo">
      <?php if (!empty($member['photo_path']) && is_file(BOOKNEST_ROOT . '/' . ltrim($member['photo_path'], '/'))): ?>
        <img src="<?= e(url('api/member-photo.php?id='.(int)$member['id'])) ?>" alt="<?= e($member['full_name']) ?>">
      <?php else: ?>
        <?= e($initials) ?>
      <?php endif; ?>
    </div>
    <div>
      <h2 style="font-size:1.15rem;color:#0f172a;margin-bottom:10px;"><?= e($member['full_name']) ?></h2>
      <div class="library-card-meta">
        <div><span>Membership No</span><strong class="mono"><?= e($member['membership_no']) ?></strong></div>
        <div><span>Enrollment No</span><strong class="mono"><?= e($member['enrollment_no']) ?></strong></div>
        <div><span>Department</span><strong><?= e($member['department']) ?></strong></div>
        <div><span>Course / Class</span><strong><?= e($member['course']) ?> (<?= e($member['class_year']) ?>)</strong></div>
        <div><span>Issue Date</span><strong class="tabular"><?= e(formatDate($member['joined_date'])) ?></strong></div>
        <div><span>Valid Through</span><strong class="tabular"><?= e(formatDate($member['expiry_date'])) ?></strong></div>
      </div>
    </div>
  </div>

  <div class="library-card-footer">
    <span>Status: <strong><?= e(ucfirst($member['membership_status'])) ?></strong></span>
    <span class="mono"><?= e($member['membership_no']) ?></span>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/admin_layout_bottom.php'; ?>
