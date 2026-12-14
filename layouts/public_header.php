<?php
declare(strict_types=1);

/**
 * Public Website Header Layout
 * Expected variables: $pageTitle (string), $activeNav (string)
 */
$pageTitle = $pageTitle ?? setting('library_name', 'BookNest Central Library');
$activeNav = $activeNav ?? '';
$user = currentUser();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> — BookNest</title>
  <meta name="description" content="<?= e(setting('library_tagline')) ?>">
  <script>
    (function(){try{var t=localStorage.getItem('booknest_theme');if(t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme:dark)').matches)){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();
  </script>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body style="display:flex;flex-direction:column;min-height:100vh;">
<header class="site-header">
  <div class="container site-header-inner">
    <a href="<?= e(url('index.php')) ?>" class="brand-mark">
      <span class="brand-icon" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
      </span>
      BookNest
    </a>

    <nav id="site-nav" class="site-nav" aria-label="Primary navigation">
      <a href="<?= e(url('index.php')) ?>" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Home</a>
      <a href="<?= e(url('catalogue.php')) ?>" class="<?= $activeNav === 'catalogue' ? 'active' : '' ?>">Catalogue</a>
      <a href="<?= e(url('about.php')) ?>" class="<?= $activeNav === 'about' ? 'active' : '' ?>">About</a>
      <a href="<?= e(url('rules.php')) ?>" class="<?= $activeNav === 'rules' ? 'active' : '' ?>">Rules</a>
      <a href="<?= e(url('contact.php')) ?>" class="<?= $activeNav === 'contact' ? 'active' : '' ?>">Contact</a>
    </nav>

    <div class="site-header-actions">
      <button type="button" class="btn-icon" data-theme-toggle aria-label="Toggle color theme">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
      </button>
      <?php if ($user): ?>
        <a href="<?= e(url($user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php')) ?>" class="btn btn-primary btn-sm">
          <?= $user['role'] === 'admin' ? 'Admin Panel' : 'Student Portal' ?>
        </a>
      <?php else: ?>
        <a href="<?= e(url('login.php')) ?>" class="btn btn-primary btn-sm">Sign In</a>
      <?php endif; ?>
      <button type="button" class="btn-icon mobile-menu-btn" data-mobile-nav-toggle aria-label="Toggle navigation menu">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
    </div>
  </div>
</header>
<?= renderFlashToasts() ?>
<main style="flex:1;">
