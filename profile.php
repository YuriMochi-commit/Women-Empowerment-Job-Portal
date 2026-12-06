<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_role('seeker');
$p = one('SELECT * FROM profiles WHERE user_id=?', [$user['id']]) ?? [];
$fields = ['date_of_birth' => 10, 'nationality' => 60, 'nrc' => 60, 'marital_status' => 20, 'religion' => 60, 'languages' => 255, 'skills' => 500, 'qualification' => 3000, 'experience' => 3000, 'address' => 500];
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [];
    foreach ($fields as $f => $_) $data[$f] = post($f);
    $dob = $data['date_of_birth'];
    if ($error = too_long($fields)) {}
    elseif ($dob !== '' && (!valid_date($dob) || $dob >= today())) $error = 'Please enter a valid date of birth.';
    elseif ($data['qualification'] === '') $error = 'Please tell employers about your qualification.';
    else {
        $photo = null;
        try {
            $photo = save_upload('photo', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 2 * 1048576);
            $cv = save_upload('cv', ['application/pdf' => 'pdf'], 5 * 1048576);
            $data['photo_file'] = $photo ?? ($p['photo_file'] ?? null);
            $data['cv_file'] = $cv ?? ($p['cv_file'] ?? null);
            $cols = array_keys($data);
            $vals = array_map(fn($v) => $v === '' ? null : $v, array_values($data));
            if ($p) run('UPDATE profiles SET ' . implode(',', array_map(fn($c) => "$c=?", $cols)) . ' WHERE user_id=?', [...$vals, $user['id']]);
            else run('INSERT INTO profiles (' . implode(',', $cols) . ',user_id) VALUES (' . str_repeat('?,', count($cols)) . '?)', [...$vals, $user['id']]);
            if ($photo && $p) delete_upload($p['photo_file']);
            if ($cv && $p) delete_upload($p['cv_file']);
            flash('Your CV was saved.');
            redirect('profile.php');
        } catch (RuntimeException $ex) {
            if ($ex instanceof PDOException) throw $ex;
            delete_upload($photo);
            $error = $ex->getMessage();
        }
    }
    $p = array_merge($p, $data);
}
$v = fn(string $k) => $p[$k] ?? '';
page_start('My CV');
?>
<h1 class="page-title">My CV</h1>
<p class="text-muted">Employers you apply to see your CV. They never see your NRC, religion or marital status.</p>
<?php if ($error) echo '<div class="alert alert-danger">' . e($error) . '</div>'; ?>
<form method="post" enctype="multipart/form-data" class="row g-4"><?= csrf_field() ?>
  <div class="col-md-6"><div class="panel h-100">
    <?php if ($v('photo_file')): ?><img src="file.php?type=photo&amp;user=<?= (int) $user['id'] ?>" alt="Your photo" class="rounded mb-2" width="120"><?php endif; ?>
    <?= field('photo', 'Photo (JPG, PNG or WEBP, max 2 MB)', '', 'file', 'accept="image/jpeg,image/png,image/webp"') ?>
    <?= field('cv', 'CV file (PDF, max 5 MB)', '', 'file', 'accept="application/pdf"') ?>
    <?php if ($v('cv_file')): ?><p><a href="file.php?type=cv&amp;user=<?= (int) $user['id'] ?>">Download your current CV</a></p><?php endif; ?>
    <?= field('date_of_birth', 'Date of birth', $v('date_of_birth'), 'date') ?>
    <?= field('nationality', 'Nationality', $v('nationality')) ?>
    <?= field('languages', 'Languages', $v('languages')) ?>
    <?= field('skills', 'Skills', $v('skills')) ?>
  </div></div>
  <div class="col-md-6"><div class="panel h-100">
    <?= area('qualification', 'Qualification (required)', $v('qualification'), 'required') ?>
    <?= area('experience', 'Experience', $v('experience')) ?>
    <?= area('address', 'Address', $v('address')) ?>
    <details class="mb-3"><summary>Private details (optional, not shown to employers)</summary>
      <?= field('nrc', 'N.R.C', $v('nrc')) ?>
      <?= select('marital_status', 'Marital status', ['single', 'married', 'widowed', 'divorced'], $v('marital_status'), 'Prefer not to say') ?>
      <?= field('religion', 'Religion', $v('religion')) ?>
    </details>
  </div></div>
  <div class="col-12"><button class="btn btn-primary btn-lg">Save CV</button></div>
</form>
<?php page_end();
