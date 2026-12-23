<?php
require 'config.php';

// ---- Live numbers from the database ----
$stats = db()->query("
    SELECT
      (SELECT COUNT(*) FROM properties WHERE status='available')                AS listings,
      (SELECT COUNT(DISTINCT city) FROM properties)                             AS cities,
      (SELECT COALESCE(ROUND(AVG(expected_roi),1),0) FROM hotels WHERE status='available') AS roi,
      (SELECT COUNT(*) FROM users)                                              AS members
")->fetch();

$featured = db()->query("
    SELECT * FROM properties WHERE status='available'
    ORDER BY featured DESC, created_at DESC LIMIT 8
")->fetchAll();

$cities = db()->query("
    SELECT city, COUNT(*) AS n,
           (SELECT image FROM properties p2 WHERE p2.city = p.city AND p2.image IS NOT NULL ORDER BY featured DESC, id LIMIT 1) AS image
    FROM properties p WHERE status='available' AND city <> ''
    GROUP BY city ORDER BY n DESC LIMIT 4
")->fetchAll();

$topHotel = db()->query("SELECT * FROM hotels WHERE status='available' ORDER BY expected_roi DESC LIMIT 1")->fetch();
$wished   = wished_ids();
$stackCards = array_slice($featured, 0, 3);

$heroImg = 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=2000&q=75&auto=format&fit=crop';

$pageTitle = null;
$navOver   = true;
$bodyClass = 'landing';
require 'includes/header.php';
?>

<!-- ================= HERO ================= -->
<section class="hero">
  <div class="hero-bg" data-hero-zoom><img src="<?= e($heroImg) ?>" alt="" fetchpriority="high"></div>
  <div class="wrap hero-inner">
    <div>
      <p class="eyebrow" style="color:var(--brass-2)">Dhaka · Chattogram · Sylhet · Rajshahi</p>
      <h1 data-split>
        <span class="line"><span>Find the address</span></span>
        <span class="line"><span>that fits the life</span></span>
        <span class="line"><span>you <em>want</em>.</span></span>
      </h1>
      <p class="lede reveal reveal-d2">Verified homes, land and commercial space across Bangladesh, plus a simple way to own a share of a working hotel.</p>

      <form class="hero-search reveal reveal-d3" action="<?= url('buy.php') ?>" method="get" role="search">
        <label class="seg-field"><?= icon('pin', 18) ?><input type="search" name="q" placeholder="City, area or project" aria-label="Location"></label>
        <label class="seg-field">
          <?= icon('home', 18) ?>
          <select name="type" aria-label="Property type">
            <option value="">Any type</option>
            <?php foreach (['apartment','house','villa','land','commercial'] as $t): ?><option value="<?= $t ?>"><?= ucfirst($t) ?></option><?php endforeach; ?>
          </select>
        </label>
        <button class="btn btn-primary" type="submit" data-magnetic><?= icon('search', 18) ?> Search</button>
      </form>

      <div class="hero-meta reveal reveal-d3">
        <div><b class="num" data-count="<?= (int)$stats['listings'] ?>"><?=  (int)$stats['listings'] ?></b>live listings</div>
        <div><b class="num" data-count="<?= (int)$stats['cities'] ?>"><?=  (int)$stats['cities'] ?></b>cities covered</div>
        <div><b class="num" data-count="<?= (float)$stats['roi'] ?>" data-suffix="%"><?=  (float)$stats['roi'] ?>%</b>avg. hotel yield</div>
      </div>
    </div>

    <!-- 3D floating listing cards -->
    <div class="stack3d" aria-hidden="true">
      <div class="scene" data-scene>
        <?php foreach ($stackCards as $i => $p): ?>
          <div class="float-card c<?= $i + 1 ?>">
            <div class="p-media"><img src="<?= e(imageFor($p)) ?>" alt=""><span class="fc-tag"><?= e($p['city']) ?></span></div>
            <div class="fc-body">
              <div class="p-title"><?= e(mb_strimwidth($p['title'], 0, 34, '…')) ?></div>
              <span class="p-price num"><?= shortPrice((float)$p['price']) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="hero-scroll" aria-hidden="true">Scroll<i></i></div>
</section>

<!-- ================= NUMBERS ================= -->
<section class="strip">
  <div class="wrap">
    <div class="cell reveal"><div class="v num" data-count="<?= (int)$stats['listings'] ?>"><?=  (int)$stats['listings'] ?></div><div class="k">Properties for sale right now</div></div>
    <div class="cell reveal reveal-d1"><div class="v num" data-count="<?= (int)$stats['members'] ?>"><?=  (int)$stats['members'] ?></div><div class="k">Registered members</div></div>
    <div class="cell reveal reveal-d2"><div class="v num">0%</div><div class="k">Buyer commission on listings</div></div>
    <div class="cell reveal reveal-d3"><div class="v num">24h</div><div class="k">Typical seller response time</div></div>
  </div>
</section>

<!-- ================= SERVICES: 3D stacking cards ================= -->
<section class="section stack-section">
  <div class="wrap">
    <div class="stack-intro reveal">
      <p class="eyebrow">What you can do here</p>
      <h2 data-words>One place for every step of owning property.</h2>
    </div>
    <div class="stack-cards" data-stack>
      <?php
      $svcs = [
        ['buy.php', 'Buy', 'Search apartments, family homes, land and commercial floors with real photos, clear prices and direct contact with the owner.', 'villa', ['Verified listings', 'Smart filters', 'Direct contact']],
        ['sell.php', 'Sell', 'List your property in a few minutes. Add photos, set your price and get enquiries straight to your dashboard.', 'house', ['Photo upload', 'Enquiry inbox', 'Mark as sold']],
        ['development.php', 'Develop', 'Own land but not the capital? Post a construction or joint-venture request and let developers come to you.', 'commercial', ['8 services', 'Documents', 'Express interest']],
        ['invest.php', 'Invest', 'Buy shares in operating hotels from ৳44,000 and track your expected yearly return.', 'hotel', ['Hotel shares', 'ROI calculator', 'Yearly payout']],
      ];
      foreach ($svcs as $i => [$href, $title, $text, $imgType, $chips]): ?>
        <a href="<?= url($href) ?>" class="stack-card" style="--i:<?= $i ?>">
          <div class="sc-body">
            <span class="sc-n">0<?= $i + 1 ?> / 04</span>
            <h3><?= $title ?></h3>
            <p><?= $text ?></p>
            <div class="tags"><?php foreach ($chips as $c): ?><span class="tag"><?= $c ?></span><?php endforeach; ?></div>
            <span class="btn btn-primary sc-cta">Explore <?= strtolower($title) ?> <?= icon('arrow-r', 18, 'ic-move') ?></span>
          </div>
          <div class="sc-media"><img src="<?= e(imageFor(['image' => null, 'type' => $imgType])) ?>" alt="" loading="lazy"></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= FEATURED: pinned horizontal gallery ================= -->
<section class="hscroll" data-hscroll>
  <div class="hscroll-pin">
    <div class="wrap hscroll-head">
      <div>
        <p class="eyebrow">Featured this week</p>
        <h2 data-words>Homes worth a closer look.</h2>
      </div>
      <div class="row">
        <span class="hscroll-count num"><b data-hs-current>01</b> / <?= str_pad((string)count($featured), 2, '0', STR_PAD_LEFT) ?></span>
        <a href="<?= url('buy.php') ?>" class="text-link">All properties <?= icon('arrow-r', 16) ?></a>
      </div>
    </div>
    <div class="hscroll-track" data-hs-track>
      <?php foreach ($featured as $p) echo property_card($p, in_array((int)$p['id'], $wished, true), 'tilt hs-item'); ?>
      <a class="hs-end" href="<?= url('buy.php') ?>"><span class="go"><?= icon('arrow-r', 26) ?></span><span class="serif">See all <?= (int)$stats['listings'] ?> properties</span></a>
    </div>
    <div class="wrap"><div class="hscroll-bar"><i data-hs-bar></i></div></div>
  </div>
</section>

<!-- ================= BUILD SCENE: the tower rises ================= -->
<?= build_scene() ?>

<!-- ================= INVEST BAND ================= -->
<?php if ($topHotel):
  $left = $topHotel['total_shares'] - $topHotel['sold_shares'];
  $pct  = $topHotel['total_shares'] ? round($topHotel['sold_shares'] / $topHotel['total_shares'] * 100) : 0; ?>
<section class="band section">
  <div class="band-bg" data-speed="0.12"><img src="<?= e(imageFor($topHotel, 'hotel')) ?>" alt="" loading="lazy"></div>
  <div class="wrap">
    <div class="reveal">
      <p class="eyebrow">Fractional hotel ownership</p>
      <h2 data-words>Own part of a hotel, not just a room for the night.</h2>
      <p class="lede" style="margin-top:18px">Each hotel is split into shares. Buy as few as one, receive your portion of the operating profit, and follow occupancy and returns from your profile.</p>
      <a href="<?= url('invest.php') ?>" class="btn btn-light btn-lg" style="margin-top:32px">See open hotels <?= icon('arrow-r', 18, 'ic-move') ?></a>
    </div>
    <div class="band-card reveal reveal-d2 tilt">
      <p class="small" style="opacity:.7">Highest expected yield</p>
      <h3 style="font-size:1.8rem;margin:6px 0 16px"><?= e($topHotel['name']) ?></h3>
      <div class="row-k"><span>Location</span><b><?= e($topHotel['location']) ?></b></div>
      <div class="row-k"><span>Price per share</span><b class="num"><?= formatPrice((float)$topHotel['price_per_share']) ?></b></div>
      <div class="row-k"><span>Expected yearly return</span><b class="num"><?= (float)$topHotel['expected_roi'] ?>%</b></div>
      <div class="row-k"><span>Shares left</span><b class="num"><?= number_format($left) ?></b></div>
      <div class="progress" style="margin-top:14px;background:rgba(250,247,242,.15)"><i style="width:<?= $pct ?>%;background:var(--brass-2)"></i></div>
      <p class="small" style="margin-top:8px;opacity:.7"><?= $pct ?>% already owned by investors</p>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ================= CITIES ================= -->
<?php if ($cities): ?>
<section class="section">
  <div class="wrap">
    <div class="rail-head">
      <div class="reveal"><p class="eyebrow">Browse by city</p><h2 data-words>Where people are buying.</h2></div>
    </div>
    <div class="cities">
      <?php foreach ($cities as $i => $c): ?>
        <a class="city reveal reveal-d<?= $i ?> tilt" href="<?= url('buy.php?q=' . urlencode($c['city'])) ?>">
          <img src="<?= e(imageFor(['image' => $c['image'], 'type' => 'house'])) ?>" alt="" loading="lazy">
          <span class="t"><span><strong><?= e($c['city']) ?></strong><span class="small"><?= (int)$c['n'] ?> listing<?= $c['n'] == 1 ? '' : 's' ?></span></span><?= icon('arrow-ur', 20) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ================= HOW IT WORKS ================= -->
<section class="section" style="padding-top:0">
  <div class="wrap">
    <div class="reveal" style="max-width:640px;margin-bottom:46px">
      <p class="eyebrow">How it works</p>
      <h2 data-words>Three steps, no middlemen.</h2>
    </div>
    <div class="steps">
      <div class="step reveal"><div class="n">01</div><h3>Create a free account</h3><p>Sign up with your email. Save properties, list your own and track everything from one profile.</p></div>
      <div class="step reveal reveal-d1"><div class="n">02</div><h3>Shortlist and enquire</h3><p>Filter by city, type and budget. Message the owner directly from any listing – no hidden fees.</p></div>
      <div class="step reveal reveal-d2"><div class="n">03</div><h3>Visit, agree, transfer</h3><p>Meet the owner, check the documents and complete the deed at the sub-registry office.</p></div>
    </div>
  </div>
</section>

<!-- ================= CTA ================= -->
<section class="section" style="padding-top:0">
  <div class="wrap">
    <div class="cta reveal">
      <div>
        <p class="eyebrow">Selling?</p>
        <h2>List your property today and reach serious buyers.</h2>
      </div>
      <div class="row wrap-row" style="justify-content:flex-end">
        <a href="<?= url('sell.php') ?>" class="btn btn-primary btn-lg" data-magnetic>List a property <?= icon('arrow-r', 18, 'ic-move') ?></a>
        <a href="<?= url('buy.php') ?>" class="btn btn-ghost btn-lg">Browse first</a>
      </div>
    </div>
  </div>
</section>

<?php require 'includes/footer.php'; ?>
