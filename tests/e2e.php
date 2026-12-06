<?php
// End-to-end test: copies the app to a temp folder, runs it on SQLite and drives it over HTTP.
$src = dirname(__DIR__);
$dir = sys_get_temp_dir() . '/wejp-test-' . getmypid();
$port = 8765;
exec('mkdir -p ' . escapeshellarg($dir) . ' && cp -r ' . escapeshellarg($src) . '/. ' . escapeshellarg($dir));
@unlink("$dir/storage/wejp.sqlite");
file_put_contents("$dir/config.php", "<?php return ['db_driver'=>'sqlite','db_path'=>__DIR__.'/storage/wejp.sqlite','site_name'=>'Test','contact_email'=>'a@b.co','timezone'=>'Asia/Yangon','setup_key'=>'test-setup-key-123'];");
$server = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $dir], [1 => ['file', "$dir/server.log", 'a'], 2 => ['file', "$dir/server.log", 'a']], $pipes);
usleep(700000);

$passed = 0; $failed = 0;
function check(string $label, bool $ok): void { global $passed, $failed; $ok ? $passed++ : $failed++; echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n"; }

class Client {
    private $jar;
    public string $body = ''; public int $code = 0; public string $location = '';
    function __construct() { $this->jar = tempnam(sys_get_temp_dir(), 'jar'); }
    function request(string $path, ?array $post = null): self {
        global $port;
        $c = curl_init("http://127.0.0.1:$port/$path");
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_PROXY => '']);
        $this->location = '';
        curl_setopt($c, CURLOPT_HEADERFUNCTION, function ($c, $h) { if (stripos($h, 'Location:') === 0) $this->location = trim(substr($h, 9)); return strlen($h); });
        if ($post !== null) {
            $hasFile = (bool) array_filter($post, fn($v) => $v instanceof CURLFile);
            curl_setopt($c, CURLOPT_POSTFIELDS, $hasFile ? $post : http_build_query($post));
        }
        $this->body = (string) curl_exec($c);
        $this->code = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        curl_close($c);   // flushes the cookie jar
        return $this;
    }
    function get(string $p): self { return $this->request($p); }
    /** Loads a page for its CSRF token, then posts. */
    function post(string $p, array $data): self {
        $this->get($p);
        if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $this->body, $m)) { $this->get('contact.php'); preg_match('/name="csrf" value="([a-f0-9]+)"/', $this->body, $m); }
        return $this->request($p, $data + ['csrf' => $m[1] ?? '']);
    }
    function has(string $s): bool { return str_contains($this->body, $s); }
}

try {
    $admin = new Client; $emp = new Client; $emp2 = new Client; $seeker = new Client; $guest = new Client;
    $pw = 'Secret-pass-1';
    $admin->post('install.php', ['setup_key' => 'wrong', 'name' => 'A', 'email' => 'admin@t.co', 'password' => $pw]);
    check('install rejects a wrong key', $admin->has('Wrong setup key'));
    check('install creates admin', $admin->post('install.php', ['setup_key' => 'test-setup-key-123', 'name' => 'A', 'email' => 'admin@t.co', 'password' => $pw])->code === 302);
    check('install locks after setup', $guest->get('install.php')->code === 403);
    check('admin login', $admin->post('login.php', ['email' => 'admin@t.co', 'password' => $pw])->location === 'admin/index.php');

    $reg = fn(Client $c, string $role, string $email) => $c->post('register.php', ['role' => $role, 'name' => ucfirst($role), 'company_name' => $role === 'employer' ? "Co $email" : '', 'email' => $email, 'phone' => '09123456789', 'password' => $pw, 'cpassword' => $pw, 'agree' => '1']);
    check('seeker registers', $reg($seeker, 'seeker', 'seek@t.co')->location === 'profile.php');
    check('employer registers', $reg($emp, 'employer', 'emp@t.co')->location === 'employer/index.php');
    $reg($emp2, 'employer', 'emp2@t.co');
    check('duplicate email refused', $reg(new Client, 'seeker', 'seek@t.co')->has('already registered'));
    $x = new Client; $reg($x, 'admin', 'sneaky@t.co');
    check('cannot self-register as admin', $x->get('admin/index.php')->code === 403);
    $again = new Client;
    check('registered user can log in again', $again->post('login.php', ['email' => 'seek@t.co', 'password' => $pw])->location === 'jobs.php');
    check('SQL injection login fails', (new Client)->post('login.php', ['email' => "' OR '1'='1", 'password' => "' OR '1'='1"])->has('incorrect'));
    check('POST without CSRF token refused', $seeker->request('contact.php', ['name' => 'x'])->code === 400);

    $job = ['title' => 'Junior Developer <script>x</script>', 'location' => 'Yangon', 'job_type' => 'Full Time', 'category' => 'IT & Software', 'salary_min' => '500000', 'salary_max' => '800000', 'description' => 'Build things', 'requirements' => '', 'benefits' => '', 'deadline' => ''];
    check('employer posts job', $emp->post('employer/job_form.php', $job)->location === '../employer/index.php');
    check('pending job hidden from public', $guest->get('job.php?id=1')->code === 404);
    $admin->post('admin/index.php', ['action' => 'company_approve', 'id' => 3]);
    $admin->post('admin/index.php', ['action' => 'job_approve', 'id' => 1]);
    check('approved job is public', $guest->get('job.php?id=1')->code === 200 && $guest->has('800,000'));
    check('job title is escaped', !$guest->has('<script>x</script>') && $guest->has('&lt;script&gt;'));
    check('search finds job', $guest->get('jobs.php?q=Developer')->has('1 job(s)'));
    check('search treats % literally', $guest->get('jobs.php?q=%25')->has('0 job(s)'));
    check('home page lists job', $guest->get('index.php')->has('Junior Developer'));

    check('apply requires CV', $seeker->post('job.php?id=1', ['action' => 'apply'])->location === 'profile.php');
    file_put_contents("$dir/cv.pdf", "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    file_put_contents("$dir/bad.pdf", "<?php echo 1;");
    $cvData = ['date_of_birth' => '1998-05-01', 'nrc' => 'SECRET-NRC', 'religion' => 'SECRET-REL', 'marital_status' => 'single', 'qualification' => 'BSc', 'skills' => 'PHP', 'nationality' => '', 'languages' => '', 'experience' => '', 'address' => ''];
    check('PHP disguised as PDF refused', $seeker->post('profile.php', $cvData + ['cv' => new CURLFile("$dir/bad.pdf", 'application/pdf', 'x.pdf')])->has('must be one of'));
    check('CV with PDF saves', $seeker->post('profile.php', $cvData + ['cv' => new CURLFile("$dir/cv.pdf", 'application/pdf', 'cv.pdf')])->location === 'profile.php');
    $seeker->post('profile.php', $cvData);
    check('editing CV keeps the file', $seeker->get('profile.php')->has('Download your current CV'));
    $seeker->post('job.php?id=1', ['action' => 'apply', 'cover_letter' => 'Hello']);
    check('application recorded', $seeker->get('applications.php')->has('Junior Developer'));
    $seeker->post('job.php?id=1', ['action' => 'save']);
    check('job saved', $seeker->get('applications.php')->has('Remove'));
    $seeker->post('job.php?id=1', ['action' => 'report', 'reason' => 'Asks for money']);
    check('admin sees report', $admin->get('admin/index.php')->has('Asks for money'));

    $emp->get('employer/applicants.php?job=1');
    check('employer sees applicant', $emp->has('seek@t.co') && $emp->has('Hello'));
    check('employer cannot see private fields', !$emp->has('SECRET-NRC') && !$emp->has('SECRET-REL'));
    check('employer downloads applicant CV', $emp->get('file.php?type=cv&user=2')->code === 200 && str_starts_with($emp->body, '%PDF'));
    preg_match('/file\.php\?type=cv&amp;user=(\d+)/', $emp->get('employer/applicants.php?job=1')->body, $m);
    $sid = (int) ($m[1] ?? 0);
    check('other employer cannot download CV', $emp2->get("file.php?type=cv&user=$sid")->code === 403);
    check('guest cannot download CV', $guest->get("file.php?type=cv&user=$sid")->code === 302);
    check('other employer cannot see applicants', $emp2->get('employer/applicants.php?job=1')->code === 404);
    check('other employer cannot edit job', $emp2->get('employer/job_form.php?id=1')->code === 404);
    $emp2->post('employer/index.php', ['action' => 'delete', 'id' => 1]);
    check('other employer cannot delete job', $guest->get('job.php?id=1')->code === 200);
    $emp->post('employer/applicants.php?job=1', ['id' => 1, 'status' => 'interview']);
    check('seeker sees new status', $seeker->get('applications.php')->has('Interview'));
    check('seeker cannot open admin', $seeker->get('admin/users.php')->code === 403);

    check('contact message saved', $guest->post('contact.php', ['name' => 'G', 'email' => 'g@t.co', 'body' => 'Need help'])->location === 'contact.php' && $admin->get('admin/index.php')->has('Need help'));

    $emp->post('employer/job_form.php?id=1', ['title' => 'Edited'] + $job);
    check('edited job needs review again', $guest->get('job.php?id=1')->code === 404);

    $admin->post('admin/users.php', ['action' => 'reset', 'id' => $sid]);
    preg_match('/Temporary password for seek@t\.co: ([a-f0-9]{12})/', $admin->get('admin/users.php')->body, $m);
    $temp = $m[1] ?? '';
    check('reset ends old session', $seeker->get('profile.php')->code === 302);
    $seeker->post('login.php', ['email' => 'seek@t.co', 'password' => $temp]);
    check('temporary password must be changed', $seeker->get('profile.php')->location === 'account.php');
    $seeker->post('account.php', ['action' => 'password', 'current' => $temp, 'new' => 'Another-pass-2', 'confirm' => 'Another-pass-2']);
    check('password changed', $seeker->get('profile.php')->code === 200);

    $admin->post('admin/users.php', ['action' => 'block', 'id' => $sid]);
    check('blocked user is signed out', $seeker->get('profile.php')->location === 'login.php');
    $admin->post('admin/users.php', ['action' => 'unblock', 'id' => $sid]);
    $seeker->post('login.php', ['email' => 'seek@t.co', 'password' => 'Another-pass-2']);
    $seeker->post('account.php', ['action' => 'delete', 'current' => 'Another-pass-2']);
    check('account deletion removes files', count(glob("$dir/storage/uploads/*.pdf")) === 0);

    $brute = new Client;
    for ($i = 0; $i < 6; $i++) $brute->post('login.php', ['email' => 'emp@t.co', 'password' => 'wrong']);
    check('login is rate limited', $brute->has('Too many attempts'));

    check('course and quiz pages are gone', !is_file("$dir/upskilling.php") && !is_file("$dir/quiz.php"));
    foreach (['login.php', 'register.php', 'contact.php', 'about.php', 'privacy.php', 'terms.php', 'jobs.php?page=99'] as $p) check("page $p loads", $guest->get($p)->code === 200);
    $log = file_get_contents("$dir/server.log");
    check('no PHP warnings or errors in log', !preg_match('/PHP (Warning|Notice|Fatal|Deprecated|Parse)|Exception/', $log));
    if ($failed) echo $log;
} finally {
    proc_terminate($server);
    exec('rm -rf ' . escapeshellarg($dir));
}
echo "\n$passed passed, $failed failed\n";
exit($failed ? 1 : 0);
