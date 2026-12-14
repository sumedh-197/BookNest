<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = getDB();
$categorySummary = $pdo->query(
    "SELECT c.name, COUNT(b.id) AS titles, COALESCE(SUM(b.total_copies), 0) AS copies
     FROM categories c
     LEFT JOIN books b ON b.category_id = c.id AND b.status = 'active'
     GROUP BY c.id
     ORDER BY titles DESC, c.name ASC"
)->fetchAll();

$pageTitle = 'About Library';
$activeNav = 'about';
require __DIR__ . '/layouts/public_header.php';
?>

<section class="section" style="padding-top:40px;">
  <div class="container">
    <div class="page-header">
      <div>
        <h1>About <?= e(setting('library_name')) ?></h1>
        <p class="page-subtitle"><?= e(setting('college_name')) ?></p>
      </div>
    </div>

    <div class="grid-sidebar">
      <div class="panel" style="padding:28px;">
        <h2 style="font-size:1.25rem;margin-bottom:12px;">Academic Mission &amp; Circulation Services</h2>
        <p class="text-secondary" style="margin-bottom:16px;">
          <?= e(setting('library_name')) ?> serves undergraduate, postgraduate, and faculty researchers across all academic departments at <?= e(setting('college_name')) ?>. BookNest streamlines every stage of library circulation—from live shelf discovery and reservation queues to transparent due-date tracking and digital membership cards.
        </p>
        <p class="text-secondary" style="margin-bottom:24px;">
          Students can register online with their college enrollment credentials. Once verified by the librarian, members receive an active library ID enabling textbook borrowing, online renewal requests, and real-time reservation alerts.
        </p>

        <h3 style="font-size:1.05rem;margin-bottom:12px;">Collection Breakdown by Subject</h3>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Category</th>
                <th class="num text-right">Titles</th>
                <th class="num text-right">Total Copies</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($categorySummary as $row): ?>
                <tr>
                  <td><strong><?= e($row['name']) ?></strong></td>
                  <td class="num text-right"><?= (int) $row['titles'] ?></td>
                  <td class="num text-right"><?= (int) $row['copies'] ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel" style="padding:24px;">
        <h2 style="font-size:1.1rem;margin-bottom:14px;">Facility Information</h2>
        <div style="display:grid;gap:14px;font-size:0.88rem;">
          <div>
            <div class="text-muted" style="font-size:0.78rem;">Location</div>
            <strong><?= e(setting('library_address')) ?></strong>
          </div>
          <div>
            <div class="text-muted" style="font-size:0.78rem;">Opening Hours</div>
            <strong><?= e(setting('opening_hours')) ?></strong>
          </div>
          <div>
            <div class="text-muted" style="font-size:0.78rem;">Circulation Desk Email</div>
            <strong><?= e(setting('contact_email')) ?></strong>
          </div>
          <div>
            <div class="text-muted" style="font-size:0.78rem;">Phone</div>
            <strong><?= e(setting('contact_phone')) ?></strong>
          </div>
        </div>
        <div style="margin-top:22px;display:flex;gap:10px;flex-wrap:wrap;">
          <a href="<?= e(url('catalogue.php')) ?>" class="btn btn-primary btn-sm">Browse Catalogue</a>
          <a href="<?= e(url('rules.php')) ?>" class="btn btn-secondary btn-sm">Library Rules</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/layouts/public_footer.php'; ?>
