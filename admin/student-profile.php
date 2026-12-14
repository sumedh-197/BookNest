<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$admin = requireAdmin();
$pdo   = getDB();
$id    = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT m.*, u.username, u.last_login_at FROM members m INNER JOIN users u ON u.id = m.user_id WHERE m.id = ? LIMIT 1');
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    flash('error', 'Student profile not found.');
    redirect('admin/students.php');
}

$loans = $pdo->prepare(
    "SELECT ir.*, b.title AS book_title, b.accession_no
     FROM issue_records ir
     INNER JOIN books b ON b.id = ir.book_id
     WHERE ir.member_id = ?
     ORDER BY ir.created_at DESC"
);
$loans->execute([$id]);
$loanRows = $loans->fetchAll();

$resStmt = $pdo->prepare(
    "SELECT r.*, b.title AS book_title
     FROM reservations r
     INNER JOIN books b ON b.id = r.book_id
     WHERE r.member_id = ?
     ORDER BY r.reservation_date DESC"
);
$resStmt->execute([$id]);
$resRows = $resStmt->fetchAll();

$payStmt = $pdo->prepare(
    "SELECT fp.*, ir.receipt_no
     FROM fine_payments fp
     INNER JOIN issue_records ir ON ir.id = fp.issue_record_id
     WHERE fp.member_id = ?
     ORDER BY fp.payment_date DESC"
);
$payStmt->execute([$id]);
$payments = $payStmt->fetchAll();

$totalFines = array_sum(array_map(fn($r) => (float) $r['fine_amount'], $loanRows));
$totalPaid  = array_sum(array_map(fn($r) => (float) $r['fine_paid'], $loanRows));
$balance    = max(0.0, $totalFines - $totalPaid);

$pageTitle  = $student['full_name'];
$activeMenu = 'students';
require dirname(__DIR__) . '/layouts/admin_layout_top.php';
?>

<div class="page-header">
  <div>
    <h1><?= e($student['full_name']) ?></h1>
    <p class="page-subtitle">
      <span class="mono"><?= e($student['membership_no']) ?></span> &middot;
      <span class="mono"><?= e($student['enrollment_no']) ?></span> &middot;
      <?= renderStatus($student['membership_status']) ?>
    </p>
  </div>
  <div class="page-actions">
    <a href="<?= e(url('admin/member-card.php?id=' . $student['id'])) ?>" class="btn btn-primary btn-sm">Print Membership Card</a>
    <a href="<?= e(url('admin/students.php?edit=' . $student['id'])) ?>" class="btn btn-secondary btn-sm">Edit Record</a>
    <a href="<?= e(url('admin/students.php')) ?>" class="btn btn-ghost btn-sm">&larr; Back</a>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi-card">
    <span class="kpi-label">Department &amp; Course</span>
    <span class="kpi-value" style="font-size:1.05rem;"><?= e($student['department']) ?></span>
    <span class="kpi-sub"><?= e($student['course']) ?> &middot; <?= e($student['class_year']) ?></span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Total Loans</span>
    <span class="kpi-value"><?= count($loanRows) ?></span>
    <span class="kpi-sub">Joined <?= e(formatDate($student['joined_date'])) ?></span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Reservations</span>
    <span class="kpi-value"><?= count($resRows) ?></span>
    <span class="kpi-sub">Valid until <?= e(formatDate($student['expiry_date'])) ?></span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Outstanding Fines</span>
    <span class="kpi-value <?= $balance > 0 ? 'text-danger' : '' ?>"><?= e(formatCurrency($balance)) ?></span>
    <span class="kpi-sub tabular">Paid <?= e(formatCurrency($totalPaid)) ?> of <?= e(formatCurrency($totalFines)) ?></span>
  </div>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Borrowing History</h2>
  </div>
  <?php if (empty($loanRows)): ?>
    <?= renderEmptyState('No borrowing history', 'This student has not borrowed any books yet.') ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Receipt</th>
            <th>Book</th>
            <th>Issued</th>
            <th>Due</th>
            <th>Returned</th>
            <th class="num text-right">Fine</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($loanRows as $lr): ?>
            <tr>
              <td class="mono"><a href="<?= e(url('admin/receipt.php?id=' . $lr['id'])) ?>"><?= e($lr['receipt_no']) ?></a></td>
              <td><strong><?= e($lr['book_title']) ?></strong></td>
              <td class="tabular"><?= e(formatDate($lr['issue_date'])) ?></td>
              <td class="tabular"><?= e(formatDate($lr['due_date'])) ?></td>
              <td class="tabular"><?= e(formatDate($lr['return_date'])) ?></td>
              <td class="num text-right"><?= e(formatCurrency($lr['fine_amount'])) ?></td>
              <td><?= renderStatus($lr['status']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="grid-2">
  <div class="panel">
    <div class="panel-header"><h2>Reservations</h2></div>
    <?php if (empty($resRows)): ?>
      <?= renderEmptyState('No reservations', 'No reservations on record.') ?>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Code</th><th>Book</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($resRows as $r): ?>
              <tr>
                <td class="mono"><?= e($r['reservation_code']) ?></td>
                <td><?= e($r['book_title']) ?></td>
                <td><?= renderStatus($r['status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="panel">
    <div class="panel-header"><h2>Fine Payment History</h2></div>
    <?php if (empty($payments)): ?>
      <?= renderEmptyState('No fine payments', 'No manual fine settlements recorded.') ?>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Payment Ref</th><th>Date</th><th class="num text-right">Amount</th></tr></thead>
          <tbody>
            <?php foreach ($payments as $p): ?>
              <tr>
                <td class="mono"><?= e($p['payment_ref']) ?></td>
                <td class="tabular"><?= e(formatDateTime($p['payment_date'])) ?></td>
                <td class="num text-right text-success"><?= e(formatCurrency($p['amount'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/admin_layout_bottom.php'; ?>
