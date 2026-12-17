<div class="empty">
  <div class="empty-icon"><i class="fa-solid <?= e($icon ?? 'fa-circle-info') ?>"></i></div>
  <h3><?= e(t($heading)) ?></h3>
  <?php if (!empty($text)): ?><p class="muted"><?= e(t($text)) ?></p><?php endif; ?>
  <?php if (!empty($href)): ?><a class="btn btn-primary" href="<?= e(url($href)) ?>"><?= e(t($cta)) ?></a><?php endif; ?>
</div>
