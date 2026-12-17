<?php $this->layout('main', ['title' => 'Profile', 'nav' => 'account']); $GLOBALS['__form']['old'] += ['full_name' => $profile['full_name'], 'email' => $profile['email'], 'phone' => $profile['phone'] ?? '']; ?>
<section class="page-head"><div class="container"><h1 class="title"><?= e(t('Profile')) ?></h1><?php $this->partial('account_nav', ['tab' => 'profile']); ?></div></section>
<div class="container section-sm narrow">
  <form class="card" method="post" action="<?= e(url('/account/profile')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php $this->partial('field', ['name' => 'full_name', 'label' => 'Full name', 'required' => true]); ?>
    <?php $this->partial('field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true]); ?>
    <?php $this->partial('field', ['name' => 'phone', 'label' => 'Phone (optional)', 'type' => 'tel']); ?>
    <h3 class="sub"><?= e(t('Change password')) ?></h3><p class="muted small"><?= e(t('Leave blank to keep your current password.')) ?></p>
    <?php $this->partial('field', ['name' => 'current_password', 'label' => 'Current password', 'type' => 'password', 'attrs' => 'autocomplete="current-password"']); ?>
    <?php $this->partial('field', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'attrs' => 'autocomplete="new-password"']); ?>
    <?php $this->partial('field', ['name' => 'password_confirmation', 'label' => 'Confirm password', 'type' => 'password', 'attrs' => 'autocomplete="new-password"']); ?>
    <button class="btn btn-primary" type="submit"><?= e(t('Save changes')) ?></button>
  </form>
</div>
