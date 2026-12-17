<?php
/** @var array $h hotel summary row (+min_price, facilities) */
$qs = array_filter(['check_in' => $_GET['check_in'] ?? '', 'check_out' => $_GET['check_out'] ?? '', 'guests' => $_GET['guests'] ?? '']);
$href = url('/hotels/' . $h['id']) . ($qs ? '?' . http_build_query($qs) : '');
$inCompare = in_array((int)$h['id'], $compareIds ?? [], true);
?>
<article class="hotel-card">
  <a class="hc-image" href="<?= e($href) ?>">
    <img src="<?= e(media($h['cover_image_id'] ? (int)$h['cover_image_id'] : null)) ?>" alt="<?= e(loc($h, 'name')) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= e(asset('images/placeholder.svg')) ?>'">
    <span class="hc-stars" aria-label="<?= (int)$h['star_rating'] ?> <?= e(t('stars')) ?>"><?= stars((int)$h['star_rating']) ?></span>
  </a>
  <div class="hc-body">
    <p class="hc-city"><i class="fa-solid fa-location-dot"></i> <?= e(loc($h, 'city_name')) ?><?php if (!empty($h['address'])): ?> · <?= e(mb_strimwidth(loc($h, 'address'), 0, 38, '…')) ?><?php endif; ?></p>
    <h3 class="hc-name"><a href="<?= e($href) ?>"><?= e(loc($h, 'name')) ?></a></h3>
    <p class="hc-desc"><?= e($h['short_description']) ?></p>
    <ul class="chips">
      <?php foreach (array_slice($h['facilities'] ?? [], 0, 4) as $f): ?><li><i class="fa-solid <?= e($f['icon']) ?>"></i> <?= e(loc($f, 'name')) ?></li><?php endforeach; ?>
    </ul>
    <div class="hc-foot">
      <div class="hc-price"><span><?= e(t('From')) ?></span><strong><?= e(money($h['min_price'])) ?></strong><small>/ <?= e(t('night')) ?></small></div>
      <div class="hc-actions">
        <button type="button" class="btn btn-icon <?= $inCompare ? 'is-on' : '' ?>" data-compare-toggle="<?= (int)$h['id'] ?>" aria-pressed="<?= $inCompare ? 'true' : 'false' ?>" title="<?= e(t('Compare')) ?>"><i class="fa-solid fa-scale-balanced"></i></button>
        <a class="btn btn-primary btn-sm" href="<?= e($href) ?>"><?= e(t('View details')) ?></a>
      </div>
    </div>
  </div>
</article>
