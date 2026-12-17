<?php $this->layout('dashboard', ['title' => 'Overview', 'section' => 'overview']); ?>
<div class="stat-grid">
<?php foreach ([['fa-users', $stats['customers'], 'Customers'], ['fa-user-shield', $stats['hotel_admins'], 'Hotel administrators'], ['fa-hotel', $stats['hotels'], 'Hotels'], ['fa-bed', $stats['rooms'], 'Room types'],
  ['fa-calendar-check', $stats['bookings'], 'Total bookings'], ['fa-circle-check', $stats['confirmed'], 'Confirmed bookings'], ['fa-hourglass-end', $stats['expired'], 'Expired bookings'], ['fa-credit-card', $stats['payments_ok'], 'Successful simulated payments']] as [$i, $v, $l]) { $this->partial('stat_card', ['icon' => $i, 'value' => $v, 'label' => $l]); } ?>
</div>
<div class="grid-2-col">
  <div class="card"><h3 class="sub"><?= e(t('Platform revenue (simulated)')) ?></h3><p class="big-number"><?= e(money($stats['revenue'])) ?></p><p class="muted"><?= (int)$stats['payments_failed'] ?> <?= e(t('failed attempts')) ?> · <?= (int)$stats['pending'] ?> <?= e(t('awaiting payment')) ?></p></div>
  <div class="card"><h3 class="sub"><?= e(t('Recent activity')) ?></h3>
    <?php if (!$activity): ?><p class="muted"><?= e(t('No activity yet.')) ?></p><?php endif; ?>
    <?php foreach ($activity as $a): ?><div class="pay-row"><div><strong><?= e($a['reference']) ?></strong> <span class="muted small">· <?= e($a['hotel_name']) ?></span><br><span class="muted small"><?= e(t($a['note'])) ?> · <?= e(fmt_date($a['created_at'], 'd M, H:i')) ?></span></div><?php $this->partial('status_badge', ['status' => $a['to_status']]); ?></div><?php endforeach; ?></div>
</div>
