<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$admin = requireAdmin();
$pdo   = getDB();
LibraryService::syncOverdueAndExpirations($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? '');
    $resId  = (int) ($_POST['reservation_id'] ?? 0);

    if ($action === 'mark_ready') {
        $result = LibraryService::markReservationReady($pdo, $resId, (int) $admin['id']);
        flash($result['ok'] ? 'success' : 'error', $result['message']);
    } elseif ($action === 'cancel') {
        $result = LibraryService::cancelReservation($pdo, $resId, (int) $admin['id'], null);
        flash($result['ok'] ? 'success' : 'error', $result['message']);
    } elseif ($action === 'issue_from_reservation') {
        $stmt = $pdo->prepare('SELECT id, book_id, member_id FROM reservations WHERE id = ? LIMIT 1');
        $stmt->execute([$resId]);
        $r = $stmt->fetch();
        if (!$r) {
            flash('error', 'Reservation not found.');
        } else {
            $result = LibraryService::issueBook($pdo, (int) $r['member_id'], (int) $r['book_id'], (int) $admin['id'], 'Issued from reservation queue', (int) $r['id']);
            flash($result['ok'] ? 'success' : 'error', $result['message']);
            if ($result['ok']) {
                redirect('admin/receipt.php?id=' . $result['issue_id']);
            }
        }
    }
    redirect('admin/reservations.php');
}

$status = (string) ($_GET['status'] ?? 'active');
$where = match ($status) {
    'waiting'   => "r.status = 'waiting'",
    'ready'     => "r.status = 'ready'",
    'fulfilled' => "r.status = 'fulfilled'",
    'closed'    => "r.status IN ('cancelled', 'expired')",
    'all'       => '1=1',
    default     => "r.status IN ('ready', 'waiting')",
};

$rows = $pdo->query(
    "SELECT r.*, b.title AS book_title, b.accession_no, b.available_copies,
            m.full_name AS member_name, m.membership_no
     FROM reservations r
     INNER JOIN books b ON b.id = r.book_id
     INNER JOIN members m ON m.id = r.member_id
     WHERE {$where}
     ORDER BY FIELD(r.status, 'ready', 'waiting', 'fulfilled', 'expired', 'cancelled'), r.queue_position ASC, r.reservation_date ASC"
)->fetchAll();

$pageTitle  = 'Reservation Queue';
$activeMenu = 'reservations';
require dirname(__DIR__) . '/layouts/admin_layout_top.php';
?>

<div class="page-header">
  <div>
    <h1>Reservation Management</h1>
    <p class="page-subtitle">FIFO queue allocation &middot; Collection hold window: <?= e(setting('reservation_expiry_hours', '48')) ?> hours</p>
  </div>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Reservations (<?= count($rows) ?>)</h2>
    <div class="filter-tabs">
      <a href="<?= e(url('admin/reservations.php?status=active')) ?>" class="filter-tab <?= $status === 'active' ? 'active' : '' ?>">Active Queue</a>
      <a href="<?= e(url('admin/reservations.php?status=ready')) ?>" class="filter-tab <?= $status === 'ready' ? 'active' : '' ?>">Ready</a>
      <a href="<?= e(url('admin/reservations.php?status=waiting')) ?>" class="filter-tab <?= $status === 'waiting' ? 'active' : '' ?>">Waiting</a>
      <a href="<?= e(url('admin/reservations.php?status=fulfilled')) ?>" class="filter-tab <?= $status === 'fulfilled' ? 'active' : '' ?>">Fulfilled</a>
      <a href="<?= e(url('admin/reservations.php?status=closed')) ?>" class="filter-tab <?= $status === 'closed' ? 'active' : '' ?>">Expired / Cancelled</a>
    </div>
  </div>

  <?php if (empty($rows)): ?>
    <?= renderEmptyState('No reservations in this view', 'Student book holds and waitlist requests will appear here.') ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Code</th>
            <th>Book</th>
            <th>Student</th>
            <th class="num text-right">Queue #</th>
            <th>Status &amp; Expiry</th>
            <th class="text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="mono"><?= e($r['reservation_code']) ?></td>
              <td>
                <strong><?= e($r['book_title']) ?></strong><br>
                <span class="text-muted tabular" style="font-size:0.78rem;"><?= e($r['accession_no']) ?> &middot; <?= (int) $r['available_copies'] ?> free copies</span>
              </td>
              <td>
                <a href="<?= e(url('admin/student-profile.php?id=' . $r['member_id'])) ?>" style="color:var(--text-primary);font-weight:600;"><?= e($r['member_name']) ?></a><br>
                <span class="text-muted mono" style="font-size:0.78rem;"><?= e($r['membership_no']) ?></span>
              </td>
              <td class="num text-right"><?= $r['status'] === 'waiting' ? '#' . (int) $r['queue_position'] : '—' ?></td>
              <td>
                <?= renderStatus($r['status']) ?>
                <?php if ($r['status'] === 'ready' && $r['expires_at']): ?>
                  <div class="text-muted tabular" style="font-size:0.76rem;">Expires <?= e(formatDateTime($r['expires_at'])) ?></div>
                <?php endif; ?>
              </td>
              <td class="text-right">
                <div class="table-actions">
                  <?php if ($r['status'] === 'ready'): ?>
                    <form method="post">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="issue_from_reservation">
                      <input type="hidden" name="reservation_id" value="<?= (int) $r['id'] ?>">
                      <button type="submit" class="btn btn-primary btn-sm">Issue Book</button>
                    </form>
                  <?php elseif ($r['status'] === 'waiting' && (int) $r['available_copies'] > 0): ?>
                    <form method="post">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="mark_ready">
                      <input type="hidden" name="reservation_id" value="<?= (int) $r['id'] ?>">
                      <button type="submit" class="btn btn-secondary btn-sm">Allocate Hold</button>
                    </form>
                  <?php endif; ?>
                  <?php if (in_array($r['status'], ['waiting', 'ready'], true)): ?>
                    <form method="post" data-confirm="Cancel reservation <?= e($r['reservation_code']) ?>?">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="cancel">
                      <input type="hidden" name="reservation_id" value="<?= (int) $r['id'] ?>">
                      <button type="submit" class="btn btn-ghost btn-sm text-danger">Cancel</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/layouts/admin_layout_bottom.php'; ?>
