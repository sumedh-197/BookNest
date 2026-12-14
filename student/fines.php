<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pageTitle  = 'Fines & Payments';
$activeMenu = 'fines';
require dirname(__DIR__) . '/layouts/student_layout_top.php';

$pdo = getDB();
$memberId = (int) $member['id'];

$finesStmt = $pdo->prepare(
    "SELECT ir.*, b.title AS book_title
     FROM issue_records ir
     INNER JOIN books b ON b.id = ir.book_id
     WHERE ir.member_id = ? AND ir.fine_amount > 0
     ORDER BY ir.due_date DESC"
);
$finesStmt->execute([$memberId]);
$fines = $finesStmt->fetchAll();

$paymentsStmt = $pdo->prepare(
    "SELECT fp.*, ir.receipt_no, b.title AS book_title
     FROM fine_payments fp
     INNER JOIN issue_records ir ON ir.id = fp.issue_record_id
     INNER JOIN books b ON b.id = ir.book_id
     WHERE fp.member_id = ?
     ORDER BY fp.payment_date DESC"
);
$paymentsStmt->execute([$memberId]);
$payments = $paymentsStmt->fetchAll();

$totalAssessed = array_sum(array_map(fn($r) => (float) $r['fine_amount'], $fines));
$totalPaid     = array_sum(array_map(fn($r) => (float) $r['fine_paid'], $fines));
$balance       = max(0.0, $totalAssessed - $totalPaid);
?>

<div class="page-header">
  <div>
    <h1>Fines &amp; Payment History</h1>
    <p class="page-subtitle">Fines are settled directly at the library circulation counter (<?= e(formatCurrency(setting('daily_overdue_fine', '2.00'))) ?>/day overdue rate)</p>
  </div>
</div>

<div class="kpi-grid kpi-grid-3">
  <div class="kpi-card">
    <span class="kpi-label">Total Fines Assessed</span>
    <span class="kpi-value"><?= e(formatCurrency($totalAssessed)) ?></span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Amount Paid</span>
    <span class="kpi-value text-success"><?= e(formatCurrency($totalPaid)) ?></span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Outstanding Balance</span>
    <span class="kpi-value <?= $balance > 0 ? 'text-danger' : '' ?>"><?= e(formatCurrency($balance)) ?></span>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2>Fine Breakdown by Loan</h2></div>
  <?php if (empty($fines)): ?>
    <?= renderEmptyState('No fines on your account', 'Great job returning books on time!') ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Receipt</th>
            <th>Book</th>
            <th>Due Date</th>
            <th class="num text-right">Assessed</th>
            <th class="num text-right">Paid</th>
            <th class="num text-right">Balance</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($fines as $f):
            $bal = max(0.0, (float) $f['fine_amount'] - (float) $f['fine_paid']);
          ?>
            <tr>
              <td class="mono"><?= e($f['receipt_no']) ?></td>
              <td><strong><?= e($f['book_title']) ?></strong></td>
              <td class="tabular"><?= e(formatDate($f['due_date'])) ?></td>
              <td class="num text-right"><?= e(formatCurrency($f['fine_amount'])) ?></td>
              <td class="num text-right text-success"><?= e(formatCurrency($f['fine_paid'])) ?></td>
              <td class="num text-right <?= $bal > 0 ? 'text-danger' : '' ?>"><strong><?= e(formatCurrency($bal)) ?></strong></td>
              <td><?= renderStatus($f['fine_status']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-header"><h2>Payment Receipts</h2></div>
  <?php if (empty($payments)): ?>
    <?= renderEmptyState('No payments recorded', 'Counter fine settlements will appear here.') ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Payment Ref</th>
            <th>Date</th>
            <th>Book</th>
            <th>Method</th>
            <th class="num text-right">Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td class="mono"><?= e($p['payment_ref']) ?></td>
              <td class="tabular"><?= e(formatDateTime($p['payment_date'])) ?></td>
              <td><?= e($p['book_title']) ?></td>
              <td><?= e(strtoupper(str_replace('_', ' ', $p['payment_method']))) ?></td>
              <td class="num text-right text-success"><strong><?= e(formatCurrency($p['amount'])) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/layouts/student_layout_bottom.php'; ?>
