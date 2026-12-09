<?php

declare(strict_types=1);

require __DIR__ . '/boot.php';
block_cross_site();
Auth::requireLogin();

$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'tag' => trim((string) ($_GET['tag'] ?? '')),
    'category' => trim((string) ($_GET['category'] ?? '')),
    'company' => trim((string) ($_GET['company'] ?? '')),
    'met_from' => trim((string) ($_GET['met_from'] ?? '')),
    'met_to' => trim((string) ($_GET['met_to'] ?? '')),
    'followup' => (string) ($_GET['followup'] ?? ''),
];
$rows = Contacts::exportRows($filters);
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="namecard-' . date('Ymd') . '.csv"');
header('Cache-Control: no-store');
echo "\xEF\xBB\xBF";
$out = fopen('php://output', 'w');
$header = ['id', 'name_ko', 'name_roman', 'company', 'role_title', 'category', 'emails', 'phones', 'website', 'socials', 'tags', 'met_where', 'met_on', 'follow_up_on', 'notes', 'ocr_text', 'created_at', 'updated_at'];
fputcsv($out, $header, ',', '"', '\\', "\n");
foreach ($rows as $row) {
    $line = [];
    foreach ($header as $key) {
        $value = $row[$key] ?? '';
        if ($key === 'emails') {
            $value = $row['emails_joined'] ?? '';
        } elseif ($key === 'phones') {
            $value = $row['phones_joined'] ?? '';
        } elseif ($key === 'socials') {
            $value = $row['socials_joined'] ?? '';
        } elseif ($key === 'tags') {
            $value = $row['tags_joined'] ?? '';
        }
        $line[] = csv_cell((string) $value);
    }
    fputcsv($out, $line, ',', '"', '\\', "\n");
}
fclose($out);
exit;
