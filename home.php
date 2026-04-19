<?php
require 'config.php';
requireLogin();

// ── Fetch up to 5 latest available properties for the hero slider ──
$sliderProps = db()->query(
    "SELECT * FROM properties WHERE status='available' ORDER BY created_at DESC LIMIT 5"
)->fetchAll();

// ── Fetch 6 featured properties for the grid ──
$featuredProps = db()->query(
    "SELECT * FROM properties WHERE status='available' ORDER BY featured DESC, created_at DESC LIMIT 6"
)->fetchAll();

// ── Wishlist IDs for logged-in user ──
$wishedIds = [];
if (isLoggedIn()) {
    $wq = db()->query("SELECT property_id FROM wishlist WHERE user_id=" . (int)$_SESSION['user_id']);
    foreach ($wq->fetchAll() as $w) $wishedIds[] = (int)$w['property_id'];
}

$imgPrefix = ['apartment'=>'a','house'=>'h','land'=>'l','villa'=>'v','commercial'=>'c'];

$pageTitle  = 'Home';
$activePage = 'home';
require 'includes/header.php';
?>

<style>
/* ══════════════════════════════════════════════════════
   HERO SLIDER
══════════════════════════════════════════════════════ */
.hero-slider-wrap {
  position: relative;
  width: 100%;
  height: 360px;
  overflow: hidden;
  background: #111;
}
@media (max-width: 768px) { .hero-slider-wrap { height: 260px; } }
@media (max-width: 480px) { .hero-slider-wrap { height: 220px; } }

.hero-track {
  display: flex;
  height: 100%;
  transition: transform 0.55s cubic-bezier(.4,0,.2,1);
  will-change: transform;
}

.hero-slide {
  position: relative;
  min-width: 100%;
  height: 100%;
  overflow: hidden;
  flex-shrink: 0;
}
.hero-slide img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
/* dark gradient overlay */
.hero-slide::after {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(
    to right,
    rgba(0,0,0,.72) 0%,
    rgba(0,0,0,.18) 45%,
    rgba(0,0,0,.18) 55%,
    rgba(0,0,0,.65) 100%
  );
  pointer-events: none;
}

/* LEFT OVERLAY */
.slide-left {
  position: absolute;
  left: 32px;
  bottom: 50px;
  z-index: 4;
  color: #fff;
  max-width: 340px;
}
@media (max-width: 600px) {
  .slide-left { left: 16px; bottom: 44px; max-width: 56%; }
}
.slide-type-badge {
  display: inline-block;
  padding: 4px 14px;
  border-radius: 20px;
  font-size: .72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: .06em;
  margin-bottom: 10px;
}
.slide-title {
  font-size: 1.55rem;
  font-weight: 800;
  line-height: 1.25;
  margin-bottom: 7px;
  text-shadow: 0 2px 10px rgba(0,0,0,.5);
}
@media (max-width: 600px) { .slide-title { font-size: 1.1rem; } }
.slide-loc {
  font-size: .84rem;
  opacity: .88;
  margin-bottom: 18px;
  display: flex;
  align-items: center;
  gap: 5px;
}
.slide-view-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: var(--primary);
  color: #fff;
  padding: 9px 20px;
  border-radius: 8px;
  font-size: .85rem;
  font-weight: 700;
  text-decoration: none;
  transition: background .18s, transform .18s;
}
.slide-view-btn:hover { background: var(--primary-dark); transform: translateY(-1px); }

/* RIGHT OVERLAY */
.slide-right {
  position: absolute;
  right: 28px;
  top: 50%;
  transform: translateY(-50%);
  z-index: 4;
  text-align: right;
  color: #fff;
}
@media (max-width: 600px) {
  .slide-right { right: 12px; top: auto; bottom: 44px; transform: none; }
}
.slide-price {
  font-size: 2rem;
  font-weight: 900;
  color: var(--primary);
  text-shadow: 0 2px 12px rgba(0,0,0,.6);
  margin-bottom: 12px;
  line-height: 1;
}
@media (max-width: 600px) { .slide-price { font-size: 1.25rem; margin-bottom: 6px; } }
.slide-pills {
  display: flex;
  flex-direction: column;
  gap: 7px;
  align-items: flex-end;
}
.slide-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(255,255,255,.15);
  backdrop-filter: blur(8px);
  border: 1px solid rgba(255,255,255,.25);
  color: #fff;
  padding: 5px 12px;
  border-radius: 20px;
  font-size: .78rem;
  font-weight: 600;
  white-space: nowrap;
}
.slide-pill.green {
  background: rgba(13,159,110,.85);
  border-color: rgba(13,159,110,.9);
}

/* ARROWS */
.slider-arrow {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  z-index: 10;
  width: 38px;
  height: 38px;
  border-radius: 50%;
  border: none;
  background: rgba(255,255,255,.18);
  backdrop-filter: blur(6px);
  color: #fff;
  font-size: 1.1rem;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background .18s;
  line-height: 1;
}
.slider-arrow:hover { background: rgba(255,255,255,.36); }
.slider-arrow.prev { left: 14px; }
.slider-arrow.next { right: 14px; }

/* DOTS */
.slider-dots {
  position: absolute;
  bottom: 14px;
  left: 50%;
  transform: translateX(-50%);
  z-index: 10;
  display: flex;
  gap: 7px;
  align-items: center;
}
.slider-dot {
  height: 7px;
  border-radius: 4px;
  background: rgba(255,255,255,.5);
  cursor: pointer;
  transition: all .35s ease;
  width: 7px;
  border: none;
  padding: 0;
}
.slider-dot.active {
  background: #fff;
  width: 22px;
}

/* ══════════════════════════════════════════════════════
   BROWSE BY CATEGORY
══════════════════════════════════════════════════════ */
.home-wrap { max-width: 1400px; margin: 0 auto; padding: 0 40px 60px; }

.browse-label {
  font-size: .72rem;
  font-weight: 700;
  letter-spacing: .1em;
  text-transform: uppercase;
  color: var(--gray-400);
  margin: 28px 0 14px;
}

.browse-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
  margin-bottom: 36px;
}
@media (max-width: 800px) { .browse-grid { grid-template-columns: repeat(2,1fr); } }
@media (max-width: 480px) { .browse-grid { grid-template-columns: repeat(2,1fr); gap: 10px; } }

.browse-card {
  background: var(--white);
  border: 1.5px solid var(--gray-200);
  border-radius: var(--radius-lg);
  padding: 20px 18px;
  display: flex;
  align-items: center;
  gap: 14px;
  cursor: pointer;
  text-decoration: none;
  color: inherit;
  transition: border-color .2s, transform .2s, box-shadow .2s;
}
.browse-card:hover {
  border-color: var(--primary);
  transform: translateY(-3px);
  box-shadow: 0 8px 24px rgba(13,159,110,.12);
}
.browse-icon-wrap {
  width: 52px;
  height: 52px;
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 1.4rem;
}
.browse-icon-wrap img {
  width: 28px;
  height: 28px;
  object-fit: contain;
}
.browse-card-text { flex: 1; min-width: 0; }
.browse-card-label { font-size: .92rem; font-weight: 700; color: var(--dark); margin-bottom: 2px; }
.browse-card-sub   { font-size: .76rem; color: var(--gray-500); }
.browse-card-arrow { font-size: .9rem; color: var(--primary); font-weight: 700; flex-shrink: 0; }

/* ══════════════════════════════════════════════════════
   FEATURED PROPERTIES — same grid as before
══════════════════════════════════════════════════════ */
.feat-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}
.feat-header h2 { font-size: 1.4rem; font-weight: 800; color: var(--dark); }
.feat-header a   { font-size: .88rem; color: var(--primary); font-weight: 600; text-decoration: none; }
.feat-header a:hover { text-decoration: underline; }

/* wishlist heart icon img inside button */
.wishlist-btn img { width: 16px; height: 16px; }
</style>

<?php
// Badge colours per type
$typeBadge = [
  'villa'      => 'background:#dbeafe;color:#1d4ed8',
  'apartment'  => 'background:#dcfce7;color:#15803d',
  'house'      => 'background:#fce7f3;color:#be185d',
  'commercial' => 'background:#fef3c7;color:#b45309',
  'land'       => 'background:#f0fdf4;color:#166534',
];
?>

<!-- ══ HERO SLIDER ══ -->
<div class="hero-slider-wrap" id="heroSlider">

  <!-- Slides -->
  <div class="hero-track" id="heroTrack">
    <?php if (empty($sliderProps)): ?>
      <div class="hero-slide">
        <img src="https://images.unsplash.com/photo-1570129477492-45c003edd2be?w=1200&q=80" alt="Real Estate" />
        <div class="slide-left">
          <div class="slide-type-badge" style="background:#dcfce7;color:#15803d;">Property</div>
          <div class="slide-title">Find Your Dream Home</div>
          <div class="slide-loc">📍 Dhaka, Bangladesh</div>
          <a href="/realestate/buy.php" class="slide-view-btn">Browse Properties →</a>
        </div>
      </div>
    <?php else: ?>
      <?php foreach ($sliderProps as $sp):
        $pfx    = $imgPrefix[$sp['type']] ?? 'h';
        $spImg  = !empty($sp['image']) ? $sp['image'] : "/realestate/assets/images/{$pfx}1.jpg";
        $bStyle = $typeBadge[$sp['type']] ?? 'background:#f3f4f6;color:#374151';
      ?>
      <div class="hero-slide">
        <img src="<?= e($spImg) ?>"
             alt="<?= e($sp['title']) ?>"
             onerror="this.src='https://images.unsplash.com/photo-1570129477492-45c003edd2be?w=1200&q=80'" />

        <!-- LEFT -->
        <div class="slide-left">
          <div class="slide-type-badge" style="<?= $bStyle ?>"><?= ucfirst(e($sp['type'])) ?></div>
          <div class="slide-title"><?= e($sp['title']) ?></div>
          <div class="slide-loc">
            <span>📍</span> <?= e($sp['city'] . ', ' . $sp['state']) ?>
          </div>
          <a href="/realestate/property-detail.php?id=<?= $sp['id'] ?>" class="slide-view-btn">
            View Details →
          </a>
        </div>

        <!-- RIGHT -->
        <div class="slide-right">
          <div class="slide-price"><?= formatPrice((float)$sp['price']) ?></div>
          <div class="slide-pills">
            <?php if ($sp['bedrooms']): ?>
              <span class="slide-pill">
                <img src="/realestate/assets/icons/home.svg" style="width:12px;height:12px;filter:brightness(0) invert(1);" alt="" onerror="this.outerHTML='🛏'" />
                <?= (int)$sp['bedrooms'] ?> Beds
              </span>
            <?php endif; ?>
            <?php if ($sp['bathrooms']): ?>
              <span class="slide-pill">
                <img src="/realestate/assets/icons/build.svg" style="width:12px;height:12px;filter:brightness(0) invert(1);" alt="" onerror="this.outerHTML='🚿'" />
                <?= (int)$sp['bathrooms'] ?> Baths
              </span>
            <?php endif; ?>
            <?php if ($sp['area']): ?>
              <span class="slide-pill">
                <img src="/realestate/assets/icons/property.svg" style="width:12px;height:12px;filter:brightness(0) invert(1);" alt="" onerror="this.outerHTML='📐'" />
                <?= number_format((int)$sp['area']) ?> sqft
              </span>
            <?php endif; ?>
            <span class="slide-pill green">
              <img src="/realestate/assets/icons/check.svg" style="width:12px;height:12px;filter:brightness(0) invert(1);" alt="" onerror="this.outerHTML='✅'" />
              <?= ucfirst(e($sp['status'])) ?>
            </span>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Arrows -->
  <button class="slider-arrow prev" id="sliderPrev" aria-label="Previous">&#8592;</button>
  <button class="slider-arrow next" id="sliderNext" aria-label="Next">&#8594;</button>

  <!-- Dots -->
  <div class="slider-dots" id="sliderDots">
    <?php $total = max(1, count($sliderProps)); ?>
    <?php for ($i = 0; $i < $total; $i++): ?>
      <button class="slider-dot <?= $i===0?'active':'' ?>" data-idx="<?= $i ?>" aria-label="Slide <?= $i+1 ?>"></button>
    <?php endfor; ?>
  </div>
</div><!-- /hero-slider-wrap -->

<!-- ══ BROWSE BY CATEGORY ══ -->
<div class="home-wrap">

  <div class="browse-label">Browse by Category</div>

  <div class="browse-grid">
    <a href="/realestate/buy.php" class="browse-card">
      <div class="browse-icon-wrap" style="background:#dcfce7;">
        <img src="/realestate/assets/icons/home.svg" alt="Buy"
             onerror="this.outerHTML='<span style=font-size:1.5rem>🏠</span>'" />
      </div>
      <div class="browse-card-text">
        <div class="browse-card-label">Buy Property</div>
        <div class="browse-card-sub">Find your dream home</div>
      </div>
      <span class="browse-card-arrow">›</span>
    </a>

    <a href="/realestate/sell.php" class="browse-card">
      <div class="browse-icon-wrap" style="background:#fef3c7;">
        <img src="/realestate/assets/icons/sell.svg" alt="Sell"
             onerror="this.outerHTML='<span style=font-size:1.5rem>🏗</span>'" />
      </div>
      <div class="browse-card-text">
        <div class="browse-card-label">Sell Property</div>
        <div class="browse-card-sub">List &amp; reach buyers</div>
      </div>
      <span class="browse-card-arrow">›</span>
    </a>

    <a href="/realestate/development.php" class="browse-card">
      <div class="browse-icon-wrap" style="background:#fce7f3;">
        <img src="/realestate/assets/icons/build.svg" alt="Development"
             onerror="this.outerHTML='<span style=font-size:1.5rem>🏚</span>'" />
      </div>
      <div class="browse-card-text">
        <div class="browse-card-label">Development</div>
        <div class="browse-card-sub">Construction &amp; renovation</div>
      </div>
      <span class="browse-card-arrow">›</span>
    </a>

    <a href="/realestate/invest.php" class="browse-card">
      <div class="browse-icon-wrap" style="background:#ede9fe;">
        <img src="/realestate/assets/icons/invest.svg" alt="Invest"
             onerror="this.outerHTML='<span style=font-size:1.5rem>📈</span>'" />
      </div>
      <div class="browse-card-text">
        <div class="browse-card-label">Invest</div>
        <div class="browse-card-sub">Hotel shares &amp; ROI</div>
      </div>
      <span class="browse-card-arrow">›</span>
    </a>
  </div>

  <!-- ══ FEATURED PROPERTIES ══ -->
  <div class="feat-header">
    <h2>Featured Properties</h2>
    <a href="/realestate/buy.php">View All ›</a>
  </div>

  <div class="property-grid">
    <?php foreach ($featuredProps as $p):
      $pfx      = $imgPrefix[$p['type']] ?? 'h';
      $propImg  = !empty($p['image']) ? $p['image'] : "/realestate/assets/images/{$pfx}1.jpg";
      $badgeCls = 'badge-' . $p['type'];
      $wished   = in_array((int)$p['id'], $wishedIds);
    ?>
    <div class="property-card"
         onclick="window.location.href='/realestate/property-detail.php?id=<?= $p['id'] ?>'"
         style="cursor:pointer;">
      <div class="property-img-wrap">
        <img src="<?= e($propImg) ?>"
             alt="<?= e($p['title']) ?>"
             loading="lazy"
             onerror="this.src='https://images.unsplash.com/photo-1570129477492-45c003edd2be?w=600&q=80'" />
        <span class="prop-badge <?= $badgeCls ?>"><?= ucfirst(e($p['type'])) ?></span>
        <span class="status-badge"><?= ucfirst(e($p['status'])) ?></span>
        <button class="wishlist-btn <?= $wished?'active':'' ?>"
                onclick="toggleWishlist(event,<?= $p['id'] ?>,this)"
                title="<?= $wished?'Remove from':'Add to' ?> wishlist">
          <?php if ($wished): ?>
            <img src="/realestate/assets/icons/wishlist.svg" style="width:16px;height:16px;" alt="♥" onerror="this.outerHTML='❤️'" />
          <?php else: ?>
            <img src="/realestate/assets/icons/heart.svg" style="width:16px;height:16px;opacity:.5;" alt="♡" onerror="this.outerHTML='🤍'" />
          <?php endif; ?>
        </button>
      </div>
      <div class="property-info">
        <div class="property-name"><?= e($p['title']) ?></div>
        <div class="property-location">📍 <?= e($p['city'] . ', ' . $p['state']) ?></div>
        <div class="property-price"><?= formatPrice((float)$p['price']) ?></div>
        <div class="property-meta">
          <?php if ($p['bedrooms']): ?>
            <span class="prop-meta-item">🛏 <?= (int)$p['bedrooms'] ?> Beds</span>
          <?php endif; ?>
          <?php if ($p['bathrooms']): ?>
            <span class="prop-meta-item">🚿 <?= (int)$p['bathrooms'] ?> Baths</span>
          <?php endif; ?>
          <?php if ($p['area']): ?>
            <span class="prop-meta-item">📐 <?= number_format((int)$p['area']) ?> sqft</span>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

</div><!-- /home-wrap -->

<?php
$slideCount = max(1, count($sliderProps));
$extraJs = <<<JS
<script>
(function() {
  var TOTAL   = {$slideCount};
  var DELAY   = 3500;
  var cur     = 0;
  var timer   = null;
  var paused  = false;
  var startX  = 0;

  var track  = document.getElementById('heroTrack');
  var dotsEl = document.querySelectorAll('.slider-dot');
  var prevBtn = document.getElementById('sliderPrev');
  var nextBtn = document.getElementById('sliderNext');
  var wrap   = document.getElementById('heroSlider');

  function goTo(idx) {
    if (TOTAL <= 1) return;
    cur = (idx + TOTAL) % TOTAL;
    track.style.transform = 'translateX(-' + (cur * 100) + '%)';
    dotsEl.forEach(function(d, i) {
      d.classList.toggle('active', i === cur);
    });
  }

  function next() { goTo(cur + 1); }
  function prev() { goTo(cur - 1); }

  function startTimer() {
    clearInterval(timer);
    if (TOTAL > 1) timer = setInterval(function() { if (!paused) next(); }, DELAY);
  }

  // Arrow buttons
  if (prevBtn) prevBtn.addEventListener('click', function() { prev(); startTimer(); });
  if (nextBtn) nextBtn.addEventListener('click', function() { next(); startTimer(); });

  // Dots
  dotsEl.forEach(function(d) {
    d.addEventListener('click', function() { goTo(+this.dataset.idx); startTimer(); });
  });

  // Pause on hover
  if (wrap) {
    wrap.addEventListener('mouseenter', function() { paused = true; });
    wrap.addEventListener('mouseleave', function() { paused = false; });
  }

  // Touch / swipe
  if (wrap) {
    wrap.addEventListener('touchstart', function(e) { startX = e.touches[0].clientX; }, {passive:true});
    wrap.addEventListener('touchend',   function(e) {
      var dx = e.changedTouches[0].clientX - startX;
      if (Math.abs(dx) > 40) { dx < 0 ? next() : prev(); startTimer(); }
    }, {passive:true});
  }

  startTimer();
})();

/* ── Wishlist toggle ── */
function toggleWishlist(e, propId, btn) {
  e.stopPropagation();
  fetch('/realestate/api/wishlist.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({property_id: propId})
  })
  .then(function(r){ return r.json(); })
  .then(function(data) {
    if (data.action === 'added') {
      btn.classList.add('active');
      btn.innerHTML = '<img src="/realestate/assets/icons/wishlist.svg" style="width:16px;height:16px;" alt="♥" onerror="this.outerHTML=\'❤️\'" />';
      showToast('Added to wishlist!', 'success');
    } else {
      btn.classList.remove('active');
      btn.innerHTML = '<img src="/realestate/assets/icons/heart.svg" style="width:16px;height:16px;opacity:.5;" alt="♡" onerror="this.outerHTML=\'🤍\'" />';
      showToast('Removed from wishlist');
    }
  })
  .catch(function(){ showToast('Please log in first', 'error'); });
}
</script>
JS;
require 'includes/footer.php';
?>
