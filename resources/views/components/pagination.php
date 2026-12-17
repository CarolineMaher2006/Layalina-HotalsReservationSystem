<?php
$pages = max(1, (int)ceil($total / $perPage));
if ($pages <= 1) { return; }
$from = max(1, $page - 2); $to = min($pages, $page + 2);
?>
<nav class="pagination" aria-label="Pagination">
  <?php if ($page > 1): ?><a href="<?= e(query_with(['page' => $page - 1])) ?>" aria-label="<?= e(t('Previous')) ?>"><i class="fa-solid fa-chevron-<?= is_rtl() ? 'right' : 'left' ?>"></i></a><?php endif; ?>
  <?php if ($from > 1): ?><a href="<?= e(query_with(['page' => 1])) ?>">1</a><?php if ($from > 2): ?><span>…</span><?php endif; endif; ?>
  <?php for ($i = $from; $i <= $to; $i++): ?><a href="<?= e(query_with(['page' => $i])) ?>" class="<?= $i === $page ? 'current' : '' ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a><?php endfor; ?>
  <?php if ($to < $pages): ?><?php if ($to < $pages - 1): ?><span>…</span><?php endif; ?><a href="<?= e(query_with(['page' => $pages])) ?>"><?= $pages ?></a><?php endif; ?>
  <?php if ($page < $pages): ?><a href="<?= e(query_with(['page' => $page + 1])) ?>" aria-label="<?= e(t('Next')) ?>"><i class="fa-solid fa-chevron-<?= is_rtl() ? 'left' : 'right' ?>"></i></a><?php endif; ?>
</nav>
