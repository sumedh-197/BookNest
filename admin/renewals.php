<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$admin = requireAdmin();
$pdo   = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $renewalId = (int) ($_POST['renewal_id'] ?? 0);
    $decision  = (string) ($_POST['decision'] ?? '');
    $notes     = cleanText($_POST['admin_notes'] ?? '', 255);

    $res = LibraryService::reviewRenewal($pdo, $renewalId, $decision, (int) $admin['id'], $notes);
    flash($res['ok'] ? 'success' : 'error', $res['message']);
    redirect('admin/renewals.php');
}

$status = (string) ($_GET['status'] ?? 'pending');
$where  = in_array($status, ['pending', 'approved', 'rejected'], true) ? "rr.status = " . $pdo->quote($status) : '1=1';

$rows = $pdo->query(
    "SELECT rr.*, ir.receipt_no, ir.renewal_count, b.title AS book_title,
            m.full_name AS member_name, m.membership_no
     FROM renewal_requests rr
     INNER JOIN issue_records ir ON ir.id = rr.issue_record_id
     INNER JOIN books b ON b.id = ir.book_id
     INNER JOIN members m ON m.id = rr.member_id
     WHERE {$where}
     ORDER BY FIELD(rr.status, 'pending', 'approved', 'rejected'), rr.created_at DESC"
)->fetchAll();

$maxRenewals = (int) setting('max_renewals', '2');

$pageTitle  = 'Renewal Requests';
$activeMenu = 'renewals';
require dirname(__DIR__) . '/layouts/admin_layout_top.php';
?>

<div class="page-header">
  <div>
    <h1>Renewal Requests</h1>
    <p class="page-subtitle">Policy: up to <?= $maxRenewals ?> renewals (+<?= e(setting('renewal_duration_days', '7')) ?> days each)</p>
  </div>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Requests (<?= count($rows) ?>)</h2>
    <div class="filter-tabs">
      <a href="<?= e(url('admin/renewals.php?status=pending')) ?>" class="filter-tab <?= $status === 'pending' ? 'active' : '' ?>">Pending</a>
      <a href="<?= e(url('admin/renewals.php?status=approved')) ?>" class="filter-tab <?= $status === 'approved' ? 'active' : '' ?>">Approved</a>
      <a href="<?= e(url('admin/renewals.php?status=rejected')) ?>" class="filter-tab <?= $status === 'rejected' ? 'active' : '' ?>">Rejected</a>
      <a href="<?= e(url('admin/renewals.php?status=all')) ?>" class="filter-tab <?= $status === 'all' ? 'active' : '' ?>">All</a>
    </div>
  </div>

  <?php if (empty($rows)): ?>
    <?= renderEmptyState('No renewal requests found', 'Student loan extension requests will appear here for review.') ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Book &amp; Student</th>
            <th>Current &rarr; Proposed Due</th>
            <th class="num text-right">Renewals Used</th>
            <th>Reason</th>
            <th>Status</th>
            <th class="text-right">Decision</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td>
                <strong><?= e($r['book_title']) ?></strong><br>
                <span class="text-muted" style="font-size:0.8rem;"><?= e($r['member_name']) ?> &middot; <span class="mono"><?= e($r['receipt_no']) ?></span></span>
              </td>
              <td class="tabular">
                <?= e(formatDate($r['current_due_date'])) ?> &rarr; <strong><?= e(formatDate($r['proposed_due_date'])) ?></strong>
              </td>
              <td class="num text-right"><?= (int) $r['renewal_count'] ?> / <?= $maxRenewals ?></td>
              <td style="max-width:220px;"><?= e($r['reason'] ?: '—') ?></td>
              <td><?= renderStatus($r['status']) ?></td>
              <td class="text-right">
                <?php if ($r['status'] === 'pending'): ?>
                  <div class="table-actions">
                    <form method="post">
                      <?= csrfField() ?>
                      <input type="hidden" name="renewal_id" value="<?= (int) $r['id'] ?>">
                      <input type="hidden" name="decision" value="approved">
                      <button type="submit" class="btn btn-success btn-sm">Approve</button>
                    </form>
                    <form method="post" data-confirm="Reject this renewal request?">
                      <?= csrfField() ?>
                      <input type="hidden" name="renewal_id" value="<?= (int) $r['id'] ?>">
                      <input type="hidden" name="decision" value="rejected">
                      <button type="submit" class="btn btn-ghost btn-sm text-danger">Reject</button>
                    </form>
                  </div>
                <?php else: ?>
                  <span class="text-muted tabular" style="font-size:0.8rem;"><?= e(formatDateTime($r['reviewed_at'])) ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/layouts/admin_layout_bottom.php'; ?>
