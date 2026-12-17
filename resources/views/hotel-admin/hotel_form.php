<?php
$this->layout('dashboard', ['title' => $hotel ? 'Edit hotel' : 'Add hotel', 'section' => 'hotels']);
if ($hotel) { $GLOBALS['__form']['old'] += $hotel; $selFac = $GLOBALS['__form']['old']['facilities'] ?? $hotel['facility_ids']; } else { $selFac = $GLOBALS['__form']['old']['facilities'] ?? []; }
$action = $hotel ? url('/hotel-admin/hotels/' . $hotel['id'] . '/update') : url('/hotel-admin/hotels');
$cityOpts = ['' => t('Select city')] + array_column(array_map(fn($c) => ['id' => $c['id'], 'n' => loc($c, 'name')], $cities), 'n', 'id');
?>
<form class="card form-grid" method="post" action="<?= e($action) ?>" novalidate>
  <?= csrf_field() ?>
  <?php $this->partial('field', ['name' => 'name', 'label' => 'Hotel name', 'required' => true]); ?>
  <?php $this->partial('field', ['name' => 'name_ar', 'label' => 'Hotel name (Arabic)', 'attrs' => 'dir="rtl"']); ?>
  <?php $this->partial('field', ['name' => 'city_id', 'label' => 'City', 'type' => 'select', 'options' => $cityOpts, 'required' => true]); ?>
  <?php $this->partial('field', ['name' => 'star_rating', 'label' => 'Star rating', 'type' => 'select', 'options' => [1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'], 'value' => 4, 'required' => true]); ?>
  <?php $this->partial('field', ['name' => 'address', 'label' => 'Address / location', 'required' => true, 'class' => 'span-2']); ?>
  <?php $this->partial('field', ['name' => 'address_ar', 'label' => 'Address (Arabic)', 'attrs' => 'dir="rtl"', 'class' => 'span-2']); ?>
  <?php $this->partial('field', ['name' => 'short_description', 'label' => 'Short description', 'required' => true, 'class' => 'span-2', 'hint' => 'Shown on search result cards (max 220 characters).']); ?>
  <?php $this->partial('field', ['name' => 'description', 'label' => 'Full description', 'type' => 'textarea', 'rows' => 6, 'required' => true, 'class' => 'span-2']); ?>
  <?php $this->partial('field', ['name' => 'description_ar', 'label' => 'Full description (Arabic)', 'type' => 'textarea', 'rows' => 5, 'attrs' => 'dir="rtl"', 'class' => 'span-2']); ?>
  <?php if (!empty($admins)): ?><?php $this->partial('field', ['name' => 'admin_id', 'label' => 'Assign hotel administrator', 'type' => 'select', 'options' => ['' => t('— none yet —')] + array_column($admins, 'full_name', 'id'), 'class' => 'span-2']); ?><?php endif; ?>
  <fieldset class="span-2"><legend><?= e(t('Facilities')) ?></legend>
    <div class="check-grid"><?php foreach ($facilities as $f): ?><label class="check"><input type="checkbox" name="facilities[]" value="<?= (int)$f['id'] ?>" <?= in_array((string)$f['id'], array_map('strval', (array)$selFac), true) ? 'checked' : '' ?>><span><i class="fa-solid <?= e($f['icon']) ?>"></i> <?= e(loc($f, 'name')) ?></span></label><?php endforeach; ?></div></fieldset>
  <div class="span-2 btn-row"><button class="btn btn-primary" type="submit"><?= e($hotel ? t('Save changes') : t('Create hotel')) ?></button><a class="btn btn-ghost" href="<?= e(url('/hotel-admin/hotels')) ?>"><?= e(t('Cancel')) ?></a>
    <?php if ($hotel): ?><a class="btn btn-outline" href="<?= e(url('/hotel-admin/hotels/' . $hotel['id'] . '/rooms')) ?>"><i class="fa-solid fa-bed"></i> <?= e(t('Manage rooms')) ?></a><?php endif; ?></div>
</form>

<?php if ($hotel): ?>
<div class="card"><h3 class="sub"><?= e(t('Photos')) ?></h3>
  <div class="photo-grid">
  <?php foreach ($hotel['images'] as $i => $im): ?>
    <figure><img src="<?= e(media((int)$im['image_id'])) ?>" alt=""><?php if ($i === 0): ?><span class="badge badge-gold"><?= e(t('Cover')) ?></span><?php endif; ?>
      <figcaption>
        <?php if ($i !== 0): ?><form method="post" action="<?= e(url('/hotel-admin/hotels/' . $hotel['id'] . '/images/' . $im['id'] . '/cover')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline" type="submit"><?= e(t('Make cover')) ?></button></form><?php endif; ?>
        <form method="post" action="<?= e(url('/hotel-admin/hotels/' . $hotel['id'] . '/images/' . $im['id'] . '/delete')) ?>" data-confirm="<?= e(t('Delete this photo?')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-danger-outline" type="submit"><i class="fa-solid fa-trash"></i></button></form>
      </figcaption></figure>
  <?php endforeach; ?></div>
  <form class="upload" method="post" enctype="multipart/form-data" action="<?= e(url('/hotel-admin/hotels/' . $hotel['id'] . '/images')) ?>">
    <?= csrf_field() ?><input class="input" type="file" name="image" accept="image/jpeg,image/png,image/webp" required><button class="btn btn-primary" type="submit"><i class="fa-solid fa-upload"></i> <?= e(t('Upload photo')) ?></button>
    <p class="hint"><?= e(t('JPG, PNG or WebP, up to 3 MB.')) ?></p><?= field_error('image') ?></form>
</div>
<?php endif; ?>
