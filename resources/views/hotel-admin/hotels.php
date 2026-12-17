<?php $this->layout('dashboard', ['title' => 'Hotels', 'section' => 'hotels']); $sys = auth_user()['role'] === 'SYSTEM_ADMIN'; ?>
<div class="toolbar"><p class="muted"><?= count($hotels) ?> <?= e(t('hotels')) ?></p><a class="btn btn-primary" href="<?= e(url('/hotel-admin/hotels/create')) ?>"><i class="fa-solid fa-plus"></i> <?= e(t('Add hotel')) ?></a></div>
<?php if (!$hotels): ?><?php $this->partial('empty_state', ['icon' => 'fa-hotel', 'heading' => 'No hotels yet', 'text' => 'Create a hotel to start receiving reservations.']); ?><?php endif; ?>
<?php if ($hotels): ?><div class="table-wrap"><table class="data">
  <thead><tr><th><?= e(t('Hotel')) ?></th><th><?= e(t('City')) ?></th><th><?= e(t('Rooms')) ?></th><th><?= e(t('Bookings')) ?></th><?php if ($sys): ?><th><?= e(t('Administrators')) ?></th><?php endif; ?><th><?= e(t('Status')) ?></th><th></th></tr></thead><tbody>
  <?php foreach ($hotels as $h): ?><tr>
    <td data-label="<?= e(t('Hotel')) ?>"><div class="cell-hotel"><img src="<?= e(media($h['cover_image_id'] ? (int)$h['cover_image_id'] : null)) ?>" alt=""><div><strong><?= e($h['name']) ?></strong><br><span class="stars small"><?= stars((int)$h['star_rating']) ?></span></div></div></td>
    <td data-label="<?= e(t('City')) ?>"><?= e(loc($h, 'city_name')) ?></td><td data-label="<?= e(t('Rooms')) ?>"><?= (int)$h['rooms_count'] ?></td><td data-label="<?= e(t('Bookings')) ?>"><?= (int)$h['bookings_count'] ?></td>
    <?php if ($sys): ?><td data-label="<?= e(t('Administrators')) ?>"><?= e($h['admins'] ?: '—') ?></td><?php endif; ?>
    <td data-label="<?= e(t('Status')) ?>"><span class="badge <?= $h['is_active'] ? 'badge-success' : 'badge-muted' ?>"><?= e($h['is_active'] ? t('Active') : t('Inactive')) ?></span></td>
    <td class="actions">
      <a class="btn btn-outline btn-sm" href="<?= e(url('/hotel-admin/hotels/' . $h['id'] . '/edit')) ?>"><?= e(t('Edit')) ?></a>
      <a class="btn btn-outline btn-sm" href="<?= e(url('/hotel-admin/hotels/' . $h['id'] . '/rooms')) ?>"><?= e(t('Rooms')) ?></a>
      <form method="post" action="<?= e(url('/hotel-admin/hotels/' . $h['id'] . '/toggle')) ?>" <?= $h['is_active'] ? 'data-confirm="' . e(t('Deactivate this hotel? It will be hidden from customers.')) . '"' : '' ?>><?= csrf_field() ?><input type="hidden" name="active" value="<?= $h['is_active'] ? 0 : 1 ?>"><button class="btn btn-sm <?= $h['is_active'] ? 'btn-danger-outline' : 'btn-primary' ?>" type="submit"><?= e($h['is_active'] ? t('Deactivate') : t('Activate')) ?></button></form>
    </td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
