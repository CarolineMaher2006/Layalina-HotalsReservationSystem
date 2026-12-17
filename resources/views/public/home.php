<?php
$this->layout('main', ['title' => '', 'nav' => 'home', 'bodyClass' => 'is-home']);
$hero = $featured[0]['cover_image_id'] ?? null;
?>
<section class="hero" style="--hero-img:url('<?= e(media($hero ? (int)$hero : null)) ?>')">
  <div class="hero-overlay"></div>
  <div class="container hero-inner">
    <p class="eyebrow"><?= e(t('Egypt · Boutique & Resort Stays')) ?></p>
    <h1 class="display"><?= e(t('Discover Egypt. Experience Exceptional Stays.')) ?></h1>
    <p class="lead"><?= e(t('Compare handpicked hotels from Cairo to the Red Sea, see real availability, and reserve your room in minutes.')) ?></p>
    <?php $this->partial('search_form', ['cities' => $cities]); ?>
  </div>
</section>

<section class="section container">
  <div class="section-head"><p class="eyebrow"><?= e(t('Popular destinations')) ?></p><h2 class="title"><?= e(t('Where would you like to go?')) ?></h2></div>
  <div class="city-grid">
    <?php foreach ($cities as $c): ?>
      <a class="city-card" href="<?= e(url('/hotels?city_id=' . $c['id'])) ?>">
        <img src="<?= e(media($c['image_id'] ? (int)$c['image_id'] : null)) ?>" alt="" loading="lazy">
        <div class="city-info"><h3><?= e(loc($c, 'name')) ?></h3><p><?= e(loc($c, 'tagline')) ?></p><span><?= (int)$c['hotels_count'] ?> <?= e(t('hotels')) ?></span></div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="section alt">
  <div class="container">
    <div class="section-head row"><div><p class="eyebrow"><?= e(t('Featured hotels')) ?></p><h2 class="title"><?= e(t('Stays our guests love')) ?></h2></div><a class="btn btn-outline" href="<?= e(url('/hotels')) ?>"><?= e(t('View all hotels')) ?></a></div>
    <div class="grid-3">
      <?php foreach ($featured as $h) { $this->partial('hotel_card', ['h' => $h, 'compareIds' => $_SESSION['compare'] ?? []]); } ?>
    </div>
  </div>
</section>

<section class="section container">
  <div class="section-head center"><p class="eyebrow"><?= e(t('Why choose Layalina?')) ?></p><h2 class="title"><?= e(t('Booking made effortless')) ?></h2></div>
  <div class="grid-4 features">
    <div class="feature"><i class="fa-solid fa-magnifying-glass-location"></i><h3><?= e(t('Real availability')) ?></h3><p><?= e(t('Search results only show hotels with rooms actually free on your dates.')) ?></p></div>
    <div class="feature"><i class="fa-solid fa-lock"></i><h3><?= e(t('No double bookings')) ?></h3><p><?= e(t('Your room is held for you while you pay, so nobody can take it.')) ?></p></div>
    <div class="feature"><i class="fa-solid fa-scale-balanced"></i><h3><?= e(t('Compare side by side')) ?></h3><p><?= e(t('Put up to three hotels next to each other: price, rooms and facilities.')) ?></p></div>
    <div class="feature"><i class="fa-solid fa-language"></i><h3><?= e(t('Arabic & English')) ?></h3><p><?= e(t('Use Layalina in the language you prefer, including right-to-left layout.')) ?></p></div>
  </div>
</section>

<?php if (count($featured) >= 4): ?>
<section class="section container">
  <div class="section-head"><p class="eyebrow"><?= e(t('Featured experiences')) ?></p><h2 class="title"><?= e(t('Find your kind of stay')) ?></h2></div>
  <div class="exp-grid">
    <?php $exps = [['Five-star luxury', '/hotels?rating=5', 1], ['Best value stays', '/hotels?sort=price_asc', 2], ['Great for families', '/hotels?guests=4', 3]]; foreach ($exps as [$label, $link, $i]): ?>
      <a class="exp-card" href="<?= e(url($link)) ?>"><img src="<?= e(media((int)$featured[$i]['cover_image_id'])) ?>" alt="" loading="lazy"><div><h3><?= e(t($label)) ?></h3><span><?= e(t('Explore')) ?> <i class="fa-solid fa-arrow-<?= is_rtl() ? 'left' : 'right' ?>"></i></span></div></a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($testimonials): ?>
<section class="section alt">
  <div class="container">
    <div class="section-head center"><p class="eyebrow"><?= e(t('Testimonials')) ?></p><h2 class="title"><?= e(t('Guests share their stories')) ?></h2></div>
    <div class="grid-3">
      <?php foreach (array_slice($testimonials, 0, 3) as $q): ?>
        <figure class="quote"><div class="stars"><?= stars((int)$q['rating']) ?></div><blockquote><?= e(is_rtl() && $q['quote_ar'] ? $q['quote_ar'] : $q['quote']) ?></blockquote><figcaption><strong><?= e($q['author']) ?></strong><span><?= e($q['location']) ?></span></figcaption></figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
