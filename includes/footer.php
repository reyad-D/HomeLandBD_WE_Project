</main>
<div class="footer-sky" aria-hidden="true"><?= skyline_svg() ?></div>
<footer class="footer">
  <div class="wrap">
    <div class="footer-grid">
      <div>
        <a href="<?= url('index.php') ?>" class="brand"><span class="brand-mark"><?= brand_svg() ?></span><span>HomeLand<b>BD</b></span></a>
        <p class="footer-big">Property in Bangladesh, handled with care.</p>
      </div>
      <div>
        <h4>Explore</h4>
        <ul>
          <li><a href="<?= url('buy.php') ?>">Buy property</a></li>
          <li><a href="<?= url('sell.php') ?>">Sell property</a></li>
          <li><a href="<?= url('development.php') ?>">Development</a></li>
          <li><a href="<?= url('invest.php') ?>">Hotel investment</a></li>
        </ul>
      </div>
      <div>
        <h4>Cities</h4>
        <ul>
          <?php foreach (['Dhaka','Chattogram','Sylhet','Rajshahi'] as $c): ?>
            <li><a href="<?= url('buy.php?q=' . urlencode($c)) ?>"><?= $c ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div>
        <h4>Company</h4>
        <ul>
          <li><a href="<?= url('about.php') ?>">About</a></li>
          <li><a href="<?= url('developers.php') ?>">Developer</a></li>
          <li><a href="<?= url('help.php') ?>">Help</a></li>
          <li><a href="<?= url('auth.php') ?>">Sign in</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> HomeLandBD. A portfolio project – listings and prices are sample data.</span>
      <span>Made in Dhaka</span>
    </div>
  </div>
</footer>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="<?= asset('app.js') ?>"></script>
<?php if (!empty($extraJs)) echo str_replace('<script>', '<script nonce="' . CSP_NONCE . '">', $extraJs); ?>
</body>
</html>
