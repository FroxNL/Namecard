<?php

declare(strict_types=1);

require __DIR__ . '/boot.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    Csrf::check();
    Auth::logout();
    redirect('login.php');
}

redirect('settings.php');
