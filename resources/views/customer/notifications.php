<?php $this->layout('main', ['title' => 'Notifications', 'nav' => 'account']); ?>
<section class="page-head"><div class="container"><h1 class="title"><?= e(t('Notifications')) ?></h1><?php $this->partial('account_nav', ['tab' => 'notifications']); ?></div></section>
<div class="container section-sm narrow">
  <?php if (!$list): ?><?php $this->partial('empty_state', ['icon' => 'fa-bell-slash', 'heading' => 'You have no notifications.', 'text' => 'We will tell you when a reservation is confirmed or expires.']); ?><?php endif; ?>
  <ul class="notif-list big"><?php foreach ($list as $n): ?><li class="<?= $n['is_read'] ? '' : 'unread' ?>"><?php if ($n['booking_id']): ?><a href="<?= e(url('/account/bookings/' . $n['booking_id'])) ?>"><?= e($n['text']) ?></a><?php else: ?><?= e($n['text']) ?><?php endif; ?><small><?= e(fmt_date($n['created_at'], 'd M Y, H:i')) ?></small></li><?php endforeach; ?></ul>
</div>
