<footer class="footer">
  <div class="container footer-grid">
    <div>
      <a class="brand" href="<?= e(url('/')) ?>"><img src="<?= e(asset('images/logo.svg')) ?>" alt="" width="34" height="34"><span>Layalina</span></a>
      <p class="muted"><?= e(t('An elegant hotel discovery and reservation platform for Egypt.')) ?></p>
    </div>
    <div>
      <h4><?= e(t('Explore')) ?></h4>
      <a href="<?= e(url('/hotels')) ?>"><?= e(t('All hotels')) ?></a>
      <a href="<?= e(url('/compare')) ?>"><?= e(t('Compare hotels')) ?></a>
      <a href="<?= e(url('/register')) ?>"><?= e(t('Create an account')) ?></a>
    </div>
    <div>
      <h4><?= e(t('Payments')) ?></h4>
      <p class="muted"><i class="fa-solid fa-shield-halved"></i> <?= e(t('Payments on Layalina are a simulation. No real money is ever charged.')) ?></p>
    </div>
  </div>
  <div class="container footer-bottom"><span>© <?= date('Y') ?> Layalina</span><span><?= e(t('University Software Engineering project')) ?></span></div>
</footer>
