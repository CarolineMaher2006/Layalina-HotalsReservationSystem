<?php /** Customer booking row card. $b = bookings row */ ?>
<article class="booking-card">
  <img src="<?= e(media($b['cover_image_id'] ? (int)$b['cover_image_id'] : null)) ?>" alt="" loading="lazy">
  <div class="bk-main">
    <div class="bk-top"><h3><?= e(loc($b, 'hotel_name')) ?></h3><?php $this->partial('status_badge', ['status' => ($b['status'] === 'PENDING_PAYMENT' && (int)$b['seconds_left'] === 0) ? 'EXPIRED' : $b['status']]); ?></div>
    <p class="muted"><?= e(loc($b, 'room_name')) ?> · <?= e(fmt_date($b['check_in'])) ?> → <?= e(fmt_date($b['check_out'])) ?> · <?= (int)$b['nights'] ?> <?= e(t('nights')) ?> · <?= (int)$b['guests'] ?> <?= e(t('guests')) ?></p>
    <p class="bk-ref"><?= e($b['reference']) ?> · <strong><?= e(money($b['total_price'])) ?></strong></p>
  </div>
  <div class="bk-actions">
    <?php if ($b['status'] === 'PENDING_PAYMENT' && (int)$b['seconds_left'] > 0): ?>
      <a class="btn btn-primary btn-sm" href="<?= e(url('/payment/' . $b['id'])) ?>"><i class="fa-regular fa-clock"></i> <?= e(t('Pay now')) ?></a>
    <?php endif; ?>
    <a class="btn btn-outline btn-sm" href="<?= e(url('/account/bookings/' . $b['id'])) ?>"><?= e(t('Details')) ?></a>
  </div>
</article>
