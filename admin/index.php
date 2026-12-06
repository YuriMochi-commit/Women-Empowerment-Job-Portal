<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('id');
    switch (post('action')) {
        case 'company_approve': run("UPDATE companies SET status='approved' WHERE user_id=?", [$id]); break;
        case 'company_reject':  run("UPDATE companies SET status='rejected' WHERE user_id=?", [$id]); break;
        case 'job_approve':     run("UPDATE jobs SET status='approved' WHERE id=?", [$id]); break;
        case 'job_reject':      run("UPDATE jobs SET status='rejected' WHERE id=?", [$id]); break;
        case 'report_done':     run('UPDATE reports SET handled=1 WHERE id=?', [$id]); break;
        case 'message_done':    run('UPDATE messages SET handled=1 WHERE id=?', [$id]); break;
    }
    flash('Done.');
    redirect('admin/index.php');
}
$companies = rows("SELECT c.*, u.name, u.email, u.phone FROM companies c JOIN users u ON u.id=c.user_id WHERE c.status='pending'");
$jobs = rows("SELECT j.id, j.title, c.company_name, c.status AS company_status FROM jobs j JOIN companies c ON c.user_id=j.employer_id WHERE j.status='pending'");
$reports = rows('SELECT r.*, j.title, u.email FROM reports r JOIN jobs j ON j.id=r.job_id JOIN users u ON u.id=r.user_id WHERE r.handled=0');
$messages = rows('SELECT * FROM messages WHERE handled=0 ORDER BY id DESC LIMIT 100');
page_start('Admin');
?>
<h1 class="page-title">Admin dashboard</h1>
<div class="row g-3 mb-4">
  <?php foreach (['users' => 'Users', 'jobs' => 'Jobs', 'applications' => 'Applications'] as $t => $label) echo stat_box((int) value("SELECT COUNT(*) FROM $t"), $label); ?>
</div>

<h2 class="h5">Companies waiting for review (<?= count($companies) ?>)</h2>
<?php foreach ($companies as $c): ?><div class="card mb-2"><div class="card-body">
  <strong><?= e($c['company_name']) ?></strong> — <?= e($c['name']) ?>, <?= e($c['email']) ?>, <?= e($c['phone']) ?><br>
  <?= e($c['address']) ?> <?= e($c['website']) ?><p class="prewrap"><?= e($c['description']) ?></p>
  <?= action_button('company_approve', (int) $c['user_id'], 'Approve', 'success') . action_button('company_reject', (int) $c['user_id'], 'Reject', 'outline-danger') ?>
</div></div><?php endforeach; ?>

<h2 class="h5 mt-4">Jobs waiting for review (<?= count($jobs) ?>)</h2>
<?php foreach ($jobs as $j): ?><div class="card mb-2"><div class="card-body">
  <a href="../job.php?id=<?= (int) $j['id'] ?>"><?= e($j['title']) ?></a> — <?= e($j['company_name']) ?> <?= badge($j['company_status']) ?><br>
  <?= action_button('job_approve', (int) $j['id'], 'Approve', 'success') . action_button('job_reject', (int) $j['id'], 'Reject', 'outline-danger') ?>
</div></div><?php endforeach; ?>

<h2 class="h5 mt-4">Job reports (<?= count($reports) ?>)</h2>
<?php foreach ($reports as $r): ?><div class="card mb-2"><div class="card-body">
  <a href="../job.php?id=<?= (int) $r['job_id'] ?>"><?= e($r['title']) ?></a> reported by <?= e($r['email']) ?><p class="prewrap"><?= e($r['reason']) ?></p>
  <?= action_button('job_reject', (int) $r['job_id'], 'Take job down', 'outline-danger') . action_button('report_done', (int) $r['id'], 'Mark handled') ?>
</div></div><?php endforeach; ?>

<h2 class="h5 mt-4">Contact messages (<?= count($messages) ?>)</h2>
<?php foreach ($messages as $m): ?><div class="card mb-2"><div class="card-body">
  <strong><?= e($m['name']) ?></strong> &lt;<?= e($m['email']) ?>&gt; · <?= e($m['created_at']) ?><p class="prewrap"><?= e($m['body']) ?></p>
  <?= action_button('message_done', (int) $m['id'], 'Mark handled') ?>
</div></div><?php endforeach; ?>
<?php page_end();
