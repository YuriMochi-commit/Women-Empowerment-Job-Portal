# Women Empowerment Job Portal (WEJP)

An online job portal connecting women looking for work with organisations that value gender diversity.
Built with PHP 8, MySQL and Bootstrap 5. No Composer or build step.

## Features
- **Job seekers:** register, CV with photo and PDF, search and filter jobs, apply, save, withdraw, track status, report a job, delete account
- **Employers:** company profile, post / edit / close / delete jobs, view applicants and CVs, update application status
- **Admin:** review companies and jobs, handle reports and messages, block / delete users, reset passwords
- **Security:** hashed passwords, prepared statements, CSRF protection, output escaping, login rate limit, private file storage

## Run locally
1. `cp config.sample.php config.php`
2. In `config.php` set `db_driver` to `sqlite` and `setup_key` to a long random text.
3. `php -S localhost:8000`
4. Open `http://localhost:8000/install.php` and create the admin account.

The built-in PHP server ignores `.htaccess`, so use it only on your own computer.

## Put it online (free: InfinityFree)
1. Create an account at infinityfree.com and create a hosting account with a free subdomain.
2. In the control panel create a MySQL database. Note the host, database name, user and password.
3. Make `config.php` from `config.sample.php`: `db_driver` = `mysql`, fill in the database values, your contact email and a new `setup_key`.
4. Upload everything inside this folder to `htdocs` (FTP, e.g. FileZilla), **including the `.htaccess` files** (turn on "show hidden files"). `tests/`, `.github/` and `README.md` are not needed.
5. Make sure `storage/uploads` exists and is writable.
6. Enable the free SSL certificate in the control panel, then remove the `#` from the HTTPS lines at the end of `.htaccess`.
7. Open `https://YOUR-SITE/install.php`, create the admin, then **delete `install.php`** from the server.

### Check before sharing the address
- `https://YOUR-SITE/config.sample.php` and `https://YOUR-SITE/database/schema.sql` must show "403 Forbidden".
- Register a test seeker and a test employer, post a job, approve it as admin, apply, then delete the test accounts.

## Maintenance
- **Backups:** export the database in phpMyAdmin and download `storage/uploads` every week.
- **Updates:** upload changed files; never overwrite `config.php` or `storage/uploads`.
- **Forgotten admin password:** run `php -r "echo password_hash('NewPassword123', PASSWORD_DEFAULT);"` and paste the result into `users.password_hash` for the admin in phpMyAdmin.

## Tests
`php tests/e2e.php` (needs the curl, mbstring, fileinfo and pdo_sqlite extensions).

## Known limits
- No email is sent (no email verification or self-service password reset).
- The interface is in English only.
- Tested with SQLite; not yet tested against a live MySQL server.
