<?php

declare(strict_types=1);

/**
 * Copy this file to config.php (same folder) and fill in the values.
 * config.php is not committed. Never put this file's real secrets in git.
 *
 * On cPanel the database host is usually "localhost".
 */
return [
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'namecard',
        'user' => 'namecard',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'timezone' => 'Asia/Seoul',
        'debug' => false,
        'session_name' => 'NAMECARDSESSID',
        'session_days' => 30,
        // Type this once on the setup page. Change it before installing.
        // Minimum 8 characters. The default below is rejected on purpose.
        'setup_key' => 'change-me-before-setup',
    ],
];
