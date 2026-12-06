<?php
require __DIR__ . '/includes/bootstrap.php';
page_start('Privacy policy');
?>
<article class="panel prose">
<h1>Privacy policy</h1>
<h2 class="h5">What we collect</h2>
<p>Account details (name, email, phone), the CV information and files you add, your applications, reports and messages. We also record your IP address for failed logins, to stop password guessing. We use one cookie to keep you logged in.</p>
<h2 class="h5">Who can see it</h2>
<p>Employers see your name, contact details, cover letter and job-related CV details only when you apply to their job. They do not see your NRC, religion or marital status; do not put these in your CV file unless you want to share them. Site administrators can access data to run and protect the service.</p>
<h2 class="h5">Your choices</h2>
<p>You can edit your CV, withdraw applications and delete your account at any time. An employer who has already downloaded your CV keeps that copy.</p>
<p>Questions: <?= e(config('contact_email')) ?></p>
</article>
<?php page_end();
