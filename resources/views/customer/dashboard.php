<?php $this->layout('main', ['title' => 'My Account', 'nav' => 'account']); ?>
<section class="page-head"><div class="container">
  <p class="eyebrow"><?= e(t('My Account')) ?></p>
  <h1 class="title"><?= e(t('Welcome, :name', ['name' => explode(' ', $profile['full_name'])[0]])) ?></h1>
  <?php $this->partial('account_nav', ['tab' => 'overview']); ?>
</div></section>
<div class="container account-grid section-sm">
  <div>
    <div class="panel-head"><h2 class="sub"><?= e(t('Current reservations')) ?></h2><a href="<?= e(url('/account/bookings')) ?>"><?= e(t('View all')) ?></a></div>
    <?php if (!$current): ?><?php $this->partial('empty_state', ['icon' => 'fa-suitcase-rolling', 'heading' => 'No current reservations', 'text' => 'Your upcoming stays will appear here.', 'href' => '/hotels', 'cta' => 'Find a hotel']); ?>
    <?php else: foreach ($current as $b) { $this->partial('booking_card', ['b' => $b]); } endif; ?>
    <div class="panel-head"><h2 class="sub"><?= e(t('Reservation history')) ?></h2><a href="<?= e(url('/account/bookings?scope=past')) ?>"><?= e(t('View all')) ?> (<?= (int)$pastTotal ?>)</a></div>
    <?php if (!$past): ?><p class="muted"><?= e(t('No past reservations yet.')) ?></p>
    <?php else: foreach ($past as $b) { $this->partial('booking_card', ['b' => $b]); } endif; ?>
  </div>
  <aside>
    <div class="card"><h3 class="sub"><?= e(t('Profile')) ?></h3>
      <dl class="kv"><dt><?= e(t('Name')) ?></dt><dd><?= e($profile['full_name']) ?></dd><dt><?= e(t('Email')) ?></dt><dd><?= e($profile['email']) ?></dd><dt><?= e(t('Phone')) ?></dt><dd><?= e($profile['phone'] ?: '—') ?></dd></dl>
      <a class="btn btn-outline btn-sm" href="<?= e(url('/account/profile')) ?>"><?= e(t('Edit profile')) ?></a></div>
    <div class="card"><h3 class="sub"><?= e(t('Notifications')) ?></h3>
      <?php if (!$notifications): ?><p class="muted"><?= e(t('You have no notifications.')) ?></p><?php endif; ?>
      <ul class="notif-list"><?php foreach ($notifications as $n): ?><li class="<?= $n['is_read'] ? '' : 'unread' ?>"><?= e($n['text']) ?><small><?= e(fmt_date($n['created_at'], 'd M, H:i')) ?></small></li><?php endforeach; ?></ul>
      <a href="<?= e(url('/account/notifications')) ?>"><?= e(t('View all')) ?></a></div>
  </aside>
</div>
