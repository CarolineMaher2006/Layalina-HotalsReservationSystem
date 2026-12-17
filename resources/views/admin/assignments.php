<?php $this->layout('dashboard', ['title' => 'Assignments', 'section' => 'assignments']); ?>
<div class="grid-2-col">
  <form class="card" method="post" action="<?= e(url('/admin/assignments')) ?>" novalidate><?= csrf_field() ?>
    <h3 class="sub"><?= e(t('Assign a hotel administrator to a hotel')) ?></h3>
    <?php $this->partial('field', ['name' => 'user_id', 'label' => 'Hotel administrator', 'type' => 'select', 'options' => ['' => t('Select…')] + array_column($admins, 'full_name', 'id'), 'required' => true]); ?>
    <?php $this->partial('field', ['name' => 'hotel_id', 'label' => 'Hotel', 'type' => 'select', 'options' => ['' => t('Select…')] + array_column($hotels, 'name', 'id'), 'required' => true]); ?>
    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-link"></i> <?= e(t('Assign')) ?></button>
    <?php if (!$admins): ?><p class="muted small"><?= e(t('Create a Hotel Administrator account first.')) ?></p><?php endif; ?>
  </form>
  <div class="card"><h3 class="sub"><?= e(t('Current assignments')) ?></h3>
    <?php if (!$assignments): ?><p class="muted"><?= e(t('No assignments yet.')) ?></p><?php endif; ?>
    <?php foreach ($assignments as $a): ?><div class="pay-row"><div><strong><?= e($a['full_name']) ?></strong> <span class="muted small">→ <?= e($a['hotel_name']) ?>, <?= e($a['city_name']) ?></span></div>
      <form method="post" action="<?= e(url('/admin/assignments/remove')) ?>" data-confirm="<?= e(t('Remove this assignment?')) ?>"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$a['user_id'] ?>"><input type="hidden" name="hotel_id" value="<?= (int)$a['hotel_id'] ?>"><button class="btn btn-sm btn-danger-outline" type="submit"><i class="fa-solid fa-xmark"></i></button></form></div><?php endforeach; ?></div>
</div>
