<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_role();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!password_verify((string) ($_POST['current'] ?? ''), $user['password_hash'])) flash('Current password is incorrect.', 'danger');
    elseif (post('action') === 'password') {
        $new = (string) ($_POST['new'] ?? '');
        if ($err = password_problem($new)) flash($err, 'danger');
        elseif ($new !== (string) ($_POST['confirm'] ?? '')) flash('New passwords do not match.', 'danger');
        elseif (password_verify($new, $user['password_hash'])) flash('Choose a password different from the current one.', 'danger');
        else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            run('UPDATE users SET password_hash=?, must_change_password=0 WHERE id=?', [$hash, $user['id']]);
            sign_in((int) $user['id'], $hash);
            flash('Password changed.');
        }
    } elseif (post('action') === 'delete' && $user['role'] !== 'admin') {
        delete_user((int) $user['id']);
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Your account and data were deleted.');
        redirect('index.php');
    }
    redirect('account.php');
}
page_start('Account');
?>
<div class="auth panel">
  <h1>Account</h1>
  <p><?= e($user['name']) ?><br><?= e($user['email']) ?></p>
  <h2 class="h5">Change password</h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
    <?= field('current', 'Current password', '', 'password', 'required') ?>
    <?= field('new', 'New password', '', 'password', 'required minlength="8" maxlength="72"') ?>
    <?= field('confirm', 'Confirm new password', '', 'password', 'required') ?>
    <button class="btn btn-primary">Change password</button>
  </form>
  <?php if ($user['role'] !== 'admin' && !$user['must_change_password']): ?>
  <hr><h2 class="h5">Delete account</h2>
  <p>This permanently removes your profile, files, applications and job posts.</p>
  <form method="post" data-confirm="Delete your account permanently?"><?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <div class="mb-3"><input class="form-control" type="password" name="current" placeholder="Current password" aria-label="Current password" required></div>
    <button class="btn btn-outline-danger">Delete my account</button>
  </form>
  <?php endif; ?>
</div>
<?php page_end();
