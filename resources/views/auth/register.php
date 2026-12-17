<?php $this->layout('main', ['title' => 'Create account', 'bodyClass' => 'auth-page']); ?>
<section class="auth-wrap">
  <div class="auth-card">
    <img src="<?= e(asset('images/logo.svg')) ?>" alt="" width="52" height="52">
    <h1 class="title"><?= e(t('Create your account')) ?></h1>
    <p class="muted"><?= e(t('Reserve rooms and track every booking in one place.')) ?></p>
    <form method="post" action="<?= e(url('/register')) ?>" novalidate>
      <?= csrf_field() ?>
      <?php $this->partial('field', ['name' => 'full_name', 'label' => 'Full name', 'required' => true, 'attrs' => 'autocomplete="name"']); ?>
      <?php $this->partial('field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'attrs' => 'autocomplete="email"']); ?>
      <?php $this->partial('field', ['name' => 'phone', 'label' => 'Phone (optional)', 'type' => 'tel', 'attrs' => 'autocomplete="tel"']); ?>
      <?php $this->partial('field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true, 'hint' => 'At least 8 characters, with letters and a number.', 'attrs' => 'autocomplete="new-password"']); ?>
      <?php $this->partial('field', ['name' => 'password_confirmation', 'label' => 'Confirm password', 'type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"']); ?>
      <button class="btn btn-primary btn-block" type="submit"><?= e(t('Create account')) ?></button>
    </form>
    <p class="muted center"><?= e(t('Already have an account?')) ?> <a href="<?= e(url('/login')) ?>"><?= e(t('Log in')) ?></a></p>
  </div>
</section>
