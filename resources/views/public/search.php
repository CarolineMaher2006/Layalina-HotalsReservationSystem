<?php
$this->layout('main', ['title' => 'Hotels', 'nav' => 'hotels']);
$c = $criteria; $cities = $options['cities'];
$sorts = ['recommended' => 'Recommended', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'rating' => 'Star rating', 'name' => 'Name'];
?>
<section class="page-head"><div class="container">
  <h1 class="title"><?= e(t('Find your hotel')) ?></h1>
  <?php $this->partial('search_form', ['cities' => $cities, 'compact' => true]); ?>
</div></section>

<div class="container results-layout">
  <aside class="filters" id="filters">
    <form method="get" action="<?= e(url('/hotels')) ?>" data-filter-form>
      <?php foreach (['city_id', 'check_in', 'check_out', 'guests', 'min_price', 'max_price'] as $k): if (($_GET[$k] ?? '') !== ''): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($_GET[$k]) ?>"><?php endif; endforeach; ?>
      <div class="filter-block"><h4><?= e(t('Sort by')) ?></h4>
        <select class="input" name="sort" data-autosubmit><?php foreach ($sorts as $v => $l): ?><option value="<?= e($v) ?>" <?= $c->sort === $v ? 'selected' : '' ?>><?= e(t($l)) ?></option><?php endforeach; ?></select></div>
      <div class="filter-block"><h4><?= e(t('Minimum rating')) ?></h4>
        <?php foreach ([0 => 'Any', 3 => '3+', 4 => '4+', 5 => '5'] as $v => $l): ?>
          <label class="check"><input type="radio" name="rating" value="<?= $v ?>" <?= $c->minRating === $v ? 'checked' : '' ?> data-autosubmit><span><?= $v ? stars($v === 5 ? 5 : $v) : '' ?> <?= $v ? '' : e(t($l)) ?></span></label>
        <?php endforeach; ?></div>
      <div class="filter-block"><h4><?= e(t('Facilities')) ?></h4>
        <?php foreach ($options['facilities'] as $f): ?>
          <label class="check"><input type="checkbox" name="facilities[]" value="<?= (int)$f['id'] ?>" <?= in_array((int)$f['id'], $c->facilityIds, true) ? 'checked' : '' ?> data-autosubmit><span><i class="fa-solid <?= e($f['icon']) ?>"></i> <?= e(loc($f, 'name')) ?></span></label>
        <?php endforeach; ?></div>
      <a class="btn btn-ghost btn-block" href="<?= e(url('/hotels')) ?>"><?= e(t('Reset filters')) ?></a>
    </form>
  </aside>

  <div class="results">
    <div class="results-bar">
      <p><strong><?= (int)$result['total'] ?></strong> <?= e(t('hotels found')) ?><?php if ($c->hasDates()): ?> · <?= e(fmt_date($c->checkIn)) ?> → <?= e(fmt_date($c->checkOut)) ?><?php endif; ?></p>
      <button class="btn btn-outline btn-sm filter-toggle" type="button" data-filter-toggle><i class="fa-solid fa-sliders"></i> <?= e(t('Filters')) ?></button>
    </div>
    <?php if (!$result['items']): ?>
      <?php $this->partial('empty_state', ['icon' => 'fa-hotel', 'heading' => 'No hotels match your search', 'text' => 'Try different dates, fewer filters or a wider price range.', 'href' => '/hotels', 'cta' => 'Clear search']); ?>
    <?php else: ?>
      <div class="grid-2">
        <?php foreach ($result['items'] as $h) { $this->partial('hotel_card', ['h' => $h, 'compareIds' => $compareIds]); } ?>
      </div>
      <?php $this->partial('pagination', ['page' => $result['page'], 'perPage' => $c->perPage, 'total' => $result['total']]); ?>
    <?php endif; ?>
  </div>
</div>
<a class="compare-fab" href="<?= e(url('/compare')) ?>" data-compare-fab <?= $compareIds ? '' : 'hidden' ?>><i class="fa-solid fa-scale-balanced"></i> <?= e(t('Compare')) ?> (<span data-compare-count><?= count($compareIds) ?></span>)</a>
