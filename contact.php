<?php
require __DIR__ . '/includes/bootstrap.php';
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('website_url') !== '') abort(400, 'Request rejected.');
    if (post('name') === '' || post('body') === '' || !filter_var(post('email'), FILTER_VALIDATE_EMAIL)) $error = 'Please fill in your name, a valid email and a message.';
    elseif ($error = too_long(['name' => 100, 'email' => 190, 'body' => 3000])) {}
    elseif (time() - ($_SESSION['last_message'] ?? 0) < 60) $error = 'Please wait a minute before sending another message.';
    else {
        run('INSERT INTO messages (name,email,body,created_at) VALUES (?,?,?,?)', [post('name'), post('email'), post('body'), now()]);
        $_SESSION['last_message'] = time();
        flash('Thank you. Your message was received.');
        redirect('contact.php');
    }
}
page_start('Contact');
?>
<div class="auth panel">
  <h1>Contact us</h1>
  <p>Email: <a href="mailto:<?= e(config('contact_email')) ?>"><?= e(config('contact_email')) ?></a></p>
  <?php if ($error) echo '<div class="alert alert-danger">' . e($error) . '</div>'; ?>
  <form method="post"><?= csrf_field() ?>
    <?= field('name', 'Name', post('name'), 'text', 'required maxlength="100"') . field('email', 'Email', post('email'), 'email', 'required maxlength="190"') . area('body', 'Message', post('body'), 'required maxlength="3000"', 5) ?>
    <input class="hp" name="website_url" tabindex="-1" autocomplete="off" aria-hidden="true">
    <button class="btn btn-primary">Send</button>
  </form>
</div>
<?php page_end();
