<?php
$this->layout('main', ['title' => 'Payment', 'nav' => 'account']);
$payable = $b['status'] === 'PENDING_PAYMENT' && (int)$b['seconds_left'] > 0;
$failed = count(array_filter($b['payments'], static fn($p) => $p['status'] === 'FAILED'));
?>
<section class="page-head"><div class="container"><p class="eyebrow"><?= e(t('Secure checkout')) ?></p><h1 class="title"><?= e(t('Complete your reservation')) ?></h1></div></section>
<div class="container section-sm pay-grid">
  <div class="card summary">
    <div class="detail-hero"><img src="<?= e(media($b['cover_image_id'] ? (int)$b['cover_image_id'] : null)) ?>" alt=""><div><div class="stars"><?= stars((int)$b['star_rating']) ?></div><h2><?= e(loc($b, 'hotel_name')) ?></h2><p class="muted"><?= e(loc($b, 'city_name')) ?></p></div></div>
    <dl class="kv wide">
      <dt><?= e(t('Reference')) ?></dt><dd><?= e($b['reference']) ?></dd>
      <dt><?= e(t('Room')) ?></dt><dd><?= e(loc($b, 'room_name')) ?> · <?= e($b['bed_type']) ?></dd>
      <dt><?= e(t('Check-in')) ?></dt><dd><?= e(fmt_date($b['check_in'], 'D, d M Y')) ?></dd>
      <dt><?= e(t('Check-out')) ?></dt><dd><?= e(fmt_date($b['check_out'], 'D, d M Y')) ?></dd>
      <dt><?= e(t('Stay')) ?></dt><dd><?= (int)$b['nights'] ?> <?= e(t('nights')) ?> · <?= (int)$b['guests'] ?> <?= e(t('guests')) ?></dd>
      <dt><?= e(money($b['price_per_night'])) ?> × <?= (int)$b['nights'] ?></dt><dd></dd>
      <dt class="total"><?= e(t('Total')) ?></dt><dd class="total"><?= e(money($b['total_price'])) ?></dd>
    </dl>
  </div>

  <div>
    <?php if ($payable): ?>
      <div class="countdown" data-countdown="<?= (int)$b['seconds_left'] ?>" data-expired-url="<?= e(url('/account/bookings/' . $b['id'])) ?>">
        <i class="fa-regular fa-clock"></i>
        <div><p><?= e(t('Your room is held for')) ?></p><strong class="time" data-countdown-text>--:--</strong></div>
      </div>
      <form class="card sim-card" method="post" action="<?= e(url('/payment/' . $b['id'])) ?>" data-ajax data-loading="<?= e(t('Processing…')) ?>">
        <?= csrf_field() ?>
        <div class="sim-banner"><i class="fa-solid fa-flask"></i> <?= e(t('PAYMENT SIMULATION — no real money is charged and no card details are collected.')) ?></div>
        <h3 class="sub"><?= e(t('Payment method')) ?></h3>
        <div class="choice-grid">
          <label class="choice"><input type="radio" name="method" value="CARD" <?= old('method', 'CARD') === 'CARD' ? 'checked' : '' ?>><span><i class="fa-regular fa-credit-card"></i> <?= e(t('Credit / Debit Card')) ?></span></label>
          <label class="choice"><input type="radio" name="method" value="WALLET" <?= old('method') === 'WALLET' ? 'checked' : '' ?>><span><i class="fa-solid fa-wallet"></i> <?= e(t('Mobile Wallet')) ?></span></label>
        </div>
        <h3 class="sub"><?= e(t('Simulate outcome')) ?></h3>
        <div class="choice-grid">
          <label class="choice ok"><input type="radio" name="outcome" value="success" checked><span><i class="fa-solid fa-circle-check"></i> <?= e(t('Payment succeeds')) ?></span></label>
          <label class="choice bad"><input type="radio" name="outcome" value="failure"><span><i class="fa-solid fa-circle-xmark"></i> <?= e(t('Payment fails')) ?></span></label>
        </div>
        <?php if ($failed): ?><p class="warn-text"><i class="fa-solid fa-triangle-exclamation"></i> <?= e(t('Previous attempt failed. You can try again before the timer ends.')) ?></p><?php endif; ?>
        <button class="btn btn-primary btn-block btn-lg" type="submit"><i class="fa-solid fa-lock"></i> <?= e(t('Pay')) ?> <?= e(money($b['total_price'])) ?></button>
      </form>
      <form method="post" action="<?= e(url('/account/bookings/' . $b['id'] . '/cancel')) ?>" data-confirm="<?= e(t('Cancel this reservation? The room will be released.')) ?>"><?= csrf_field() ?><button class="link-btn" type="submit"><?= e(t('Cancel reservation')) ?></button></form>
    <?php else: ?>
      <div class="card center">
        <?php $this->partial('status_badge', ['status' => ($b['status'] === 'PENDING_PAYMENT') ? 'EXPIRED' : $b['status']]); ?>
        <h3 class="sub"><?= e($b['status'] === 'CONFIRMED' || $b['status'] === 'COMPLETED' ? t('This reservation is already confirmed.') : t('This reservation can no longer be paid.')) ?></h3>
        <a class="btn btn-primary" href="<?= e(url('/account/bookings/' . $b['id'])) ?>"><?= e(t('View reservation')) ?></a>
      </div>
    <?php endif; ?>
  </div>
</div>
