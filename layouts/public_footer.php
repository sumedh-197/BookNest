<?php
declare(strict_types=1);
?>
</main>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <h3><?= e(setting('library_name', 'BookNest Central Library')) ?></h3>
        <p style="font-size:0.875rem;color:#94a3b8;max-width:42ch;margin-bottom:12px;">
          <?= e(setting('college_name')) ?>. <?= e(setting('library_tagline')) ?>.
        </p>
        <p style="font-size:0.82rem;color:#94a3b8;"><?= e(setting('opening_hours')) ?></p>
      </div>
      <div>
        <h3>Explore</h3>
        <ul class="footer-links">
          <li><a href="<?= e(url('catalogue.php')) ?>">Book Catalogue</a></li>
          <li><a href="<?= e(url('about.php')) ?>">About Library</a></li>
          <li><a href="<?= e(url('rules.php')) ?>">Borrowing Rules</a></li>
          <li><a href="<?= e(url('contact.php')) ?>">Contact Desk</a></li>
        </ul>
      </div>
      <div>
        <h3>Portals</h3>
        <ul class="footer-links">
          <li><a href="<?= e(url('login.php')) ?>">Student Login</a></li>
          <li><a href="<?= e(url('register.php')) ?>">Student Registration</a></li>
          <li><a href="<?= e(url('admin-login.php')) ?>">Admin Login</a></li>
          <li><a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e(setting('college_name')) ?> — BookNest Library Management System.</span>
      <span><?= e(setting('contact_phone')) ?></span>
    </div>
  </div>
</footer>
<?= renderConfirmModal() ?>
<script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
