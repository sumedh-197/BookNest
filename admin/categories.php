<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$admin = requireAdmin();
$pdo   = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_category') {
        $id   = (int) ($_POST['category_id'] ?? 0);
        $name = cleanText($_POST['name'] ?? '', 100);
        $desc = cleanMultiline($_POST['description'] ?? '', 600);

        if ($name === '') {
            flash('error', 'Category name is required.');
            redirect('admin/categories.php');
        }

        $slug = slugify($name);
        try {
            if ($id > 0) {
                $pdo->prepare('UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?')
                    ->execute([$name, $slug, $desc, $id]);
                logActivity((int) $admin['id'], 'update_category', 'category', $id, 'Updated category "' . $name . '"');
                flash('success', 'Category updated successfully.');
            } else {
                $pdo->prepare('INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)')
                    ->execute([$name, $slug, $desc]);
                $newId = (int) $pdo->lastInsertId();
                logActivity((int) $admin['id'], 'create_category', 'category', $newId, 'Created category "' . $name . '"');
                flash('success', 'Category "' . $name . '" added.');
            }
        } catch (PDOException $e) {
            flash('error', 'A category with that name already exists.');
        }
        redirect('admin/categories.php');
    }

    if ($action === 'delete_category') {
        $id = (int) ($_POST['category_id'] ?? 0);
        $chk = $pdo->prepare('SELECT COUNT(*) FROM books WHERE category_id = ?');
        $chk->execute([$id]);
        if ((int) $chk->fetchColumn() > 0) {
            flash('error', 'Cannot delete a category that still has books assigned to it.');
            redirect('admin/categories.php');
        }
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        logActivity((int) $admin['id'], 'delete_category', 'category', $id, 'Deleted unused category #' . $id);
        flash('success', 'Unused category removed.');
        redirect('admin/categories.php');
    }
}

$editCategory = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $editCategory = $stmt->fetch() ?: null;
}

$categories = $pdo->query(
    "SELECT c.*, COUNT(b.id) AS book_count, COALESCE(SUM(b.total_copies), 0) AS total_copies
     FROM categories c
     LEFT JOIN books b ON b.category_id = c.id
     GROUP BY c.id
     ORDER BY c.name ASC"
)->fetchAll();

$pageTitle  = 'Category Management';
$activeMenu = 'categories';
require dirname(__DIR__) . '/layouts/admin_layout_top.php';
?>

<div class="page-header">
  <div>
    <h1>Category Management</h1>
    <p class="page-subtitle">Organize book subjects and monitor category-wise collection depth</p>
  </div>
</div>

<div class="grid-sidebar">
  <div class="panel">
    <div class="panel-header">
      <h2>All Categories (<?= count($categories) ?>)</h2>
    </div>
    <?php if (empty($categories)): ?>
      <?= renderEmptyState('No categories yet', 'Create your first book category using the form.') ?>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Category</th>
              <th class="num text-right">Titles</th>
              <th class="num text-right">Copies</th>
              <th class="text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $cat): ?>
              <tr>
                <td>
                  <strong><?= e($cat['name']) ?></strong>
                  <?php if (!empty($cat['description'])): ?>
                    <div class="text-muted" style="font-size:0.8rem;"><?= e($cat['description']) ?></div>
                  <?php endif; ?>
                </td>
                <td class="num text-right"><?= (int) $cat['book_count'] ?></td>
                <td class="num text-right"><?= (int) $cat['total_copies'] ?></td>
                <td class="text-right">
                  <div class="table-actions">
                    <a href="<?= e(url('admin/categories.php?edit=' . $cat['id'])) ?>" class="btn btn-secondary btn-sm">Edit</a>
                    <?php if ((int) $cat['book_count'] === 0): ?>
                      <form method="post" data-confirm="Delete unused category '<?= e($cat['name']) ?>'?">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete_category">
                        <input type="hidden" name="category_id" value="<?= (int) $cat['id'] ?>">
                        <button type="submit" class="btn btn-ghost btn-sm text-danger">Delete</button>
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

  <div class="panel">
    <div class="panel-header">
      <h2><?= $editCategory ? 'Edit Category' : 'Add Category' ?></h2>
    </div>
    <form method="post">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="save_category">
      <input type="hidden" name="category_id" value="<?= (int) ($editCategory['id'] ?? 0) ?>">

      <div class="form-group">
        <label for="cat-name">Category Name</label>
        <input id="cat-name" type="text" name="name" class="form-control" required value="<?= e($editCategory['name'] ?? '') ?>" placeholder="e.g. Civil Engineering">
      </div>
      <div class="form-group">
        <label for="cat-desc">Description</label>
        <textarea id="cat-desc" name="description" class="form-control" rows="4" placeholder="Brief summary of books classified under this category…"><?= e($editCategory['description'] ?? '') ?></textarea>
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary"><?= $editCategory ? 'Update Category' : 'Add Category' ?></button>
        <?php if ($editCategory): ?>
          <a href="<?= e(url('admin/categories.php')) ?>" class="btn btn-secondary">Cancel</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/admin_layout_bottom.php'; ?>
