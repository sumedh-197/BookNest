<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$admin = requireAdmin();
$pdo   = getDB();

// Ensure overdue statuses and fines are freshly synced
LibraryService::syncOverdueAndExpirations($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'issue_book') {
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $bookId   = (int) ($_POST['book_id'] ?? 0);
        $remarks  = cleanText($_POST['remarks'] ?? '', 255);

        if ($memberId <= 0 || $bookId <= 0) {
            flash('error', 'Please select both a valid student and a book.');
            redirect('admin/issue-return.php');
        }

        $res = LibraryService::issueBook($pdo, $memberId, $bookId, (int) $admin['id'], $remarks);
        flash($res['ok'] ? 'success' : 'error', $res['message']);
        if ($res['ok']) {
            redirect('admin/receipt.php?id=' . $res['issue_id']);
        }
        redirect('admin/issue-return.php');
    }

    if ($action === 'return_book') {
        $issueId = (int) ($_POST['issue_record_id'] ?? 0);
        $remarks = cleanText($_POST['remarks'] ?? '', 255);
        $res = LibraryService::returnBook($pdo, $issueId, (int) $admin['id'], $remarks);
        flash($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('admin/issue-return.php');
    }
}

// Optional preselected book from book-details link
$preBook = null;
if (isset($_GET['book_id'])) {
    $bStmt = $pdo->prepare('SELECT id, title, accession_no, available_copies, total_copies, shelf_no, isbn FROM books WHERE id = ? LIMIT 1');
    $bStmt->execute([(int) $_GET['book_id']]);
    $preBook = $bStmt->fetch() ?: null;
}

// Fallback lists for quick selection without typing
$activeStudents = $pdo->query("SELECT id, full_name, membership_no, enrollment_no FROM members WHERE membership_status = 'active' ORDER BY full_name ASC LIMIT 80")->fetchAll();
$availableBooks = $pdo->query("SELECT id, title, accession_no, available_copies, total_copies FROM books WHERE status = 'active' AND available_copies > 0 ORDER BY title ASC LIMIT 80")->fetchAll();

// Transaction history filters & pagination
$q      = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? 'active_all');
$page   = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 14;

$where  = ['1=1'];
$params = [];

if ($status === 'active_all') {
    $where[] = "ir.status IN ('issued', 'overdue')";
} elseif (in_array($status, ['issued', 'overdue', 'returned', 'lost'], true)) {
    $where[] = 'ir.status = ?';
    $params[] = $status;
}

if ($q !== '') {
    $where[] = '(ir.receipt_no LIKE ? OR b.title LIKE ? OR b.accession_no LIKE ? OR m.full_name LIKE ? OR m.membership_no LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM issue_records ir
     INNER JOIN books b ON b.id = ir.book_id
     INNER JOIN members m ON m.id = ir.member_id
     WHERE {$whereSql}"
);
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT ir.*, b.title AS book_title, b.accession_no, b.shelf_no,
            m.full_name AS member_name, m.membership_no, m.enrollment_no
     FROM issue_records ir
     INNER JOIN books b ON b.id = ir.book_id
     INNER JOIN members m ON m.id = ir.member_id
     WHERE {$whereSql}
     ORDER BY FIELD(ir.status, 'overdue', 'issued', 'returned', 'lost'), ir.due_date ASC, ir.id DESC
     LIMIT {$perPage} OFFSET {$offset}"
);
$stmt->execute($params);
$records = $stmt->fetchAll();

$borrowDays = (int) setting('borrowing_duration_days', '14');
$expectedDue = date('d M Y', strtotime("+{$borrowDays} days"));

$pageTitle  = 'Issue & Return Management';
$activeMenu = 'issue-return';
require dirname(__DIR__) . '/layouts/admin_layout_top.php';
?>

<div class="page-header">
  <div>
    <h1>Issue &amp; Return Circulation Desk</h1>
    <p class="page-subtitle">Borrowing period: <?= $borrowDays ?> days &middot; Overdue rate: <?= e(formatCurrency(setting('daily_overdue_fine', '2.00'))) ?>/day</p>
  </div>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Issue a Book</h2>
    <span class="text-muted tabular" style="font-size:0.82rem;">Auto due date: <strong><?= e($expectedDue) ?></strong></span>
  </div>
  <form method="post">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="issue_book">

    <div class="form-grid">
      <div class="form-group">
        <label for="pick-student">Search Student (Name, Membership ID, or Enrollment)</label>
        <div class="search-picker" data-search-picker data-type="students" data-endpoint="<?= e(url('api/search.php')) ?>">
          <input id="pick-student" type="text" class="form-control" autocomplete="off" placeholder="Type student name or membership ID…">
          <input type="hidden" name="member_id" id="issue-member-id" value="">
          <div class="search-results" hidden></div>
          <div class="selected-summary" hidden></div>
        </div>
        <select class="form-control" style="margin-top:8px;" aria-label="Quick select active student" onchange="if(this.value){document.getElementById('issue-member-id').value=this.value;document.getElementById('pick-student').value=this.options[this.selectedIndex].text;}">
          <option value="">Or quick-select active student…</option>
          <?php foreach ($activeStudents as $st): ?>
            <option value="<?= (int) $st['id'] ?>"><?= e($st['full_name']) ?> (<?= e($st['membership_no']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="pick-book">Search Book (Title, Author, ISBN, or Accession No)</label>
        <div class="search-picker" data-search-picker data-type="books" data-endpoint="<?= e(url('api/search.php')) ?>">
          <input id="pick-book" type="text" class="form-control" autocomplete="off"
                 value="<?= $preBook ? e($preBook['title'] . ' (' . $preBook['accession_no'] . ')') : '' ?>"
                 placeholder="Type book title, ISBN, or accession no…">
          <input type="hidden" name="book_id" id="issue-book-id" value="<?= (int) ($preBook['id'] ?? 0) ?>">
          <div class="search-results" hidden></div>
          <div class="selected-summary" <?= $preBook ? '' : 'hidden' ?>>
            <?= $preBook ? e("Shelf {$preBook['shelf_no']} · {$preBook['available_copies']} of {$preBook['total_copies']} copies available · ISBN {$preBook['isbn']}") : '' ?>
          </div>
        </div>
        <select class="form-control" style="margin-top:8px;" aria-label="Quick select available book" onchange="if(this.value){document.getElementById('issue-book-id').value=this.value;document.getElementById('pick-book').value=this.options[this.selectedIndex].text;}">
          <option value="">Or quick-select available book…</option>
          <?php foreach ($availableBooks as $bk): ?>
            <option value="<?= (int) $bk['id'] ?>"><?= e($bk['title']) ?> (<?= e($bk['accession_no']) ?> · <?= (int) $bk['available_copies'] ?> on shelf)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group form-span-2">
        <label for="issue-remarks">Desk Remarks (Optional)</label>
        <input id="issue-remarks" type="text" name="remarks" class="form-control" placeholder="e.g. Good condition, issued at desk">
      </div>
    </div>

    <div style="margin-top:16px;display:flex;justify-content:flex-end;">
      <button type="submit" class="btn btn-primary">Confirm Book Issue</button>
    </div>
  </form>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Circulation Transactions</h2>
    <div class="filter-tabs">
      <a href="<?= e(url('admin/issue-return.php?status=active_all')) ?>" class="filter-tab <?= $status === 'active_all' ? 'active' : '' ?>">Active Loans</a>
      <a href="<?= e(url('admin/issue-return.php?status=overdue')) ?>" class="filter-tab <?= $status === 'overdue' ? 'active' : '' ?>">Overdue</a>
      <a href="<?= e(url('admin/issue-return.php?status=returned')) ?>" class="filter-tab <?= $status === 'returned' ? 'active' : '' ?>">Returned</a>
      <a href="<?= e(url('admin/issue-return.php?status=all')) ?>" class="filter-tab <?= $status === 'all' ? 'active' : '' ?>">All History</a>
    </div>
  </div>

  <form method="get" class="table-toolbar">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <div class="toolbar-filters">
      <input type="search" name="q" class="form-control" style="max-width:320px;" value="<?= e($q) ?>" placeholder="Search receipt, book title, student, ID…">
      <button type="submit" class="btn btn-secondary btn-sm">Search</button>
    </div>
  </form>

  <?php if (empty($records)): ?>
    <?= renderEmptyState('No circulation records found', 'Try switching the status tab or issuing a book above.') ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Receipt</th>
            <th>Book</th>
            <th>Student</th>
            <th>Issue / Due</th>
            <th>Status</th>
            <th class="num text-right">Fine</th>
            <th class="text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($records as $r):
            $balance = max(0.0, (float) $r['fine_amount'] - (float) $r['fine_paid']);
          ?>
            <tr>
              <td class="mono">
                <a href="<?= e(url('admin/receipt.php?id=' . $r['id'])) ?>"><?= e($r['receipt_no']) ?></a>
              </td>
              <td>
                <strong><?= e($r['book_title']) ?></strong><br>
                <span class="text-muted mono" style="font-size:0.78rem;"><?= e($r['accession_no']) ?> &middot; Shelf <?= e($r['shelf_no']) ?></span>
              </td>
              <td>
                <a href="<?= e(url('admin/student-profile.php?id=' . $r['member_id'])) ?>" style="color:var(--text-primary);font-weight:600;"><?= e($r['member_name']) ?></a><br>
                <span class="text-muted mono" style="font-size:0.78rem;"><?= e($r['membership_no']) ?></span>
              </td>
              <td class="tabular" style="font-size:0.84rem;">
                <?= e(formatDate($r['issue_date'])) ?><br>
                <span class="<?= $r['status'] === 'overdue' ? 'text-danger' : 'text-muted' ?>">Due <?= e(formatDate($r['due_date'])) ?></span>
              </td>
              <td>
                <?= renderStatus($r['status']) ?>
                <?php if ($r['return_date']): ?>
                  <div class="text-muted tabular" style="font-size:0.76rem;"><?= e(formatDate($r['return_date'])) ?></div>
                <?php endif; ?>
              </td>
              <td class="num text-right">
                <?php if ((float) $r['fine_amount'] > 0): ?>
                  <strong class="<?= $balance > 0 ? 'text-danger' : 'text-success' ?>"><?= e(formatCurrency($r['fine_amount'])) ?></strong><br>
                  <span class="text-muted" style="font-size:0.76rem;"><?= $balance > 0 ? 'Due ' . formatCurrency($balance) : 'Settled' ?></span>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td class="text-right">
                <div class="table-actions">
                  <?php if (in_array($r['status'], ['issued', 'overdue'], true)): ?>
                    <form method="post" data-confirm="Confirm physical return of '<?= e($r['book_title']) ?>' from <?= e($r['member_name']) ?>?">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="return_book">
                      <input type="hidden" name="issue_record_id" value="<?= (int) $r['id'] ?>">
                      <button type="submit" class="btn btn-primary btn-sm">Mark Returned</button>
                    </form>
                  <?php endif; ?>
                  <a href="<?= e(url('admin/receipt.php?id=' . $r['id'])) ?>" class="btn btn-secondary btn-sm">Receipt</a>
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
