<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pageTitle  = 'Student Dashboard';
$activeMenu = 'dashboard';
require dirname(__DIR__) . '/layouts/student_layout_top.php';

$pdo = getDB();
$memberId = (int) $member['id'];
$maxBooks = (int) setting('max_books_per_student', '3');

// Strictly scoped to this student's member_id
$activeLoansStmt = $pdo->prepare(
    "SELECT ir.*, b.title AS book_title, b.author, b.shelf_no,
            (SELECT COUNT(*) FROM renewal_requests rr WHERE rr.issue_record_id = ir.id AND rr.status = 'pending') AS has_pending_renewal
     FROM issue_records ir
     INNER JOIN books b ON b.id = ir.book_id
     WHERE ir.member_id = ? AND ir.status IN ('issued', 'overdue')
     ORDER BY ir.due_date ASC"
);
$activeLoansStmt->execute([$memberId]);
$activeLoans = $activeLoansStmt->fetchAll();

$overdueCount = 0;
foreach ($activeLoans as $al) {
    if ($al['status'] === 'overdue') $overdueCount++;
}

$activeResStmt = $pdo->prepare(
    "SELECT r.*, b.title AS book_title
     FROM reservations r
     INNER JOIN books b ON b.id = r.book_id
     WHERE r.member_id = ? AND r.status IN ('ready', 'waiting')
     ORDER BY FIELD(r.status, 'ready', 'waiting'), r.reservation_date ASC"
);
$activeResStmt->execute([$memberId]);
$activeReservations = $activeResStmt->fetchAll();

$fineStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(fine_amount - fine_paid), 0)
     FROM issue_records
     WHERE member_id = ? AND fine_status IN ('unpaid', 'partial')"
);
$fineStmt->execute([$memberId]);
$outstandingFine = (float) $fineStmt->fetchColumn();
?>

<div class="page-header">
  <div>
    <h1>Welcome, <?= e($member['full_name']) ?></h1>
    <p class="page-subtitle">
      <span class="mono"><?= e($member['membership_no']) ?></span> &middot;
      <?= e($member['department']) ?> &middot; <?= e($member['class_year']) ?>
    </p>
  </div>
  <div class="page-actions">
    <a href="<?= e(url('student/books.php')) ?>" class="btn btn-primary btn-sm">Browse Catalogue</a>
    <a href="<?= e(url('student/library-card.php')) ?>" class="btn btn-secondary btn-sm">Digital Library Card</a>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi-card">
    <span class="kpi-label">Issued Books</span>
    <span class="kpi-value"><?= count($activeLoans) ?> <span class="text-muted" style="font-size:0.95rem;">/ <?= $maxBooks ?></span></span>
    <span class="kpi-sub">Borrowing allowance</span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Overdue Books</span>
    <span class="kpi-value <?= $overdueCount > 0 ? 'text-danger' : '' ?>"><?= $overdueCount ?></span>
    <span class="kpi-sub"><?= $overdueCount > 0 ? 'Return promptly to stop fines' : 'All loans on schedule' ?></span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Active Reservations</span>
    <span class="kpi-value"><?= count($activeReservations) ?></span>
    <span class="kpi-sub"><a href="<?= e(url('student/reservations.php')) ?>">View queue status</a></span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Outstanding Fines</span>
    <span class="kpi-value <?= $outstandingFine > 0 ? 'text-danger' : '' ?>"><?= e(formatCurrency($outstandingFine)) ?></span>
    <span class="kpi-sub"><a href="<?= e(url('student/fines.php')) ?>">View fine breakdown</a></span>
  </div>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Currently Issued Books</h2>
    <a href="<?= e(url('student/issued-books.php')) ?>" class="btn btn-ghost btn-sm">Full History &amp; Renewals</a>
  </div>

  <?php if (empty($activeLoans)): ?>
    <?= renderEmptyState('No books currently issued', 'Explore the library catalogue to find textbooks and reserve copies.', 'Browse Books', url('student/books.php')) ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Book</th>
            <th>Issue Date</th>
            <th>Due Date</th>
            <th>Remaining Days</th>
            <th>Status</th>
            <th class="text-right">Renewal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($activeLoans as $loan):
            $daysLeft = daysUntil($loan['due_date']);
          ?>
            <tr>
              <td>
                <strong><?= e($loan['book_title']) ?></strong><br>
                <span class="text-muted" style="font-size:0.8rem;"><?= e($loan['author']) ?> &middot; <span class="mono"><?= e($loan['receipt_no']) ?></span></span>
              </td>
              <td class="tabular"><?= e(formatDate($loan['issue_date'])) ?></td>
              <td class="tabular"><strong><?= e(formatDate($loan['due_date'])) ?></strong></td>
              <td class="tabular">
                <?php if ($daysLeft < 0): ?>
                  <span class="text-danger"><strong><?= abs($daysLeft) ?> day(s) overdue</strong></span>
                <?php elseif ($daysLeft === 0): ?>
                  <span class="text-warning"><strong>Due today</strong></span>
                <?php else: ?>
                  <span class="text-success"><?= $daysLeft ?> day(s) left</span>
                <?php endif; ?>
              </td>
              <td><?= renderStatus($loan['status']) ?></td>
              <td class="text-right">
                <?php if ((int) $loan['has_pending_renewal'] > 0): ?>
                  <span class="status-text status-warning">Renewal Pending</span>
                <?php elseif ($loan['status'] === 'issued'): ?>
                  <a href="<?= e(url('student/issued-books.php')) ?>" class="btn btn-secondary btn-sm">Manage</a>
                <?php else: ?>
                  <span class="text-muted" style="font-size:0.8rem;">Overdue</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php if (!empty($activeReservations)): ?>
  <div class="panel">
    <div class="panel-header">
      <h2>Active Reservations</h2>
      <a href="<?= e(url('student/reservations.php')) ?>" class="btn btn-ghost btn-sm">Manage</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Code</th>
            <th>Book</th>
            <th>Status</th>
            <th>Hold Details</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($activeReservations as $r): ?>
            <tr>
              <td class="mono"><?= e($r['reservation_code']) ?></td>
              <td><strong><?= e($r['book_title']) ?></strong></td>
              <td><?= renderStatus($r['status']) ?></td>
              <td class="tabular">
                <?php if ($r['status'] === 'ready'): ?>
                  Collect before <strong><?= e(formatDateTime($r['expires_at'])) ?></strong>
                <?php else: ?>
                  Queue position #<?= (int) $r['queue_position'] ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layouts/student_layout_bottom.php'; ?>
