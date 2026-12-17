<?php
$this->layout('dashboard', ['title' => $u ? 'Edit account' : 'Create account', 'section' => 'customers']);
if ($u) { $GLOBALS['__form']['old'] += $u; } elseif ($presetRole) { $GLOBALS['__form']['old'] += ['role' => $presetRole]; }
$roles = ['CUSTOMER' => t('Customer'), 'HOTEL_ADMIN' => t('Hotel Administrator'), 'SYSTEM_ADMIN' => t('System Administrator')];
?>
<form class="card form-grid narrow-form" method="post" action="<?= e($u ? url('/admin/users/' . $u['id'] . '/update') : url('/admin/users')) ?>" novalidate>
  <?= csrf_field() ?>
  <?php $this->partial('field', ['name' => 'full_name', 'label' => 'Full name', 'required' => true]); ?>
  <?php $this->partial('field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true]); ?>
  <?php $this->partial('field', ['name' => 'phone', 'label' => 'Phone (optional)', 'type' => 'tel']); ?>
  <?php $this->partial('field', ['name' => 'role', 'label' => 'Role', 'type' => 'select', 'options' => $roles, 'required' => true]); ?>
  <?php $this->partial('field', ['name' => 'password', 'label' => $u ? 'New password (leave blank to keep)' : 'Password', 'type' => 'password', 'required' => !$u, 'class' => 'span-2', 'attrs' => 'autocomplete="new-password"']); ?>
  <div class="span-2 btn-row"><button class="btn btn-primary" type="submit"><?= e(t('Save')) ?></button><a class="btn btn-ghost" href="<?= e(url('/admin/users')) ?>"><?= e(t('Cancel')) ?></a></div>
</form>
