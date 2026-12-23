<?php
require 'config.php';
$n = db()->query("SELECT (SELECT COUNT(*) FROM properties) p, (SELECT COUNT(*) FROM hotels) h, (SELECT COUNT(DISTINCT city) FROM properties) c, (SELECT COUNT(*) FROM users) u")->fetch();
$pageTitle  = 'About';
$activePage = 'about';
require 'includes/header.php';
?>
<section class="page-head" style="border:0;padding-bottom:0">
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><?= icon('chev-r', 14) ?><span>About</span></div>
    <p class="eyebrow">About HomeLandBD</p>
    <h1 style="max-width:18ch">Buy, sell, develop and invest – <em>all in one place.</em></h1>
  </div>
</section>

<section class="section-sm">
  <div class="wrap grid g-2" style="gap:60px;align-items:start">
    <p class="lede reveal" style="font-size:1.3rem;font-family:var(--f-display);line-height:1.45;color:var(--ink)">Our mission is to make real estate accessible, transparent and simple for everyone in Bangladesh – whether you are a first-time homebuyer, a seasoned investor or a property developer.</p>
    <div class="prose reveal reveal-d1">
      <p>Buying land or a flat is the biggest purchase most families ever make, yet it still runs on phone calls, brokers and guesswork. HomeLandBD puts the listing, the price and the owner in one place, so you can compare honestly before you visit.</p>
      <p style="margin-top:16px">It started as a university web-engineering project and is maintained as a portfolio piece. Listings and figures on this site are sample data.</p>
    </div>
  </div>
</section>

<section class="strip" style="border-top:1px solid var(--line)">
  <div class="wrap">
    <div class="cell"><div class="v num"><?= (int)$n['p'] ?></div><div class="k">Properties listed</div></div>
    <div class="cell"><div class="v num"><?= (int)$n['u'] ?></div><div class="k">Registered members</div></div>
    <div class="cell"><div class="v num"><?= (int)$n['h'] ?></div><div class="k">Hotels open to investors</div></div>
    <div class="cell"><div class="v num">4</div><div class="k">Core services</div></div>
  </div>
</section>

<!-- CORE SERVICES -->
<section class="section">
  <div class="wrap">
    <p class="eyebrow">Our core services</p>
    <h2 style="max-width:22ch;margin-bottom:40px">Everything you need for your real estate journey.</h2>
    <div class="svc-cards">
      <?php foreach ([
        ['home', 'Buy property', 'buy.php', 'Browse verified listings across Bangladesh. Find a home, an investment flat or commercial space with search filters and full property details.', ['Advanced filters', 'Verified listings', 'Property details', 'Contact owner']],
        ['plus', 'Sell property', 'sell.php', 'List your property and reach buyers directly. Upload photos, set your price and manage every listing and enquiry from one dashboard.', ['Easy listing', 'Photo upload', 'Reach buyers', 'Manage listings']],
        ['crane', 'Property development', 'development.php', 'Connect with developers and construction services. Submit requests, browse active projects and find partners for building, renovation and design.', ['Construction', 'Renovation', 'Interior design', 'Solar & green', 'Architecture']],
        ['trend', 'Hotel investment', 'invest.php', 'Earn passive income by owning shares in operating hotels. Compare offerings, estimate returns with the calculator and track your holdings.', ['Hotel shares', 'Passive income', 'ROI calculator', 'Secure reservations']],
      ] as $i => [$ic, $t, $href, $d, $tags]): ?>
        <a class="svc-card reveal reveal-d<?= $i % 2 ?>" href="<?= url($href) ?>">
          <span class="svc-ic"><?= icon($ic, 24) ?></span>
          <div>
            <h3><?= $t ?></h3>
            <p class="muted" style="margin-top:8px"><?= $d ?></p>
            <div class="tags"><?php foreach ($tags as $tg): ?><span class="tag"><?= $tg ?></span><?php endforeach; ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- WHY CHOOSE -->
<section class="section" style="padding-top:0">
  <div class="wrap">
    <p class="eyebrow">Why choose HomeLandBD</p>
    <h2 style="max-width:20ch;margin-bottom:40px">Built differently, on purpose.</h2>
    <div class="why-grid">
      <?php foreach ([
        ['shield', 'Reviewed listings', 'Listings are checked by the team, and buyers can report anything that looks wrong.'],
        ['lock', 'Secure by design', 'Hashed passwords, protected forms, rate-limited logins and safe image uploads.'],
        ['phone', 'Mobile friendly', 'Designed for phones first, and just as comfortable on a tablet or a large screen.'],
        ['search', 'Smart search', 'Filter by city, type, price and bedrooms, and sort by price or size.'],
        ['user', 'Direct contact', 'Message owners and developers yourself – no broker in the middle.'],
        ['grid', 'Transparent data', 'Asking price, price per sqft, share availability and projected returns are always visible.'],
      ] as $i => [$ic, $t, $d]): ?>
        <div class="why reveal reveal-d<?= $i % 3 ?>"><span class="svc-ic"><?= icon($ic, 22) ?></span><h3><?= $t ?></h3><p><?= $d ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="section" style="padding-top:0">
  <div class="wrap">
    <p class="eyebrow">How it works</p>
    <h2 style="margin-bottom:40px">Get started in four steps.</h2>
    <div class="steps steps-4">
      <div class="step reveal"><div class="n">01</div><h3>Create an account</h3><p>Register free and set up your profile in under a minute.</p></div>
      <div class="step reveal reveal-d1"><div class="n">02</div><h3>Browse and search</h3><p>Explore properties, projects and hotel offerings with filters.</p></div>
      <div class="step reveal reveal-d2"><div class="n">03</div><h3>Connect and enquire</h3><p>Contact owners or developers directly from any page.</p></div>
      <div class="step reveal reveal-d3"><div class="n">04</div><h3>Close the deal</h3><p>Visit, check the documents and complete the transfer with confidence.</p></div>
    </div>
  </div>
</section>

<!-- BUILT BY -->
<section class="section-sm" style="padding-top:0">
  <div class="wrap">
    <a class="dev-card reveal" href="<?= url('developers.php') ?>">
      <img src="<?= asset('assets/img/reyad-sm.jpg') ?>" alt="Md. Zamirul Islam Reyad" width="120" height="160" loading="lazy">
      <div>
        <p class="eyebrow">Designed &amp; developed by</p>
        <h3>Md. Zamirul Islam Reyad</h3>
        <p class="muted">CSE graduate, Daffodil International University. Built the database, back end, admin panel and security for HomeLandBD.</p>
      </div>
      <span class="dev-card-go">Meet the developer <?= icon('arrow-r', 16) ?></span>
    </a>
  </div>
</section>

<section class="wrap">
  <div class="cta reveal">
    <div><p class="eyebrow">Ready to get started?</p><h2>Find something worth visiting this weekend.</h2></div>
    <div class="row wrap-row" style="justify-content:flex-end">
      <a class="btn btn-primary btn-lg" href="<?= url('buy.php') ?>">Browse properties</a>
      <a class="btn btn-ghost btn-lg" href="<?= url('invest.php') ?>">Start investing</a>
    </div>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
