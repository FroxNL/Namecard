<?php

declare(strict_types=1);

require __DIR__ . '/boot.php';
Auth::requireLogin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    Csrf::check();
    if (($_POST['action'] ?? '') === 'clear_followup' && Contacts::find($id)) {
        Contacts::clearFollowUp($id);
        flash('ok', t('follow_cleared'));
        redirect('contact.php?id=' . $id);
    }
    redirect('contact.php?id=' . $id);
}

$contact = Contacts::find($id);
if (!$contact) {
    http_response_code(404);
    layout(t('not_found'), 'cards', '<div class="empty"><h2>' . e(t('not_found')) . '</h2><p class="hint">' . e(t('not_found_body')) . '</p></div>');
    exit;
}

$dupes = Contacts::duplicates($id, $contact['emails'], $contact['phones']);
$state = follow_state($contact['follow_up_on'] ?? null);
$title = contact_title($contact);

ob_start();
?>
<p><a href="<?= href('index.php') ?>"><?= e(t('back')) ?></a></p>
<h1 class="detail-name"><?= e($title) ?></h1>
<?php if (($contact['name_ko'] ?? '') !== '' && ($contact['name_roman'] ?? '') !== ''): ?>
  <p class="detail-roman"><?= e((string) $contact['name_roman']) ?></p>
<?php endif; ?>
<?php $meta = array_filter([(string) $contact['company'], (string) $contact['role_title']]); ?>
<?php if ($meta): ?><p class="detail-role"><?= e(implode(' · ', $meta)) ?></p><?php endif; ?>
<div class="tags">
  <?php if ($contact['category'] !== ''): ?><span class="tag cat"><?= e((string) $contact['category']) ?></span><?php endif; ?>
  <?php foreach ($contact['tags'] as $tag): ?><span class="tag"><?= e((string) $tag) ?></span><?php endforeach; ?>
</div>
<?php if ($dupes): ?>
  <p class="flash warn"><?= e(t('dup_warning')) ?>
    <?php foreach ($dupes as $dupe): ?>
      <a href="<?= href('contact.php?id=' . $dupe['id']) ?>"><?= e(contact_title($dupe)) ?></a>
    <?php endforeach; ?>
  </p>
<?php endif; ?>
<?php if ($contact['photos']): ?>
  <div class="photo-row">
    <?php foreach ($contact['photos'] as $photo): ?>
      <a href="<?= href('photo.php?id=' . (int) $photo['id']) ?>" target="_blank" rel="noopener">
        <img src="<?= href('photo.php?id=' . (int) $photo['id']) ?>" alt="<?= e(t($photo['side'] === 'back' ? 'photo_back' : 'photo_front')) ?>">
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php if ($state === 'today' || $state === 'overdue'): ?>
  <p class="banner"><?= e(t('follow_banner')) ?> · <?= e(format_date((string) $contact['follow_up_on'])) ?></p>
<?php endif; ?>
<section class="panel">
  <?php foreach ($contact['phones'] as $phone): ?>
    <a class="reach" href="tel:<?= e(preg_replace('/[^\d+]/', '', $phone) ?? '') ?>"><?= e($phone) ?><span><?= e(t('field_phone')) ?></span></a>
  <?php endforeach; ?>
  <?php foreach ($contact['emails'] as $email): ?>
    <a class="reach" href="mailto:<?= e($email) ?>"><?= e($email) ?><span><?= e(t('field_email')) ?></span></a>
  <?php endforeach; ?>
  <?php if ($contact['website'] !== ''): ?>
    <a class="reach" href="<?= e((string) $contact['website']) ?>" target="_blank" rel="noopener"><?= e((string) $contact['website']) ?><span><?= e(t('field_website')) ?></span></a>
  <?php endif; ?>
  <?php foreach ($contact['socials'] as $social): ?>
    <?php $href = social_href((string) $social['network'], (string) $social['handle']); ?>
    <div class="reach">
      <span><?= e(t('social_' . $social['network'])) ?> · <?= e((string) $social['handle']) ?></span>
      <?php if ($href): ?>
        <a href="<?= e($href) ?>" target="_blank" rel="noopener"><?= e(t('open_link')) ?></a>
      <?php else: ?>
        <button type="button" class="copy" data-copy="<?= e((string) $social['handle']) ?>"><?= e(t('copy')) ?></button>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <dl class="kv">
    <?php if ($contact['met_where'] !== '' || $contact['met_on']): ?>
      <div>
        <dt><?= e(t('field_met_where')) ?></dt>
        <dd><?= e(trim((string) $contact['met_where'] . ' ' . format_date($contact['met_on'] ?: null))) ?></dd>
      </div>
    <?php endif; ?>
    <?php if ($contact['follow_up_on']): ?>
      <div>
        <dt><?= e(t('field_follow')) ?></dt>
        <dd><?= e(format_date((string) $contact['follow_up_on'])) ?></dd>
      </div>
    <?php endif; ?>
  </dl>
  <?php if ($contact['follow_up_on']): ?>
    <form method="post" action="<?= href('contact.php?id=' . $id) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $id ?>">
      <input type="hidden" name="action" value="clear_followup">
      <button class="btn ghost" type="submit"><?= e(t('follow_clear')) ?></button>
    </form>
  <?php endif; ?>
</section>
<?php if ($contact['notes']): ?>
  <section class="panel">
    <h2><?= e(t('field_notes')) ?></h2>
    <div class="notes"><?= e((string) $contact['notes']) ?></div>
  </section>
<?php endif; ?>
<?php if ($contact['ocr_text']): ?>
  <details class="panel raw">
    <summary><?= e(t('ocr_raw')) ?></summary>
    <div class="notes"><?= e((string) $contact['ocr_text']) ?></div>
  </details>
<?php endif; ?>
<div class="row-actions">
  <a class="btn" href="<?= href('edit.php?id=' . $id) ?>"><?= e(t('edit')) ?></a>
  <a class="btn danger" href="<?= href('delete.php?id=' . $id) ?>"><?= e(t('delete')) ?></a>
</div>
<?php
layout($title, 'cards', ob_get_clean());
