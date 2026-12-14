<?php
declare(strict_types=1);

/**
 * Student Panel Shell Top Layout
 * Expected variables: $pageTitle, $activeMenu
 */
$studentCtx = requireStudent();
$studentUser = $studentCtx['user'];
$member = $studentCtx['member'];
$pageTitle = $pageTitle ?? 'Dashboard';
$activeMenu = $activeMenu ?? 'dashboard';
$initials = strtoupper(mb_substr($member['full_name'], 0, 1));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> — BookNest Student</title>
  <script>
    (function(){try{var t=localStorage.getItem('booknest_theme');if(t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme:dark)').matches)){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();
  </script>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" aria-label="Student navigation">
    <div class="sidebar-header">
      <a href="<?= e(url('student/dashboard.php')) ?>" class="sidebar-brand">
        <span class="sidebar-brand-badge" aria-hidden="true">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
        </span>
        <span class="sidebar-label">BookNest</span>
      </a>
    </div>

    <nav class="sidebar-nav">
      <div class="sidebar-group-label">My Library</div>
      <a href="<?= e(url('student/dashboard.php')) ?>" class="sidebar-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
        <span class="sidebar-label">Dashboard</span>
      </a>
      <a href="<?= e(url('student/books.php')) ?>" class="sidebar-link <?= $activeMenu === 'books' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <span class="sidebar-label">Browse Books</span>
      </a>
      <a href="<?= e(url('student/issued-books.php')) ?>" class="sidebar-link <?= $activeMenu === 'issued' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
        <span class="sidebar-label">My Books &amp; History</span>
      </a>
      <a href="<?= e(url('student/reservations.php')) ?>" class="sidebar-link <?= $activeMenu === 'reservations' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
        <span class="sidebar-label">Reservations</span>
      </a>
      <a href="<?= e(url('student/fines.php')) ?>" class="sidebar-link <?= $activeMenu === 'fines' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        <span class="sidebar-label">Fines &amp; Payments</span>
      </a>

      <div class="sidebar-group-label">Account</div>
      <a href="<?= e(url('student/library-card.php')) ?>" class="sidebar-link <?= $activeMenu === 'card' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
        <span class="sidebar-label">Digital Library Card</span>
      </a>
      <a href="<?= e(url('student/profile.php')) ?>" class="sidebar-link <?= $activeMenu === 'profile' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <span class="sidebar-label">Profile &amp; Security</span>
      </a>
    </nav>

    <div class="sidebar-footer">
      <a href="<?= e(url('index.php')) ?>" class="sidebar-link">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
        <span class="sidebar-label">Library Home</span>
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
          <span>Student Portal</span>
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
          <span class="nowrap" style="font-weight:600;"><?= e($member['full_name']) ?></span>
        </div>
      </div>
    </header>
    <?= renderFlashToasts() ?>
    <main class="app-content">
