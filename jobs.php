<?php
require __DIR__ . '/includes/bootstrap.php';
$where = [PUBLIC_JOB];
$params = [today()];
if (($q = query('q')) !== '') {
    $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
    $where[] = "(j.title LIKE ? ESCAPE '!' OR c.company_name LIKE ? ESCAPE '!' OR j.location LIKE ? ESCAPE '!')";
    array_push($params, $like, $like, $like);
}
if (in_array(query('type'), JOB_TYPES, true)) { $where[] = 'j.job_type=?'; $params[] = query('type'); }
if (in_array(query('category'), CATEGORIES, true)) { $where[] = 'j.category=?'; $params[] = query('category'); }
$cond = implode(' AND ', $where);
$per = 10;
$total = (int) value('SELECT COUNT(*) ' . JOB_FROM . " WHERE $cond", $params);
$pages = max(1, (int) ceil($total / $per));
$page = min($pages, max(1, (int) query('page')));
$jobs = rows('SELECT j.*, c.company_name ' . JOB_FROM . " WHERE $cond ORDER BY j.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
page_start('Find jobs');
?>
<h1 class="page-title">Find jobs</h1>
<div class="row g-4">
  <aside class="col-lg-3">
    <form class="panel filters">
      <?= field('q', 'Keyword or city', query('q'), 'search') ?>
      <?= select('category', 'Category', CATEGORIES, query('category'), 'All categories') ?>
      <?= select('type', 'Job type', JOB_TYPES, query('type'), 'All types') ?>
      <button class="btn btn-primary w-100">Search</button>
      <a class="btn btn-link w-100" href="jobs.php">Clear filters</a>
    </form>
  </aside>
  <div class="col-lg-9">
    <p class="result-count"><?= $total ?> job(s) found</p>
    <?php foreach ($jobs as $j) job_card($j); ?>
    <?php if (!$jobs) echo empty_state('search', 'No jobs match your search. Try fewer filters.', 'jobs.php', 'Show all jobs'); ?>
    <?php if ($pages > 1): ?>
    <nav class="mt-3" aria-label="Pages"><ul class="pagination flex-wrap">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?<?= e(http_build_query(['q' => $q, 'type' => query('type'), 'category' => query('category'), 'page' => $i])) ?>"><?= $i ?></a></li>
      <?php endfor; ?>
    </ul></nav>
    <?php endif; ?>
  </div>
</div>
<?php page_end();
