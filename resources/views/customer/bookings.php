<?php $this->layout('main', ['title' => 'My reservations', 'nav' => 'account']); ?>
<section class="page-head"><div class="container"><h1 class="title"><?= e(t('My reservations')) ?></h1><?php $this->partial('account_nav', ['tab' => 'bookings']); ?></div></section>
<div class="container section-sm narrow-wide">
  <div class="seg"><a href="<?= e(url('/account/bookings?scope=current')) ?>" class="<?= $scope === 'current' ? 'on' : '' ?>"><?= e(t('Current')) ?></a><a href="<?= e(url('/account/bookings?scope=past')) ?>" class="<?= $scope === 'past' ? 'on' : '' ?>"><?= e(t('Past & history')) ?></a></div>
  <?php if (!$rows): ?><?php $this->partial('empty_state', ['icon' => 'fa-suitcase-rolling', 'heading' => 'Nothing here yet', 'text' => 'Reservations in this list will show up automatically.', 'href' => '/hotels', 'cta' => 'Find a hotel']); ?>
  <?php else: foreach ($rows as $b) { $this->partial('booking_card', ['b' => $b]); } endif; ?>
  <?php $this->partial('pagination', ['page' => $page, 'perPage' => $perPage, 'total' => $total]); ?>
</div>
