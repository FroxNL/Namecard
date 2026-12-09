<?php

declare(strict_types=1);

require dirname(__DIR__) . '/boot.php';
Auth::requireLogin();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_out(['error' => 'method'], 405);
}
Csrf::check(true);
$text = (string) ($_POST['text'] ?? '');
if (mb_strlen($text) > 20000) {
    json_out(['error' => 'too_long'], 400);
}
json_out(CardParser::suggest($text));
