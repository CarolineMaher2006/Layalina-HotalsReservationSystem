<?php $this->layout('main', ['title' => 'Page not found']); ?>
<section class="container narrow center section"><p class="eyebrow">404</p><h1 class="display"><?= e(t('Page not found')) ?></h1><p class="muted"><?= e(t($message ?? 'The page you are looking for could not be found.')) ?></p><a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= e(t('Back to home')) ?></a></section>
