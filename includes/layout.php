<?php
const CATEGORY_ICONS = ['IT & Software' => 'laptop', 'Finance & Accounting' => 'calculator', 'Sales & Marketing' => 'megaphone', 'Education' => 'book',
    'Healthcare' => 'heart-pulse', 'Administration' => 'folder2-open', 'Manufacturing' => 'gear', 'Hospitality' => 'cup-hot', 'Other' => 'grid'];

function nav_link(string $path, string $label): string {
    $here = (BASE ? basename(dirname($_SERVER['SCRIPT_FILENAME'])) . '/' : '') . basename($_SERVER['SCRIPT_FILENAME']);
    return '<li class="nav-item"><a class="nav-link' . ($here === $path ? ' active" aria-current="page' : '') . '" href="' . e(url($path)) . '">' . e($label) . '</a></li>';
}
function page_start(string $title, bool $wide = false): void {
    $u = current_user();
    ?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | <?= e(config('site_name')) ?></title>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Myanmar:wght@400;600;700&display=swap">
  <link rel="stylesheet" href="<?= url('assets/vendor/bootstrap/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/site.css') ?>?v=2">
</head>
<body>
<nav class="navbar navbar-expand-lg site-nav sticky-top">
  <div class="container">
    <a class="navbar-brand" href="<?= url('index.php') ?>"><span class="brand-mark">W</span> Women's Jobs</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav me-auto ms-lg-4">
        <?= nav_link('jobs.php', 'Find jobs') ?>
        <?php if ($u && $u['role'] === 'seeker') echo nav_link('applications.php', 'My applications') . nav_link('profile.php', 'My CV'); ?>
        <?php if ($u && $u['role'] === 'employer') echo nav_link('employer/index.php', 'My job posts') . nav_link('employer/job_form.php', 'Post a job'); ?>
        <?php if ($u && $u['role'] === 'admin') echo nav_link('admin/index.php', 'Review') . nav_link('admin/users.php', 'Users'); ?>
        <?= nav_link('about.php', 'About') . nav_link('contact.php', 'Contact') ?>
      </ul>
      <div class="d-flex flex-column flex-lg-row gap-2 align-items-lg-center py-2 py-lg-0">
        <?php if (!$u): ?>
          <a class="btn btn-link nav-login" href="<?= url('login.php') ?>">Log in</a>
          <a class="btn btn-primary" href="<?= url('register.php') ?>">Create account</a>
        <?php else: ?>
          <a class="btn btn-outline-primary" href="<?= url('account.php') ?>"><i class="bi bi-person-circle"></i> <?= e(mb_strimwidth($u['name'], 0, 18, '…')) ?></a>
          <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button class="btn btn-link nav-login">Log out</button></form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
<main class="<?= $wide ? '' : 'container py-4 py-lg-5' ?>">
<?php
    if (!empty($_SESSION['flash'])) {
        echo $wide ? '<div class="container pt-3">' : '';
        foreach ($_SESSION['flash'] as [$type, $message]) echo '<div class="alert alert-' . e($type) . '" role="alert">' . e($message) . '</div>';
        echo $wide ? '</div>' : '';
        unset($_SESSION['flash']);
    }
}
function page_end(): void { ?>
</main>
<footer class="site-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-5">
        <div class="navbar-brand text-white mb-2"><span class="brand-mark">W</span> Women's Jobs</div>
        <p>A job portal for women, with employers and job posts checked before they are published.</p>
      </div>
      <div class="col-6 col-lg-2"><h2>Job seekers</h2><a href="<?= url('jobs.php') ?>">Find jobs</a><a href="<?= url('profile.php') ?>">My CV</a><a href="<?= url('applications.php') ?>">My applications</a></div>
      <div class="col-6 col-lg-2"><h2>Employers</h2><a href="<?= url('register.php?role=employer') ?>">Register a company</a><a href="<?= url('employer/job_form.php') ?>">Post a job</a></div>
      <div class="col-lg-3"><h2>Help</h2><a href="<?= url('contact.php') ?>">Contact us</a><a href="<?= url('privacy.php') ?>">Privacy</a><a href="<?= url('terms.php') ?>">Terms</a></div>
    </div>
    <p class="safety"><i class="bi bi-shield-check"></i> A genuine employer never asks you to pay to get a job, or to hand over your original NRC or passport.</p>
    <p class="mb-0">&copy; <?= date('Y') ?> <?= e(config('site_name')) ?></p>
  </div>
</footer>
<script src="<?= url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script>
document.addEventListener('submit', e => { const m = e.target.dataset.confirm; if (m && !confirm(m)) e.preventDefault(); });
</script>
</body>
</html>
<?php }

function field(string $name, string $label, $value = '', string $type = 'text', string $attrs = ''): string {
    return '<div class="mb-3"><label class="form-label" for="' . $name . '">' . e($label) . '</label><input class="form-control" type="' . $type
        . '" id="' . $name . '" name="' . $name . '" value="' . e($value) . '" ' . $attrs . '></div>';
}
function area(string $name, string $label, $value = '', string $attrs = '', int $rows = 3): string {
    return '<div class="mb-3"><label class="form-label" for="' . $name . '">' . e($label) . '</label><textarea class="form-control" rows="' . $rows
        . '" id="' . $name . '" name="' . $name . '" ' . $attrs . '>' . e($value) . '</textarea></div>';
}
function select(string $name, string $label, array $options, $value = '', string $empty = ''): string {
    $h = '<div class="mb-3"><label class="form-label" for="' . $name . '">' . e($label) . '</label><select class="form-select" id="' . $name . '" name="' . $name . '">';
    if ($empty !== '') $h .= '<option value="">' . e($empty) . '</option>';
    foreach ($options as $o) $h .= '<option value="' . e($o) . '"' . ($o === $value ? ' selected' : '') . '>' . e(ucfirst($o)) . '</option>';
    return $h . '</select></div>';
}
/** A one-button POST form for row actions. */
function action_button(string $action, int $id, string $label, string $style = 'outline-primary', string $confirm = ''): string {
    return '<form method="post" class="d-inline"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '">'
        . '<button class="btn btn-sm btn-' . $style . '">' . e($label) . '</button></form> ';
}
function avatar(string $name): string {
    return '<span class="avatar" aria-hidden="true">' . e(mb_strtoupper(mb_substr($name, 0, 1))) . '</span>';
}
function job_card(array $j): void { ?>
  <article class="job-card">
    <?= avatar($j['company_name']) ?>
    <div class="job-main">
      <h3><a class="stretched-link" href="<?= url('job.php?id=' . (int) $j['id']) ?>"><?= e($j['title']) ?></a></h3>
      <div class="company"><?= e($j['company_name']) ?></div>
      <ul class="facts">
        <li><i class="bi bi-geo-alt"></i> <?= e($j['location']) ?></li>
        <li><i class="bi bi-clock"></i> <?= e($j['job_type']) ?></li>
        <li><i class="bi bi-<?= CATEGORY_ICONS[$j['category']] ?? 'grid' ?>"></i> <?= e($j['category']) ?></li>
      </ul>
    </div>
    <div class="job-side">
      <strong><?= e(salary($j)) ?></strong>
      <span><?= $j['deadline'] ? 'Apply by ' . e(date('j M Y', strtotime($j['deadline']))) : 'Posted ' . e(date('j M Y', strtotime($j['created_at']))) ?></span>
    </div>
  </article>
<?php }
function empty_state(string $icon, string $text, string $link = '', string $label = ''): string {
    return '<div class="empty"><i class="bi bi-' . $icon . '"></i><p>' . e($text) . '</p>' . ($link ? '<a class="btn btn-outline-primary" href="' . e(url($link)) . '">' . e($label) . '</a>' : '') . '</div>';
}
function stat_box(int $number, string $label): string {
    return '<div class="col-4"><div class="stat"><strong>' . number_format($number) . '</strong><span>' . e($label) . '</span></div></div>';
}
