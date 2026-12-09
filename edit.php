<?php

declare(strict_types=1);

require __DIR__ . '/boot.php';
Auth::requireLogin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$contact = Contacts::find($id);
if (!$contact) {
    http_response_code(404);
    layout(t('not_found'), 'cards', '<div class="empty"><h2>' . e(t('not_found')) . '</h2><p class="hint">' . e(t('not_found_body')) . '</p></div>');
    exit;
}

$errors = [];
$old = Contacts::oldFromContact($contact);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    Csrf::check();
    $parsed = Contacts::fromPost($_POST);
    $errors = $parsed['errors'];
    $old = $parsed['old'];
    if ($errors === []) {
        Contacts::update($id, $parsed['data']);
        if (!empty($_POST['remove_front'])) {
            Photos::removeSide($id, 'front');
        }
        if (!empty($_POST['remove_back'])) {
            Photos::removeSide($id, 'back');
        }
        $photoError = Photos::storeUploaded($id, $_FILES['photo_front'] ?? null, 'front');
        $photoError = $photoError ?? Photos::storeUploaded($id, $_FILES['photo_back'] ?? null, 'back');
        flash('ok', t('updated'));
        if ($photoError) {
            flash('warn', t($photoError) . ' ' . t('photo_reselect'));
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
$mode = 'edit';
$photos = $contact['photos'];
$contactId = $id;
ob_start();
include APP_ROOT . '/app/views/partials/form.php';
layout(t('contact_edit'), 'cards', ob_get_clean(), true);
