<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pageTitle  = 'Dashboard';
$activeMenu = 'dashboard';
require dirname(__DIR__) . '/layouts/admin_layout_top.php';

$pdo = getDB();

// Core live database KPIs (all 11 required metrics)
$kpi = [
    'total_titles'       => (int) $pdo->query("SELECT COUNT(*) FROM books WHERE status = 'active'")->fetchColumn(),
    'total_copies'       => (int) $pdo->query("SELECT COALESCE(SUM(total_copies), 0) FROM books WHERE status = 'active'")->fetchColumn(),
    'available_books'    => (int) $pdo->query("SELECT COALESCE(SUM(available_copies), 0) FROM books WHERE status = 'active'")->fetchColumn(),
    'issued_books'       => (int) $pdo->query("SELECT COUNT(*) FROM issue_records WHERE status IN ('issued', 'overdue')")->fetchColumn(),
    'returned_books'     => (int) $pdo->query("SELECT COUNT(*) FROM issue_records WHERE status = 'returned'")->fetchColumn(),
    'overdue_books'      => (int) $pdo->query("SELECT COUNT(*) FROM issue_records WHERE status = 'overdue'")->fetchColumn(),
    'registered_students'=> (int) $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn(),
    'pending_students'   => (int) $pdo->query("SELECT COUNT(*) FROM members WHERE membership_status = 'pending'")->fetchColumn(),
    'active_reservations'=> (int) $pdo->query("SELECT COUNT(*) FROM reservations WHERE status IN ('waiting', 'ready')")->fetchColumn(),
    'outstanding_fines'  => (float) $pdo->query("SELECT COALESCE(SUM(fine_amount - fine_paid), 0) FROM issue_records WHERE fine_status IN ('unpaid', 'partial')")->fetchColumn(),
    'collected_fines'    => (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fine_payments")->fetchColumn(),
];

// Monthly Issue & Return Analytics (Last 6 months from real issue_records)
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("first day of -{$i} months"));
    $months[$ym] = [
        'label'    => date('M Y', strtotime($ym . '-01')),
        'issued'   => 0,
        'returned' => 0,
    ];
}

$issueMonthly = $pdo->query(
    "SELECT DATE_FORMAT(issue_date, '%Y-%m') AS ym, COUNT(*) AS cnt
     FROM issue_records
     WHERE issue_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY ym"
)->fetchAll();
foreach ($issueMonthly as $row) {
    if (isset($months[$row['ym']])) {
        $months[$row['ym']]['issued'] = (int) $row['cnt'];
    }
}

$returnMonthly = $pdo->query(
    "SELECT DATE_FORMAT(return_date, '%Y-%m') AS ym, COUNT(*) AS cnt
     FROM issue_records
     WHERE return_date IS NOT NULL AND return_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY ym"
)->fetchAll();
foreach ($returnMonthly as $row) {
    if (isset($months[$row['ym']])) {
        $months[$row['ym']]['returned'] = (int) $row['cnt'];
    }
}

$chartLabels   = array_column($months, 'label');
$chartIssued   = array_column($months, 'issued');
$chartReturned = array_column($months, 'returned');

$barChartData = json_encode([
    'type'     => 'bar',
    'labels'   => $chartLabels,
    'issued'   => $chartIssued,
    'returned' => $chartReturned,
], JSON_THROW_ON_ERROR);

$lineChartData = json_encode([
    'type'     => 'line',
    'labels'   => $chartLabels,
    'issued'   => $chartIssued,
    'returned' => $chartReturned,
], JSON_THROW_ON_ERROR);

// Recent activities
$activities = $pdo->query(
    'SELECT a.*, u.full_name AS actor_name
     FROM activity_logs a
     LEFT JOIN users u ON u.id = a.user_id
     ORDER BY a.created_at DESC
     LIMIT 8'
)->fetchAll();

// Overdue spotlight
$overdueList = $pdo->query(
    "SELECT ir.id, ir.receipt_no, ir.due_date, ir.fine_amount, ir.fine_paid,
            b.title AS book_title, m.full_name AS member_name, m.membership_no
     FROM issue_records ir
     INNER JOIN books b ON b.id = ir.book_id
     INNER JOIN members m ON m.id = ir.member_id
     WHERE ir.status = 'overdue'
     ORDER BY ir.due_date ASC
     LIMIT 5"
)->fetchAll();

// Pending registrations
$pendingMembers = $pdo->query(
    "SELECT id, membership_no, enrollment_no, full_name, department, created_at
     FROM members
     WHERE membership_status = 'pending'
     ORDER BY created_at ASC
     LIMIT 5"
)->fetchAll();
?>

<div class="page-header">
  <div>
    <h1>Library Overview</h1>
    <p class="page-subtitle"><?= e(setting('library_name')) ?> &middot; Real-time circulation &amp; inventory metrics</p>
  </div>
  <div class="page-actions">
    <a href="<?= e(url('admin/issue-return.php')) ?>" class="btn btn-primary btn-sm">Issue / Return Book</a>
    <a href="<?= e(url('admin/books.php?new=1')) ?>" class="btn btn-secondary btn-sm">Add Book</a>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi-card">
    <span class="kpi-label">Book Titles / Total Copies</span>
    <span class="kpi-value"><?= number_format($kpi['total_titles']) ?> <span class="text-muted" style="font-size:0.95rem;font-weight:500;">/ <?= number_format($kpi['total_copies']) ?></span></span>
    <span class="kpi-sub tabular"><?= number_format($kpi['available_books']) ?> copies currently available</span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Active Issued Books</span>
    <span class="kpi-value"><?= number_format($kpi['issued_books']) ?></span>
    <span class="kpi-sub tabular"><?= number_format($kpi['returned_books']) ?> returned &middot; <span class="<?= $kpi['overdue_books'] > 0 ? 'text-danger' : '' ?>"><?= number_format($kpi['overdue_books']) ?> overdue</span></span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Registered Students</span>
    <span class="kpi-value"><?= number_format($kpi['registered_students']) ?></span>
    <span class="kpi-sub tabular"><?= number_format($kpi['pending_students']) ?> pending approval &middot; <?= number_format($kpi['active_reservations']) ?> active reservations</span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Fine Collection</span>
    <span class="kpi-value"><?= e(formatCurrency($kpi['collected_fines'])) ?></span>
    <span class="kpi-sub tabular <?= $kpi['outstanding_fines'] > 0 ? 'text-danger' : '' ?>">Outstanding: <?= e(formatCurrency($kpi['outstanding_fines'])) ?></span>
  </div>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <div class="panel" style="margin-bottom:0;">
    <div class="panel-header">
      <h2>Monthly Circulation Volume</h2>
      <div class="chart-legend">
        <span><i class="legend-swatch" style="background:var(--accent);"></i>Issued</span>
        <span><i class="legend-swatch" style="background:var(--text-primary);"></i>Returned</span>
      </div>
    </div>
    <div class="chart-container">
      <canvas class="chart-canvas" data-chart="<?= e($barChartData) ?>" aria-label="Monthly issued and returned books bar chart"></canvas>
    </div>
  </div>

  <div class="panel" style="margin-bottom:0;">
    <div class="panel-header">
      <h2>Circulation Trend (6 Months)</h2>
      <div class="chart-legend">
        <span><i class="legend-swatch" style="background:var(--accent);"></i>Issued</span>
        <span><i class="legend-swatch" style="background:var(--text-primary);"></i>Returned</span>
      </div>
    </div>
    <div class="chart-container">
      <canvas class="chart-canvas" data-chart="<?= e($lineChartData) ?>" aria-label="Monthly circulation trend line chart"></canvas>
    </div>
  </div>
</div>

<div class="grid-sidebar">
  <div>
    <div class="panel">
      <div class="panel-header">
        <h2>Overdue Books Requiring Attention</h2>
        <a href="<?= e(url('admin/issue-return.php?status=overdue')) ?>" class="btn btn-ghost btn-sm">View All</a>
      </div>
      <?php if (empty($overdueList)): ?>
        <?= renderEmptyState('No overdue books', 'All active loans are currently within their due dates.') ?>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Book &amp; Student</th>
                <th>Due Date</th>
                <th class="num text-right">Balance Fine</th>
                <th class="text-right">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($overdueList as $row):
                $bal = max(0, (float) $row['fine_amount'] - (float) $row['fine_paid']);
              ?>
                <tr>
                  <td>
                    <strong><?= e($row['book_title']) ?></strong><br>
                    <span class="text-muted" style="font-size:0.8rem;"><?= e($row['member_name']) ?> &middot; <span class="mono"><?= e($row['membership_no']) ?></span></span>
                  </td>
                  <td class="tabular text-danger"><?= e(formatDate($row['due_date'])) ?></td>
                  <td class="num text-right text-danger"><?= e(formatCurrency($bal)) ?></td>
                  <td class="text-right">
                    <a href="<?= e(url('admin/issue-return.php?status=overdue')) ?>" class="btn btn-secondary btn-sm">Return</a>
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
        <h2>Pending Student Registrations</h2>
        <a href="<?= e(url('admin/students.php?status=pending')) ?>" class="btn btn-ghost btn-sm">Manage Queue</a>
      </div>
      <?php if (empty($pendingMembers)): ?>
        <?= renderEmptyState('No pending registrations', 'All student applications have been reviewed.') ?>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Student</th>
                <th>Enrollment No</th>
                <th>Department</th>
                <th class="text-right">Review</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($pendingMembers as $pm): ?>
                <tr>
                  <td><strong><?= e($pm['full_name']) ?></strong></td>
                  <td class="mono"><?= e($pm['enrollment_no']) ?></td>
                  <td><?= e($pm['department']) ?></td>
                  <td class="text-right">
                    <a href="<?= e(url('admin/students.php?status=pending')) ?>" class="btn btn-primary btn-sm">Review</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header">
      <h2>Recent Activity</h2>
    </div>
    <?php if (empty($activities)): ?>
      <?= renderEmptyState('No recent activity', 'Library events will appear here automatically.') ?>
    <?php else: ?>
      <ul class="activity-list">
        <?php foreach ($activities as $act): ?>
          <li class="activity-item">
            <span class="activity-desc"><?= e($act['description']) ?></span>
            <span class="activity-time tabular">
              <?= e($act['actor_name'] ?: 'System') ?> &middot; <?= e(formatDateTime($act['created_at'])) ?>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/admin_layout_bottom.php'; ?>
