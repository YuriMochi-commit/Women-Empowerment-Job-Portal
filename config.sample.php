<?php
// Copy this file to config.php and fill in your own values. Never commit config.php.
return [
    'db_driver' => 'mysql',            // 'mysql' for hosting, 'sqlite' for local testing
    'db_host'   => 'sqlXXX.example.com',
    'db_port'   => 3306,
    'db_name'   => 'your_database',
    'db_user'   => 'your_user',
    'db_pass'   => 'your_password',
    'db_path'   => __DIR__ . '/storage/wejp.sqlite',   // used only by sqlite

    'site_name'     => 'Women Empowerment Job Portal',
    'contact_email' => 'you@example.com',
    'timezone'      => 'Asia/Yangon',

    // Long random text (12+ characters). Needed once, by install.php.
    'setup_key' => '',
];
