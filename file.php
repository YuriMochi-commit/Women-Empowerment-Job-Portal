<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_role();
$owner = (int) query('user');
$column = query('type') === 'photo' ? 'photo_file' : 'cv_file';
$allowed = (int) $user['id'] === $owner || $user['role'] === 'admin'
    || ($user['role'] === 'employer' && one('SELECT a.id FROM applications a JOIN jobs j ON j.id=a.job_id WHERE a.user_id=? AND j.employer_id=?', [$owner, $user['id']]));
if (!$allowed) abort(403, 'You do not have access to this file.');
$name = value("SELECT $column FROM profiles WHERE user_id=?", [$owner]);
$path = UPLOAD_DIR . '/' . basename((string) $name);
if (!$name || !is_file($path)) abort(404, 'File not found.');
header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($path));
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . ($column === 'cv_file' ? 'attachment; filename="cv.pdf"' : 'inline'));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
