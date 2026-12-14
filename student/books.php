<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$ctx    = requireStudent();
$user   = $ctx['user'];
$member = $ctx['member'];
$pdo    = getDB();
$memberId = (int) $member['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reserve_book') {
    requireCsrf();
    $bookId = (int) ($_POST['book_id'] ?? 0);
    $res = LibraryService::reserveBook($pdo, $memberId, $bookId, (int) $user['id']);
    flash($res['ok'] ? 'success' : 'error', $res['message']);
    redirect('student/books.php?' . http_build_query($_GET));
}

$q            = trim((string) ($_GET['q'] ?? ''));
$author       = trim((string) ($_GET['author'] ?? ''));
$categoryId   = (int) ($_GET['category'] ?? 0);
$availability = (string) ($_GET['availability'] ?? 'all');
$page         = max(1, (int) ($_GET['page'] ?? 1));
$perPage      = 12;

$where  = ["b.status = 'active'"];
$params = [];

if ($q !== '') {
    $where[] = '(b.title LIKE ? OR b.isbn LIKE ? OR b.accession_no LIKE ? OR b.author LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($author !== '') {
    $where[] = 'b.author LIKE ?';
    $params[] = '%' . $author . '%';
}
if ($categoryId > 0) {
    $where[] = 'b.category_id = ?';
    $params[] = $categoryId;
}
if ($availability === 'available') {
    $where[] = "GREATEST(0,b.available_copies-(SELECT COUNT(*) FROM reservations h WHERE h.book_id=b.id AND h.status='ready' AND h.expires_at>NOW())) > 0";
} elseif ($availability === 'issued') {
    $where[] = "GREATEST(0,b.available_copies-(SELECT COUNT(*) FROM reservations h WHERE h.book_id=b.id AND h.status='ready' AND h.expires_at>NOW())) = 0";
}

$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM books b WHERE {$whereSql}");
$countStmt->execute($params);
$totalBooks = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalBooks / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT b.*, GREATEST(0,b.available_copies-(SELECT COUNT(*) FROM reservations h WHERE h.book_id=b.id AND h.status='ready' AND h.expires_at>NOW())) AS free_copies, c.name AS category_name,
            (SELECT COUNT(*) FROM issue_records ir WHERE ir.book_id = b.id AND ir.member_id = ? AND ir.status IN ('issued', 'overdue')) AS my_issued,
            (SELECT COUNT(*) FROM reservations r WHERE r.book_id = b.id AND r.member_id = ? AND r.status IN ('waiting', 'ready')) AS my_reserved
     FROM books b
     INNER JOIN categories c ON c.id = b.category_id
     WHERE {$whereSql}
     ORDER BY b.title ASC
     LIMIT {$perPage} OFFSET {$offset}"
);
$stmt->execute(array_merge([$memberId, $memberId], $params));
$books = $stmt->fetchAll();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$pageTitle  = 'Browse Books';
$activeMenu = 'books';
require dirname(__DIR__) . '/layouts/student_layout_top.php';
?>

<div class="page-header">
  <div>
    <h1>Browse Library Catalogue</h1>
    <p class="page-subtitle tabular"><?= number_format($totalBooks) ?> books available to explore and reserve</p>
  </div>
</div>

<form method="get" class="panel">
  <div class="form-grid-3" style="grid-template-columns:1.5fr 1fr 1fr 1fr auto;align-items:end;">
    <div class="form-group">
      <label for="sb-q">Title / ISBN / Keyword</label>
      <input id="sb-q" type="search" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Search books…">
    </div>
    <div class="form-group">
      <label for="sb-author">Author</label>
      <input id="sb-author" type="text" name="author" class="form-control" value="<?= e($author) ?>" placeholder="Filter by author…">
    </div>
    <div class="form-group">
      <label for="sb-cat">Category</label>
      <select id="sb-cat" name="category" class="form-control">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label for="sb-avail">Availability</label>
      <select id="sb-avail" name="availability" class="form-control">
        <option value="all" <?= $availability === 'all' ? 'selected' : '' ?>>All</option>
        <option value="available" <?= $availability === 'available' ? 'selected' : '' ?>>Available Now</option>
        <option value="issued" <?= $availability === 'issued' ? 'selected' : '' ?>>Waitlist Only</option>
      </select>
    </div>
    <div style="display:flex;gap:8px;">
      <button type="submit" class="btn btn-primary">Filter</button>
      <?php if ($q !== '' || $author !== '' || $categoryId > 0 || $availability !== 'all'): ?>
        <a href="<?= e(url('student/books.php')) ?>" class="btn btn-secondary">Reset</a>
      <?php endif; ?>
    </div>
  </div>
</form>

<?php if (empty($books)): ?>
  <div class="panel">
    <?= renderEmptyState('No books matched your search', 'Clear filters or try searching by a broader topic.', 'Reset Filters', url('student/books.php')) ?>
  </div>
<?php else: ?>
  <div class="book-grid">
    <?php foreach ($books as $book): ?>
      <article class="book-card">
        <a href="<?= e(url('book-details.php?id=' . $book['id'])) ?>" class="book-card-media">
          <?= renderBookCover($book) ?>
        </a>
        <div class="book-card-body">
          <div class="book-card-meta">
            <span><?= e($book['category_name']) ?></span>
            <span>&middot;</span>
            <span class="mono">Shelf <?= e($book['shelf_no']) ?></span>
          </div>
          <a href="<?= e(url('book-details.php?id=' . $book['id'])) ?>" class="book-card-title"><?= e($book['title']) ?></a>
          <div class="book-card-author truncate"><?= e($book['author']) ?></div>
          <div style="font-size:0.8rem;margin-top:4px;">
            <?php if ((int) ($book['free_copies'] ?? $book['available_copies']) > 0): ?>
              <span class="status-text status-success tabular"><?= (int) ($book['free_copies'] ?? $book['available_copies']) ?> / <?= (int) $book['total_copies'] ?> copies free</span>
            <?php else: ?>
              <span class="status-text status-warning">0 copies free (Queue open)</span>
            <?php endif; ?>
          </div>
          <div class="book-card-footer">
            <?php if ((int) $book['my_issued'] > 0): ?>
              <span class="status-text status-indigo">Currently Issued</span>
            <?php elseif ((int) $book['my_reserved'] > 0): ?>
              <span class="status-text status-warning">Already Reserved</span>
            <?php else: ?>
              <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="reserve_book">
                <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
                <button type="submit" class="btn btn-primary btn-sm">
                  <?= (int) ($book['free_copies'] ?? $book['available_copies']) > 0 ? 'Reserve' : 'Join Queue' ?>
                </button>
              </form>
            <?php endif; ?>
            <a href="<?= e(url('book-details.php?id=' . $book['id'])) ?>" style="font-weight:600;">Details</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?= renderPagination($page, $totalPages, $_GET) ?>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layouts/student_layout_bottom.php'; ?>
