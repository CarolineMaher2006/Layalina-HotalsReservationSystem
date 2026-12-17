<?php $this->layout('main', ['title' => 'Log in', 'bodyClass' => 'auth-page']); ?>
<section class="auth-wrap">
  <div class="auth-card">
    <img src="<?= e(asset('images/logo.svg')) ?>" alt="" width="52" height="52">
    <h1 class="title"><?= e(t('Welcome back')) ?></h1>
    <p class="muted"><?= e(t('Log in to manage your reservations.')) ?></p>
    <form method="post" action="<?= e(url('/login')) ?>" novalidate>
      <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next ?? '') ?>">
      <?php $this->partial('field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'attrs' => 'autocomplete="email" autofocus']); ?>
      <?php $this->partial('field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"']); ?>
      <button class="btn btn-primary btn-block" type="submit"><?= e(t('Log in')) ?></button>
    </form>
    <p class="muted center"><?= e(t('New to Layalina?')) ?> <a href="<?= e(url('/register')) ?>"><?= e(t('Create an account')) ?></a></p>
  </div>
</section>
