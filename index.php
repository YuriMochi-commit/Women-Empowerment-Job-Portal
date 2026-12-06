<?php
require __DIR__ . '/includes/bootstrap.php';
$jobs = rows('SELECT j.*, c.company_name ' . JOB_FROM . ' WHERE ' . PUBLIC_JOB . ' ORDER BY j.id DESC LIMIT 5', [today()]);
$counts = array_column(rows('SELECT j.category, COUNT(*) AS n ' . JOB_FROM . ' WHERE ' . PUBLIC_JOB . ' GROUP BY j.category', [today()]), 'n', 'category');
$user = current_user();
page_start('Home', true);
?>
<section class="hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-7">
        <h1>Your next job starts here</h1>
        <p class="lead">Search jobs from employers our team has checked, and apply with one CV.</p>
        <form action="jobs.php" class="searchbar" role="search">
          <label class="flex-grow-1"><i class="bi bi-search"></i><input name="q" placeholder="Job title, company or city" aria-label="Job title, company or city"></label>
          <select name="category" aria-label="Category"><option value="">All categories</option><?php foreach (CATEGORIES as $c) echo '<option value="' . e($c) . '">' . e($c) . '</option>'; ?></select>
          <button class="btn btn-primary">Search jobs</button>
        </form>
        <div class="quick">
          <?php foreach (['Full Time', 'Part Time', 'Remote', 'Internship'] as $t) echo '<a href="jobs.php?type=' . e(urlencode($t)) . '">' . e($t) . '</a>'; ?>
        </div>
      </div>
      <div class="col-lg-5 d-none d-lg-block">
        <div class="arch"><img src="images/hero.jpg" alt="Two women working together at a laptop" width="630" height="700"></div>
      </div>
    </div>
  </div>
</section>

<section class="container section">
  <h2>Browse by category</h2>
  <div class="categories">
    <?php foreach (CATEGORIES as $c): $n = (int) ($counts[$c] ?? 0); ?>
    <a href="jobs.php?category=<?= e(urlencode($c)) ?>">
      <i class="bi bi-<?= CATEGORY_ICONS[$c] ?>"></i>
      <span><strong><?= e($c) ?></strong><small><?= $n ?> open <?= $n === 1 ? 'job' : 'jobs' ?></small></span>
    </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="container section pt-0">
  <div class="d-flex justify-content-between align-items-end mb-3">
    <h2 class="mb-0">Latest jobs</h2><a href="jobs.php">See all jobs</a>
  </div>
  <?php foreach ($jobs as $j) job_card($j); ?>
  <?php if (!$jobs) echo empty_state('briefcase', 'No open jobs yet. Employers can post the first one.', 'register.php?role=employer', 'Register a company'); ?>
</section>

<section class="steps">
  <div class="container section">
    <h2>How to apply</h2>
    <ol class="row g-4">
      <li class="col-md-4"><h3>Create your account</h3><p>Register free with your email and phone number.</p></li>
      <li class="col-md-4"><h3>Fill in your CV</h3><p>Add your qualification, experience and a PDF CV once.</p></li>
      <li class="col-md-4"><h3>Apply and follow up</h3><p>Send applications and watch their status change.</p></li>
    </ol>
  </div>
</section>

<?php if (!$user): ?>
<section class="container section">
  <div class="employer-band">
    <div>
      <h2>Hiring? Reach women ready to work</h2>
      <p>Register your company, post a job and manage applicants in one place.</p>
      <a class="btn btn-gold" href="register.php?role=employer">Register a company</a>
    </div>
    <img src="images/team.jpg" alt="Colleagues talking around a desk" loading="lazy" width="1200" height="700">
  </div>
</section>
<?php endif; ?>
<?php page_end();
