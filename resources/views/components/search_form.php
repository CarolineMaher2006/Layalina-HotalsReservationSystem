<?php
/** Hotel search panel. Values come from the current query string so the form keeps state. */
$q = fn(string $k, $d = '') => old($k, $_GET[$k] ?? $d);
$cities = $cities ?? [];
$compact = $compact ?? false;
?>
<form class="search-panel <?= $compact ? 'compact' : '' ?>" method="get" action="<?= e(url('/hotels')) ?>" novalidate data-search-form>
  <div class="sp-field">
    <label for="sp_city"><i class="fa-solid fa-location-dot"></i> <?= e(t('Destination')) ?></label>
    <select id="sp_city" name="city_id" class="input">
      <option value=""><?= e(t('All of Egypt')) ?></option>
      <?php foreach ($cities as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (string)$q('city_id') === (string)$c['id'] ? 'selected' : '' ?>><?= e(loc($c, 'name')) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="sp-field <?= has_error('check_in') ? 'has-error' : '' ?>">
    <label for="sp_in"><i class="fa-regular fa-calendar"></i> <?= e(t('Check-in')) ?></label>
    <input id="sp_in" class="input" type="date" name="check_in" min="<?= date('Y-m-d') ?>" value="<?= e($q('check_in')) ?>" data-checkin>
    <?= field_error('check_in') ?>
  </div>
  <div class="sp-field <?= has_error('check_out') ? 'has-error' : '' ?>">
    <label for="sp_out"><i class="fa-regular fa-calendar-check"></i> <?= e(t('Check-out')) ?></label>
    <input id="sp_out" class="input" type="date" name="check_out" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($q('check_out')) ?>" data-checkout>
    <?= field_error('check_out') ?>
  </div>
  <div class="sp-field sp-narrow <?= has_error('guests') ? 'has-error' : '' ?>">
    <label for="sp_guests"><i class="fa-solid fa-user-group"></i> <?= e(t('Guests')) ?></label>
    <input id="sp_guests" class="input" type="number" name="guests" min="1" max="20" value="<?= (int)$q('guests', 1) ?>">
    <?= field_error('guests') ?>
  </div>
  <div class="sp-field sp-narrow <?= has_error('min_price') ? 'has-error' : '' ?>">
    <label for="sp_min"><?= e(t('Min price')) ?></label>
    <input id="sp_min" class="input" type="number" name="min_price" min="0" step="100" placeholder="EGP" value="<?= e($q('min_price')) ?>">
    <?= field_error('min_price') ?>
  </div>
  <div class="sp-field sp-narrow <?= has_error('max_price') ? 'has-error' : '' ?>">
    <label for="sp_max"><?= e(t('Max price')) ?></label>
    <input id="sp_max" class="input" type="number" name="max_price" min="0" step="100" placeholder="EGP" value="<?= e($q('max_price')) ?>">
    <?= field_error('max_price') ?>
  </div>
  <button class="btn btn-primary sp-submit" type="submit"><i class="fa-solid fa-magnifying-glass"></i> <?= e(t('Search')) ?></button>
</form>
