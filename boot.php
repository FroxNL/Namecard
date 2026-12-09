<?php

declare(strict_types=1);

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath((string) $_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Not found');
}

$dir = __DIR__;
while (!is_file($dir . '/app/bootstrap.php')) {
    $parent = dirname($dir);
    if ($parent === $dir) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Application files were not found.');
    }
    $dir = $parent;
}

require $dir . '/app/bootstrap.php';
