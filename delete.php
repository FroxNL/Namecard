<?php

declare(strict_types=1);

require __DIR__ . '/boot.php';
Auth::requireLogin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$contact = Contacts::find($id);
if (!$contact) {
    http_response_code(404);
    layout(t('not_found'), 'cards', '<div class="empty"><h2>' . e(t('not_found')) . '</h2></div>');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    Csrf::check();
    Contacts::delete($id);
    flash('ok', t('deleted'));
    redirect('index.php');
}

ob_start();
?>
<div class="login-card">
  <h1><?= e(t('delete_title')) ?></h1>
  <p><?= e(contact_title($contact)) ?></p>
  <p class="hint"><?= e(t('delete_body')) ?></p>
  <form method="post" action="<?= href('delete.php?id=' . $id) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <button class="btn danger block" type="submit"><?= e(t('delete_yes')) ?></button>
  </form>
  <p><a class="btn ghost block" href="<?= href('contact.php?id=' . $id) ?>"><?= e(t('cancel')) ?></a></p>
</div>
<?php
layout(t('delete'), 'cards', ob_get_clean());
