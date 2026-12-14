<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireAdmin();
$pdo = getDB();
LibraryService::syncOverdueAndExpirations($pdo);

$reportType = (string) ($_GET['type'] ?? 'inventory');
$dateFrom   = trim((string) ($_GET['from'] ?? date('Y-m-01', strtotime('-5 months'))));
$dateTo     = trim((string) ($_GET['to'] ?? date('Y-m-d')));

$validDate = static function(string $d): bool {
    $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$d);
    return $dt!==false && $dt->format('Y-m-d')===$d;
};
if (!$validDate($dateFrom) || !$validDate($dateTo) || $dateFrom>$dateTo) {
    flash('warning','Invalid date range. The default range is shown.');
    redirect('admin/reports.php?type='.rawurlencode($reportType));
}
$reportTitles = [
    'inventory'    => 'Book Inventory Report',
    'available'    => 'Available Books Report',
    'circulation'  => 'Issued & Returned Books Report',
    'overdue'      => 'Overdue Books Report',
    'student_borr' => 'Student Borrowing Report',
    'reservations' => 'Reservation Queue Report',
    'fines'        => 'Fine Collection Report',
];
if (!isset($reportTitles[$reportType])) {
    $reportType = 'inventory';
}

$headers = [];
$rows    = [];

switch ($reportType) {
    case 'inventory':
        $headers = ['Accession No', 'ISBN', 'Title', 'Author', 'Category', 'Shelf', 'Total', 'Available', 'Status'];
        $data = $pdo->query(
            'SELECT b.accession_no, b.isbn, b.title, b.author, c.name AS cat, b.shelf_no, b.total_copies, b.available_copies, b.status
             FROM books b INNER JOIN categories c ON c.id = b.category_id ORDER BY b.title ASC'
        )->fetchAll();
        foreach ($data as $d) $rows[] = array_values($d);
        break;

    case 'available':
        $headers = ['Accession No', 'Title', 'Author', 'Category', 'Shelf', 'Available Copies', 'Total Copies'];
        $data = $pdo->query(
            "SELECT b.accession_no, b.title, b.author, c.name AS cat, b.shelf_no, GREATEST(0,b.available_copies-(SELECT COUNT(*) FROM reservations h WHERE h.book_id=b.id AND h.status='ready' AND h.expires_at>NOW())), b.total_copies
             FROM books b INNER JOIN categories c ON c.id = b.category_id
             WHERE b.status = 'active' AND b.available_copies>(SELECT COUNT(*) FROM reservations h WHERE h.book_id=b.id AND h.status='ready' AND h.expires_at>NOW()) ORDER BY b.title ASC"
        )->fetchAll();
        foreach ($data as $d) $rows[] = array_values($d);
        break;

    case 'circulation':
        $headers = ['Receipt No', 'Book Title', 'Student', 'Membership ID', 'Issue Date', 'Due Date', 'Return Date', 'Status'];
        $stmt = $pdo->prepare(
            'SELECT ir.receipt_no, b.title, m.full_name, m.membership_no, ir.issue_date, ir.due_date, COALESCE(ir.return_date, "-"), ir.status
             FROM issue_records ir
             INNER JOIN books b ON b.id = ir.book_id
             INNER JOIN members m ON m.id = ir.member_id
             WHERE (ir.issue_date BETWEEN ? AND ?) OR (ir.return_date BETWEEN ? AND ?)
             ORDER BY ir.issue_date DESC'
        );
        $stmt->execute([$dateFrom, $dateTo, $dateFrom, $dateTo]);
        foreach ($stmt->fetchAll() as $d) $rows[] = array_values($d);
        break;

    case 'overdue':
        $headers = ['Receipt No', 'Book Title', 'Student', 'Phone', 'Due Date', 'Days Overdue', 'Fine Assessed', 'Balance Due'];
        $data = $pdo->query(
            "SELECT ir.receipt_no, b.title, m.full_name, COALESCE(m.phone, '-'), ir.due_date,
                    DATEDIFF(CURDATE(), ir.due_date) AS overdue_days, ir.fine_amount, (ir.fine_amount - ir.fine_paid) AS balance
             FROM issue_records ir
             INNER JOIN books b ON b.id = ir.book_id
             INNER JOIN members m ON m.id = ir.member_id
             WHERE ir.status = 'overdue'
             ORDER BY ir.due_date ASC"
        )->fetchAll();
        foreach ($data as $d) $rows[] = array_values($d);
        break;

    case 'student_borr':
        $headers = ['Membership ID', 'Enrollment No', 'Student Name', 'Department', 'Total Issued', 'Active Loans', 'Unpaid Fines'];
        $stmt = $pdo->prepare(
            "SELECT m.membership_no, m.enrollment_no, m.full_name, m.department,
                    COUNT(ir.id) AS total_loans,
                    SUM(CASE WHEN ir.status IN ('issued','overdue') THEN 1 ELSE 0 END) AS active_loans,
                    COALESCE(SUM(ir.fine_amount - ir.fine_paid), 0) AS unpaid_fines
             FROM members m
             LEFT JOIN issue_records ir ON ir.member_id = m.id AND ir.issue_date BETWEEN ? AND ?
             GROUP BY m.id,m.membership_no,m.enrollment_no,m.full_name,m.department
             ORDER BY total_loans DESC, m.full_name ASC"
        );
        $stmt->execute([$dateFrom, $dateTo]);
        foreach ($stmt->fetchAll() as $d) $rows[] = array_values($d);
        break;

    case 'reservations':
        $headers = ['Reservation Code', 'Book Title', 'Student', 'Requested Date', 'Queue #', 'Status', 'Expires At'];
        $stmt = $pdo->prepare(
            "SELECT r.reservation_code, b.title, m.full_name, DATE(r.reservation_date), r.queue_position, r.status, COALESCE(r.expires_at, '-')
             FROM reservations r
             INNER JOIN books b ON b.id = r.book_id
             INNER JOIN members m ON m.id = r.member_id
             WHERE DATE(r.reservation_date) BETWEEN ? AND ?
             ORDER BY r.reservation_date DESC"
        );
        $stmt->execute([$dateFrom, $dateTo]);
        foreach ($stmt->fetchAll() as $d) $rows[] = array_values($d);
        break;

    case 'fines':
        $headers = ['Payment Ref', 'Payment Date', 'Student', 'Loan Receipt', 'Method', 'Amount', 'Notes'];
        $stmt = $pdo->prepare(
            "SELECT fp.payment_ref, DATE(fp.payment_date), m.full_name, ir.receipt_no, fp.payment_method, fp.amount, COALESCE(fp.notes, '')
             FROM fine_payments fp
             INNER JOIN members m ON m.id = fp.member_id
             INNER JOIN issue_records ir ON ir.id = fp.issue_record_id
             WHERE DATE(fp.payment_date) BETWEEN ? AND ?
             ORDER BY fp.payment_date DESC"
        );
        $stmt->execute([$dateFrom, $dateTo]);
        foreach ($stmt->fetchAll() as $d) $rows[] = array_values($d);
        break;
}

if (($_GET['export'] ?? '') === 'csv') {
    streamCsvDownload('booknest_' . $reportType . '_' . date('Ymd') . '.csv', $headers, $rows);
}

$pageTitle  = 'Reports & Analytics';
$activeMenu = 'reports';
require dirname(__DIR__) . '/layouts/admin_layout_top.php';
?>

<div class="page-header no-print">
  <div>
    <h1>Library Reports</h1>
    <p class="page-subtitle">Generate printable reports or export spreadsheet-safe CSV datasets</p>
  </div>
  <div class="page-actions">
    <a href="<?= e(url('admin/reports.php?' . http_build_query(['type' => $reportType, 'from' => $dateFrom, 'to' => $dateTo, 'export' => 'csv']))) ?>" class="btn btn-secondary btn-sm">Download CSV</a>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print / Save PDF</button>
  </div>
</div>

<div class="panel no-print">
  <div class="filter-tabs" style="margin-bottom:16px;">
    <?php foreach ($reportTitles as $key => $label): ?>
      <a href="<?= e(url('admin/reports.php?type=' . $key . '&from=' . urlencode($dateFrom) . '&to=' . urlencode($dateTo))) ?>"
         class="filter-tab <?= $reportType === $key ? 'active' : '' ?>">
        <?= e(str_replace(' Report', '', $label)) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if (in_array($reportType, ['circulation', 'student_borr', 'reservations', 'fines'], true)): ?>
    <form method="get" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
      <input type="hidden" name="type" value="<?= e($reportType) ?>">
      <div class="form-group" style="margin-bottom:0;">
        <label for="rep-from">From Date</label>
        <input id="rep-from" type="date" name="from" class="form-control" value="<?= e($dateFrom) ?>">
      </div>
      <div class="form-group" style="margin-bottom:0;">
        <label for="rep-to">To Date</label>
        <input id="rep-to" type="date" name="to" class="form-control" value="<?= e($dateTo) ?>">
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Apply Date Range</button>
    </form>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-header">
    <div>
      <h2><?= e($reportTitles[$reportType]) ?></h2>
      <span class="text-muted tabular" style="font-size:0.8rem;">
        <?= e(setting('library_name')) ?> &middot; Generated <?= date('d M Y, h:i A') ?> &middot; <?= count($rows) ?> record(s)
      </span>
    </div>
  </div>

  <?php if (empty($rows)): ?>
    <?= renderEmptyState('No records in selected range', 'Try widening the date range or choosing another report.') ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <?php foreach ($headers as $h): ?><th><?= e($h) ?></th><?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <?php foreach ($r as $cell): ?>
                <td class="tabular"><?= e($cell) ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/layouts/admin_layout_bottom.php'; ?>
