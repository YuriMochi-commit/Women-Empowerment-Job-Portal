<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role('employer');
$id = (int) query('id');
$job = [];
if ($id) $job = one('SELECT * FROM jobs WHERE id=? AND employer_id=?', [$id, $user['id']]) ?? abort(404, 'Job not found.');
$limits = ['title' => 150, 'location' => 100, 'description' => 5000, 'requirements' => 3000, 'benefits' => 3000];
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = [];
    foreach (['title', 'location', 'job_type', 'category', 'salary_min', 'salary_max', 'description', 'requirements', 'benefits', 'deadline'] as $f) $d[$f] = post($f);
    $isMoney = fn($v) => $v === '' || (ctype_digit($v) && strlen($v) <= 9);
    if ($d['title'] === '' || $d['location'] === '' || $d['description'] === '') $error = 'Title, location and description are required.';
    elseif ($error = too_long($limits)) {}
    elseif (!in_array($d['job_type'], JOB_TYPES, true) || !in_array($d['category'], CATEGORIES, true)) $error = 'Choose a job type and category.';
    elseif (!$isMoney($d['salary_min']) || !$isMoney($d['salary_max'])) $error = 'Salary must be a whole number.';
    elseif ($d['salary_min'] !== '' && $d['salary_max'] !== '' && (int) $d['salary_min'] > (int) $d['salary_max']) $error = 'Minimum salary is higher than maximum salary.';
    elseif ($d['deadline'] !== '' && (!valid_date($d['deadline']) || $d['deadline'] < today())) $error = 'Deadline must be today or later.';
    else {
        $vals = array_map(fn($v) => $v === '' ? null : $v, array_values($d));
        $cols = array_keys($d);
        // Every new or edited job goes back to review.
        if ($job) run('UPDATE jobs SET ' . implode(',', array_map(fn($c) => "$c=?", $cols)) . ", status='pending' WHERE id=? AND employer_id=?", [...$vals, $id, $user['id']]);
        else run('INSERT INTO jobs (' . implode(',', $cols) . ",employer_id,status,created_at) VALUES (" . str_repeat('?,', count($cols)) . '?,?,?)', [...$vals, $user['id'], 'pending', now()]);
        flash('Job saved and sent for review.');
        redirect('employer/index.php');
    }
    $job = $d;
}
$v = fn(string $k) => $job[$k] ?? '';
page_start($id ? 'Edit job' : 'Post a job');
?>
<h1 class="page-title"><?= $id ? 'Edit job' : 'Post a job' ?></h1>
<?php if ($error) echo '<div class="alert alert-danger">' . e($error) . '</div>'; ?>
<form method="post" class="panel col-lg-8"><?= csrf_field() ?>
  <?= field('title', 'Job title', $v('title'), 'text', 'required maxlength="150"') ?>
  <?= field('location', 'Location', $v('location'), 'text', 'required maxlength="100"') ?>
  <?= select('job_type', 'Job type', JOB_TYPES, $v('job_type')) ?>
  <?= select('category', 'Category', CATEGORIES, $v('category')) ?>
  <?= field('salary_min', 'Minimum monthly salary (MMK, optional)', $v('salary_min'), 'number', 'min="0" max="999999999"') ?>
  <?= field('salary_max', 'Maximum monthly salary (MMK, optional)', $v('salary_max'), 'number', 'min="0" max="999999999"') ?>
  <?= area('description', 'Description', $v('description'), 'required maxlength="5000"', 6) ?>
  <?= area('requirements', 'Requirements', $v('requirements'), 'maxlength="3000"') ?>
  <?= area('benefits', 'Benefits', $v('benefits'), 'maxlength="3000"') ?>
  <?= field('deadline', 'Application deadline (optional)', $v('deadline'), 'date', 'min="' . today() . '"') ?>
  <button class="btn btn-primary">Save job</button>
</form>
<?php page_end();
