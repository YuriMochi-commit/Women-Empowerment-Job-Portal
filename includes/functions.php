<?php
const JOB_TYPES = ['Full Time', 'Part Time', 'Remote', 'Internship', 'Contract'];
const CATEGORIES = ['IT & Software', 'Finance & Accounting', 'Sales & Marketing', 'Education', 'Healthcare', 'Administration', 'Manufacturing', 'Hospitality', 'Other'];
const APP_STATUSES = ['submitted', 'shortlisted', 'interview', 'hired', 'rejected'];

// SQL condition for jobs the public may see. Needs aliases j, c, u and one date parameter.
const PUBLIC_JOB = "j.status='approved' AND c.status='approved' AND u.status='active' AND (j.deadline IS NULL OR j.deadline >= ?)";
const JOB_FROM = "FROM jobs j JOIN companies c ON c.user_id=j.employer_id JOIN users u ON u.id=j.employer_id";

function config(string $key) { global $CONFIG; return $CONFIG[$key] ?? null; }

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
    if (config('db_driver') === 'sqlite') {
        $pdo = new PDO('sqlite:' . config('db_path'), null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', config('db_host'), config('db_port') ?: 3306, config('db_name'));
        $pdo = new PDO($dsn, config('db_user'), config('db_pass'), $options);
    }
    return $pdo;
}
function run(string $sql, array $params = []): PDOStatement { $s = db()->prepare($sql); $s->execute($params); return $s; }
function one(string $sql, array $params = []): ?array { return run($sql, $params)->fetch() ?: null; }
function rows(string $sql, array $params = []): array { return run($sql, $params)->fetchAll(); }
function value(string $sql, array $params = []) { return run($sql, $params)->fetchColumn(); }
function now(): string { return date('Y-m-d H:i:s'); }
function today(): string { return date('Y-m-d'); }

function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function post(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function query(string $k): string { $v = $_GET[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function url(string $path): string { return BASE . $path; }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function abort(int $code, string $message): never {
    http_response_code($code);
    page_start('Error');
    echo '<div class="alert alert-danger">' . e($message) . '</div>';
    page_end();
    exit;
}
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'][] = [$type, $message]; }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }

function current_user(): ?array {
    static $user = false;
    if ($user !== false) return $user;
    $user = null;
    if (!empty($_SESSION['uid'])) {
        $u = one('SELECT * FROM users WHERE id=?', [$_SESSION['uid']]);
        // A changed password or a block ends other sessions.
        if ($u && $u['status'] === 'active' && hash_equals($_SESSION['pw'] ?? '', substr($u['password_hash'], -20))) $user = $u;
        else unset($_SESSION['uid'], $_SESSION['pw']);
    }
    return $user;
}
function sign_in(int $id, string $hash): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    $_SESSION['pw'] = substr($hash, -20);
}
function require_role(string ...$roles): array {
    $u = current_user();
    if (!$u) { flash('Please log in first.', 'warning'); redirect('login.php'); }
    if ($roles && !in_array($u['role'], $roles, true)) abort(403, 'You do not have access to this page.');
    return $u;
}
function home_for(string $role): string {
    return ['admin' => 'admin/index.php', 'employer' => 'employer/index.php'][$role] ?? 'jobs.php';
}

function password_problem(string $p): ?string {
    if (strlen($p) < 8) return 'Password must be at least 8 characters.';
    if (strlen($p) > 72) return 'Password must be at most 72 characters.';
    return null;
}
function valid_date(string $d): bool {
    $x = DateTime::createFromFormat('!Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}
function safe_url(string $u): bool {
    return filter_var($u, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $u) === 1 && strlen($u) <= 255;
}
/** Returns the first field longer than its limit, as an error message. */
function too_long(array $limits): ?string {
    foreach ($limits as $field => $max) {
        if (mb_strlen(post($field)) > $max) return ucfirst(str_replace('_', ' ', $field)) . " is too long (maximum $max characters).";
    }
    return null;
}

/** Saves an uploaded file outside public access. Returns the new name, or null if no file was sent. */
function save_upload(string $field, array $types, int $maxBytes): ?string {
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_int($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > $maxBytes) throw new RuntimeException(ucfirst($field) . ' must be smaller than ' . round($maxBytes / 1048576) . ' MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($types[$mime])) throw new RuntimeException(ucfirst($field) . ' must be one of: ' . implode(', ', array_unique($types)) . '.');
    $name = bin2hex(random_bytes(20)) . '.' . $types[$mime];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $name)) throw new RuntimeException('Could not save the file.');
    return $name;
}
function delete_upload(?string $name): void {
    if ($name && is_file(UPLOAD_DIR . '/' . basename($name))) unlink(UPLOAD_DIR . '/' . basename($name));
}
function delete_user(int $id): void {
    $p = one('SELECT photo_file, cv_file FROM profiles WHERE user_id=?', [$id]);
    run('DELETE FROM users WHERE id=?', [$id]);   // related rows cascade
    if ($p) { delete_upload($p['photo_file']); delete_upload($p['cv_file']); }
}

function badge(string $status): string {
    $color = ['approved' => 'success', 'active' => 'success', 'hired' => 'success', 'pending' => 'warning', 'submitted' => 'secondary',
        'shortlisted' => 'info', 'interview' => 'primary', 'rejected' => 'danger', 'blocked' => 'danger', 'closed' => 'dark'][$status] ?? 'secondary';
    return '<span class="badge text-bg-' . $color . '">' . e(ucfirst($status)) . '</span>';
}
function salary(array $j): string {
    if ($j['salary_min'] && $j['salary_max']) return number_format($j['salary_min']) . ' – ' . number_format($j['salary_max']) . ' MMK';
    if ($j['salary_min']) return 'From ' . number_format($j['salary_min']) . ' MMK';
    if ($j['salary_max']) return 'Up to ' . number_format($j['salary_max']) . ' MMK';
    return 'Negotiable';
}
