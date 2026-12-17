<?php $this->layout('dashboard', ['title' => 'Availability', 'section' => 'hotels']); ?>
<a class="back" href="<?= e(url('/hotel-admin/hotels/' . $room['hotel_id'] . '/rooms')) ?>"><i class="fa-solid fa-arrow-<?= is_rtl() ? 'right' : 'left' ?>"></i> <?= e(t('Rooms')) ?></a>
<div class="stat-grid two">
  <?php $this->partial('stat_card', ['icon' => 'fa-bed', 'value' => (int)$room['quantity'], 'label' => 'Rooms of this type']); ?>
  <?php $this->partial('stat_card', ['icon' => 'fa-calendar-day', 'value' => max(0, (int)$free_next_30), 'label' => 'Rooms free on every night of the next 30 days']); ?>
</div>
<div class="grid-2-col">
  <form class="card" method="post" action="<?= e(url('/hotel-admin/rooms/' . $room['id'] . '/availability')) ?>" novalidate>
    <h3 class="sub"><?= e(loc($room, 'name')) ?> — <?= e(t('Mark rooms unavailable')) ?></h3><?= csrf_field() ?>
    <?php $this->partial('field', ['name' => 'start_date', 'label' => 'From (first night)', 'type' => 'date', 'required' => true, 'attrs' => 'min="' . date('Y-m-d') . '"']); ?>
    <?php $this->partial('field', ['name' => 'end_date', 'label' => 'Until (check-out day, exclusive)', 'type' => 'date', 'required' => true]); ?>
    <?php $this->partial('field', ['name' => 'units', 'label' => 'Number of rooms', 'type' => 'number', 'value' => 1, 'required' => true, 'attrs' => 'min="1" max="' . (int)$room['quantity'] . '"']); ?>
    <?php $this->partial('field', ['name' => 'reason', 'label' => 'Reason (optional)', 'hint' => 'e.g. Renovation, private event']); ?>
    <button class="btn btn-primary" type="submit"><?= e(t('Block dates')) ?></button>
  </form>
  <div class="card"><h3 class="sub"><?= e(t('Current blocks')) ?></h3>
    <?php if (!$blocks): ?><p class="muted"><?= e(t('No dates are blocked. All rooms are on sale.')) ?></p><?php endif; ?>
    <?php foreach ($blocks as $b): ?><div class="pay-row"><div><strong><?= e(fmt_date($b['start_date'])) ?> → <?= e(fmt_date($b['end_date'])) ?></strong><br><span class="muted small"><?= (int)$b['units'] ?> <?= e(t('room(s)')) ?><?= $b['reason'] ? ' · ' . e($b['reason']) : '' ?></span></div>
      <form method="post" action="<?= e(url('/hotel-admin/rooms/' . $room['id'] . '/availability/' . $b['id'] . '/delete')) ?>" data-confirm="<?= e(t('Remove this block?')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-danger-outline" type="submit"><i class="fa-solid fa-xmark"></i></button></form></div><?php endforeach; ?>
  </div>
</div>
