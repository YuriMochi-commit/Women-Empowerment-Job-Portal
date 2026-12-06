<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect(home_for(current_user()['role']));
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = substr(strtolower(post('email')), 0, 190);
    $ip = substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);
    $since = date('Y-m-d H:i:s', time() - 900);
    run('DELETE FROM login_attempts WHERE created_at < ?', [$since]);
    if ((int) value('SELECT COUNT(*) FROM login_attempts WHERE email=? AND ip=?', [$email, $ip]) >= 5
        || (int) value('SELECT COUNT(*) FROM login_attempts WHERE ip=?', [$ip]) >= 30) {
        $error = 'Too many attempts. Please wait 15 minutes.';
    } else {
        $u = one('SELECT * FROM users WHERE email=?', [$email]);
        if ($u && password_verify((string) ($_POST['password'] ?? ''), $u['password_hash'])) {
            if ($u['status'] !== 'active') $error = 'This account is blocked. Please contact us.';
            else {
                run('DELETE FROM login_attempts WHERE email=? AND ip=?', [$email, $ip]);
                sign_in((int) $u['id'], $u['password_hash']);
                redirect(home_for($u['role']));
            }
        } else {
            run('INSERT INTO login_attempts (email,ip,created_at) VALUES (?,?,?)', [$email, $ip, now()]);
            $error = 'Email or password is incorrect.';
        }
    }
}
page_start('Log in');
?>
<div class="auth panel">
  <h1>Log in</h1>
  <?php if ($error) echo '<div class="alert alert-danger">' . e($error) . '</div>'; ?>
  <form method="post"><?= csrf_field() ?>
    <?= field('email', 'Email', post('email'), 'email', 'required') ?>
    <?= field('password', 'Password', '', 'password', 'required autocomplete="current-password"') ?>
    <button class="btn btn-primary w-100">Log in</button>
  </form>
  <p class="mt-3">New here? <a href="register.php">Create an account</a><br>Forgot your password? <a href="contact.php">Contact us</a> and an administrator will reset it.</p>
</div>
<?php page_end();
