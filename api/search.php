<?php
declare(strict_types=1);

/**
 * Authenticated Admin JSON Search API for fast live lookup on Issue & Return page.
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['items' => [], 'error' => 'Unauthorized']);
    exit;
}

$type = (string) ($_GET['type'] ?? '');
$q    = trim((string) ($_GET['q'] ?? ''));

if ($q === '') {
    echo json_encode(['items' => []]);
    exit;
}

$pdo  = getDB();
$like = '%' . $q . '%';
$maxBooks = (int) setting('max_books_per_student', '3');

if ($type === 'students') {
    $stmt = $pdo->prepare(
        "SELECT m.id, m.full_name, m.membership_no, m.enrollment_no, m.department, m.membership_status,
                (SELECT COUNT(*) FROM issue_records ir WHERE ir.member_id = m.id AND ir.status IN ('issued', 'overdue')) AS active_loans
         FROM members m
         WHERE m.full_name LIKE ? OR m.membership_no LIKE ? OR m.enrollment_no LIKE ? OR m.email LIKE ?
         ORDER BY FIELD(m.membership_status, 'active', 'pending', 'suspended', 'inactive', 'rejected'), m.full_name ASC
         LIMIT 10"
    );
    $stmt->execute([$like, $like, $like, $like]);
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $items[] = [
            'id'      => (int) $row['id'],
            'label'   => $row['full_name'] . ' (' . $row['membership_no'] . ')',
            'meta'    => $row['enrollment_no'] . ' · ' . $row['department'] . ' · Status: ' . ucfirst($row['membership_status']),
            'summary' => sprintf(
                'Status: %s · Active loans: %d/%d · Department: %s',
                ucfirst($row['membership_status']),
                (int) $row['active_loans'],
                $maxBooks,
                $row['department']
            ),
        ];
    }
    echo json_encode(['items' => $items]);
    exit;
}

if ($type === 'books') {
    $stmt = $pdo->prepare(
        "SELECT b.id, b.title, b.author, b.isbn, b.accession_no, b.shelf_no, b.total_copies, b.available_copies
         FROM books b
         WHERE b.status = 'active'
           AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR b.accession_no LIKE ?)
         ORDER BY b.available_copies DESC, b.title ASC
         LIMIT 10"
    );
    $stmt->execute([$like, $like, $like, $like]);
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $items[] = [
            'id'      => (int) $row['id'],
            'label'   => $row['title'] . ' (' . $row['accession_no'] . ')',
            'meta'    => $row['author'] . ' · ISBN ' . $row['isbn'] . ' · Available: ' . $row['available_copies'] . '/' . $row['total_copies'],
            'summary' => sprintf(
                'Shelf %s · %d of %d copies available · ISBN %s',
                $row['shelf_no'],
                (int) $row['available_copies'],
                (int) $row['total_copies'],
                $row['isbn']
            ),
        ];
    }
    echo json_encode(['items' => $items]);
    exit;
}

echo json_encode(['items' => []]);
