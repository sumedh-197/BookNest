<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Library Rules';
$activeNav = 'rules';
require __DIR__ . '/layouts/public_header.php';
?>

<section class="section" style="padding-top:40px;">
  <div class="container">
    <div class="page-header">
      <div>
        <h1>Library Rules &amp; Circulation Policy</h1>
        <p class="page-subtitle">Current regulations configured for <?= e(setting('library_name')) ?></p>
      </div>
      <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Apply for Membership</a>
    </div>

    <div class="kpi-grid kpi-grid-3" style="margin-bottom:24px;">
      <div class="kpi-card">
        <span class="kpi-label">Maximum Issued Books</span>
        <span class="kpi-value"><?= e(setting('max_books_per_student', '3')) ?> Books</span>
        <span class="kpi-sub">Active simultaneously per student</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Standard Borrowing Duration</span>
        <span class="kpi-value"><?= e(setting('borrowing_duration_days', '14')) ?> Days</span>
        <span class="kpi-sub">Calculated automatically at issue</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Overdue Late Fine</span>
        <span class="kpi-value"><?= e(formatCurrency(setting('daily_overdue_fine', '2.00'))) ?> / Day</span>
        <span class="kpi-sub">Accrued past the due date</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Maximum Renewals</span>
        <span class="kpi-value"><?= e(setting('max_renewals', '2')) ?> Times</span>
        <span class="kpi-sub">Subject to librarian approval</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Renewal Extension Period</span>
        <span class="kpi-value"><?= e(setting('renewal_duration_days', '7')) ?> Days</span>
        <span class="kpi-sub">Added per approved renewal</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Reservation Hold Window</span>
        <span class="kpi-value"><?= e(setting('reservation_expiry_hours', '48')) ?> Hours</span>
        <span class="kpi-sub">To collect once marked ready</span>
      </div>
    </div>

    <div class="panel" style="padding:28px;">
      <h2 style="font-size:1.15rem;margin-bottom:16px;">General Guidelines &amp; Membership Terms</h2>
      <ol style="margin:0;padding-left:20px;display:grid;gap:12px;color:var(--text-secondary);">
        <li><strong>Membership Activation:</strong> All student registrations require verification of college enrollment credentials by the library administrator before borrowing privileges are activated.</li>
        <li><strong>Library Card Presentation:</strong> Students should carry their printed or digital BookNest Library Membership Card when issuing or returning physical books at the circulation desk.</li>
        <li><strong>Renewals:</strong> Books may be renewed online up to <?= e(setting('max_renewals', '2')) ?> times for <?= e(setting('renewal_duration_days', '7')) ?> days each, provided the book is not overdue and has no waiting reservations.</li>
        <li><strong>Reservation Queue:</strong> When all copies are issued, students are placed in a first-come, first-served waiting queue. Once a copy is returned and allocated, it must be collected within <?= e(setting('reservation_expiry_hours', '48')) ?> hours before passing to the next student.</li>
        <li><strong>Fines &amp; Book Care:</strong> Overdue fines of <?= e(formatCurrency(setting('daily_overdue_fine', '2.00'))) ?> per day are settled manually at the circulation counter (cash, UPI receipt, or challan). Damaged or lost volumes must be replaced or compensated per institutional norms.</li>
        <li><strong>Reading Room Conduct:</strong> Maintain quiet study etiquette, keep mobile devices on silent mode, and return reference volumes to designated sorting tables.</li>
      </ol>
    </div>
  </div>
</section>

<?php require __DIR__ . '/layouts/public_footer.php'; ?>
