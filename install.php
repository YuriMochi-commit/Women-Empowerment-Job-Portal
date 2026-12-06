<?php
// One-time setup: creates the tables and the first administrator. Delete this file afterwards.
require __DIR__ . '/includes/bootstrap.php';

$driver = config('db_driver');
$schema = str_replace(
    ['{PK}', '{OPT}'],
    $driver === 'sqlite' ? ['INTEGER PRIMARY KEY AUTOINCREMENT', ''] : ['INT AUTO_INCREMENT PRIMARY KEY', ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'],
    file_get_contents(ROOT . '/database/schema.sql')
);
$key = (string) config('setup_key');
if (strlen($key) < 12) exit('Set a setup_key of at least 12 characters in config.php first.');
$error = null;
$exists = function (): bool {
    try { return (bool) value("SELECT id FROM users WHERE role='admin' LIMIT 1"); }
    catch (PDOException $e) { return false; }   // tables not created yet
};
if ($exists()) abort(403, 'Setup is already complete. Please delete install.php.');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(post('email'));
    $password = (string) ($_POST['password'] ?? '');
    if (!hash_equals($key, post('setup_key'))) $error = 'Wrong setup key.';
    elseif (post('name') === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a name and a valid email.';
    elseif ($error = password_problem($password)) {}
    else {
        foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) db()->exec($statement);
        run('INSERT INTO users (name,email,password_hash,phone,role,created_at) VALUES (?,?,?,?,?,?)',
            [post('name'), $email, password_hash($password, PASSWORD_DEFAULT), '-', 'admin', now()]);
        flash('Setup complete. Log in, then delete install.php from your server.');
        redirect('login.php');
    }
}
// The navigation bar reads the session user, so it must not need tables yet.
unset($_SESSION['uid']);
page_start('Setup');
?>
<div class="narrow">
  <h1 class="h3">First-time setup</h1>
  <?php if ($error) echo '<div class="alert alert-danger">' . e($error) . '</div>'; ?>
  <form method="post"><?= csrf_field() ?>
    <?= field('setup_key', 'Setup key (from config.php)', '', 'password', 'required') . field('name', 'Admin name', post('name'), 'text', 'required') . field('email', 'Admin email', post('email'), 'email', 'required') . field('password', 'Admin password', '', 'password', 'required minlength="8"') ?>
    <button class="btn btn-primary">Create tables and admin</button>
  </form>
</div>
<?php page_end();
