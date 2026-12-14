<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$admin = requireAdmin();
$pdo   = getDB();

// Handle CSV Export
if (($_GET['export'] ?? '') === 'csv') {
    $rows = $pdo->query(
        "SELECT b.accession_no, b.isbn, b.title, b.author, b.publisher, c.name AS category,
                b.publication_year, b.shelf_no, b.total_copies, b.available_copies, b.status
         FROM books b
         INNER JOIN categories c ON c.id = b.category_id
         ORDER BY b.title ASC"
    )->fetchAll();
    $csvRows = [];
    foreach ($rows as $r) {
        $csvRows[] = [
            $r['accession_no'], $r['isbn'], $r['title'], $r['author'], $r['publisher'],
            $r['category'], $r['publication_year'], $r['shelf_no'],
            $r['total_copies'], $r['available_copies'], $r['status'],
        ];
    }
    streamCsvDownload(
        'booknest_books_' . date('Ymd') . '.csv',
        ['Accession No', 'ISBN', 'Title', 'Author', 'Publisher', 'Category', 'Year', 'Shelf No', 'Total Copies', 'Available Copies', 'Status'],
        $csvRows
    );
}

// Handle POST Actions (Create, Update, Archive/Restore)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_book') {
        $bookId     = (int) ($_POST['book_id'] ?? 0);
        $title      = cleanText($_POST['title'] ?? '', 220);
        $isbn       = cleanText($_POST['isbn'] ?? '', 32);
        $accession  = cleanText($_POST['accession_no'] ?? '', 40);
        $author     = cleanText($_POST['author'] ?? '', 180);
        $publisher  = cleanText($_POST['publisher'] ?? '', 160);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $pubYear    = ($_POST['publication_year'] ?? '') !== '' ? (int) $_POST['publication_year'] : null;
        $edition    = cleanText($_POST['edition'] ?? '', 40);
        $language   = cleanText($_POST['language'] ?? 'English', 50);
        $pages      = ($_POST['pages'] ?? '') !== '' ? max(1, (int) $_POST['pages']) : null;
        $shelfNo    = cleanText($_POST['shelf_no'] ?? '', 40);
        $desc       = cleanMultiline($_POST['description'] ?? '', 2500);
        $total      = (int) ($_POST['total_copies'] ?? 1);
        $available  = $total; // Derived from actual loans; never trust a user-supplied available count.
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

        $errors = [];
        if ($title === '' || $author === '' || $isbn === '' || $accession === '' || $shelfNo === '') {
            $errors[] = 'Title, author, ISBN, accession number, and shelf number are required.';
        }
        if ($categoryId <= 0) {
            $errors[] = 'Please choose a valid category.';
        }
        if ($total < 1 || $total > 100000) {
            $errors[] = 'Total copies must be between 1 and 100,000.';
        }
        if ($pubYear !== null && ($pubYear < 1800 || $pubYear > ((int) date('Y') + 1))) {
            $errors[] = 'Publication year must be a valid 4-digit year.';
        }

        // Handle optional cover upload
        $uploadedCover = null;
        if (empty($errors) && isset($_FILES['cover_image']) && ($_FILES['cover_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = handleImageUpload($_FILES['cover_image'], 'covers');
            if (!$upload['ok']) {
                $errors[] = $upload['error'];
            } else {
                $uploadedCover = $upload['path'];
            }
        }

        if (!empty($errors)) {
            flash('error', implode(' ', $errors));
            redirect('admin/books.php' . ($bookId > 0 ? '?edit=' . $bookId : '?new=1'));
        }

        try {
            $pdo->beginTransaction();
            if ($bookId > 0) {
                $lock=$pdo->prepare('SELECT id FROM books WHERE id=? FOR UPDATE');
                $lock->execute([$bookId]);
                if(!$lock->fetchColumn()) throw new DomainException('Book record not found.');
                LibraryService::refreshBookQueue($pdo,$bookId);
                $issued=$pdo->prepare("SELECT COUNT(*) FROM issue_records WHERE book_id=? AND status IN ('issued','overdue','lost') AND return_date IS NULL");
                $issued->execute([$bookId]);
                $out=(int)$issued->fetchColumn();
                $held=$pdo->prepare("SELECT COUNT(*) FROM reservations WHERE book_id=? AND status='ready'");
                $held->execute([$bookId]);
                $reserved=(int)$held->fetchColumn();
                if ($total < $out+$reserved) throw new DomainException('Total copies cannot be less than outstanding loans and ready reservations.');
                $available=$total-$out;
                $sql = 'UPDATE books
                        SET isbn = ?, accession_no = ?, title = ?, author = ?, publisher = ?,
                            category_id = ?, publication_year = ?, edition = ?, language = ?, pages = ?,
                            shelf_no = ?, description = ?, total_copies = ?, available_copies = ?, is_featured = ?'
                    . ($uploadedCover !== null ? ', cover_image = ?' : '')
                    . ' WHERE id = ?';
                $params = [
                    $isbn, $accession, $title, $author, $publisher,
                    $categoryId, $pubYear, $edition, $language, $pages,
                    $shelfNo, $desc, $total, $available, $isFeatured,
                ];
                if ($uploadedCover !== null) {
                    $params[] = $uploadedCover;
                }
                $params[] = $bookId;
                $pdo->prepare($sql)->execute($params);
                LibraryService::refreshBookQueue($pdo,$bookId);
                $pdo->commit();
                logActivity((int) $admin['id'], 'update_book', 'book', $bookId, 'Updated book "' . $title . '"');
                flash('success', 'Book record updated successfully.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO books
                        (isbn, accession_no, title, author, publisher, category_id, publication_year, edition,
                         language, pages, shelf_no, description, cover_image, total_copies, available_copies, is_featured, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $isbn, $accession, $title, $author, $publisher, $categoryId, $pubYear, $edition,
                    $language, $pages, $shelfNo, $desc, $uploadedCover, $total, $available, $isFeatured, (int) $admin['id'],
                ]);
                $newId = (int) $pdo->lastInsertId();
                $pdo->commit();
                logActivity((int) $admin['id'], 'create_book', 'book', $newId, 'Added new book "' . $title . '"');
                flash('success', 'Book "' . $title . '" added to the library catalogue.');
            }
        } catch (Throwable $e) {
            if($pdo->inTransaction()) $pdo->rollBack();
            if($uploadedCover!==null) @unlink(BOOKNEST_ROOT . '/' . $uploadedCover);
            if($e instanceof DomainException) {
                flash('error',$e->getMessage());
            } elseif ($e instanceof PDOException && $e->getCode() === '23000') {
                flash('error', 'ISBN or Accession Number already exists on another book record.');
            } else {
                error_log('[BookNest Save Book Error] ' . $e->getMessage());
                flash('error', 'Unable to save book record.');
            }
        }
        redirect('admin/books.php');
    }

    if ($action === 'toggle_archive') {
        $bookId = (int) ($_POST['book_id'] ?? 0);
        $target = ($_POST['target_status'] ?? 'archived') === 'active' ? 'active' : 'archived';

        try {
            $pdo->beginTransaction();
            $lock=$pdo->prepare('SELECT id FROM books WHERE id=? FOR UPDATE');
            $lock->execute([$bookId]);
            if(!$lock->fetchColumn()) throw new DomainException('Book not found.');
            LibraryService::refreshBookQueue($pdo,$bookId);
            if($target==='archived') {
                $cnt=$pdo->prepare("SELECT COUNT(*) FROM issue_records WHERE book_id=? AND status IN ('issued','overdue','lost') AND return_date IS NULL");
                $cnt->execute([$bookId]);
                if((int)$cnt->fetchColumn()>0) throw new DomainException('Return all copies before archiving.');
                $cnt=$pdo->prepare("SELECT COUNT(*) FROM reservations WHERE book_id=? AND status IN ('waiting','ready')");
                $cnt->execute([$bookId]);
                if((int)$cnt->fetchColumn()>0) throw new DomainException('Resolve active reservations before archiving.');
            }
            $pdo->prepare('UPDATE books SET status=? WHERE id=?')->execute([$target,$bookId]);
            $pdo->commit();
            logActivity((int)$admin['id'],'book_'.$target,'book',$bookId,'Book status changed to '.$target);
            flash('success',$target==='archived'?'Book archived.':'Book restored.');
        } catch(Throwable $e) {
            if($pdo->inTransaction()) $pdo->rollBack();
            flash('error',$e instanceof DomainException?$e->getMessage():'Unable to update book status.');
        }
        redirect('admin/books.php');
    }
}

// Fetch book for editing if requested
$editBook = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM books WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $editBook = $stmt->fetch() ?: null;
}
$showForm = $editBook !== null || isset($_GET['new']);

// Listing filters & pagination
$q          = trim((string) ($_GET['q'] ?? ''));
$categoryId = (int) ($_GET['category'] ?? 0);
$status     = (string) ($_GET['status'] ?? 'active');
$sort       = (string) ($_GET['sort'] ?? 'newest');
$page       = max(1, (int) ($_GET['page'] ?? 1));
$perPage    = 12;

$where  = ['1=1'];
$params = [];

if ($status === 'active' || $status === 'archived') {
    $where[] = 'b.status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $where[] = '(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR b.accession_no LIKE ? OR b.shelf_no LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}
if ($categoryId > 0) {
    $where[] = 'b.category_id = ?';
    $params[] = $categoryId;
}

$orderBy = match ($sort) {
    'title'     => 'b.title ASC',
    'available' => 'b.available_copies ASC, b.title ASC',
    'copies'    => 'b.total_copies DESC',
    default     => 'b.id DESC',
};

$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM books b WHERE {$whereSql}");
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT b.*, c.name AS category_name
     FROM books b
     INNER JOIN categories c ON c.id = b.category_id
     WHERE {$whereSql}
     ORDER BY {$orderBy}
     LIMIT {$perPage} OFFSET {$offset}"
);
$stmt->execute($params);
$books = $stmt->fetchAll();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$pageTitle  = 'Book Management';
$activeMenu = 'books';
require dirname(__DIR__) . '/layouts/admin_layout_top.php';
?>

<div class="page-header">
  <div>
    <h1>Book Management</h1>
    <p class="page-subtitle tabular"><?= number_format($totalRows) ?> books matching current filter</p>
  </div>
  <div class="page-actions">
    <a href="<?= e(url('admin/books.php?export=csv')) ?>" class="btn btn-secondary btn-sm">Export CSV</a>
    <a href="<?= e(url('admin/books.php?new=1')) ?>" class="btn btn-primary btn-sm">Add New Book</a>
  </div>
</div>

<?php if ($showForm): ?>
  <div class="panel">
    <div class="panel-header">
      <h2><?= $editBook ? 'Edit Book Record' : 'Add New Book' ?></h2>
      <a href="<?= e(url('admin/books.php')) ?>" class="btn btn-ghost btn-sm">Close Form</a>
    </div>
    <form method="post" enctype="multipart/form-data">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="save_book">
      <input type="hidden" name="book_id" value="<?= (int) ($editBook['id'] ?? 0) ?>">

      <div class="form-grid-3">
        <div class="form-group form-span-2">
          <label for="b-title">Book Title</label>
          <input id="b-title" type="text" name="title" class="form-control" required value="<?= e($editBook['title'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="b-cat">Category</label>
          <select id="b-cat" name="category_id" class="form-control" required>
            <option value="">Select category…</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['id'] ?>" <?= ((int) ($editBook['category_id'] ?? 0)) === (int) $cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="b-isbn">ISBN</label>
          <input id="b-isbn" type="text" name="isbn" class="form-control" required value="<?= e($editBook['isbn'] ?? '') ?>" placeholder="978-0000000000">
        </div>
        <div class="form-group">
          <label for="b-acc">Accession No</label>
          <input id="b-acc" type="text" name="accession_no" class="form-control" required value="<?= e($editBook['accession_no'] ?? '') ?>" placeholder="ACC-1050">
        </div>
        <div class="form-group">
          <label for="b-shelf">Shelf / Rack No</label>
          <input id="b-shelf" type="text" name="shelf_no" class="form-control" required value="<?= e($editBook['shelf_no'] ?? '') ?>" placeholder="CS-A1">
        </div>

        <div class="form-group">
          <label for="b-author">Author(s)</label>
          <input id="b-author" type="text" name="author" class="form-control" required value="<?= e($editBook['author'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="b-pub">Publisher</label>
          <input id="b-pub" type="text" name="publisher" class="form-control" value="<?= e($editBook['publisher'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="b-year">Publication Year</label>
          <input id="b-year" type="number" name="publication_year" class="form-control" min="1800" max="<?= (int) date('Y') + 1 ?>" value="<?= e($editBook['publication_year'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label for="b-edition">Edition</label>
          <input id="b-edition" type="text" name="edition" class="form-control" value="<?= e($editBook['edition'] ?? '') ?>" placeholder="e.g. 4th Edition">
        </div>
        <div class="form-group">
          <label for="b-lang">Language</label>
          <input id="b-lang" type="text" name="language" class="form-control" value="<?= e($editBook['language'] ?? 'English') ?>">
        </div>
        <div class="form-group">
          <label for="b-pages">Pages</label>
          <input id="b-pages" type="number" name="pages" class="form-control" min="1" value="<?= e($editBook['pages'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label for="b-total">Total Copies</label>
          <input id="b-total" type="number" name="total_copies" class="form-control" required min="1" value="<?= e($editBook['total_copies'] ?? 1) ?>">
        </div>
        <div class="form-group">
          <label for="b-avail">Available Copies (calculated automatically)</label>
          <input id="b-avail" type="number" class="form-control" disabled min="0" value="<?= e($editBook['available_copies'] ?? 1) ?>">
        </div>
        <div class="form-group">
          <label for="b-cover">Cover Image (JPG/PNG/WebP, max 2 MB)</label>
          <input id="b-cover" type="file" name="cover_image" class="form-control" accept="image/jpeg,image/png,image/webp">
        </div>

        <div class="form-group form-span-3">
          <label for="b-desc">Description</label>
          <textarea id="b-desc" name="description" class="form-control" rows="3"><?= e($editBook['description'] ?? '') ?></textarea>
        </div>
      </div>

      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-top:16px;">
        <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;">
          <input type="checkbox" name="is_featured" value="1" <?= !empty($editBook['is_featured']) ? 'checked' : '' ?>>
          Feature this book on the public homepage
        </label>
        <div style="display:flex;gap:10px;">
          <a href="<?= e(url('admin/books.php')) ?>" class="btn btn-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary"><?= $editBook ? 'Save Changes' : 'Create Book' ?></button>
        </div>
      </div>
    </form>
  </div>
<?php endif; ?>

<div class="panel">
  <form method="get" class="table-toolbar">
    <div class="toolbar-filters">
      <input type="search" name="q" class="form-control" style="max-width:280px;" value="<?= e($q) ?>" placeholder="Search title, author, ISBN, shelf…">
      <select name="category" class="form-control" style="max-width:190px;">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="status" class="form-control" style="max-width:140px;">
        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Status</option>
      </select>
      <select name="sort" class="form-control" style="max-width:160px;">
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
        <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Title (A–Z)</option>
        <option value="available" <?= $sort === 'available' ? 'selected' : '' ?>>Lowest Availability</option>
        <option value="copies" <?= $sort === 'copies' ? 'selected' : '' ?>>Most Copies</option>
      </select>
      <button type="submit" class="btn btn-secondary btn-sm">Apply</button>
    </div>
  </form>

  <?php if (empty($books)): ?>
    <?= renderEmptyState('No books found', 'Try adjusting your search query or add a new book to the library catalogue.', 'Add New Book', url('admin/books.php?new=1')) ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Book</th>
            <th>ISBN / Acc. No</th>
            <th>Category</th>
            <th>Shelf</th>
            <th class="num text-right">Copies (Avail / Total)</th>
            <th>Status</th>
            <th class="text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($books as $b): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:12px;">
                  <?= renderBookCover($b, 'cover-sm') ?>
                  <div style="min-width:0;">
                    <strong style="display:block;"><?= e($b['title']) ?></strong>
                    <span class="text-muted" style="font-size:0.8rem;"><?= e($b['author']) ?></span>
                  </div>
                </div>
              </td>
              <td class="mono">
                <?= e($b['isbn']) ?><br>
                <span class="text-muted"><?= e($b['accession_no']) ?></span>
              </td>
              <td><?= e($b['category_name']) ?></td>
              <td class="mono"><?= e($b['shelf_no']) ?></td>
              <td class="num text-right">
                <strong class="<?= (int) $b['available_copies'] === 0 ? 'text-danger' : 'text-success' ?>"><?= (int) $b['available_copies'] ?></strong>
                / <?= (int) $b['total_copies'] ?>
              </td>
              <td><?= renderStatus($b['status']) ?></td>
              <td class="text-right">
                <div class="table-actions">
                  <a href="<?= e(url('admin/books.php?edit=' . $b['id'])) ?>" class="btn btn-secondary btn-sm">Edit</a>
                  <form method="post" data-confirm="<?= $b['status'] === 'active' ? 'Archive this book from the public catalogue?' : 'Restore this book to active circulation?' ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="toggle_archive">
                    <input type="hidden" name="book_id" value="<?= (int) $b['id'] ?>">
                    <input type="hidden" name="target_status" value="<?= $b['status'] === 'active' ? 'archived' : 'active' ?>">
                    <button type="submit" class="btn btn-ghost btn-sm">
                      <?= $b['status'] === 'active' ? 'Archive' : 'Restore' ?>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= renderPagination($page, $totalPages, $_GET) ?>
  <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/layouts/admin_layout_bottom.php'; ?>
