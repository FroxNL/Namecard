<?php

declare(strict_types=1);

require __DIR__ . '/boot.php';

$base = base_href();
$prefix = $base === '' ? '' : $base;
header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=3600');
echo json_encode([
    'name' => t('app_name'),
    'short_name' => t('app_short'),
    'start_url' => $prefix . '/index.php',
    'scope' => $prefix . '/',
    'display' => 'standalone',
    'background_color' => '#f3eee6',
    'theme_color' => '#f3eee6',
    'lang' => current_lang(),
    'icons' => [
        ['src' => $prefix . '/assets/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => $prefix . '/assets/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => $prefix . '/assets/icons/icon-512-maskable.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
