<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$admin = requireAdmin();
$pdo   = getDB();
LibraryService::syncOverdueAndExpirations($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'record_payment') {
    requireCsrf();
    $issueId = (int) ($_POST['issue_record_id'] ?? 0);
    $amount  = (float) ($_POST['amount'] ?? 0);
    $method  = (string) ($_POST['payment_method'] ?? 'cash');
    $notes   = cleanText($_POST['notes'] ?? '', 255);

    $res = LibraryService::recordFinePayment($pdo, $issueId, $amount, $method, (int) $admin['id'], $notes);
    flash($res['ok'] ? 'success' : 'error', $res['message']);
    redirect('admin/fines.php');
}

$totals = $pdo->query(
    "SELECT COALESCE(SUM(fine_amount), 0) AS assessed,
            COALESCE(SUM(fine_paid), 0) AS collected,
            COALESCE(SUM(fine_amount - fine_paid), 0) AS outstanding
     FROM issue_records
     WHERE fine_amount > 0"
)->fetch();

$unpaidRows = $pdo->query(
    "SELECT ir.*, b.title AS book_title, m.full_name AS member_name, m.membership_no
     FROM issue_records ir
     INNER JOIN books b ON b.id = ir.book_id
     INNER JOIN members m ON m.id = ir.member_id
     WHERE ir.fine_status IN ('unpaid', 'partial') AND (ir.fine_amount - ir.fine_paid) > 0
     ORDER BY ir.due_date ASC"
)->fetchAll();

$paymentHistory = $pdo->query(
    "SELECT fp.*, ir.receipt_no, b.title AS book_title, m.full_name AS member_name, m.membership_no, u.full_name AS received_by_name
     FROM fine_payments fp
     INNER JOIN issue_records ir ON ir.id = fp.issue_record_id
     INNER JOIN books b ON b.id = ir.book_id
     INNER JOIN members m ON m.id = fp.member_id
     INNER JOIN users u ON u.id = fp.received_by
     ORDER BY fp.payment_date DESC
     LIMIT 30"
)->fetchAll();

$pageTitle  = 'Fine Management';
$activeMenu = 'fines';
require dirname(__DIR__) . '/layouts/admin_layout_top.php';
?>

<div class="page-header">
  <div>
    <h1>Fine Management</h1>
    <p class="page-subtitle">Overdue fine rate: <?= e(formatCurrency(setting('daily_overdue_fine', '2.00'))) ?>/day &middot; Manual counter settlement</p>
  </div>
</div>

<div class="kpi-grid kpi-grid-3">
  <div class="kpi-card">
    <span class="kpi-label">Total Fines Assessed</span>
    <span class="kpi-value"><?= e(formatCurrency($totals['assessed'])) ?></span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Collected Fines</span>
    <span class="kpi-value text-success"><?= e(formatCurrency($totals['collected'])) ?></span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Outstanding Balance</span>
    <span class="kpi-value <?= (float) $totals['outstanding'] > 0 ? 'text-danger' : '' ?>"><?= e(formatCurrency($totals['outstanding'])) ?></span>
  </div>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Outstanding &amp; Partially Paid Fines (<?= count($unpaidRows) ?>)</h2>
  </div>
  <?php if (empty($unpaidRows)): ?>
    <?= renderEmptyState('All fines are settled', 'There are currently no unpaid or partial student fines.') ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Receipt &amp; Student</th>
            <th>Book</th>
            <th class="num text-right">Assessed</th>
            <th class="num text-right">Paid</th>
            <th class="num text-right">Balance</th>
            <th>Record Manual Payment</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($unpaidRows as $row):
            $bal = round((float) $row['fine_amount'] - (float) $row['fine_paid'], 2);
          ?>
            <tr>
              <td>
                <span class="mono"><?= e($row['receipt_no']) ?></span><br>
                <strong><?= e($row['member_name']) ?></strong>
                <span class="text-muted mono" style="font-size:0.78rem;">(<?= e($row['membership_no']) ?>)</span>
              </td>
              <td><?= e($row['book_title']) ?></td>
              <td class="num text-right"><?= e(formatCurrency($row['fine_amount'])) ?></td>
              <td class="num text-right text-success"><?= e(formatCurrency($row['fine_paid'])) ?></td>
              <td class="num text-right text-danger"><strong><?= e(formatCurrency($bal)) ?></strong></td>
              <td>
                <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="record_payment">
                  <input type="hidden" name="issue_record_id" value="<?= (int) $row['id'] ?>">
                  <input type="number" name="amount" step="0.50" min="0.50" max="<?= e(number_format($bal, 2, '.', '')) ?>" value="<?= e(number_format($bal, 2, '.', '')) ?>" class="form-control" style="width:94px;min-height:34px;" required aria-label="Payment amount">
                  <select name="payment_method" class="form-control" style="width:120px;min-height:34px;" aria-label="Payment method">
                    <option value="cash">Cash</option>
                    <option value="upi_manual">UPI Counter</option>
                    <option value="card_pos">Card POS</option>
                    <option value="challan">Bank Challan</option>
                  </select>
                  <input type="text" name="notes" class="form-control" style="width:130px;min-height:34px;" placeholder="Receipt / note">
                  <button type="submit" class="btn btn-primary btn-sm">Collect</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Recent Fine Payment Ledger</h2>
  </div>
  <?php if (empty($paymentHistory)): ?>
    <?= renderEmptyState('No payment history yet', 'Collected manual fine payments will be logged here.') ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Payment Ref</th>
            <th>Date</th>
            <th>Student</th>
            <th>Loan Receipt</th>
            <th>Method</th>
            <th>Received By</th>
            <th class="num text-right">Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($paymentHistory as $p): ?>
            <tr>
              <td class="mono"><?= e($p['payment_ref']) ?></td>
              <td class="tabular"><?= e(formatDateTime($p['payment_date'])) ?></td>
              <td><strong><?= e($p['member_name']) ?></strong></td>
              <td class="mono"><?= e($p['receipt_no']) ?></td>
              <td><?= e(strtoupper(str_replace('_', ' ', $p['payment_method']))) ?></td>
              <td><?= e($p['received_by_name']) ?></td>
              <td class="num text-right text-success"><strong><?= e(formatCurrency($p['amount'])) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/layouts/admin_layout_bottom.php'; ?>
