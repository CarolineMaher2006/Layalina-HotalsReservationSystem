<?php
$this->layout('main', ['title' => 'Reservation', 'nav' => 'account']);
$status = ($b['status'] === 'PENDING_PAYMENT' && (int)$b['seconds_left'] === 0) ? 'EXPIRED' : $b['status'];
?>
<section class="page-head"><div class="container"><a class="back" href="<?= e(url('/account/bookings')) ?>"><i class="fa-solid fa-arrow-<?= is_rtl() ? 'right' : 'left' ?>"></i> <?= e(t('My reservations')) ?></a>
  <h1 class="title"><?= e(t('Reservation')) ?> <?= e($b['reference']) ?> <?php $this->partial('status_badge', ['status' => $status]); ?></h1></div></section>
<div class="container section-sm detail-grid">
  <div class="card">
    <div class="detail-hero"><img src="<?= e(media($b['cover_image_id'] ? (int)$b['cover_image_id'] : null)) ?>" alt=""><div><div class="stars"><?= stars((int)$b['star_rating']) ?></div><h2><?= e(loc($b, 'hotel_name')) ?></h2><p class="muted"><?= e(loc($b, 'address')) ?>, <?= e(loc($b, 'city_name')) ?></p></div></div>
    <dl class="kv wide">
      <dt><?= e(t('Room')) ?></dt><dd><?= e(loc($b, 'room_name')) ?> · <?= e($b['bed_type']) ?></dd>
      <dt><?= e(t('Check-in')) ?></dt><dd><?= e(fmt_date($b['check_in'], 'D, d M Y')) ?></dd>
      <dt><?= e(t('Check-out')) ?></dt><dd><?= e(fmt_date($b['check_out'], 'D, d M Y')) ?></dd>
      <dt><?= e(t('Nights')) ?></dt><dd><?= (int)$b['nights'] ?></dd>
      <dt><?= e(t('Guests')) ?></dt><dd><?= (int)$b['guests'] ?></dd>
      <dt><?= e(t('Price per night')) ?></dt><dd><?= e(money($b['price_per_night'])) ?></dd>
      <dt><?= e(t('Total')) ?></dt><dd class="gold"><strong><?= e(money($b['total_price'])) ?></strong></dd>
    </dl>
    <div class="btn-row">
      <?php if ($status === 'PENDING_PAYMENT'): ?>
        <a class="btn btn-primary" href="<?= e(url('/payment/' . $b['id'])) ?>"><i class="fa-regular fa-clock"></i> <?= e(t('Pay now')) ?></a>
        <form method="post" action="<?= e(url('/account/bookings/' . $b['id'] . '/cancel')) ?>" data-confirm="<?= e(t('Cancel this reservation? The room will be released.')) ?>"><?= csrf_field() ?><button class="btn btn-danger-outline" type="submit"><?= e(t('Cancel reservation')) ?></button></form>
      <?php endif; ?>
    </div>
  </div>
  <div>
    <div class="card"><h3 class="sub"><?= e(t('Status timeline')) ?></h3>
      <ol class="timeline"><?php foreach ($b['history'] as $h): ?><li><span class="dot"></span><div><?php $this->partial('status_badge', ['status' => $h['to_status']]); ?><p class="muted small"><?= e(t($h['note'])) ?> · <?= e(fmt_date($h['created_at'], 'd M Y, H:i')) ?></p></div></li><?php endforeach; ?></ol></div>
    <div class="card"><h3 class="sub"><?= e(t('Payments')) ?></h3>
      <?php if (!$b['payments']): ?><p class="muted"><?= e(t('No payment attempts yet.')) ?></p><?php endif; ?>
      <?php foreach ($b['payments'] as $p): ?><div class="pay-row"><div><strong><?= e(money($p['amount'])) ?></strong> <span class="muted small">· <?= e($p['method'] === 'CARD' ? t('Card') : t('Mobile Wallet')) ?> · <?= e($p['gateway_ref']) ?></span></div><?php $this->partial('status_badge', ['status' => $p['status']]); ?></div><?php endforeach; ?>
      <p class="muted small"><i class="fa-solid fa-flask"></i> <?= e(t('Simulated payments only.')) ?></p></div>
  </div>
</div>
