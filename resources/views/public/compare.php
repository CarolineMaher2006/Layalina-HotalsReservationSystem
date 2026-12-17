<?php
$this->layout('main', ['title' => 'Compare hotels', 'nav' => 'compare']);
$allFac = [];
foreach ($hotels as $h) { foreach ($h['facilities'] as $f) { $allFac[$f['id']] = $f; } }
?>
<section class="page-head"><div class="container row"><h1 class="title"><?= e(t('Compare hotels')) ?></h1>
  <?php if ($hotels): ?><form method="post" action="<?= e(url('/compare/clear')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= e(t('Clear all')) ?></button></form><?php endif; ?></div></section>
<section class="container section-sm">
<?php if (count($hotels) === 0): ?>
  <?php $this->partial('empty_state', ['icon' => 'fa-scale-balanced', 'heading' => 'Nothing to compare yet', 'text' => 'Use the compare button on hotel cards to add up to three hotels.', 'href' => '/hotels', 'cta' => 'Browse hotels']); ?>
<?php else: ?>
  <div class="table-wrap"><table class="compare-table">
    <thead><tr><th></th>
      <?php foreach ($hotels as $h): ?><th>
        <img class="cmp-img" src="<?= e(media($h['cover_image_id'] ? (int)$h['cover_image_id'] : null)) ?>" alt="">
        <a class="cmp-name" href="<?= e(url('/hotels/' . $h['id'])) ?>"><?= e(loc($h, 'name')) ?></a>
        <form method="post" action="<?= e(url('/compare/remove')) ?>"><?= csrf_field() ?><input type="hidden" name="hotel_id" value="<?= (int)$h['id'] ?>"><button class="link-btn" type="submit"><i class="fa-solid fa-xmark"></i> <?= e(t('Remove')) ?></button></form>
      </th><?php endforeach; ?></tr></thead>
    <tbody>
      <tr><th><?= e(t('Location')) ?></th><?php foreach ($hotels as $h): ?><td><?= e(loc($h, 'city_name')) ?><br><span class="muted small"><?= e(loc($h, 'address')) ?></span></td><?php endforeach; ?></tr>
      <tr><th><?= e(t('Rating')) ?></th><?php foreach ($hotels as $h): ?><td class="stars"><?= stars((int)$h['star_rating']) ?></td><?php endforeach; ?></tr>
      <tr><th><?= e(t('Starting price')) ?></th><?php foreach ($hotels as $h): ?><td><strong class="gold"><?= $h['min_price'] !== null ? e(money($h['min_price'])) : '—' ?></strong> <small>/ <?= e(t('night')) ?></small></td><?php endforeach; ?></tr>
      <tr><th><?= e(t('Largest room sleeps')) ?></th><?php foreach ($hotels as $h): ?><td><?= (int)$h['max_capacity'] ?: '—' ?></td><?php endforeach; ?></tr>
      <tr><th><?= e(t('Room types')) ?></th><?php foreach ($hotels as $h): ?><td><ul class="plain"><?php foreach ($h['rooms'] as $r): ?><li><?= e(loc($r, 'name')) ?> <span class="muted small">· <?= (int)$r['capacity'] ?> <?= e(t('guests')) ?> · <?= e(money($r['price_per_night'])) ?></span></li><?php endforeach; ?></ul></td><?php endforeach; ?></tr>
      <tr class="section-row"><th colspan="<?= count($hotels) + 1 ?>"><?= e(t('Facilities')) ?></th></tr>
      <?php foreach ($allFac as $fid => $f): ?><tr><th><i class="fa-solid <?= e($f['icon']) ?>"></i> <?= e(loc($f, 'name')) ?></th>
        <?php foreach ($hotels as $h): $has = in_array($fid, array_column($h['facilities'], 'id')); ?><td><?= $has ? '<i class="fa-solid fa-check yes" aria-label="' . e(t('Yes')) . '"></i>' : '<i class="fa-solid fa-minus no" aria-label="' . e(t('No')) . '"></i>' ?></td><?php endforeach; ?></tr><?php endforeach; ?>
      <tr><th></th><?php foreach ($hotels as $h): ?><td><a class="btn btn-primary btn-sm" href="<?= e(url('/hotels/' . $h['id'])) ?>"><?= e(t('View details')) ?></a></td><?php endforeach; ?></tr>
    </tbody></table></div>
<?php endif; ?>
</section>
