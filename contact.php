<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];
$form = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $form['name']    = cleanText($_POST['name'] ?? '', 120);
    $form['email']   = cleanText($_POST['email'] ?? '', 150);
    $form['subject'] = cleanText($_POST['subject'] ?? '', 180);
    $form['message'] = cleanMultiline($_POST['message'] ?? '', 2500);

    if ($form['name'] === '') {
        $errors[] = 'Please enter your full name.';
    }
    if (!isValidEmail($form['email'])) {
        $errors[] = 'Please provide a valid email address.';
    }
    if ($form['subject'] === '') {
        $errors[] = 'Please enter a subject.';
    }
    if (mb_strlen($form['message']) < 10) {
        $errors[] = 'Please enter a message of at least 10 characters.';
    }

    if (empty($errors) && time()-(int)($_SESSION['_contact_last'] ?? 0)<30) $errors[]='Please wait 30 seconds before sending another inquiry.';
    if (empty($errors)) {
        $stmt = getDB()->prepare(
            'INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$form['name'], $form['email'], $form['subject'], $form['message']]);
        $_SESSION['_contact_last']=time();
        flash('success', 'Thank you! Your inquiry has been received by the library desk.');
        redirect('contact.php');
    }
}

$pageTitle = 'Contact Library';
$activeNav = 'contact';
require __DIR__ . '/layouts/public_header.php';
?>

<section class="section" style="padding-top:40px;">
  <div class="container">
    <div class="page-header">
      <div>
        <h1>Contact the Library Desk</h1>
        <p class="page-subtitle">Reach out regarding book acquisitions, membership approvals, or circulation support.</p>
      </div>
    </div>

    <div class="grid-sidebar">
      <div class="panel" style="padding:28px;">
        <h2 style="font-size:1.15rem;margin-bottom:16px;">Send a Message</h2>

        <?php if (!empty($errors)): ?>
          <div class="alert-box alert-error">
            <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post">
          <?= csrfField() ?>
          <div class="form-grid">
            <div class="form-group">
              <label for="c-name">Full Name</label>
              <input id="c-name" type="text" name="name" class="form-control" required value="<?= e($form['name']) ?>">
            </div>
            <div class="form-group">
              <label for="c-email">Email Address</label>
              <input id="c-email" type="email" name="email" class="form-control" required value="<?= e($form['email']) ?>">
            </div>
            <div class="form-group form-span-2">
              <label for="c-subject">Subject</label>
              <input id="c-subject" type="text" name="subject" class="form-control" required value="<?= e($form['subject']) ?>" placeholder="Book request, membership query, or fine inquiry">
            </div>
            <div class="form-group form-span-2">
              <label for="c-message">Message</label>
              <textarea id="c-message" name="message" class="form-control" rows="5" required><?= e($form['message']) ?></textarea>
            </div>
          </div>
          <div style="margin-top:18px;">
            <button type="submit" class="btn btn-primary">Send Message</button>
          </div>
        </form>
      </div>

      <div class="panel" style="padding:24px;">
        <h2 style="font-size:1.1rem;margin-bottom:14px;">Circulation Desk Details</h2>
        <div style="display:grid;gap:14px;font-size:0.88rem;">
          <div>
            <div class="text-muted" style="font-size:0.78rem;">Library</div>
            <strong><?= e(setting('library_name')) ?></strong>
          </div>
          <div>
            <div class="text-muted" style="font-size:0.78rem;">Address</div>
            <strong><?= e(setting('library_address')) ?></strong>
          </div>
          <div>
            <div class="text-muted" style="font-size:0.78rem;">Email</div>
            <strong><?= e(setting('contact_email')) ?></strong>
          </div>
          <div>
            <div class="text-muted" style="font-size:0.78rem;">Phone</div>
            <strong><?= e(setting('contact_phone')) ?></strong>
          </div>
          <div>
            <div class="text-muted" style="font-size:0.78rem;">Hours</div>
            <strong><?= e(setting('opening_hours')) ?></strong>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/layouts/public_footer.php'; ?>
