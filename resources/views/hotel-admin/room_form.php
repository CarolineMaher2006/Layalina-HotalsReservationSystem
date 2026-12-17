<?php
$this->layout('dashboard', ['title' => $room ? 'Edit room type' : 'Add room type', 'section' => 'hotels']);
if ($room) { $GLOBALS['__form']['old'] += $room; }
$action = $room ? url('/hotel-admin/rooms/' . $room['id'] . '/update') : url('/hotel-admin/hotels/' . $hotel['id'] . '/rooms');
?>
<a class="back" href="<?= e(url('/hotel-admin/hotels/' . $hotel['id'] . '/rooms')) ?>"><i class="fa-solid fa-arrow-<?= is_rtl() ? 'right' : 'left' ?>"></i> <?= e(loc($hotel, 'name')) ?></a>
<form class="card form-grid" method="post" action="<?= e($action) ?>" novalidate>
  <?= csrf_field() ?>
  <?php $this->partial('field', ['name' => 'name', 'label' => 'Room type name', 'required' => true]); ?>
  <?php $this->partial('field', ['name' => 'name_ar', 'label' => 'Room type name (Arabic)', 'attrs' => 'dir="rtl"']); ?>
  <?php $this->partial('field', ['name' => 'bed_type', 'label' => 'Bed type', 'required' => true, 'hint' => 'e.g. 1 King bed, 2 Single beds']); ?>
  <?php $this->partial('field', ['name' => 'capacity', 'label' => 'Capacity (guests)', 'type' => 'number', 'required' => true, 'attrs' => 'min="1" max="12"', 'value' => 2]); ?>
  <?php $this->partial('field', ['name' => 'price_per_night', 'label' => 'Price per night (EGP)', 'type' => 'number', 'required' => true, 'attrs' => 'min="0" step="1"']); ?>
  <?php $this->partial('field', ['name' => 'quantity', 'label' => 'Number of rooms of this type', 'type' => 'number', 'required' => true, 'attrs' => 'min="1"', 'value' => 1]); ?>
  <?php $this->partial('field', ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'required' => true, 'class' => 'span-2']); ?>
  <?php $this->partial('field', ['name' => 'description_ar', 'label' => 'Description (Arabic)', 'type' => 'textarea', 'attrs' => 'dir="rtl"', 'class' => 'span-2']); ?>
  <div class="span-2 btn-row"><button class="btn btn-primary" type="submit"><?= e($room ? t('Save changes') : t('Create room type')) ?></button>
    <?php if ($room): ?><a class="btn btn-outline" href="<?= e(url('/hotel-admin/rooms/' . $room['id'] . '/availability')) ?>"><i class="fa-regular fa-calendar"></i> <?= e(t('Availability')) ?></a><?php endif; ?></div>
</form>
<?php if ($room): ?><div class="card"><h3 class="sub"><?= e(t('Room photos')) ?></h3>
  <div class="photo-grid"><?php foreach ($room['images'] as $im): ?><figure><img src="<?= e(media((int)$im['image_id'])) ?>" alt=""><figcaption><form method="post" action="<?= e(url('/hotel-admin/rooms/' . $room['id'] . '/images/' . $im['id'] . '/delete')) ?>" data-confirm="<?= e(t('Delete this photo?')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-danger-outline" type="submit"><i class="fa-solid fa-trash"></i></button></form></figcaption></figure><?php endforeach; ?></div>
  <form class="upload" method="post" enctype="multipart/form-data" action="<?= e(url('/hotel-admin/rooms/' . $room['id'] . '/images')) ?>"><?= csrf_field() ?><input class="input" type="file" name="image" accept="image/jpeg,image/png,image/webp" required><button class="btn btn-primary" type="submit"><i class="fa-solid fa-upload"></i> <?= e(t('Upload photo')) ?></button><?= field_error('image') ?></form></div><?php endif; ?>
