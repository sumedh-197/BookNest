<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pageTitle  = 'Digital Library Card';
$activeMenu = 'card';
require dirname(__DIR__) . '/layouts/student_layout_top.php';

$initials = strtoupper(mb_substr($member['full_name'], 0, 1));
?>

<div class="page-header no-print">
  <div>
    <h1>Digital Library Membership Card</h1>
    <p class="page-subtitle">Present this digital or printed card at the circulation desk when borrowing books</p>
  </div>
  <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print / Save PDF</button>
</div>

<div class="library-card">
  <div class="library-card-banner">
    <div>
      <div style="font-size:0.72rem;color:#a5b4fc;"><?= e(setting('college_name')) ?></div>
      <strong style="font-size:1.05rem;color:#ffffff;"><?= e(setting('library_name')) ?></strong>
    </div>
    <span class="mono" style="font-size:0.78rem;color:#e2e8f0;">STUDENT ID</span>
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
        <div><span>Joined</span><strong class="tabular"><?= e(formatDate($member['joined_date'])) ?></strong></div>
        <div><span>Valid Until</span><strong class="tabular"><?= e(formatDate($member['expiry_date'])) ?></strong></div>
      </div>
    </div>
  </div>

  <div class="library-card-footer">
    <span>Status: <strong><?= e(ucfirst($member['membership_status'])) ?></strong></span>
    <span class="mono"><?= e($member['membership_no']) ?></span>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/student_layout_bottom.php'; ?>
