<?php
require __DIR__ . '/includes/bootstrap.php';
$id = (int) query('id');
$job = one('SELECT j.*, c.company_name, c.description AS about, c.website, c.status AS company_status, u.status AS owner_status ' . JOB_FROM . ' WHERE j.id=?', [$id]);
$user = current_user();
$public = $job && $job['status'] === 'approved' && $job['company_status'] === 'approved' && $job['owner_status'] === 'active'
    && (!$job['deadline'] || $job['deadline'] >= today());
$applied = $job && $user ? one('SELECT * FROM applications WHERE job_id=? AND user_id=?', [$id, $user['id']]) : null;
// Hidden jobs stay visible to their owner, the admin and people who already applied.
if (!$job || (!$public && !($user && ($user['role'] === 'admin' || (int) $user['id'] === (int) $job['employer_id'] || $applied)))) abort(404, 'Job not found.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_role('seeker');
    if (!$public) abort(403, 'This job is not open.');
    $action = post('action');
    if ($action === 'apply' && !$applied) {
        if (!one('SELECT user_id FROM profiles WHERE user_id=?', [$user['id']])) {
            flash('Please complete your CV before applying.', 'warning');
            redirect('profile.php');
        }
        if ($err = too_long(['cover_letter' => 3000])) flash($err, 'danger');
        else {
            run('INSERT INTO applications (job_id,user_id,cover_letter,status,created_at) VALUES (?,?,?,?,?)', [$id, $user['id'], post('cover_letter'), 'submitted', now()]);
            flash('Your application was sent.');
        }
    } elseif ($action === 'save') {
        if (!one('SELECT job_id FROM saved_jobs WHERE user_id=? AND job_id=?', [$user['id'], $id])) run('INSERT INTO saved_jobs (user_id,job_id) VALUES (?,?)', [$user['id'], $id]);
        flash('Job saved.');
    } elseif ($action === 'report') {
        $reason = post('reason');
        if ($reason === '' || mb_strlen($reason) > 1000) flash('Please describe the problem (up to 1000 characters).', 'danger');
        elseif (one('SELECT id FROM reports WHERE job_id=? AND user_id=? AND handled=0', [$id, $user['id']])) flash('You already reported this job.', 'info');
        else {
            run('INSERT INTO reports (job_id,user_id,reason,created_at) VALUES (?,?,?,?)', [$id, $user['id'], $reason, now()]);
            flash('Thank you. Our team will review this job.');
        }
    }
    redirect("job.php?id=$id");
}
page_start($job['title']);
?>
<a class="back" href="jobs.php"><i class="bi bi-arrow-left"></i> All jobs</a>
<?php if (!$public) echo '<div class="alert alert-warning">This job is not open to the public right now.</div>'; ?>
<header class="panel job-head">
  <?= avatar($job['company_name']) ?>
  <div><h1><?= e($job['title']) ?></h1><div class="company"><?= e($job['company_name']) ?></div></div>
</header>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="panel">
      <?php foreach (['description' => 'Description', 'requirements' => 'Requirements', 'benefits' => 'Benefits', 'about' => 'About the company'] as $k => $label): ?>
        <?php if ($job[$k]): ?><h2><?= $label ?></h2><p class="prewrap"><?= e($job[$k]) ?></p><?php endif; ?>
      <?php endforeach; ?>
      <?php if ($job['website'] && safe_url($job['website'])): ?><p><a href="<?= e($job['website']) ?>" rel="noopener noreferrer nofollow" target="_blank">Company website</a></p><?php endif; ?>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="panel apply-box">
      <dl>
        <dt>Salary</dt><dd><?= e(salary($job)) ?></dd>
        <dt>Location</dt><dd><?= e($job['location']) ?></dd>
        <dt>Job type</dt><dd><?= e($job['job_type']) ?></dd>
        <dt>Category</dt><dd><?= e($job['category']) ?></dd>
        <?php if ($job['deadline']): ?><dt>Apply by</dt><dd><?= e(date('j M Y', strtotime($job['deadline']))) ?></dd><?php endif; ?>
      </dl>
      <?php if ($applied): ?>
        <p class="mb-0">You applied on <?= e(substr($applied['created_at'], 0, 10)) ?>. Status: <?= badge($applied['status']) ?></p>
      <?php elseif ($public && !$user): ?>
        <a class="btn btn-primary w-100" href="login.php">Log in to apply</a>
      <?php elseif ($public && $user['role'] === 'seeker'): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="apply">
          <?= area('cover_letter', 'Cover letter (optional)', '', 'maxlength="3000"', 5) ?>
          <button class="btn btn-primary w-100">Apply now</button>
        </form>
      <?php endif; ?>
      <?php if ($public && $user && $user['role'] === 'seeker'): ?>
        <div class="mt-2"><?= action_button('save', $id, 'Save job') ?></div>
        <details class="mt-3"><summary>Report this job</summary>
          <form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="action" value="report">
            <?= area('reason', 'What is wrong?', '', 'required maxlength="1000"') ?>
            <button class="btn btn-sm btn-outline-danger">Send report</button>
          </form>
        </details>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php page_end();
