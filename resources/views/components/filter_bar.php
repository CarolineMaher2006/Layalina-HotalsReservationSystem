<form class="filter-bar" method="get" action="">
  <?php foreach (($hidden ?? []) as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
  <input class="input" type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="<?= e(t('Search…')) ?>">
  <?php if (!empty($statuses)): ?><select class="input" name="status"><option value=""><?= e(t('All statuses')) ?></option><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>" <?= ($_GET['status'] ?? '') === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?></select><?php endif; ?>
  <?php if (!empty($hotels)): ?><select class="input" name="hotel_id"><option value=""><?= e(t('All hotels')) ?></option><?php foreach ($hotels as $h): ?><option value="<?= (int)$h['id'] ?>" <?= (int)($_GET['hotel_id'] ?? 0) === (int)$h['id'] ? 'selected' : '' ?>><?= e($h['name']) ?></option><?php endforeach; ?></select><?php endif; ?>
  <button class="btn btn-outline btn-sm" type="submit"><i class="fa-solid fa-filter"></i> <?= e(t('Filter')) ?></button>
</form>
