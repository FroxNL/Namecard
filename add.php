<?php

declare(strict_types=1);

require __DIR__ . '/boot.php';
Auth::requireLogin();

$errors = [];
$old = Contacts::blankOld();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    Csrf::check();
    $parsed = Contacts::fromPost($_POST);
    $errors = $parsed['errors'];
    $old = $parsed['old'];
    if ($errors === []) {
        $id = Contacts::create($parsed['data'], (int) Auth::user()['id']);
        $photoError = Photos::storeUploaded($id, $_FILES['photo_front'] ?? null, 'front');
        $photoError = $photoError ?? Photos::storeUploaded($id, $_FILES['photo_back'] ?? null, 'back');
        flash('ok', t('saved'));
        if ($photoError) {
            flash('warn', t($photoError) . ' ' . t('photo_reselect'));
        }
        if (Contacts::duplicates($id, $parsed['data']['emails'], $parsed['data']['phones'])) {
            flash('warn', t('dup_warning'));
        }
        redirect('contact.php?id=' . $id);
    }
}

$suggestions = [
    'categories' => array_values(array_unique(array_merge(
        ['K-beauty', 'Fashion', 'Food', 'Clinic', 'Media', 'Buyer', 'Press'],
        Contacts::categories()
    ))),
    'tags' => Contacts::tags(),
    'companies' => Contacts::companies(),
];
$mode = 'add';
$photos = [];
$contactId = 0;
ob_start();
include APP_ROOT . '/app/views/partials/form.php';
layout(t('contact_new'), 'add', ob_get_clean(), true);
