<?php $this->layout('dashboard', ['title' => $role === 'HOTEL_ADMIN' ? 'Hotel Administrators' : ($role === 'SYSTEM_ADMIN' ? 'System administrators' : 'Customers'), 'section' => $role === 'HOTEL_ADMIN' ? 'admins' : 'customers']); $me = auth_user()['id']; ?>
<div class="toolbar">
  <div class="seg"><?php foreach (['CUSTOMER' => 'Customers', 'HOTEL_ADMIN' => 'Hotel Administrators', 'SYSTEM_ADMIN' => 'System administrators'] as $k => $l): ?><a href="<?= e(url('/admin/users?role=' . $k)) ?>" class="<?= $role === $k ? 'on' : '' ?>"><?= e(t($l)) ?></a><?php endforeach; ?></div>
  <a class="btn btn-primary" href="<?= e(url('/admin/users/create?role=' . $role)) ?>"><i class="fa-solid fa-user-plus"></i> <?= e(t('Create account')) ?></a></div>
<?php $this->partial('filter_bar', ['hidden' => ['role' => $role]]); ?>
<?php if (!$rows): ?><?php $this->partial('empty_state', ['icon' => 'fa-users', 'heading' => 'No accounts found']); else: ?>
<div class="table-wrap"><table class="data"><thead><tr><th><?= e(t('Name')) ?></th><th><?= e(t('Email')) ?></th><th><?= e(t('Phone')) ?></th><?php if ($role === 'HOTEL_ADMIN'): ?><th><?= e(t('Hotels')) ?></th><?php else: ?><th><?= e(t('Bookings')) ?></th><?php endif; ?><th><?= e(t('Status')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($rows as $u): ?><tr>
  <td data-label="<?= e(t('Name')) ?>"><strong><?= e($u['full_name']) ?></strong></td><td data-label="<?= e(t('Email')) ?>"><?= e($u['email']) ?></td><td data-label="<?= e(t('Phone')) ?>"><?= e($u['phone'] ?: '—') ?></td>
  <td><?= $role === 'HOTEL_ADMIN' ? e($u['hotels'] ?: '—') : (int)$u['bookings_count'] ?></td>
  <td data-label="<?= e(t('Status')) ?>"><span class="badge <?= $u['is_active'] ? 'badge-success' : 'badge-muted' ?>"><?= e($u['is_active'] ? t('Active') : t('Deactivated')) ?></span></td>
  <td class="actions"><a class="btn btn-outline btn-sm" href="<?= e(url('/admin/users/' . $u['id'] . '/edit')) ?>"><?= e(t('Edit')) ?></a>
    <?php if ((int)$u['id'] !== $me): ?><form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/toggle')) ?>" <?= $u['is_active'] ? 'data-confirm="' . e(t('Deactivate this account? The user will no longer be able to log in.')) . '"' : '' ?>><?= csrf_field() ?><input type="hidden" name="active" value="<?= $u['is_active'] ? 0 : 1 ?>"><button class="btn btn-sm <?= $u['is_active'] ? 'btn-danger-outline' : 'btn-primary' ?>" type="submit"><?= e($u['is_active'] ? t('Deactivate') : t('Activate')) ?></button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php $this->partial('pagination', ['page' => $page, 'perPage' => $perPage, 'total' => $total]); endif; ?>
