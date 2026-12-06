<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role('employer');
$company = one('SELECT * FROM companies WHERE user_id=?', [$user['id']]);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    if ($action === 'company') {
        $name = post('company_name'); $site = post('website');
        if ($name === '') flash('Company name is required.', 'danger');
        elseif ($err = too_long(['company_name' => 150, 'description' => 3000, 'website' => 255, 'address' => 255])) flash($err, 'danger');
        elseif ($site !== '' && !safe_url($site)) flash('Website must start with http:// or https://', 'danger');
        else {
            // A new name or website needs a fresh review.
            $status = ($name !== $company['company_name'] || $site !== (string) $company['website']) ? 'pending' : $company['status'];
            run('UPDATE companies SET company_name=?, description=?, website=?, address=?, status=? WHERE user_id=?', [$name, post('description'), $site, post('address'), $status, $user['id']]);
            flash('Company profile saved.');
        }
    } else {
        $id = (int) post('id');
        if ($action === 'close') run("UPDATE jobs SET status='closed' WHERE id=? AND employer_id=?", [$id, $user['id']]);
        if ($action === 'reopen') run("UPDATE jobs SET status='pending' WHERE id=? AND employer_id=? AND status='closed'", [$id, $user['id']]);
        if ($action === 'delete') run('DELETE FROM jobs WHERE id=? AND employer_id=?', [$id, $user['id']]);
    }
    redirect('employer/index.php');
}
$jobs = rows('SELECT j.*, (SELECT COUNT(*) FROM applications a WHERE a.job_id=j.id) AS applicants FROM jobs j WHERE employer_id=? ORDER BY id DESC', [$user['id']]);
page_start('Employer dashboard');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div><h1 class="page-title mb-1"><?= e($company['company_name']) ?></h1>Company review status: <?= badge($company['status']) ?></div>
  <a class="btn btn-primary" href="job_form.php"><i class="bi bi-plus-lg"></i> Post a job</a>
</div>
<?php if ($company['status'] !== 'approved') echo '<div class="alert alert-warning">Your jobs become public after an administrator approves your company and each job.</div>'; ?>
<div class="row g-3 mb-4">
  <?= stat_box(count($jobs), 'Job posts') . stat_box(count(array_filter($jobs, fn($j) => $j['status'] === 'approved')), 'Approved') . stat_box((int) array_sum(array_column($jobs, 'applicants')), 'Applicants') ?>
</div>
<div class="panel table-responsive"><table class="table align-middle">
  <tr><th>Title</th><th>Status</th><th>Deadline</th><th>Applicants</th><th>Actions</th></tr>
  <?php foreach ($jobs as $j): $id = (int) $j['id']; ?>
  <tr><td><a href="../job.php?id=<?= $id ?>"><?= e($j['title']) ?></a></td><td><?= badge($j['status']) ?></td><td><?= e($j['deadline'] ?: '—') ?></td>
    <td><a href="applicants.php?job=<?= $id ?>"><?= (int) $j['applicants'] ?> view</a></td>
    <td><a class="btn btn-sm btn-outline-primary" href="job_form.php?id=<?= $id ?>">Edit</a>
      <?= $j['status'] === 'closed' ? action_button('reopen', $id, 'Reopen') : action_button('close', $id, 'Close', 'outline-secondary') ?>
      <?= action_button('delete', $id, 'Delete', 'outline-danger', 'Delete this job and its applications?') ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php if (!$jobs) echo '<p class="text-muted">No jobs yet.</p>'; ?>
<h2 class="h4 mt-5">Company profile</h2>
<form method="post" class="panel col-lg-8"><?= csrf_field() ?><input type="hidden" name="action" value="company">
  <?= field('company_name', 'Company name', $company['company_name'], 'text', 'required maxlength="150"') ?>
  <?= area('description', 'About the company', $company['description'], 'maxlength="3000"') ?>
  <?= field('website', 'Website', $company['website'], 'url', 'maxlength="255"') ?>
  <?= field('address', 'Address', $company['address'], 'text', 'maxlength="255"') ?>
  <button class="btn btn-primary">Save profile</button>
</form>
<?php page_end();
