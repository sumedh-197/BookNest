<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = getDB();

// Live database statistics
$stats = [
    'titles'     => (int) $pdo->query("SELECT COUNT(*) FROM books WHERE status = 'active'")->fetchColumn(),
    'copies'     => (int) $pdo->query("SELECT COALESCE(SUM(total_copies), 0) FROM books WHERE status = 'active'")->fetchColumn(),
    'available'  => (int) $pdo->query("SELECT COALESCE(SUM(GREATEST(0,b.available_copies-(SELECT COUNT(*) FROM reservations h WHERE h.book_id=b.id AND h.status='ready' AND h.expires_at>NOW()))),0) FROM books b WHERE b.status='active'")->fetchColumn(),
    'students'   => (int) $pdo->query("SELECT COUNT(*) FROM members WHERE membership_status = 'active'")->fetchColumn(),
];

// Popular categories with active book counts
$categories = $pdo->query(
    "SELECT c.id, c.name, c.slug, c.description, COUNT(b.id) AS book_count
     FROM categories c
     LEFT JOIN books b ON b.category_id = c.id AND b.status = 'active'
     GROUP BY c.id
     ORDER BY book_count DESC, c.name ASC
     LIMIT 8"
)->fetchAll();

// Featured books
$featuredBooks = $pdo->query(
    "SELECT b.*, GREATEST(0,b.available_copies-(SELECT COUNT(*) FROM reservations h WHERE h.book_id=b.id AND h.status='ready' AND h.expires_at>NOW())) AS free_copies, c.name AS category_name
     FROM books b
     INNER JOIN categories c ON c.id = b.category_id
     WHERE b.status = 'active' AND b.is_featured = 1
     ORDER BY b.updated_at DESC
     LIMIT 4"
)->fetchAll();

// Recently added books
$recentBooks = $pdo->query(
    "SELECT b.*, GREATEST(0,b.available_copies-(SELECT COUNT(*) FROM reservations h WHERE h.book_id=b.id AND h.status='ready' AND h.expires_at>NOW())) AS free_copies, c.name AS category_name
     FROM books b
     INNER JOIN categories c ON c.id = b.category_id
     WHERE b.status = 'active'
     ORDER BY b.created_at DESC, b.id DESC
     LIMIT 4"
)->fetchAll();

$pageTitle = setting('library_name', 'BookNest Central Library');
$activeNav = 'home';
require __DIR__ . '/layouts/public_header.php';
?>

<section class="hero-section">
  <div class="container hero-grid">
    <div>
      <p class="hero-kicker"><?= e(setting('college_name')) ?></p>
      <h1><?= e(setting('library_name', 'BookNest Central Library')) ?></h1>
      <p class="hero-lead">
        Search textbooks, engineering references, journals, and academic collections. Check real-time shelf availability, reserve copies online, and manage your borrowing history from one unified portal.
      </p>
      <form class="hero-search" method="get" action="<?= e(url('catalogue.php')) ?>" role="search">
        <label for="hero-q" class="sr-only">Search books by title, author, or ISBN</label>
        <input id="hero-q" type="search" name="q" placeholder="Search by title, author, ISBN, or accession no…">
        <button type="submit" class="btn btn-primary">Search Catalogue</button>
      </form>
      <div style="display:flex;gap:16px;flex-wrap:wrap;margin-top:20px;font-size:0.86rem;">
        <a href="<?= e(url('register.php')) ?>" style="color:#c7d2fe;font-weight:600;">Register as Student &rarr;</a>
        <a href="<?= e(url('catalogue.php')) ?>" style="color:#cbd5e1;">Browse Full Catalogue</a>
        <a href="<?= e(url('admin-login.php')) ?>" style="color:#94a3b8;">Librarian Sign In</a>
      </div>
    </div>

    <div class="hero-panel">
      <h2>Library Hours &amp; Borrowing Policy</h2>
      <div class="hero-info-list">
        <div class="hero-info-item">
          <span>Opening Hours</span>
          <strong><?= e(setting('opening_hours')) ?></strong>
        </div>
        <div class="hero-info-item">
          <span>Borrowing Allowance</span>
          <strong class="tabular"><?= e(setting('max_books_per_student', '3')) ?> Books · <?= e(setting('borrowing_duration_days', '14')) ?> Days</strong>
        </div>
        <div class="hero-info-item">
          <span>Renewal Policy</span>
          <strong class="tabular">Up to <?= e(setting('max_renewals', '2')) ?> renewals (+<?= e(setting('renewal_duration_days', '7')) ?> days)</strong>
        </div>
        <div class="hero-info-item">
          <span>Late Return Fine</span>
          <strong class="tabular"><?= e(formatCurrency(setting('daily_overdue_fine', '2.00'))) ?> / day</strong>
        </div>
        <div class="hero-info-item">
          <span>Reservation Hold</span>
          <strong class="tabular"><?= e(setting('reservation_expiry_hours', '48')) ?> hours pickup window</strong>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="stats-strip" aria-label="Library statistics">
  <div class="container stats-strip-grid">
    <div class="strip-metric">
      <span class="stat-value"><?= number_format($stats['titles']) ?></span>
      <span class="stat-label">Catalogued Book Titles</span>
    </div>
    <div class="strip-metric">
      <span class="stat-value"><?= number_format($stats['copies']) ?></span>
      <span class="stat-label">Total Physical Copies</span>
    </div>
    <div class="strip-metric">
      <span class="stat-value"><?= number_format($stats['available']) ?></span>
      <span class="stat-label">Copies Ready on Shelves</span>
    </div>
    <div class="strip-metric">
      <span class="stat-value"><?= number_format($stats['students']) ?></span>
      <span class="stat-label">Active Student Members</span>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h2>Popular Academic Categories</h2>
        <p>Explore curated collections organized by department and subject area.</p>
      </div>
      <a href="<?= e(url('catalogue.php')) ?>" class="btn btn-secondary btn-sm">View All Books</a>
    </div>

    <div class="category-grid">
      <?php foreach ($categories as $cat): ?>
        <a class="category-card" href="<?= e(url('catalogue.php?category=' . $cat['id'])) ?>">
          <div>
            <h3><?= e($cat['name']) ?></h3>
            <p><?= e($cat['description'] ?: 'Academic textbooks and reference volumes.') ?></p>
          </div>
          <span class="category-meta tabular"><?= (int) $cat['book_count'] ?> titles</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if (!empty($featuredBooks)): ?>
<section class="section section-alt">
  <div class="container">
    <div class="section-header">
      <div>
        <h2>Featured Textbooks &amp; References</h2>
        <p>Core faculty-recommended titles across engineering, science, and management.</p>
      </div>
      <a href="<?= e(url('catalogue.php')) ?>" class="btn btn-secondary btn-sm">Explore Catalogue</a>
    </div>

    <div class="book-grid">
      <?php foreach ($featuredBooks as $book): ?>
        <article class="book-card">
          <a href="<?= e(url('book-details.php?id=' . $book['id'])) ?>" class="book-card-media">
            <?= renderBookCover($book) ?>
          </a>
          <div class="book-card-body">
            <div class="book-card-meta">
              <span><?= e($book['category_name']) ?></span>
              <span>&middot;</span>
              <span class="tabular"><?= e($book['publication_year'] ?: '—') ?></span>
            </div>
            <a href="<?= e(url('book-details.php?id=' . $book['id'])) ?>" class="book-card-title">
              <?= e($book['title']) ?>
            </a>
            <div class="book-card-author truncate"><?= e($book['author']) ?></div>
            <div class="book-card-footer">
              <?php if ((int) ($book['free_copies'] ?? $book['available_copies']) > 0): ?>
                <span class="status-text status-success tabular"><?= (int) ($book['free_copies'] ?? $book['available_copies']) ?> available</span>
              <?php else: ?>
                <span class="status-text status-warning">All issued</span>
              <?php endif; ?>
              <a href="<?= e(url('book-details.php?id=' . $book['id'])) ?>" style="font-weight:600;">Details &rarr;</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h2>Recently Added to the Library</h2>
        <p>Latest editions and newly acquired titles added to the shelves.</p>
      </div>
      <a href="<?= e(url('catalogue.php?sort=newest')) ?>" class="btn btn-secondary btn-sm">See All New Arrivals</a>
    </div>

    <div class="book-grid">
      <?php foreach ($recentBooks as $book): ?>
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
            <a href="<?= e(url('book-details.php?id=' . $book['id'])) ?>" class="book-card-title">
              <?= e($book['title']) ?>
            </a>
            <div class="book-card-author truncate"><?= e($book['author']) ?></div>
            <div class="book-card-footer">
              <?php if ((int) ($book['free_copies'] ?? $book['available_copies']) > 0): ?>
                <span class="status-text status-success tabular"><?= (int) ($book['free_copies'] ?? $book['available_copies']) ?> / <?= (int) $book['total_copies'] ?> free</span>
              <?php else: ?>
                <span class="status-text status-warning">Reservable</span>
              <?php endif; ?>
              <a href="<?= e(url('book-details.php?id=' . $book['id'])) ?>" style="font-weight:600;">View &rarr;</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/layouts/public_footer.php'; ?>
