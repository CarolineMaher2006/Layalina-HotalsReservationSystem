<?php $this->layout('main', ['title' => 'Access denied']); ?>
<section class="container narrow center section"><p class="eyebrow">403</p><h1 class="display"><?= e(t('Access denied')) ?></h1><p class="muted"><?= e(t($message ?? 'You do not have permission to perform this action.')) ?></p><a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= e(t('Back to home')) ?></a></section>
