<?php $this->layout('dashboard', ['title' => 'Overview', 'section' => 'overview']); ?>
<div class="stat-grid">
  <?php foreach ([['fa-hotel', $stats['hotels'], 'Hotels managed'], ['fa-bed', $stats['rooms'], 'Room types'], ['fa-calendar-check', $stats['current'], 'Current reservations'], ['fa-hourglass-half', $stats['pending'], 'Pending reservations'], ['fa-circle-check', $stats['confirmed'], 'Confirmed reservations'], ['fa-coins', money($stats['revenue']), 'Revenue (simulated payments)']] as [$i, $v, $l]) { $this->partial('stat_card', ['icon' => $i, 'value' => $v, 'label' => $l]); } ?>
</div>
<div class="card"><h3 class="sub"><?= e(t('Revenue by hotel')) ?></h3>
<?php if (!$revenue): ?><?php $this->partial('empty_state', ['icon' => 'fa-hotel', 'heading' => 'No hotels assigned yet', 'text' => 'Ask the system administrator to assign hotels to your account.']); ?>
<?php else: $max = max(1, max(array_column($revenue, 'revenue'))); ?>
  <div class="bars"><?php foreach ($revenue as $r): ?><div class="bar-row"><span><?= e($r['name']) ?></span><div class="bar"><i style="width:<?= round($r['revenue'] / $max * 100) ?>%"></i></div><strong><?= e(money($r['revenue'])) ?></strong><small><?= (int)$r['confirmed'] ?> <?= e(t('confirmed')) ?></small></div><?php endforeach; ?></div>
<?php endif; ?></div>
