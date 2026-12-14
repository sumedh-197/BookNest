<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$ctx    = requireStudent();
$user   = $ctx['user'];
$member = $ctx['member'];
$pdo    = getDB();
$memberId = (int) $member['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'request_renewal') {
    requireCsrf();
    $issueId = (int) ($_POST['issue_record_id'] ?? 0);
    $reason  = cleanText($_POST['reason'] ?? '', 255);
    $res = LibraryService::requestRenewal($pdo, $issueId, $memberId, (int) $user['id'], $reason);
    flash($res['ok'] ? 'success' : 'error', $res['message']);
    redirect('student/issued-books.php');
}

$maxRenewals = (int) setting('max_renewals', '2');
$renewalDays = (int) setting('renewal_duration_days', '7');

$activeStmt = $pdo->prepare(
    "SELECT ir.*, b.title AS book_title, b.author, b.accession_no,
            (SELECT COUNT(*) FROM renewal_requests rr WHERE rr.issue_record_id = ir.id AND rr.status = 'pending') AS pending_renewal
     FROM issue_records ir
     INNER JOIN books b ON b.id = ir.book_id
     WHERE ir.member_id = ? AND ir.status IN ('issued', 'overdue')
     ORDER BY ir.due_date ASC"
);
$activeStmt->execute([$memberId]);
$activeLoans = $activeStmt->fetchAll();

$historyStmt = $pdo->prepare(
    "SELECT ir.*, b.title AS book_title, b.author
     FROM issue_records ir
     INNER JOIN books b ON b.id = ir.book_id
     WHERE ir.member_id = ? AND ir.status IN ('returned', 'lost')
     ORDER BY ir.return_date DESC, ir.id DESC"
);
$historyStmt->execute([$memberId]);
$history = $historyStmt->fetchAll();

$renewalsStmt = $pdo->prepare(
    "SELECT rr.*, b.title AS book_title, ir.receipt_no
     FROM renewal_requests rr
     INNER JOIN issue_records ir ON ir.id = rr.issue_record_id
     INNER JOIN books b ON b.id = ir.book_id
     WHERE rr.member_id = ?
     ORDER BY rr.created_at DESC"
);
$renewalsStmt->execute([$memberId]);
$renewals = $renewalsStmt->fetchAll();

$pageTitle  = 'My Books & Borrowing History';
$activeMenu = 'issued';
require dirname(__DIR__) . '/layouts/student_layout_top.php';
?>

<div class="page-header">
  <div>
    <h1>My Issued Books &amp; Borrowing History</h1>
    <p class="page-subtitle">Renewals extend due dates by <?= $renewalDays ?> days (max <?= $maxRenewals ?> renewals per book)</p>
  </div>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Currently Issued &amp; Overdue Books (<?= count($activeLoans) ?>)</h2>
  </div>

  <?php if (empty($activeLoans)): ?>
    <?= renderEmptyState('No books currently checked out', 'Visit the catalogue to reserve your next textbook.', 'Browse Books', url('student/books.php')) ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Book</th>
            <th>Issued / Due</th>
            <th>Remaining</th>
            <th class="num text-right">Renewals</th>
            <th>Status</th>
            <th>Request Renewal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($activeLoans as $loan):
            $daysLeft = daysUntil($loan['due_date']);
            $canRenew = $loan['status'] === 'issued'
                && (int) $loan['renewal_count'] < $maxRenewals
                && (int) $loan['pending_renewal'] === 0;
          ?>
            <tr>
              <td>
                <strong><?= e($loan['book_title']) ?></strong><br>
                <span class="text-muted mono" style="font-size:0.78rem;"><?= e($loan['receipt_no']) ?> &middot; <?= e($loan['accession_no']) ?></span>
              </td>
              <td class="tabular" style="font-size:0.84rem;">
                <?= e(formatDate($loan['issue_date'])) ?><br>
                <strong>Due <?= e(formatDate($loan['due_date'])) ?></strong>
              </td>
              <td class="tabular">
                <?php if ($daysLeft < 0): ?>
                  <span class="text-danger"><strong><?= abs($daysLeft) ?>d overdue</strong></span>
                <?php elseif ($daysLeft === 0): ?>
                  <span class="text-warning"><strong>Due today</strong></span>
                <?php else: ?>
                  <span class="text-success"><?= $daysLeft ?>d left</span>
                <?php endif; ?>
              </td>
              <td class="num text-right"><?= (int) $loan['renewal_count'] ?> / <?= $maxRenewals ?></td>
              <td><?= renderStatus($loan['status']) ?></td>
              <td>
                <?php if ($canRenew): ?>
                  <form method="post" style="display:flex;gap:6px;align-items:center;">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="request_renewal">
                    <input type="hidden" name="issue_record_id" value="<?= (int) $loan['id'] ?>">
                    <input type="text" name="reason" class="form-control" style="max-width:170px;min-height:34px;" placeholder="Optional reason">
                    <button type="submit" class="btn btn-primary btn-sm">Request +<?= $renewalDays ?>d</button>
                  </form>
                <?php elseif ((int) $loan['pending_renewal'] > 0): ?>
                  <span class="status-text status-warning">Pending Approval</span>
                <?php elseif ($loan['status'] === 'overdue'): ?>
                  <span class="text-muted" style="font-size:0.8rem;">Overdue — return at desk</span>
                <?php else: ?>
                  <span class="text-muted" style="font-size:0.8rem;">Max limit reached</span>
                <?php endif; ?>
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
    <h2>Renewal Requests Status</h2>
  </div>
  <?php if (empty($renewals)): ?>
    <?= renderEmptyState('No renewal requests submitted', 'Your loan renewal requests and librarian decisions will be tracked here.') ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Book</th>
            <th>Current &rarr; Proposed Due</th>
            <th>Status</th>
            <th>Librarian Notes</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($renewals as $rr): ?>
            <tr>
              <td><strong><?= e($rr['book_title']) ?></strong> <span class="text-muted mono" style="font-size:0.78rem;">(<?= e($rr['receipt_no']) ?>)</span></td>
              <td class="tabular"><?= e(formatDate($rr['current_due_date'])) ?> &rarr; <?= e(formatDate($rr['proposed_due_date'])) ?></td>
              <td><?= renderStatus($rr['status']) ?></td>
              <td><?= e($rr['admin_notes'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Complete Borrowing History (<?= count($history) ?>)</h2>
  </div>
  <?php if (empty($history)): ?>
    <?= renderEmptyState('No returned books yet', 'Returned books will be archived here for your academic record.') ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Receipt</th>
            <th>Book</th>
            <th>Issued</th>
            <th>Returned</th>
            <th class="num text-right">Fine</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($history as $h): ?>
            <tr>
              <td class="mono"><?= e($h['receipt_no']) ?></td>
              <td><strong><?= e($h['book_title']) ?></strong></td>
              <td class="tabular"><?= e(formatDate($h['issue_date'])) ?></td>
              <td class="tabular"><?= e(formatDate($h['return_date'])) ?></td>
              <td class="num text-right"><?= (float) $h['fine_amount'] > 0 ? e(formatCurrency($h['fine_amount'])) : '—' ?></td>
              <td><?= renderStatus($h['status']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/layouts/student_layout_bottom.php'; ?>
