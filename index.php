<?php

declare(strict_types=1);

require __DIR__ . '/boot.php';
Auth::requireLogin();

$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'tag' => trim((string) ($_GET['tag'] ?? '')),
    'category' => trim((string) ($_GET['category'] ?? '')),
    'company' => trim((string) ($_GET['company'] ?? '')),
    'met_from' => trim((string) ($_GET['met_from'] ?? '')),
    'met_to' => trim((string) ($_GET['met_to'] ?? '')),
    'followup' => (string) ($_GET['followup'] ?? ''),
    'page' => (int) ($_GET['page'] ?? 1),
];
if (!in_array($filters['followup'], ['', 'due', 'overdue', 'upcoming'], true)) {
    $filters['followup'] = '';
}
$result = Contacts::search($filters);
$nav = $filters['followup'] !== '' ? 'follow' : 'cards';
$title = $filters['followup'] === 'due' ? t('follow_banner') : t('nav_cards');
$filtered = $filters['q'] !== '' || $filters['tag'] !== '' || $filters['category'] !== '' || $filters['company'] !== '' || $filters['met_from'] !== '' || $filters['met_to'] !== '' || $filters['followup'] !== '';
$openFilters = $filters['tag'] !== '' || $filters['category'] !== '' || $filters['company'] !== '' || $filters['met_from'] !== '' || $filters['met_to'] !== '' || ($filters['followup'] !== '' && $filters['followup'] !== 'due');

ob_start();
?>
<form class="search" method="get" action="<?= href('index.php') ?>">
  <label class="visually-hidden" for="q"><?= e(t('search_label')) ?></label>
  <input id="q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e(t('search_placeholder')) ?>" enterkeyhint="search">
  <?php if ($filters['followup'] !== ''): ?>
    <input type="hidden" name="followup" value="<?= e($filters['followup']) ?>">
  <?php endif; ?>
  <button class="btn primary" type="submit"><?= e(t('search_button')) ?></button>
</form>
<details class="filters"<?= $openFilters ? ' open' : '' ?>>
  <summary><?= e(t('filters')) ?></summary>
  <div class="grid">
    <label><?= e(t('filter_tag')) ?>
      <select name="tag" form="filter-form">
        <option value=""><?= e(t('filter_any')) ?></option>
        <?php foreach (Contacts::tags() as $tag): ?>
          <option value="<?= e($tag) ?>"<?= $tag === $filters['tag'] ? ' selected' : '' ?>><?= e($tag) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label><?= e(t('filter_category')) ?>
      <select name="category" form="filter-form">
        <option value=""><?= e(t('filter_any')) ?></option>
        <?php foreach (Contacts::categories() as $category): ?>
          <option value="<?= e($category) ?>"<?= $category === $filters['category'] ? ' selected' : '' ?>><?= e($category) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label><?= e(t('filter_company')) ?>
      <input name="company" form="filter-form" value="<?= e($filters['company']) ?>" maxlength="200">
    </label>
    <label><?= e(t('filter_met_from')) ?>
      <input type="date" name="met_from" form="filter-form" value="<?= e($filters['met_from']) ?>">
    </label>
    <label><?= e(t('filter_met_to')) ?>
      <input type="date" name="met_to" form="filter-form" value="<?= e($filters['met_to']) ?>">
    </label>
    <label><?= e(t('filter_follow')) ?>
      <select name="followup" form="filter-form">
        <?php foreach (['' => 'filter_all', 'due' => 'filter_due', 'overdue' => 'filter_overdue', 'upcoming' => 'filter_upcoming'] as $value => $key): ?>
          <option value="<?= e($value) ?>"<?= $filters['followup'] === $value ? ' selected' : '' ?>><?= e(t($key)) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="submit" form="filter-form"><?= e(t('search_button')) ?></button>
    <?php if ($filtered): ?>
      <a class="btn ghost" href="<?= href('index.php') ?>"><?= e(t('clear_filters')) ?></a>
    <?php endif; ?>
  </div>
</details>
<form id="filter-form" method="get" action="<?= href('index.php') ?>">
  <?php if ($filters['q'] !== ''): ?>
    <input type="hidden" name="q" value="<?= e($filters['q']) ?>">
  <?php endif; ?>
</form>
<div class="list-head">
  <div>
    <h1><?= e($title) ?></h1>
    <p><?= e(t('results_count', ['count' => (string) $result['total']])) ?></p>
  </div>
  <a href="<?= href('export.php' . (($qs = filter_query()) !== '' ? '?' . $qs : '')) ?>"><?= e(t('export_csv')) ?></a>
</div>
<?php if ($filters['followup'] === 'due' && $result['total'] > 0): ?>
  <p class="banner"><?= e(t('follow_banner')) ?></p>
<?php endif; ?>
<?php if ($result['rows'] === []): ?>
  <div class="empty">
    <div class="seal" aria-hidden="true">명</div>
    <?php if ($filters['followup'] !== '' && !$filters['q'] && !$filters['tag'] && !$filters['category'] && !$filters['company']): ?>
      <h2><?= e(t('empty_follow_title')) ?></h2>
      <p class="hint"><?= e(t('empty_follow_body')) ?></p>
    <?php elseif ($filtered): ?>
      <h2><?= e(t('no_results')) ?></h2>
    <?php else: ?>
      <h2><?= e(t('empty_title')) ?></h2>
      <p class="hint"><?= e(t('empty_body')) ?></p>
      <p><a class="btn primary" href="<?= href('add.php') ?>"><?= e(t('nav_add')) ?></a></p>
    <?php endif; ?>
  </div>
<?php endif; ?>
<?php foreach ($result['rows'] as $row): ?>
  <a class="person" href="<?= href('contact.php?id=' . (int) $row['id']) ?>">
    <span class="avatar">
      <?php if (!empty($row['photo_id'])): ?>
        <img src="<?= href('photo.php?id=' . (int) $row['photo_id']) ?>" alt="">
      <?php else: ?>
        <?= e(initial_mark($row)) ?>
      <?php endif; ?>
    </span>
    <span>
      <?php $state = follow_state($row['follow_up_on'] ?? null); ?>
      <?php if ($state !== ''): ?>
        <span class="badge <?= e($state) ?>"><?= e($state === 'soon' ? format_date((string) $row['follow_up_on']) : t($state === 'today' ? 'follow_today' : 'follow_overdue')) ?></span>
      <?php endif; ?>
      <span class="person-name"><?= e(contact_title($row)) ?></span>
      <?php if (($row['name_ko'] ?? '') !== '' && ($row['name_roman'] ?? '') !== ''): ?>
        <span class="person-roman"><?= e((string) $row['name_roman']) ?></span>
      <?php endif; ?>
      <?php if (($row['company'] ?? '') !== ''): ?>
        <span class="person-meta"><?= e((string) $row['company']) ?></span>
      <?php endif; ?>
      <?php if (($row['role_title'] ?? '') !== ''): ?>
        <span class="person-role"><?= e((string) $row['role_title']) ?></span>
      <?php endif; ?>
      <span class="tags">
        <?php if (($row['category'] ?? '') !== ''): ?><span class="tag cat"><?= e((string) $row['category']) ?></span><?php endif; ?>
        <?php foreach (array_slice($row['tags'] ?? [], 0, 3) as $tag): ?>
          <span class="tag"><?= e((string) $tag) ?></span>
        <?php endforeach; ?>
      </span>
    </span>
  </a>
<?php endforeach; ?>
<?php if ($result['pages'] > 1): ?>
  <nav class="pager" aria-label="Pages">
    <?php if ($result['page'] > 1): ?>
      <a class="btn ghost tiny" href="<?= href('index.php?' . filter_query(['page' => $result['page'] - 1 > 1 ? $result['page'] - 1 : ''])) ?>"><?= e(t('page_prev')) ?></a>
    <?php else: ?><span></span><?php endif; ?>
    <span><?= e(t('page_status', ['page' => (string) $result['page'], 'pages' => (string) $result['pages']])) ?></span>
    <?php if ($result['page'] < $result['pages']): ?>
      <a class="btn ghost tiny" href="<?= href('index.php?' . filter_query(['page' => $result['page'] + 1])) ?>"><?= e(t('page_next')) ?></a>
    <?php else: ?><span></span><?php endif; ?>
  </nav>
<?php endif; ?>
<?php
layout($title, $nav, ob_get_clean());
