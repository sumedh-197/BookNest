<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = getDB();
$bookId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT b.*, GREATEST(0,b.available_copies-(SELECT COUNT(*) FROM reservations h WHERE h.book_id=b.id AND h.status='ready' AND h.expires_at>NOW())) AS free_copies, c.name AS category_name
     FROM books b
     INNER JOIN categories c ON c.id = b.category_id
     WHERE b.id = ? AND b.status = 'active'
     LIMIT 1"
);
$stmt->execute([$bookId]);
$book = $stmt->fetch();

if (!$book) {
    flash('warning', 'The requested book could not be found.');
    redirect('catalogue.php');
}

// Handle direct reservation POST from an authenticated Student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reserve') {
    requireCsrf();
    $member = currentMember();
    $user = currentUser();
    if (!$member || !$user) {
        flash('warning', 'Please sign in as an active student to reserve books.');
        redirect('login.php');
    }
    $result = LibraryService::reserveBook($pdo, (int) $member['id'], $bookId, (int) $user['id']);
    flash($result['ok'] ? 'success' : 'error', $result['message']);
    redirect('book-details.php?id=' . $bookId);
}

$waitingCountStmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE book_id = ? AND status = 'waiting'");
$waitingCountStmt->execute([$bookId]);
$waitingCount = (int) $waitingCountStmt->fetchColumn();

$relatedStmt = $pdo->prepare(
    "SELECT b.*, GREATEST(0,b.available_copies-(SELECT COUNT(*) FROM reservations h WHERE h.book_id=b.id AND h.status='ready' AND h.expires_at>NOW())) AS free_copies, c.name AS category_name
     FROM books b
     INNER JOIN categories c ON c.id = b.category_id
     WHERE b.category_id = ? AND b.id <> ? AND b.status = 'active'
     ORDER BY b.available_copies DESC, b.title ASC
     LIMIT 4"
);
$relatedStmt->execute([(int) $book['category_id'], $bookId]);
$relatedBooks = $relatedStmt->fetchAll();

$pageTitle = $book['title'];
$activeNav = 'catalogue';
require __DIR__ . '/layouts/public_header.php';
?>

<section class="section" style="padding-top:36px;">
  <div class="container">
    <div style="margin-bottom:20px;font-size:0.875rem;">
      <a href="<?= e(url('catalogue.php')) ?>">&larr; Back to Book Catalogue</a>
    </div>

    <div class="panel" style="padding:28px;">
      <div style="display:grid;grid-template-columns:240px 1fr;gap:32px;align-items:start;" class="book-detail-layout">
        <div>
          <?= renderBookCover($book, 'cover-lg') ?>
        </div>
        <div>
          <div class="book-card-meta" style="margin-bottom:8px;font-size:0.85rem;">
            <span><?= e($book['category_name']) ?></span>
            <span>&middot;</span>
            <span class="mono">Accession <?= e($book['accession_no']) ?></span>
            <span>&middot;</span>
            <span class="mono">Shelf <?= e($book['shelf_no']) ?></span>
          </div>
          <h1 style="font-size:1.75rem;margin-bottom:8px;"><?= e($book['title']) ?></h1>
          <p class="text-secondary" style="font-size:1rem;margin-bottom:18px;">by <strong><?= e($book['author']) ?></strong></p>

          <p style="margin-bottom:24px;color:var(--text-secondary);max-width:68ch;">
            <?= nl2br(e($book['description'] ?: 'No synopsis provided for this title.')) ?>
          </p>

          <div class="kpi-grid kpi-grid-3" style="margin-bottom:22px;">
            <div class="kpi-card">
              <span class="kpi-label">Availability</span>
              <span class="kpi-value" style="font-size:1.25rem;">
                <?= (int) ($book['free_copies'] ?? $book['available_copies']) ?> / <?= (int) $book['total_copies'] ?>
              </span>
              <span class="kpi-sub">
                <?= (int) ($book['free_copies'] ?? $book['available_copies']) > 0 ? 'Copies on shelf' : ($waitingCount . ' waiting in queue') ?>
              </span>
            </div>
            <div class="kpi-card">
              <span class="kpi-label">ISBN</span>
              <span class="kpi-value mono" style="font-size:1rem;"><?= e($book['isbn']) ?></span>
              <span class="kpi-sub"><?= e($book['edition'] ?: 'Standard Edition') ?></span>
            </div>
            <div class="kpi-card">
              <span class="kpi-label">Publisher &amp; Year</span>
              <span class="kpi-value" style="font-size:1rem;"><?= e($book['publisher'] ?: '—') ?></span>
              <span class="kpi-sub tabular"><?= e($book['publication_year'] ?: '—') ?> &middot; <?= e($book['language']) ?><?= $book['pages'] ? ' · ' . (int) $book['pages'] . ' pp.' : '' ?></span>
            </div>
          </div>

          <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
            <?php if (isStudent()): ?>
              <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="reserve">
                <button type="submit" class="btn btn-primary">
                  <?= (int) ($book['free_copies'] ?? $book['available_copies']) > 0 ? 'Reserve for Pickup' : 'Join Waiting Queue' ?>
                </button>
              </form>
              <a href="<?= e(url('student/books.php')) ?>" class="btn btn-secondary">Student Catalogue</a>
            <?php elseif (isAdmin()): ?>
              <a href="<?= e(url('admin/issue-return.php?book_id=' . $book['id'])) ?>" class="btn btn-primary">Issue This Book</a>
              <a href="<?= e(url('admin/books.php?edit=' . $book['id'])) ?>" class="btn btn-secondary">Edit Record</a>
            <?php else: ?>
              <a href="<?= e(url('login.php')) ?>" class="btn btn-primary">Student Sign In to Reserve</a>
              <a href="<?= e(url('register.php')) ?>" class="btn btn-secondary">Register Account</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <?php if (!empty($relatedBooks)): ?>
      <div style="margin-top:40px;">
        <h2 style="font-size:1.3rem;margin-bottom:18px;">Related Titles in <?= e($book['category_name']) ?></h2>
        <div class="book-grid">
          <?php foreach ($relatedBooks as $rel): ?>
            <article class="book-card">
              <a href="<?= e(url('book-details.php?id=' . $rel['id'])) ?>" class="book-card-media">
                <?= renderBookCover($rel) ?>
              </a>
              <div class="book-card-body">
                <a href="<?= e(url('book-details.php?id=' . $rel['id'])) ?>" class="book-card-title"><?= e($rel['title']) ?></a>
                <div class="book-card-author truncate"><?= e($rel['author']) ?></div>
                <div class="book-card-footer">
                  <span class="status-text <?= (int) ($rel['free_copies'] ?? $rel['available_copies']) > 0 ? 'status-success' : 'status-warning' ?> tabular">
                    <?= (int) ($rel['free_copies'] ?? $rel['available_copies']) > 0 ? (int) ($rel['free_copies'] ?? $rel['available_copies']) . ' available' : 'No free copies' ?>
                  </span>
                  <a href="<?= e(url('book-details.php?id=' . $rel['id'])) ?>">View &rarr;</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<style>
@media (max-width: 760px) {
  .book-detail-layout { grid-template-columns: 1fr !important; }
}
</style>

<?php require __DIR__ . '/layouts/public_footer.php'; ?>
