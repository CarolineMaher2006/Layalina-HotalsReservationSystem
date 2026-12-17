<?php $this->layout('main', ['title' => 'Something went wrong']); ?>
<section class="container narrow center section"><p class="eyebrow">500</p><h1 class="display"><?= e(t('Something went wrong')) ?></h1><p class="muted"><?= e(t('Something went wrong on our side. Please try again shortly.')) ?></p><a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= e(t('Back to home')) ?></a></section>
