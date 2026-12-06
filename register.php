<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect(home_for(current_user()['role']));
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = post('name'); $email = strtolower(post('email')); $phone = post('phone');
    $role = post('role') === 'employer' ? 'employer' : 'seeker';   // admin can never be self-registered
    $password = (string) ($_POST['password'] ?? '');
    if (post('website_url') !== '') abort(400, 'Request rejected.');   // spam trap
    if ($name === '' || $phone === '') $error = 'Name and phone number are required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Please enter a valid email address.';
    elseif (!preg_match('/^\+?[0-9 \-]{6,20}$/', $phone)) $error = 'Please enter a valid phone number (digits only).';
    elseif ($error = too_long(['name' => 100, 'email' => 190, 'company_name' => 150])) {}
    elseif ($error = password_problem($password)) {}
    elseif ($password !== (string) ($_POST['cpassword'] ?? '')) $error = 'Passwords do not match.';
    elseif ($role === 'employer' && post('company_name') === '') $error = 'Company name is required for employers.';
    elseif (empty($_POST['agree'])) $error = 'Please accept the terms and privacy policy.';
    elseif (one('SELECT id FROM users WHERE email=?', [$email])) $error = 'This email address is already registered.';
    else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        db()->beginTransaction();
        run('INSERT INTO users (name,email,password_hash,phone,role,created_at) VALUES (?,?,?,?,?,?)', [$name, $email, $hash, $phone, $role, now()]);
        $id = (int) db()->lastInsertId();
        if ($role === 'employer') run('INSERT INTO companies (user_id,company_name,status) VALUES (?,?,?)', [$id, post('company_name'), 'pending']);
        db()->commit();
        sign_in($id, $hash);
        flash('Welcome! Your account was created.');
        redirect($role === 'employer' ? 'employer/index.php' : 'profile.php');
    }
}
page_start('Register');
?>
<div class="auth panel">
  <h1>Create an account</h1>
  <?php if ($error) echo '<div class="alert alert-danger">' . e($error) . '</div>'; ?>
  <form method="post" class="register"><?= csrf_field() ?>
    <?php $employer = (post('role') ?: query('role')) === 'employer'; ?>
    <fieldset class="roles"><legend class="visually-hidden">Account type</legend>
      <input type="radio" name="role" value="seeker" id="role-seeker" <?= $employer ? '' : 'checked' ?>><label for="role-seeker"><i class="bi bi-person"></i> I want a job</label>
      <input type="radio" name="role" value="employer" id="role-employer" <?= $employer ? 'checked' : '' ?>><label for="role-employer"><i class="bi bi-building"></i> I am hiring</label>
    </fieldset>
    <?= field('name', 'Your name', post('name'), 'text', 'required maxlength="100"') ?>
    <div class="employer-only"><?= field('company_name', 'Company name', post('company_name'), 'text', 'maxlength="150"') ?></div>
    <?= field('email', 'Email', post('email'), 'email', 'required maxlength="190"') ?>
    <?= field('phone', 'Phone number', post('phone'), 'tel', 'required maxlength="20"') ?>
    <?= field('password', 'Password (8+ characters)', '', 'password', 'required minlength="8" maxlength="72" autocomplete="new-password"') ?>
    <?= field('cpassword', 'Confirm password', '', 'password', 'required autocomplete="new-password"') ?>
    <input class="hp" name="website_url" tabindex="-1" autocomplete="off" aria-hidden="true">
    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="agree" id="agree" value="1" required>
      <label class="form-check-label" for="agree">I accept the <a href="terms.php">terms</a> and <a href="privacy.php">privacy policy</a>.</label></div>
    <button class="btn btn-primary w-100">Register</button>
  </form>
  <p class="mt-3">Already have an account? <a href="login.php">Log in</a></p>
</div>
<?php page_end();
