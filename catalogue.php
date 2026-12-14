<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = getDB();

$q            = trim((string) ($_GET['q'] ?? ''));
$categoryId   = (int) ($_GET['category'] ?? 0);
$availability = (string) ($_GET['availability'] ?? 'all');
$sort         = (string) ($_GET['sort'] ?? 'title');
$page         = max(1, (int) ($_GET['page'] ?? 1));
$perPage      = 12;

$where  = ["b.status = 'active'"];
$params = [];

if ($q !== '') {
    $where[] = '(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR b.accession_no LIKE ? OR b.publisher LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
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

$orderBy = match ($sort) {
    'newest'    => 'b.created_at DESC, b.id DESC',
    'year_desc' => 'b.publication_year DESC, b.title ASC',
    'author'    => 'b.author ASC, b.title ASC',
    default     => 'b.title ASC',
};

$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM books b WHERE {$whereSql}");
$countStmt->execute($params);
$totalBooks = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalBooks / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT b.*, GREATEST(0,b.available_copies-(SELECT COUNT(*) FROM reservations h WHERE h.book_id=b.id AND h.status='ready' AND h.expires_at>NOW())) AS free_copies, c.name AS category_name
     FROM books b
     INNER JOIN categories c ON c.id = b.category_id
     WHERE {$whereSql}
     ORDER BY {$orderBy}
     LIMIT {$perPage} OFFSET {$offset}"
);
$stmt->execute($params);
$books = $stmt->fetchAll();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$pageTitle = 'Book Catalogue';
$activeNav = 'catalogue';
require __DIR__ . '/layouts/public_header.php';
?>

<section class="section" style="padding-top:36px;">
  <div class="container">
    <div class="page-header">
      <div>
        <h1>Library Book Catalogue</h1>
        <p class="page-subtitle tabular">Showing <?= count($books) ?> of <?= number_format($totalBooks) ?> catalogued titles</p>
      </div>
    </div>

    <form method="get" class="panel" style="margin-bottom:24px;">
      <div class="form-grid-3" style="grid-template-columns: 2fr 1fr 1fr 1fr auto; align-items:end;">
        <div class="form-group">
          <label for="cat-q">Search</label>
          <input id="cat-q" type="search" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Title, author, ISBN, accession no…">
        </div>
        <div class="form-group">
          <label for="cat-category">Category</label>
          <select id="cat-category" name="category" class="form-control">
            <option value="0">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="cat-avail">Availability</label>
          <select id="cat-avail" name="availability" class="form-control">
            <option value="all" <?= $availability === 'all' ? 'selected' : '' ?>>All Books</option>
            <option value="available" <?= $availability === 'available' ? 'selected' : '' ?>>Available Now</option>
            <option value="issued" <?= $availability === 'issued' ? 'selected' : '' ?>>Currently Issued</option>
          </select>
        </div>
        <div class="form-group">
          <label for="cat-sort">Sort By</label>
          <select id="cat-sort" name="sort" class="form-control">
            <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Title (A–Z)</option>
            <option value="author" <?= $sort === 'author' ? 'selected' : '' ?>>Author (A–Z)</option>
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Recently Added</option>
            <option value="year_desc" <?= $sort === 'year_desc' ? 'selected' : '' ?>>Publication Year</option>
          </select>
        </div>
        <div style="display:flex;gap:8px;">
          <button type="submit" class="btn btn-primary">Filter</button>
          <?php if ($q !== '' || $categoryId > 0 || $availability !== 'all'): ?>
            <a href="<?= e(url('catalogue.php')) ?>" class="btn btn-secondary">Reset</a>
          <?php endif; ?>
        </div>
      </div>
    </form>

    <?php if (empty($books)): ?>
      <div class="panel">
        <?= renderEmptyState('No books matched your filters', 'Try clearing a filter or searching by a shorter keyword or author name.', 'Reset Catalogue', url('catalogue.php')) ?>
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
                <span class="mono"><?= e($book['shelf_no']) ?></span>
              </div>
              <a href="<?= e(url('book-details.php?id=' . $book['id'])) ?>" class="book-card-title">
                <?= e($book['title']) ?>
              </a>
              <div class="book-card-author truncate"><?= e($book['author']) ?></div>
              <div class="book-card-footer">
                <?php if ((int) ($book['free_copies'] ?? $book['available_copies']) > 0): ?>
                  <span class="status-text status-success tabular"><?= (int) ($book['free_copies'] ?? $book['available_copies']) ?> / <?= (int) $book['total_copies'] ?> available</span>
                <?php else: ?>
                  <span class="status-text status-warning">Waitlist open</span>
                <?php endif; ?>
                <a href="<?= e(url('book-details.php?id=' . $book['id'])) ?>" style="font-weight:600;">Details &rarr;</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <?= renderPagination($page, $totalPages, $_GET) ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/layouts/public_footer.php'; ?>
