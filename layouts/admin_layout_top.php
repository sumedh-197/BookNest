<?php
declare(strict_types=1);

/**
 * Admin Panel Shell Top Layout
 * Expected variables: $pageTitle, $activeMenu
 */
$admin = requireAdmin();
$pageTitle = $pageTitle ?? 'Dashboard';
$activeMenu = $activeMenu ?? 'dashboard';

$pdo = getDB();
$pendingStudentsCount = (int) $pdo->query("SELECT COUNT(*) FROM members WHERE membership_status = 'pending'")->fetchColumn();
$pendingRenewalsCount = (int) $pdo->query("SELECT COUNT(*) FROM renewal_requests WHERE status = 'pending'")->fetchColumn();
$initials = strtoupper(mb_substr($admin['full_name'], 0, 1));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> — BookNest Admin</title>
  <script>
    (function(){try{var t=localStorage.getItem('booknest_theme');if(t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme:dark)').matches)){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();
  </script>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" aria-label="Admin navigation">
    <div class="sidebar-header">
      <a href="<?= e(url('admin/dashboard.php')) ?>" class="sidebar-brand">
        <span class="sidebar-brand-badge" aria-hidden="true">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
        </span>
        <span class="sidebar-label">BookNest Admin</span>
      </a>
    </div>

    <nav class="sidebar-nav">
      <div class="sidebar-group-label">Overview</div>
      <a href="<?= e(url('admin/dashboard.php')) ?>" class="sidebar-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
        <span class="sidebar-label">Dashboard</span>
      </a>

      <div class="sidebar-group-label">Catalogue</div>
      <a href="<?= e(url('admin/books.php')) ?>" class="sidebar-link <?= $activeMenu === 'books' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
        <span class="sidebar-label">Books</span>
      </a>
      <a href="<?= e(url('admin/categories.php')) ?>" class="sidebar-link <?= $activeMenu === 'categories' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
        <span class="sidebar-label">Categories</span>
      </a>

      <div class="sidebar-group-label">Circulation</div>
      <a href="<?= e(url('admin/students.php')) ?>" class="sidebar-link <?= $activeMenu === 'students' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <span class="sidebar-label">Students</span>
        <?php if ($pendingStudentsCount > 0): ?><span class="sidebar-count"><?= $pendingStudentsCount ?></span><?php endif; ?>
      </a>
      <a href="<?= e(url('admin/issue-return.php')) ?>" class="sidebar-link <?= $activeMenu === 'issue-return' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 2l4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/></svg>
        <span class="sidebar-label">Issue &amp; Return</span>
      </a>
      <a href="<?= e(url('admin/reservations.php')) ?>" class="sidebar-link <?= $activeMenu === 'reservations' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
        <span class="sidebar-label">Reservations</span>
      </a>
      <a href="<?= e(url('admin/renewals.php')) ?>" class="sidebar-link <?= $activeMenu === 'renewals' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
        <span class="sidebar-label">Renewals</span>
        <?php if ($pendingRenewalsCount > 0): ?><span class="sidebar-count"><?= $pendingRenewalsCount ?></span><?php endif; ?>
      </a>
      <a href="<?= e(url('admin/fines.php')) ?>" class="sidebar-link <?= $activeMenu === 'fines' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        <span class="sidebar-label">Fines</span>
      </a>

      <div class="sidebar-group-label">Administration</div>
      <a href="<?= e(url('admin/inquiries.php')) ?>" class="sidebar-link <?= $activeMenu === 'inquiries' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/></svg>
        <span class="sidebar-label">Inquiries</span>
      </a>
      <a href="<?= e(url('admin/reports.php')) ?>" class="sidebar-link <?= $activeMenu === 'reports' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
        <span class="sidebar-label">Reports</span>
      </a>
      <a href="<?= e(url('admin/settings.php')) ?>" class="sidebar-link <?= $activeMenu === 'settings' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        <span class="sidebar-label">Settings</span>
      </a>
    </nav>

    <div class="sidebar-footer">
      <a href="<?= e(url('index.php')) ?>" class="sidebar-link">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        <span class="sidebar-label">Public Website</span>
      </a>
      <form method="post" action="<?= e(url('logout.php')) ?>">
        <?= csrfField() ?>
        <button type="submit" class="sidebar-link" style="width:100%;border:0;background:transparent;cursor:pointer;font-family:inherit;text-align:left;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          <span class="sidebar-label">Sign Out</span>
        </button>
      </form>
    </div>
  </aside>
  <div class="sidebar-backdrop" data-sidebar-backdrop></div>

  <div class="app-main">
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="btn-icon" data-sidebar-toggle aria-label="Toggle sidebar">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <div class="breadcrumb">
          <span>Admin</span>
          <span>/</span>
          <strong><?= e($pageTitle) ?></strong>
        </div>
      </div>
      <div class="topbar-right">
        <button type="button" class="btn-icon" data-theme-toggle aria-label="Toggle color theme">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
        </button>
        <div class="user-chip">
          <span class="user-avatar"><?= e($initials) ?></span>
          <span class="nowrap" style="font-weight:600;"><?= e($admin['full_name']) ?></span>
        </div>
      </div>
    </header>
    <?= renderFlashToasts() ?>
    <main class="app-content">
