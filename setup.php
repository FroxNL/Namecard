<?php

declare(strict_types=1);

require __DIR__ . '/boot.php';

$locked = installed();
$unlock = is_file(storage_path('unlock-users'));

if ($locked && !$unlock) {
    http_response_code(403);
    ob_start();
    ?>
    <div class="login">
      <div class="login-hero">
        <div class="seal" aria-hidden="true">명</div>
        <h1><?= e(t('setup_locked_title')) ?></h1>
        <p class="hint"><?= e(t('setup_locked_body')) ?></p>
        <p><a class="btn primary" href="<?= href('login.php') ?>"><?= e(t('setup_go')) ?></a></p>
      </div>
    </div>
    <?php
    layout(t('setup_locked_title'), '', ob_get_clean());
    exit;
}

if (!has_config()) {
    ob_start();
    ?>
    <div class="login">
      <div class="login-hero">
        <div class="seal" aria-hidden="true">명</div>
        <h1><?= e(t('setup_missing_title')) ?></h1>
      </div>
      <ol class="panel">
        <li><?= e(t('setup_step_1')) ?></li>
        <li><?= e(t('setup_step_2')) ?></li>
        <li><?= e(t('setup_step_3')) ?></li>
      </ol>
    </div>
    <?php
    layout(t('setup_title'), '', ob_get_clean());
    exit;
}

$setupKey = trim((string) (app_config()['app']['setup_key'] ?? ''));
if (strlen($setupKey) < 8 || $setupKey === 'change-me-before-setup') {
    ob_start();
    ?>
    <div class="login">
      <div class="login-hero">
        <div class="seal" aria-hidden="true">명</div>
        <h1><?= e(t('setup_key_title')) ?></h1>
        <p class="hint"><?= e(t('setup_key_body')) ?></p>
      </div>
    </div>
    <?php
    layout(t('setup_title'), '', ob_get_clean());
    exit;
}

try {
    $pdo = Database::pdo();
    run_schema($pdo);
} catch (Throwable $e) {
    $detail = $e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage();
    ob_start();
    ?>
    <div class="login">
      <h1><?= e(t('setup_db_title')) ?></h1>
      <p class="flash err"><?= e($detail) ?></p>
      <ol class="panel">
        <li><?= e(t('setup_step_1')) ?></li>
        <li><?= e(t('setup_step_2')) ?></li>
      </ol>
    </div>
    <?php
    layout(t('setup_title'), '', ob_get_clean());
    exit;
}

if (!is_writable(storage_path())) {
    layout(t('setup_title'), '', '<p class="flash err">' . e(t('setup_writable')) . '</p>');
    exit;
}

$errors = [];
$posted = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
if ($posted) {
    Csrf::check();
    if (!hash_equals($setupKey, trim((string) ($_POST['setup_key'] ?? '')))) {
        $errors[] = 'setup_key_bad';
    }
    $first = setup_account($_POST, 'a_', true);
    $second = setup_account($_POST, 'b_', false);
    $errors = array_merge($errors, $first['errors'], $second['errors']);
    if ($errors === []) {
        try {
            $hasAdmin = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE is_admin = 1')->fetchColumn() > 0;
            $pdo->beginTransaction();
            Auth::createUser($first['username'], $first['display'], $first['password'], !$hasAdmin);
            if (!$second['skip']) {
                Auth::createUser($second['username'], $second['display'], $second['password'], false);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = str_contains($e->getMessage(), '1062') || str_contains($e->getMessage(), 'Duplicate')
                ? 'setup_duplicate'
                : 'error_generic';
            app_log('setup user: ' . $e->getMessage());
        }
    }
    if ($errors === []) {
        if (!$locked) {
            $written = file_put_contents(storage_path('installed.lock'), json_encode([
                'installed_at' => date('c'),
                'version' => 1,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
            if ($written === false) {
                $errors[] = 'setup_writable';
            }
        }
        if ($unlock && is_file(storage_path('unlock-users'))) {
            @unlink(storage_path('unlock-users'));
        }
    }
    if ($errors === []) {
        ob_start();
        ?>
        <div class="login">
          <div class="login-hero">
            <div class="seal" aria-hidden="true">명</div>
            <h1><?= e(t('setup_done_title')) ?></h1>
            <p class="hint"><?= e(t('setup_done_body')) ?></p>
            <p><a class="btn primary" href="<?= href('login.php') ?>"><?= e(t('setup_go')) ?></a></p>
          </div>
        </div>
        <?php
        layout(t('setup_done_title'), '', ob_get_clean());
        exit;
    }
}

ob_start();
?>
<div class="login">
  <div class="login-hero">
    <div class="seal" aria-hidden="true">명</div>
    <h1><?= e(t('setup_title')) ?></h1>
    <p class="hint"><?= e($unlock ? t('setup_add') : t('setup_intro')) ?></p>
  </div>
  <form class="login-card" method="post" action="<?= href('setup.php') ?>">
    <?= csrf_field() ?>
    <?php foreach ($errors as $error): ?>
      <p class="flash err"><?= e(t($error)) ?></p>
    <?php endforeach; ?>
    <div class="field">
      <label for="setup_key"><?= e(t('setup_key_label')) ?></label>
      <input id="setup_key" name="setup_key" type="password" autocomplete="off" required>
    </div>
    <h2><?= e($unlock ? t('setup_add') : t('setup_user_help')) ?></h2>
    <?php setup_fields('a_', true); ?>
    <h2><?= e(t('setup_second')) ?> <span class="hint"><?= e(t('setup_optional')) ?></span></h2>
    <?php setup_fields('b_', false); ?>
    <button class="btn primary block" type="submit"><?= e($unlock ? t('setup_add') : t('setup_submit')) ?></button>
  </form>
</div>
<?php
layout(t('setup_title'), '', ob_get_clean());

/** @param array<string, mixed> $post
 * @return array{skip: bool, username: string, display: string, password: string, errors: list<string>}
 */
function setup_account(array $post, string $prefix, bool $required): array
{
    $username = trim((string) ($post[$prefix . 'username'] ?? ''));
    $display = trim((string) ($post[$prefix . 'display'] ?? ''));
    $password = (string) ($post[$prefix . 'password'] ?? '');
    $confirm = (string) ($post[$prefix . 'confirm'] ?? '');
    if (!$required && $username === '' && $display === '' && $password === '' && $confirm === '') {
        return ['skip' => true, 'username' => '', 'display' => '', 'password' => '', 'errors' => []];
    }
    $errors = [];
    if (!preg_match('/^[A-Za-z0-9._-]{3,32}$/', $username)) {
        $errors[] = strlen($username) < 3 ? 'setup_user_short' : 'setup_user_chars';
    }
    if ($display === '' || mb_strlen($display) > 100) {
        $errors[] = 'setup_display_required';
    }
    if (mb_strlen($password) < 10) {
        $errors[] = 'password_short';
    }
    if ($password !== $confirm) {
        $errors[] = 'password_mismatch';
    }

    return [
        'skip' => false,
        'username' => $username,
        'display' => $display,
        'password' => $password,
        'errors' => $errors,
    ];
}

function setup_fields(string $prefix, bool $required): void
{
    $username = (string) ($_POST[$prefix . 'username'] ?? '');
    $display = (string) ($_POST[$prefix . 'display'] ?? '');
    ?>
    <div class="field">
      <label for="<?= e($prefix) ?>display"><?= e(t('setup_display')) ?></label>
      <input id="<?= e($prefix) ?>display" name="<?= e($prefix) ?>display" maxlength="100" value="<?= e($display) ?>"<?= $required ? ' required' : '' ?>>
    </div>
    <div class="field">
      <label for="<?= e($prefix) ?>username"><?= e(t('setup_username')) ?></label>
      <input id="<?= e($prefix) ?>username" name="<?= e($prefix) ?>username" maxlength="32" autocapitalize="none" autocomplete="off" value="<?= e($username) ?>"<?= $required ? ' required' : '' ?>>
    </div>
    <div class="field">
      <label for="<?= e($prefix) ?>password"><?= e(t('setup_password')) ?></label>
      <input id="<?= e($prefix) ?>password" name="<?= e($prefix) ?>password" type="password" autocomplete="new-password"<?= $required ? ' required' : '' ?>>
    </div>
    <div class="field">
      <label for="<?= e($prefix) ?>confirm"><?= e(t('setup_confirm')) ?></label>
      <input id="<?= e($prefix) ?>confirm" name="<?= e($prefix) ?>confirm" type="password" autocomplete="new-password"<?= $required ? ' required' : '' ?>>
    </div>
    <?php
}
