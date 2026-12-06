<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('UPLOAD_DIR', ROOT . '/storage/uploads');

ini_set('display_errors', '0');
set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    if (!headers_sent()) http_response_code(500);
    echo 'Sorry, something went wrong. Please try again later.';
});

if (!is_file(ROOT . '/config.php')) {
    http_response_code(500);
    exit('Setup needed: copy config.sample.php to config.php and fill in your settings.');
}
$CONFIG = require ROOT . '/config.php';
date_default_timezone_set($CONFIG['timezone'] ?? 'UTC');

// Relative base path, so the site also works inside a sub-folder.
define('BASE', in_array(basename(dirname($_SERVER['SCRIPT_FILENAME'])), ['admin', 'employer'], true) ? '../' : '');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https, 'path' => '/']);
ini_set('session.use_strict_mode', '1');
session_start();

require __DIR__ . '/functions.php';
require __DIR__ . '/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // An oversized upload empties $_POST completely.
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) abort(413, 'The upload is too large.');
    if (!hash_equals(csrf_token(), post('csrf'))) abort(400, 'Your session expired. Go back, reload the page and try again.');
}

// A user who was given a temporary password must replace it first.
if ((current_user()['must_change_password'] ?? 0) && !in_array(basename($_SERVER['SCRIPT_FILENAME']), ['account.php', 'logout.php'], true)) {
    flash('Please choose a new password to continue.', 'warning');
    redirect('account.php');
}
