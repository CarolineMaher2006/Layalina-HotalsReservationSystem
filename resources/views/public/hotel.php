<?php
$this->layout('main', ['title' => loc($hotel, 'name'), 'nav' => 'hotels']);
$user = auth_user();
$hasDates = $check_in && $check_out;
$imgs = $images ?: [];
$inCompare = in_array((int)$hotel['id'], $compareIds, true);
?>
<section class="container hotel-top">
  <div class="gallery" data-gallery>
    <div class="gallery-main"><img id="gallery-main" src="<?= e(media($imgs ? (int)$imgs[0]['image_id'] : null)) ?>" alt="<?= e(loc($hotel, 'name')) ?>" onerror="this.onerror=null;this.src='<?= e(asset('images/placeholder.svg')) ?>'"></div>
    <?php if (count($imgs) > 1): ?><div class="gallery-thumbs">
      <?php foreach ($imgs as $i => $im): ?><button type="button" class="<?= $i === 0 ? 'on' : '' ?>" data-src="<?= e(media((int)$im['image_id'])) ?>" aria-label="<?= e(t('Photo')) ?> <?= $i + 1 ?>"><img src="<?= e(media((int)$im['image_id'])) ?>" alt="" loading="lazy"></button><?php endforeach; ?>
    </div><?php endif; ?>
  </div>
  <div class="hotel-head">
    <div>
      <div class="stars big"><?= stars((int)$hotel['star_rating']) ?></div>
      <h1 class="title"><?= e(loc($hotel, 'name')) ?></h1>
      <p class="muted"><i class="fa-solid fa-location-dot"></i> <?= e(loc($hotel, 'address')) ?>, <?= e(loc($hotel, 'city_name')) ?></p>
    </div>
    <button type="button" class="btn btn-outline <?= $inCompare ? 'is-on' : '' ?>" data-compare-toggle="<?= (int)$hotel['id'] ?>" data-label="1"><i class="fa-solid fa-scale-balanced"></i> <span><?= e($inCompare ? t('Remove from comparison') : t('Add to compare')) ?></span></button>
  </div>
</section>

<section class="container hotel-body">
  <div class="hotel-info">
    <h2 class="sub"><?= e(t('About this hotel')) ?></h2>
    <p class="prose"><?= nl2br(e(loc($hotel, 'description'))) ?></p>
    <h2 class="sub"><?= e(t('Facilities')) ?></h2>
    <ul class="facility-grid"><?php foreach ($facilities as $f): ?><li><i class="fa-solid <?= e($f['icon']) ?>"></i> <?= e(loc($f, 'name')) ?></li><?php endforeach; ?></ul>
  </div>
</section>

<section class="container rooms-section" id="rooms">
  <h2 class="sub"><?= e(t('Choose your room')) ?></h2>
  <form class="stay-form" method="get" action="<?= e(url('/hotels/' . $hotel['id'])) ?>#rooms" novalidate>
    <div class="sp-field <?= has_error('check_in') ? 'has-error' : '' ?>"><label for="s_in"><?= e(t('Check-in')) ?></label><input class="input" id="s_in" type="date" name="check_in" min="<?= date('Y-m-d') ?>" value="<?= e($check_in) ?>" data-checkin required><?= field_error('check_in') ?></div>
    <div class="sp-field <?= has_error('check_out') ? 'has-error' : '' ?>"><label for="s_out"><?= e(t('Check-out')) ?></label><input class="input" id="s_out" type="date" name="check_out" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($check_out) ?>" data-checkout required><?= field_error('check_out') ?></div>
    <div class="sp-field sp-narrow"><label for="s_g"><?= e(t('Guests')) ?></label><input class="input" id="s_g" type="number" min="1" max="20" name="guests" value="<?= (int)$guests ?>"></div>
    <button class="btn btn-primary" type="submit"><?= e(t('Check availability')) ?></button>
  </form>

  <?php if (!$rooms): ?>
    <?php $this->partial('empty_state', ['icon' => 'fa-bed', 'heading' => 'No rooms are on sale right now', 'text' => 'Please check back soon.']); ?>
  <?php endif; ?>
  <div class="room-list">
  <?php foreach ($rooms as $r):
      $soldOut = $hasDates && (int)$r['units_left'] < 1;
      $tooSmall = !$r['fits_guests'];
      $thumbs = $r['images'];
  ?>
    <article class="room-card <?= $soldOut ? 'is-soldout' : '' ?>" data-room="<?= (int)$r['id'] ?>">
      <div class="room-media">
        <img src="<?= e(media($thumbs ? (int)$thumbs[0]['image_id'] : ($imgs ? (int)$imgs[0]['image_id'] : null))) ?>" alt="<?= e(loc($r, 'name')) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= e(asset('images/placeholder.svg')) ?>'">
        <?php if (count($thumbs) > 1): ?><div class="room-thumbs"><?php foreach (array_slice($thumbs, 0, 4) as $t2): ?><img src="<?= e(media((int)$t2['image_id'])) ?>" alt="" loading="lazy" data-swap><?php endforeach; ?></div><?php endif; ?>
      </div>
      <div class="room-info">
        <h3><?= e(loc($r, 'name')) ?></h3>
        <ul class="room-meta"><li><i class="fa-solid fa-user-group"></i> <?= e(t('Sleeps')) ?> <?= (int)$r['capacity'] ?></li><li><i class="fa-solid fa-bed"></i> <?= e($r['bed_type']) ?></li></ul>
        <p class="muted"><?= e(loc($r, 'description')) ?></p>
        <p class="avail" data-avail>
          <?php if (!$hasDates): ?><span class="badge badge-muted"><?= e(t('Select dates to see availability')) ?></span>
          <?php elseif ($soldOut): ?><span class="badge badge-danger"><?= e(t('Sold out for these dates')) ?></span>
          <?php else: ?><span class="badge badge-success"><?= e(t(':n room(s) left', ['n' => (int)$r['units_left']])) ?></span><?php endif; ?>
        </p>
      </div>
      <div class="room-book">
        <div class="price"><strong><?= e(money($r['price_per_night'])) ?></strong><small>/ <?= e(t('night')) ?></small></div>
        <?php if ($hasDates && $r['total']): ?><p class="total-line"><?= (int)$nights ?> <?= e(t('nights')) ?> · <?= e(t('Total')) ?> <strong><?= e(money($r['total'])) ?></strong></p><?php endif; ?>
        <?php if ($tooSmall): ?><p class="warn-text"><i class="fa-solid fa-triangle-exclamation"></i> <?= e(t('Too small for :n guests', ['n' => $guests])) ?></p><?php endif; ?>
        <?php if ($user && $user['role'] === 'CUSTOMER'): ?>
          <form method="post" action="<?= e(url('/booking')) ?>" data-ajax data-loading="<?= e(t('Processing…')) ?>">
            <?= csrf_field() ?><input type="hidden" name="room_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="check_in" value="<?= e($check_in) ?>"><input type="hidden" name="check_out" value="<?= e($check_out) ?>"><input type="hidden" name="guests" value="<?= (int)$guests ?>">
            <button class="btn btn-primary btn-block" type="submit" <?= (!$hasDates || $soldOut || $tooSmall) ? 'disabled' : '' ?>><?= e($hasDates ? t('Reserve this room') : t('Select dates first')) ?></button>
          </form>
        <?php elseif ($user): ?>
          <p class="muted small"><?= e(t('Only customer accounts can make reservations.')) ?></p>
        <?php else: ?>
          <a class="btn btn-primary btn-block <?= (!$hasDates || $soldOut || $tooSmall) ? 'disabled' : '' ?>" href="<?= e(url('/login?next=' . rawurlencode('/hotels/' . $hotel['id'] . '?' . http_build_query(['check_in' => $check_in, 'check_out' => $check_out, 'guests' => $guests])))) ?>"><?= e(t('Log in to reserve')) ?></a>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</section>
