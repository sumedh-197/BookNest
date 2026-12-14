<?php
declare(strict_types=1);

/**
 * Reusable PHP UI Components & CSV Export Helper
 */

function renderStatus(string $status): string
{
    $map = [
        'unread'    => ['Unread', 'status-warning'],
        'read'      => ['Read', 'status-indigo'],
        'replied'   => ['Replied', 'status-success'],
        'active'    => ['Active', 'status-success'],
        'available' => ['Available', 'status-success'],
        'returned'  => ['Returned', 'status-success'],
        'approved'  => ['Approved', 'status-success'],
        'fulfilled' => ['Fulfilled', 'status-success'],
        'paid'      => ['Paid', 'status-success'],
        'ready'     => ['Ready for Pickup', 'status-indigo'],
        'issued'    => ['Issued', 'status-indigo'],
        'pending'   => ['Pending Approval', 'status-warning'],
        'waiting'   => ['In Queue', 'status-warning'],
        'partial'   => ['Partially Paid', 'status-warning'],
        'overdue'   => ['Overdue', 'status-danger'],
        'unpaid'    => ['Unpaid', 'status-danger'],
        'suspended' => ['Suspended', 'status-danger'],
        'rejected'  => ['Rejected', 'status-danger'],
        'expired'   => ['Expired', 'status-muted'],
        'cancelled' => ['Cancelled', 'status-muted'],
        'inactive'  => ['Inactive', 'status-muted'],
        'archived'  => ['Archived', 'status-muted'],
        'lost'      => ['Lost', 'status-danger'],
        'none'      => ['No Fine', 'status-muted'],
    ];

    $key = strtolower(trim($status));
    [$label, $cls] = $map[$key] ?? [ucfirst($key), 'status-muted'];
    return '<span class="status-text ' . $cls . '">' . e($label) . '</span>';
}

function renderBookCover(array $book, string $sizeClass = 'cover-md'): string
{
    $cover = trim((string) ($book['cover_image'] ?? ''));
    $title = (string) ($book['title'] ?? 'Book');
    $author = (string) ($book['author'] ?? '');
    $category = (string) ($book['category_name'] ?? 'Library');

    if ($cover !== '' && is_file(BOOKNEST_ROOT . DIRECTORY_SEPARATOR . ltrim($cover, '/'))) {
        return '<div class="book-cover ' . e($sizeClass) . '">'
            . '<img src="' . e(url($cover)) . '" alt="' . e($title) . ' cover" loading="lazy" decoding="async">'
            . '</div>';
    }

    // Crisp typographic academic book jacket when no uploaded cover is present
    $paletteIdx = abs(crc32($title)) % 5;
    return '<div class="book-cover ' . e($sizeClass) . ' cover-typographic cover-tone-' . $paletteIdx . '">'
        . '<span class="cover-kicker">' . e(mb_strimwidth($category, 0, 22, '…')) . '</span>'
        . '<span class="cover-title">' . e(mb_strimwidth($title, 0, 56, '…')) . '</span>'
        . '<span class="cover-author">' . e(mb_strimwidth($author, 0, 32, '…')) . '</span>'
        . '</div>';
}

function renderPagination(int $currentPage, int $totalPages, array $queryParams = []): string
{
    if ($totalPages <= 1) {
        return '';
    }

    unset($queryParams['page']);
    $buildUrl = static function (int $page) use ($queryParams): string {
        $params = array_merge($queryParams, ['page' => $page]);
        return '?' . http_build_query($params);
    };

    $html = '<nav class="pagination" aria-label="Pagination">';
    $prevDisabled = $currentPage <= 1;
    $html .= $prevDisabled
        ? '<span class="page-link disabled" aria-disabled="true">Previous</span>'
        : '<a class="page-link" href="' . e($buildUrl($currentPage - 1)) . '">Previous</a>';

    $start = max(1, $currentPage - 2);
    $end   = min($totalPages, $currentPage + 2);

    if ($start > 1) {
        $html .= '<a class="page-link" href="' . e($buildUrl(1)) . '">1</a>';
        if ($start > 2) {
            $html .= '<span class="page-ellipsis">…</span>';
        }
    }

    for ($i = $start; $i <= $end; $i++) {
        if ($i === $currentPage) {
            $html .= '<span class="page-link active" aria-current="page">' . $i . '</span>';
        } else {
            $html .= '<a class="page-link" href="' . e($buildUrl($i)) . '">' . $i . '</a>';
        }
    }

    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<span class="page-ellipsis">…</span>';
        }
        $html .= '<a class="page-link" href="' . e($buildUrl($totalPages)) . '">' . $totalPages . '</a>';
    }

    $nextDisabled = $currentPage >= $totalPages;
    $html .= $nextDisabled
        ? '<span class="page-link disabled" aria-disabled="true">Next</span>'
        : '<a class="page-link" href="' . e($buildUrl($currentPage + 1)) . '">Next</a>';

    $html .= '</nav>';
    return $html;
}

function renderEmptyState(string $title, string $message, ?string $ctaLabel = null, ?string $ctaHref = null): string
{
    $html = '<div class="empty-state">'
        . '<div class="empty-icon" aria-hidden="true">'
        . '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>'
        . '</div>'
        . '<h3>' . e($title) . '</h3>'
        . '<p>' . e($message) . '</p>';

    if ($ctaLabel && $ctaHref) {
        $html .= '<a href="' . e($ctaHref) . '" class="btn btn-primary">' . e($ctaLabel) . '</a>';
    }
    $html .= '</div>';
    return $html;
}

function renderFlashToasts(): string
{
    $flashes = getFlashes();
    if (empty($flashes)) {
        return '<div id="toast-container" class="toast-container" aria-live="polite"></div>';
    }
    $html = '<div id="toast-container" class="toast-container" aria-live="polite">';
    foreach ($flashes as $item) {
        $html .= '<div class="toast toast-' . e($item['type']) . '" role="status">'
            . '<div class="toast-body">' . e($item['message']) . '</div>'
            . '<button type="button" class="toast-close" aria-label="Dismiss notification">&times;</button>'
            . '</div>';
    }
    $html .= '</div>';
    return $html;
}

function renderConfirmModal(): string
{
    return '<div id="confirm-modal" class="modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title">'
        . '<div class="modal-dialog modal-sm">'
        . '<div class="modal-header">'
        . '<h3 id="confirm-modal-title">Confirm Action</h3>'
        . '<button type="button" class="btn-icon modal-close" data-modal-close aria-label="Close">&times;</button>'
        . '</div>'
        . '<div class="modal-body"><p id="confirm-modal-message">Are you sure you want to continue?</p></div>'
        . '<div class="modal-footer">'
        . '<button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>'
        . '<button type="button" id="confirm-modal-submit" class="btn btn-danger">Confirm</button>'
        . '</div>'
        . '</div>'
        . '</div>';
}

/**
 * Stream a safe RFC-4180 CSV download (protects against spreadsheet formula injection).
 */
function streamCsvDownload(string $filename, array $headers, array $rows): never
{
    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?? 'export.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $safeName . '"');
    header('X-Content-Type-Options: nosniff');

    $out = fopen('php://output', 'w');
    // UTF-8 BOM for clean Excel compatibility
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);

    foreach ($rows as $row) {
        $sanitized = array_map(static function ($cell): string {
            $str = (string) ($cell ?? '');
            if ($str !== '' && preg_match('/^[\s\x{FEFF}]*[=+@-]|^[\t\r\n]/u', $str)) {
                return "'" . $str;
            }
            return $str;
        }, $row);
        fputcsv($out, $sanitized);
    }

    fclose($out);
    exit;
}
