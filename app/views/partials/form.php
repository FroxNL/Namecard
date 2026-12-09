<?php

declare(strict_types=1);

/** @var string $mode */
/** @var array<string, mixed> $old */
/** @var array<string, string> $errors */
/** @var array<string, list<string>> $suggestions */
/** @var list<array<string, mixed>> $photos */
/** @var int $contactId */

$mode = $mode ?? 'add';
$photos = $photos ?? [];
$contactId = (int) ($contactId ?? 0);
$action = $mode === 'edit' ? 'edit.php?id=' . $contactId : 'add.php';
$bySide = ['front' => null, 'back' => null];
foreach ($photos as $photo) {
    $bySide[$photo['side']] = $photo;
}
$categories = $suggestions['categories'] ?? [];
$companies = $suggestions['companies'] ?? [];
$knownTags = $suggestions['tags'] ?? [];
?>
<form class="card-form" method="post" action="<?= href($action) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <?php if (isset($errors['form'])): ?>
    <p class="flash err"><?= e(t($errors['form'])) ?></p>
  <?php endif; ?>

  <section class="panel">
    <h2><?= e(t('section_card')) ?></h2>
    <div class="shots">
      <?php foreach (['front' => 'photo_front', 'back' => 'photo_back'] as $side => $labelKey): ?>
        <div class="shot" data-shot="<?= e($side) ?>">
          <div class="shot-frame">
            <?php if ($bySide[$side]): ?>
              <img src="<?= href('photo.php?id=' . (int) $bySide[$side]['id']) ?>" alt="<?= e(t($labelKey)) ?>">
            <?php else: ?>
              <img alt="" hidden>
              <span class="shot-empty"><?= e(t($labelKey)) ?></span>
            <?php endif; ?>
          </div>
          <div class="shot-actions">
            <button type="button" class="btn tiny" data-camera="<?= e($side) ?>"><?= e(t('photo_camera')) ?></button>
            <button type="button" class="btn tiny ghost" data-library="<?= e($side) ?>"><?= e(t('photo_library')) ?></button>
          </div>
          <input class="visually-hidden" id="cam-<?= e($side) ?>" type="file" accept="image/*" capture="environment">
          <input class="visually-hidden" id="lib-<?= e($side) ?>" type="file" name="photo_<?= e($side) ?>" accept="image/*">
          <?php if ($bySide[$side]): ?>
            <label class="check"><input type="checkbox" name="remove_<?= e($side) ?>" value="1"> <?= e(t('remove_photo')) ?></label>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="hint"><?= e(t('photo_hint')) ?></p>
    <div class="ocr-bar">
      <button type="button" class="btn primary" id="ocr-run"><?= e(t('ocr_run')) ?></button>
      <button type="button" class="btn ghost" id="ocr-reparse"><?= e(t('ocr_reparse')) ?></button>
    </div>
    <p id="ocr-status" class="status" role="status" aria-live="polite"></p>
    <noscript><p class="flash warn"><?= e(t('ocr_needs_js')) ?></p></noscript>
    <details class="raw">
      <summary><?= e(t('ocr_raw')) ?></summary>
      <p class="hint"><?= e(t('ocr_raw_help')) ?></p>
      <textarea name="ocr_text" id="ocr-text" data-fill="ocr_text" rows="6" maxlength="20000"><?= e((string) $old['ocr_text']) ?></textarea>
    </details>
  </section>

  <section class="panel">
    <h2><?= e(t('section_person')) ?></h2>
    <div class="field">
      <label for="name_ko"><?= e(t('field_name_ko')) ?></label>
      <input id="name_ko" name="name_ko" data-fill="name_ko" maxlength="100" autocomplete="name" placeholder="<?= e(t('ph_name_ko')) ?>" value="<?= e((string) $old['name_ko']) ?>">
    </div>
    <div class="field">
      <label for="name_roman"><?= e(t('field_name_roman')) ?></label>
      <input id="name_roman" name="name_roman" data-fill="name_roman" maxlength="150" placeholder="<?= e(t('ph_name_roman')) ?>" value="<?= e((string) $old['name_roman']) ?>">
      <p class="hint" id="roman-hint" hidden><?= e(t('alt_hint')) ?></p>
      <div id="roman-alts" class="chips"></div>
    </div>
    <div class="field">
      <label for="company"><?= e(t('field_company')) ?></label>
      <input id="company" name="company" data-fill="company" maxlength="200" list="company-list" placeholder="<?= e(t('ph_company')) ?>" value="<?= e((string) $old['company']) ?>">
      <datalist id="company-list">
        <?php foreach ($companies as $company): ?>
          <option value="<?= e($company) ?>"></option>
        <?php endforeach; ?>
      </datalist>
    </div>
    <div class="field">
      <label for="role_title"><?= e(t('field_role')) ?></label>
      <input id="role_title" name="role_title" data-fill="role_title" maxlength="150" placeholder="<?= e(t('ph_role')) ?>" value="<?= e((string) $old['role_title']) ?>">
    </div>
    <div class="field">
      <label for="category"><?= e(t('field_category')) ?></label>
      <input id="category" name="category" data-fill="category" maxlength="100" list="category-list" placeholder="<?= e(t('ph_category')) ?>" value="<?= e((string) $old['category']) ?>">
      <datalist id="category-list">
        <?php foreach ($categories as $category): ?>
          <option value="<?= e($category) ?>"></option>
        <?php endforeach; ?>
      </datalist>
    </div>
  </section>

  <section class="panel">
    <h2><?= e(t('section_reach')) ?></h2>
    <?= field_error($errors, 'emails') ?>
    <div class="repeater" data-repeater="emails">
      <?php foreach ($old['emails'] as $email): ?>
        <div class="repeat">
          <label><?= e(t('field_email')) ?>
            <input type="email" name="emails[]" data-list="emails" maxlength="200" inputmode="email" autocapitalize="none" value="<?= e((string) $email) ?>">
          </label>
          <button type="button" class="icon-x" data-remove aria-label="<?= e(t('remove_row')) ?>">×</button>
        </div>
      <?php endforeach; ?>
      <button type="button" class="btn ghost tiny" data-add><?= e(t('add_email')) ?></button>
    </div>
    <?= field_error($errors, 'phones') ?>
    <div class="repeater" data-repeater="phones">
      <?php foreach ($old['phones'] as $phone): ?>
        <div class="repeat">
          <label><?= e(t('field_phone')) ?>
            <input type="tel" name="phones[]" data-list="phones" maxlength="40" inputmode="tel" value="<?= e((string) $phone) ?>">
          </label>
          <button type="button" class="icon-x" data-remove aria-label="<?= e(t('remove_row')) ?>">×</button>
        </div>
      <?php endforeach; ?>
      <button type="button" class="btn ghost tiny" data-add><?= e(t('add_phone')) ?></button>
    </div>
    <div class="field">
      <label for="website"><?= e(t('field_website')) ?></label>
      <input id="website" name="website" data-fill="website" maxlength="300" inputmode="url" autocapitalize="none" placeholder="https://" value="<?= e((string) $old['website']) ?>">
      <?= field_error($errors, 'website') ?>
    </div>
    <div class="repeater" data-repeater="socials">
      <?php foreach ($old['socials'] as $social): ?>
        <div class="repeat social-row">
          <label class="visually-hidden"><?= e(t('field_social')) ?></label>
          <select name="social_network[]"><?= network_options((string) ($social['network'] ?? 'instagram')) ?></select>
          <input name="social_handle[]" data-list="socials" maxlength="200" autocapitalize="none" placeholder="<?= e(t('field_handle')) ?>" value="<?= e((string) ($social['handle'] ?? '')) ?>">
          <button type="button" class="icon-x" data-remove aria-label="<?= e(t('remove_row')) ?>">×</button>
        </div>
      <?php endforeach; ?>
      <button type="button" class="btn ghost tiny" data-add><?= e(t('add_social')) ?></button>
    </div>
  </section>

  <section class="panel">
    <h2><?= e(t('section_met')) ?></h2>
    <div class="field">
      <label for="met_where"><?= e(t('field_met_where')) ?></label>
      <input id="met_where" name="met_where" maxlength="200" placeholder="<?= e(t('ph_met')) ?>" value="<?= e((string) $old['met_where']) ?>">
    </div>
    <div class="split">
      <div class="field">
        <label for="met_on"><?= e(t('field_met_on')) ?></label>
        <input id="met_on" type="date" name="met_on" value="<?= e((string) $old['met_on']) ?>">
        <?= field_error($errors, 'met_on') ?>
      </div>
      <div class="field">
        <label for="follow_up_on"><?= e(t('field_follow')) ?></label>
        <input id="follow_up_on" type="date" name="follow_up_on" value="<?= e((string) $old['follow_up_on']) ?>">
        <?= field_error($errors, 'follow_up_on') ?>
      </div>
    </div>
    <div class="field">
      <label for="tags"><?= e(t('field_tags')) ?></label>
      <input id="tags" name="tags" maxlength="400" list="tag-list" placeholder="<?= e(t('ph_tags')) ?>" value="<?= e((string) $old['tags']) ?>">
      <p class="hint"><?= e(t('tags_help')) ?></p>
      <datalist id="tag-list">
        <?php foreach ($knownTags as $tag): ?>
          <option value="<?= e($tag) ?>"></option>
        <?php endforeach; ?>
      </datalist>
    </div>
  </section>

  <section class="panel">
    <h2><?= e(t('section_notes')) ?></h2>
    <div class="field">
      <label class="visually-hidden" for="notes"><?= e(t('field_notes')) ?></label>
      <textarea id="notes" name="notes" rows="5" maxlength="8000" placeholder="<?= e(t('ph_notes')) ?>"><?= e((string) $old['notes']) ?></textarea>
    </div>
  </section>

  <button class="btn primary block" type="submit"><?= e(t('save_card')) ?></button>
</form>
