<?php

declare(strict_types=1);

require __DIR__ . '/boot.php';
Auth::requireLogin();

$user = Auth::user();
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    Csrf::check();
    $error = Auth::changePassword(
        (int) $user['id'],
        (string) ($_POST['current_password'] ?? ''),
        (string) ($_POST['new_password'] ?? ''),
        (string) ($_POST['confirm_password'] ?? '')
    );
    if ($error === '') {
        flash('ok', t('password_changed'));
        redirect('settings.php');
    }
}

ob_start();
?>
<h1><?= e(t('settings_title')) ?></h1>
<p class="hint"><?= e(t('hello', ['name' => (string) $user['display_name']])) ?></p>
<section class="panel">
  <h2><?= e(t('settings_password')) ?></h2>
  <?php if ($error !== ''): ?><p class="flash err"><?= e(t($error)) ?></p><?php endif; ?>
  <form method="post" action="<?= href('settings.php') ?>">
    <?= csrf_field() ?>
    <div class="field">
      <label for="current_password"><?= e(t('current_password')) ?></label>
      <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
    </div>
    <div class="field">
      <label for="new_password"><?= e(t('new_password')) ?></label>
      <input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="10" required>
    </div>
    <div class="field">
      <label for="confirm_password"><?= e(t('new_password_again')) ?></label>
      <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" minlength="10" required>
    </div>
    <button class="btn primary block" type="submit"><?= e(t('change_password')) ?></button>
  </form>
</section>
<section class="panel">
  <h2><?= e(t('export_csv')) ?></h2>
  <p class="hint"><?= e(t('export_filtered')) ?></p>
  <a class="btn" href="<?= href('export.php') ?>"><?= e(t('export_csv')) ?></a>
</section>
<p class="hint"><?= e(t('about')) ?></p>
<?php
layout(t('settings_title'), 'settings', ob_get_clean());
