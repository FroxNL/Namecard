<?php

declare(strict_types=1);

require __DIR__ . '/boot.php';
block_cross_site();
Auth::requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$row = $id > 0 ? Photos::find($id) : null;
$path = $row ? Photos::absolutePath((string) $row['stored_name']) : null;
if (!$row || $path === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo t('not_found');
    exit;
}

$filename = str_replace(['"', "\r", "\n"], '', (string) $row['original_name']);
if ($filename === '') {
    $filename = 'card.jpg';
}
header('Content-Type: ' . $row['mime']);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Cache-Control: private, max-age=86400');
header('Content-Length: ' . (string) filesize($path));
readfile($path);
exit;
