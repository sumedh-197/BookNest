<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireAdmin();
$pdo = getDB();
$id  = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT ir.*, b.title AS book_title, b.author, b.isbn, b.accession_no, b.shelf_no,
            m.full_name AS member_name, m.membership_no, m.enrollment_no, m.department,
            u1.full_name AS issued_by_name, u2.full_name AS returned_to_name
     FROM issue_records ir
     INNER JOIN books b ON b.id = ir.book_id
     INNER JOIN members m ON m.id = ir.member_id
     INNER JOIN users u1 ON u1.id = ir.issued_by
     LEFT JOIN users u2 ON u2.id = ir.returned_to
     WHERE ir.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$rec = $stmt->fetch();

if (!$rec) {
    flash('error', 'Transaction receipt not found.');
    redirect('admin/issue-return.php');
}

$pageTitle  = 'Transaction Receipt';
$activeMenu = 'issue-return';
require dirname(__DIR__) . '/layouts/admin_layout_top.php';
$balance = max(0.0, (float) $rec['fine_amount'] - (float) $rec['fine_paid']);
?>

<div class="page-header no-print">
  <div>
    <h1>Transaction Receipt</h1>
    <p class="page-subtitle mono"><?= e($rec['receipt_no']) ?></p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print / Save PDF</button>
    <a href="<?= e(url('admin/issue-return.php')) ?>" class="btn btn-secondary btn-sm">&larr; Back to Circulation</a>
  </div>
</div>

<div class="receipt-sheet">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;padding-bottom:18px;border-bottom:1px solid #e2e8f0;margin-bottom:20px;">
    <div>
      <div style="font-size:0.78rem;color:#64748b;"><?= e(setting('college_name')) ?></div>
      <h2 style="font-size:1.3rem;color:#0f172a;"><?= e(setting('library_name')) ?></h2>
      <div style="font-size:0.8rem;color:#64748b;"><?= e(setting('library_address')) ?></div>
    </div>
    <div style="text-align:right;">
      <div style="font-size:0.75rem;color:#64748b;">RECEIPT NO</div>
      <strong class="mono" style="font-size:1rem;color:#0f172a;"><?= e($rec['receipt_no']) ?></strong><br>
      <span style="font-size:0.8rem;color:#475569;">Status: <?= e(ucfirst($rec['status'])) ?></span>
    </div>
  </div>

  <div class="grid-2" style="margin-bottom:20px;font-size:0.88rem;">
    <div>
      <div style="font-size:0.75rem;color:#64748b;margin-bottom:4px;">BORROWER DETAILS</div>
      <strong><?= e($rec['member_name']) ?></strong><br>
      Membership ID: <span class="mono"><?= e($rec['membership_no']) ?></span><br>
      Enrollment: <span class="mono"><?= e($rec['enrollment_no']) ?></span><br>
      Department: <?= e($rec['department']) ?>
    </div>
    <div>
      <div style="font-size:0.75rem;color:#64748b;margin-bottom:4px;">BOOK DETAILS</div>
      <strong><?= e($rec['book_title']) ?></strong><br>
      Author: <?= e($rec['author']) ?><br>
      ISBN: <span class="mono"><?= e($rec['isbn']) ?></span><br>
      Accession / Shelf: <span class="mono"><?= e($rec['accession_no']) ?> / <?= e($rec['shelf_no']) ?></span>
    </div>
  </div>

  <table class="data-table" style="margin-bottom:20px;color:#0f172a;">
    <tbody>
      <tr><th>Issue Date</th><td class="tabular"><?= e(formatDate($rec['issue_date'])) ?></td><th>Issued By</th><td><?= e($rec['issued_by_name']) ?></td></tr>
      <tr><th>Due Date</th><td class="tabular"><strong><?= e(formatDate($rec['due_date'])) ?></strong></td><th>Renewals Used</th><td class="tabular"><?= (int) $rec['renewal_count'] ?></td></tr>
      <tr><th>Return Date</th><td class="tabular"><?= e(formatDate($rec['return_date'])) ?></td><th>Returned To</th><td><?= e($rec['returned_to_name'] ?: '—') ?></td></tr>
      <tr><th>Fine Assessed</th><td class="tabular"><?= e(formatCurrency($rec['fine_amount'])) ?></td><th>Fine Paid / Due</th><td class="tabular"><?= e(formatCurrency($rec['fine_paid'])) ?> / <strong><?= e(formatCurrency($balance)) ?></strong></td></tr>
    </tbody>
  </table>

  <div style="display:flex;justify-content:space-between;padding-top:26px;border-top:1px dashed #cbd5e1;font-size:0.8rem;color:#64748b;">
    <span>Generated <?= date('d M Y, h:i A') ?></span>
    <span>Librarian Signature</span>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/admin_layout_bottom.php'; ?>
