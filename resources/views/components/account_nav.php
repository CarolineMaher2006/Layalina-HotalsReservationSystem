<nav class="tabs" aria-label="Account">
  <a href="<?= e(url('/account')) ?>" class="<?= ($tab ?? '') === 'overview' ? 'active' : '' ?>"><i class="fa-solid fa-house"></i> <?= e(t('Overview')) ?></a>
  <a href="<?= e(url('/account/bookings')) ?>" class="<?= ($tab ?? '') === 'bookings' ? 'active' : '' ?>"><i class="fa-solid fa-suitcase-rolling"></i> <?= e(t('My reservations')) ?></a>
  <a href="<?= e(url('/account/notifications')) ?>" class="<?= ($tab ?? '') === 'notifications' ? 'active' : '' ?>"><i class="fa-regular fa-bell"></i> <?= e(t('Notifications')) ?></a>
  <a href="<?= e(url('/account/profile')) ?>" class="<?= ($tab ?? '') === 'profile' ? 'active' : '' ?>"><i class="fa-solid fa-user"></i> <?= e(t('Profile')) ?></a>
</nav>
