<?php

declare(strict_types=1);

require dirname(__DIR__) . '/boot.php';
Auth::requireLogin();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_out(['error' => 'method'], 405);
}
Csrf::check(true);
$name = trim((string) ($_POST['name_ko'] ?? ''));
if (mb_strlen($name) > 100) {
    $name = mb_substr($name, 0, 100);
}
$rr = Romanize::name($name);
$conventional = Romanize::conventionalName($name);
$hyphen = Romanize::hyphenatedName($name);
$alts = [];
foreach ([$conventional, $hyphen] as $alt) {
    if (is_string($alt) && $alt !== '' && strcasecmp($alt, $rr) !== 0) {
        $alts[] = $alt;
    }
}
json_out([
    'rr' => $rr,
    'conventional' => $conventional,
    'hyphen' => $hyphen,
    'alternates' => array_values(array_unique($alts)),
]);
