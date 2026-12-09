<?php

declare(strict_types=1);

$flashes = take_flashes();
$lang = current_lang();
$user = $loggedIn ? Auth::user() : null;
$due = $loggedIn ? due_count() : 0;
$home = href('index.php');
?><!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light">
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="theme-color" content="#f3eee6">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="<?= e(t('app_name')) ?>">
<title><?= e($pageTitle) ?> · <?= e(t('app_name')) ?></title>
<link rel="icon" href="<?= href('assets/icons/icon-192.png') ?>">
<link rel="apple-touch-icon" href="<?= href('assets/icons/apple-touch-icon.png') ?>">
<link rel="manifest" href="<?= href('manifest.php') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/static/pretendard.min.css">
<link rel="stylesheet" href="<?= href('assets/css/app.css') ?>">
</head>
<body data-sw="<?= href('sw.js') ?>" data-lang="<?= e($lang) ?>"<?= $needsOcr ? ' data-ocr="1" data-parse="' . href('api/parse.php') . '" data-roman="' . href('api/romanize.php') . '" data-csrf="' . e(Csrf::token()) . '"' : '' ?>>
<div class="top">
  <div class="top-inner">
    <a class="brand" href="<?= $home ?>">
      <span class="seal" aria-hidden="true">명</span>
      <span>
        <strong><?= e(t('app_name')) ?></strong>
        <small><?= e(t('tagline')) ?></small>
      </span>
    </a>
    <div class="top-tools">
      <nav class="lang" aria-label="Language">
        <a href="<?= e(lang_url('ko')) ?>" hreflang="ko" lang="ko"<?= $lang === 'ko' ? ' aria-current="true"' : '' ?>>한</a>
        <a href="<?= e(lang_url('en')) ?>" hreflang="en" lang="en"<?= $lang === 'en' ? ' aria-current="true"' : '' ?>>EN</a>
      </nav>
      <?php if ($loggedIn): ?>
        <form method="post" action="<?= href('logout.php') ?>">
          <?= csrf_field() ?>
          <button class="text-btn" type="submit"><?= e(t('logout')) ?></button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
<main class="wrap">
  <?php foreach ($flashes as $flash): ?>
    <p class="flash <?= e($flash['type'] ?? 'ok') ?>"><?= e((string) ($flash['message'] ?? '')) ?></p>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<?php if ($loggedIn && $currentNav !== ''): ?>
<nav class="nav" aria-label="Primary">
  <div class="nav-inner">
    <a href="<?= $home ?>"<?= $currentNav === 'cards' ? ' aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M8 8h8M8 12h8M8 16h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
      <span><?= e(t('nav_cards')) ?></span>
    </a>
    <a href="<?= href('index.php?followup=due') ?>"<?= $currentNav === 'follow' ? ' aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 8v5l3 2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
      <span><?= e(t('nav_follow')) ?><?php if ($due > 0): ?><em class="count"><?= $due > 99 ? '99+' : (int) $due ?></em><?php endif; ?></span>
    </a>
    <a class="nav-add" href="<?= href('add.php') ?>"<?= $currentNav === 'add' ? ' aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
      <span><?= e(t('nav_add')) ?></span>
    </a>
    <a href="<?= href('settings.php') ?>"<?= $currentNav === 'settings' ? ' aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 3.5v2.2M12 18.3v2.2M3.5 12h2.2M18.3 12h2.2M6.1 6.1l1.6 1.6M16.3 16.3l1.6 1.6M17.9 6.1l-1.6 1.6M7.7 16.3l-1.6 1.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
      <span><?= e(t('nav_settings')) ?></span>
    </a>
  </div>
</nav>
<?php endif; ?>
<script type="application/json" id="i18n-js"><?= json_encode(js_i18n(), JSON_UNESCAPED_UNICODE) ?></script>
<?php if ($needsOcr): ?>
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js"></script>
<script src="<?= href('assets/js/ocr.js') ?>"></script>
<?php endif; ?>
<script src="<?= href('assets/js/app.js') ?>"></script>
</body>
</html>
