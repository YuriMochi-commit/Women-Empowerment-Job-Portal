<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role('employer');
$jobId = (int) query('job');
$job = one('SELECT * FROM jobs WHERE id=? AND employer_id=?', [$jobId, $user['id']]) ?? abort(404, 'Job not found.');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(post('status'), APP_STATUSES, true)) {
    run('UPDATE applications SET status=? WHERE id=? AND job_id=?', [post('status'), (int) post('id'), $jobId]);
    flash('Status updated.');
    redirect("employer/applicants.php?job=$jobId");
}
// Only job-related fields are selected: no NRC, religion or marital status.
$apps = rows('SELECT a.*, u.name, u.email, u.phone, p.languages, p.skills, p.qualification, p.experience, p.cv_file, p.photo_file
    FROM applications a JOIN users u ON u.id=a.user_id LEFT JOIN profiles p ON p.user_id=a.user_id WHERE a.job_id=? ORDER BY a.id DESC', [$jobId]);
page_start('Applicants');
?>
<h1 class="page-title">Applicants — <?= e($job['title']) ?></h1>
<?php if (!$apps) echo empty_state('people', 'No applications yet.', 'employer/index.php', 'Back to my job posts'); ?>
<?php foreach ($apps as $a): ?>
<div class="panel mb-3"><div>
  <h2 class="h5"><?= e($a['name']) ?> <?= badge($a['status']) ?></h2>
  <p><?= e($a['email']) ?> · <?= e($a['phone']) ?> · Applied <?= e(substr($a['created_at'], 0, 10)) ?></p>
  <?php foreach (['cover_letter' => 'Cover letter', 'qualification' => 'Qualification', 'experience' => 'Experience', 'skills' => 'Skills', 'languages' => 'Languages'] as $k => $label): ?>
    <?php if ($a[$k]): ?><strong><?= $label ?></strong><p class="prewrap"><?= e($a[$k]) ?></p><?php endif; ?>
  <?php endforeach; ?>
  <?php if ($a['cv_file']): ?><a class="btn btn-sm btn-outline-primary" href="../file.php?type=cv&amp;user=<?= (int) $a['user_id'] ?>">Download CV</a><?php endif; ?>
  <?php if ($a['photo_file']): ?><a class="btn btn-sm btn-outline-secondary" href="../file.php?type=photo&amp;user=<?= (int) $a['user_id'] ?>">Photo</a><?php endif; ?>
  <form method="post" class="d-flex gap-2 mt-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
    <select class="form-select w-auto" name="status" aria-label="Status"><?php foreach (APP_STATUSES as $s) echo '<option value="' . $s . '"' . ($s === $a['status'] ? ' selected' : '') . '>' . ucfirst($s) . '</option>'; ?></select>
    <button class="btn btn-primary btn-sm">Update status</button>
  </form>
</div></div>
<?php endforeach; ?>
<?php page_end();
