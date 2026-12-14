<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$ctx    = requireStudent();
$user   = $ctx['user'];
$member = $ctx['member'];
$pdo    = getDB();
$memberId = (int) $member['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_reservation') {
    requireCsrf();
    $resId = (int) ($_POST['reservation_id'] ?? 0);
    // Strict ownership enforcement: restrictMemberId = $memberId
    $res = LibraryService::cancelReservation($pdo, $resId, (int) $user['id'], $memberId);
    flash($res['ok'] ? 'success' : 'error', $res['message']);
    redirect('student/reservations.php');
}

$stmt = $pdo->prepare(
    "SELECT r.*, b.title AS book_title, b.author, b.shelf_no
     FROM reservations r
     INNER JOIN books b ON b.id = r.book_id
     WHERE r.member_id = ?
     ORDER BY FIELD(r.status, 'ready', 'waiting', 'fulfilled', 'expired', 'cancelled'), r.reservation_date DESC"
);
$stmt->execute([$memberId]);
$reservations = $stmt->fetchAll();

$pageTitle  = 'My Reservations';
$activeMenu = 'reservations';
require dirname(__DIR__) . '/layouts/student_layout_top.php';
?>

<div class="page-header">
  <div>
    <h1>My Book Reservations</h1>
    <p class="page-subtitle">Track queue positions and pickup deadlines (<?= e(setting('reservation_expiry_hours', '48')) ?>-hour collection window)</p>
  </div>
  <a href="<?= e(url('student/books.php')) ?>" class="btn btn-primary btn-sm">Reserve Another Book</a>
</div>

<div class="panel">
  <?php if (empty($reservations)): ?>
    <?= renderEmptyState('No reservations found', 'Reserve books from the catalogue to hold available copies or join the waitlist.', 'Browse Books', url('student/books.php')) ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Code</th>
            <th>Book</th>
            <th>Requested</th>
            <th>Queue / Pickup Window</th>
            <th>Status</th>
            <th class="text-right">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($reservations as $r): ?>
            <tr>
              <td class="mono"><?= e($r['reservation_code']) ?></td>
              <td>
                <strong><?= e($r['book_title']) ?></strong><br>
                <span class="text-muted" style="font-size:0.8rem;"><?= e($r['author']) ?> &middot; Shelf <?= e($r['shelf_no']) ?></span>
              </td>
              <td class="tabular"><?= e(formatDateTime($r['reservation_date'])) ?></td>
              <td class="tabular">
                <?php if ($r['status'] === 'ready'): ?>
                  Collect before <strong><?= e(formatDateTime($r['expires_at'])) ?></strong>
                <?php elseif ($r['status'] === 'waiting'): ?>
                  Queue position <strong>#<?= (int) $r['queue_position'] ?></strong>
                <?php else: ?>
                  <span class="text-muted"><?= e($r['notes'] ?: '—') ?></span>
                <?php endif; ?>
              </td>
              <td><?= renderStatus($r['status']) ?></td>
              <td class="text-right">
                <?php if (in_array($r['status'], ['waiting', 'ready'], true)): ?>
                  <form method="post" data-confirm="Cancel reservation <?= e($r['reservation_code']) ?>?">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="cancel_reservation">
                    <input type="hidden" name="reservation_id" value="<?= (int) $r['id'] ?>">
                    <button type="submit" class="btn btn-ghost btn-sm text-danger">Cancel</button>
                  </form>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/layouts/student_layout_bottom.php'; ?>
