<?php
/** Dashboard layout: dark sidebar, role-aware navigation. */
$user = auth_user();
$flash = \App\Core\Flash::pull();
$isSys = ($user['role'] ?? '') === 'SYSTEM_ADMIN';
$menu = $isSys ? [
    ['/admin', 'overview', 'fa-chart-line', 'Overview'],
    ['/admin/users?role=CUSTOMER', 'customers', 'fa-users', 'Customers'],
    ['/admin/users?role=HOTEL_ADMIN', 'admins', 'fa-user-shield', 'Hotel Administrators'],
    ['/hotel-admin/hotels', 'hotels', 'fa-hotel', 'Hotels'],
    ['/admin/assignments', 'assignments', 'fa-link', 'Assignments'],
    ['/admin/bookings', 'bookings', 'fa-calendar-check', 'Bookings'],
    ['/admin/payments', 'payments', 'fa-credit-card', 'Payments'],
] : [
    ['/hotel-admin', 'overview', 'fa-chart-line', 'Overview'],
    ['/hotel-admin/hotels', 'hotels', 'fa-hotel', 'My Hotels'],
    ['/hotel-admin/bookings', 'bookings', 'fa-calendar-check', 'Reservations'],
];
?><!DOCTYPE html>
<html lang="<?= e(\App\Core\Lang::locale()) ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(t($title ?? 'Dashboard')) ?> · Layalina</title>
<link rel="icon" href="<?= e(asset('images/logo.svg')) ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="dash-body">
<div class="dash">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= e(url('/')) ?>"><img src="<?= e(asset('images/logo.svg')) ?>" alt="" width="32" height="32"><span>Layalina</span></a>
    <p class="sidebar-role"><?= e($isSys ? t('System Administrator') : t('Hotel Administrator')) ?></p>
    <nav aria-label="Dashboard">
      <?php foreach ($menu as [$href, $key, $icon, $label]): ?>
        <a href="<?= e(url($href)) ?>" class="<?= ($section ?? '') === $key ? 'active' : '' ?>"><i class="fa-solid <?= e($icon) ?>"></i><span><?= e(t($label)) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <a href="<?= e(url('/')) ?>"><i class="fa-solid fa-globe"></i><span><?= e(t('View website')) ?></span></a>
      <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button type="submit"><i class="fa-solid fa-right-from-bracket"></i><span><?= e(t('Log out')) ?></span></button></form>
    </div>
  </aside>
  <div class="dash-main">
    <header class="dash-top">
      <button class="nav-toggle" type="button" aria-label="<?= e(t('Menu')) ?>" data-sidebar-toggle><i class="fa-solid fa-bars"></i></button>
      <h1><?= e(t($title ?? 'Dashboard')) ?></h1>
      <div class="dash-top-right">
        <div class="lang-switch"><a href="<?= e(url('/lang/en')) ?>" class="<?= is_rtl() ? '' : 'on' ?>">EN</a><a href="<?= e(url('/lang/ar')) ?>" class="<?= is_rtl() ? 'on' : '' ?>">عربي</a></div>
        <span class="avatar" title="<?= e($user['name']) ?>"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
      </div>
    </header>
    <div class="dash-content"><?= $content ?></div>
  </div>
</div>
<div class="toast-stack" id="toast-stack" aria-live="polite"></div>
<script id="flash-data" type="application/json"><?= json_encode(array_map(static fn($f) => ['type' => $f['type'], 'message' => t($f['message'])], $flash), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script>window.LAYALINA = <?= json_encode(['base' => url(''), 'csrf' => \App\Core\Csrf::token(), 'rtl' => is_rtl(), 'i18n' => array_map('t', ['Close' => 'Close', 'Cancel' => 'Cancel', 'Confirm' => 'Confirm', 'Are you sure?' => 'Are you sure?', 'Unable to complete your request. Please try again.' => 'Unable to complete your request. Please try again.', 'Processing…' => 'Processing…'])], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
