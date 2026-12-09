<?php

declare(strict_types=1);

require __DIR__ . '/boot.php';
require_installed();

if (Auth::check()) {
    redirect('index.php');
}

$error = '';
$next = safe_next((string) ($_POST['next'] ?? $_GET['next'] ?? ''));
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    Csrf::check();
    $result = Auth::attempt((string) ($_POST['username'] ?? ''), (string) ($_POST['password'] ?? ''));
    if ($result === 'ok') {
        redirect($next);
    }
    $error = $result === 'locked' ? t('login_locked') : t('login_failed');
}

ob_start();
?>
<div class="login">
  <div class="login-hero">
    <div class="seal" aria-hidden="true">명</div>
    <h1><?= e(t('app_name')) ?></h1>
    <p class="hint"><?= e(t('login_intro')) ?></p>
  </div>
  <form class="login-card" method="post" action="<?= href('login.php') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <?php if ($error !== ''): ?><p class="flash err"><?= e($error) ?></p><?php endif; ?>
    <div class="field">
      <label for="username"><?= e(t('username')) ?></label>
      <input id="username" name="username" autocomplete="username" autocapitalize="none" required maxlength="64" value="<?= e((string) ($_POST['username'] ?? '')) ?>">
    </div>
    <div class="field">
      <label for="password"><?= e(t('password')) ?></label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
    </div>
    <button class="btn primary block" type="submit"><?= e(t('sign_in')) ?></button>
    <p class="hint"><?= e(t('private_note')) ?></p>
  </form>
</div>
<?php
layout(t('sign_in'), '', ob_get_clean());
