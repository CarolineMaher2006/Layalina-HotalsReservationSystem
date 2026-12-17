<?php
/** Public layout: navbar, toasts, footer. */
$user = auth_user();
$flash = \App\Core\Flash::pull();
$unread = isset($GLOBALS['__unread']) ? ($GLOBALS['__unread'])() : 0;
$compareCount = count($_SESSION['compare'] ?? []);
$jsI18n = array_map('t', ['Close' => 'Close', 'Cancel' => 'Cancel', 'Confirm' => 'Confirm', 'Are you sure?' => 'Are you sure?',
    'Unable to complete your request. Please try again.' => 'Unable to complete your request. Please try again.', 'Hotel added to comparison.' => 'Hotel added to comparison.',
    'Your reservation has expired.' => 'Your reservation has expired.', 'Remove from comparison' => 'Remove from comparison', 'Compare' => 'Compare',
    'Please select a valid check-out date.' => 'Please select a valid check-out date.', 'Sold out for these dates' => 'Sold out for these dates',
    ':n room(s) left' => ':n room(s) left', 'Total' => 'Total', 'Processing…' => 'Processing…', 'Added' => 'Added']);
?><!DOCTYPE html>
<html lang="<?= e(\App\Core\Lang::locale()) ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? '') ? t($title) . ' · Layalina' : 'Layalina — Discover Egypt. Experience Exceptional Stays.') ?></title>
<meta name="description" content="<?= e(t('An elegant hotel discovery and reservation platform for Egypt.')) ?>">
<link rel="icon" href="<?= e(asset('images/logo.svg')) ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main"><?= e(t('Skip to content')) ?></a>
<header class="navbar" id="navbar">
  <div class="container navbar-inner">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="Layalina">
      <img src="<?= e(asset('images/logo.svg')) ?>" alt="" width="34" height="34"><span>Layalina</span>
    </a>
    <button class="nav-toggle" type="button" aria-label="<?= e(t('Menu')) ?>" aria-expanded="false" data-nav-toggle><i class="fa-solid fa-bars"></i></button>
    <nav class="nav-links" id="nav-links" aria-label="Main">
      <a href="<?= e(url('/')) ?>" class="<?= ($nav ?? '') === 'home' ? 'active' : '' ?>"><?= e(t('Home')) ?></a>
      <a href="<?= e(url('/hotels')) ?>" class="<?= ($nav ?? '') === 'hotels' ? 'active' : '' ?>"><?= e(t('Hotels')) ?></a>
      <a href="<?= e(url('/compare')) ?>" class="<?= ($nav ?? '') === 'compare' ? 'active' : '' ?>"><?= e(t('Compare')) ?> <span class="count-pill" data-compare-count <?= $compareCount ? '' : 'hidden' ?>><?= $compareCount ?></span></a>
      <?php if ($user): ?>
        <?php $home = \App\Models\Role::from($user['role'])->home(); ?>
        <a href="<?= e(url($home)) ?>" class="<?= ($nav ?? '') === 'account' ? 'active' : '' ?>">
          <?= e($user['role'] === 'CUSTOMER' ? t('My Account') : t('Dashboard')) ?>
          <?php if ($unread): ?><span class="count-pill"><?= $unread ?></span><?php endif; ?>
        </a>
      <?php endif; ?>
    </nav>
    <div class="nav-actions">
      <div class="lang-switch" role="group" aria-label="Language">
        <a href="<?= e(url('/lang/en')) ?>" class="<?= is_rtl() ? '' : 'on' ?>" hreflang="en">EN</a>
        <a href="<?= e(url('/lang/ar')) ?>" class="<?= is_rtl() ? 'on' : '' ?>" hreflang="ar">عربي</a>
      </div>
      <?php if ($user): ?>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit"><i class="fa-solid fa-right-from-bracket"></i> <?= e(t('Log out')) ?></button></form>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/login')) ?>"><?= e(t('Log in')) ?></a>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/register')) ?>"><?= e(t('Sign up')) ?></a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main id="main"><?= $content ?></main>
<?php $this->partial('footer'); ?>
<div class="toast-stack" id="toast-stack" aria-live="polite" aria-atomic="false"></div>
<script id="flash-data" type="application/json"><?= json_encode(array_map(static fn($f) => ['type' => $f['type'], 'message' => t($f['message'])], $flash), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script>window.LAYALINA = <?= json_encode(['base' => url(''), 'csrf' => \App\Core\Csrf::token(), 'rtl' => is_rtl(), 'i18n' => $jsI18n], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
