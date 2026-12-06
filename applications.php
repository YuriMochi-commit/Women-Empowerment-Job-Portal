<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_role('seeker');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('id');
    if (post('action') === 'withdraw') { run('DELETE FROM applications WHERE id=? AND user_id=?', [$id, $user['id']]); flash('Application withdrawn.'); }
    if (post('action') === 'unsave') run('DELETE FROM saved_jobs WHERE job_id=? AND user_id=?', [$id, $user['id']]);
    redirect('applications.php');
}
$apps = rows('SELECT a.*, j.title, c.company_name FROM applications a JOIN jobs j ON j.id=a.job_id JOIN companies c ON c.user_id=j.employer_id WHERE a.user_id=? ORDER BY a.id DESC', [$user['id']]);
$saved = rows('SELECT j.id, j.title, c.company_name ' . JOB_FROM . ' JOIN saved_jobs s ON s.job_id=j.id WHERE s.user_id=?', [$user['id']]);
page_start('My applications');
?>
<h1 class="page-title">My applications</h1>
<?php if ($apps): ?><div class="panel table-responsive"><table class="table align-middle">
  <tr><th>Job</th><th>Company</th><th>Applied</th><th>Status</th><th></th></tr>
  <?php foreach ($apps as $a): ?>
  <tr><td><a href="job.php?id=<?= (int) $a['job_id'] ?>"><?= e($a['title']) ?></a></td><td><?= e($a['company_name']) ?></td>
      <td><?= e(substr($a['created_at'], 0, 10)) ?></td><td><?= badge($a['status']) ?></td>
      <td><?= action_button('withdraw', (int) $a['id'], 'Withdraw', 'outline-danger', 'Withdraw this application?') ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php else: echo empty_state('send', 'You have not applied to any job yet.', 'jobs.php', 'Find jobs'); endif; ?>
<h2 class="h4 mt-5">Saved jobs</h2>
<ul class="list-group">
  <?php foreach ($saved as $s): ?>
  <li class="list-group-item d-flex justify-content-between"><a href="job.php?id=<?= (int) $s['id'] ?>"><?= e($s['title']) ?> — <?= e($s['company_name']) ?></a><?= action_button('unsave', (int) $s['id'], 'Remove', 'outline-secondary') ?></li>
  <?php endforeach; ?>
</ul>
<?php if (!$saved) echo '<p class="text-muted">No saved jobs.</p>'; ?>
<?php page_end();
