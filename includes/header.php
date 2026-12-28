<?php
// includes/header.php
// Set before including:  $pageTitle, $activePage, optional $navOver (transparent hero nav), $metaDesc
$user   = currentUser();
$active = $activePage ?? '';
$links  = [
    'buy'    => ['buy.php', 'Buy'],
    'sell'   => ['sell.php', 'Sell'],
    'dev'    => ['development.php', 'Develop'],
    'invest' => ['invest.php', 'Invest'],
    'about'  => ['about.php', 'About'],
];
$successFlash = flash('success');
$errorFlash   = flash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(isset($pageTitle) ? "$pageTitle · " . SITE_NAME : SITE_NAME . ' · Property in Bangladesh') ?></title>
  <meta name="description" content="<?= e($metaDesc ?? 'Buy, sell, develop and invest in property across Bangladesh with HomeLandBD.') ?>">
  <meta name="csrf-token" content="<?= csrf_token() ?>">
  <meta name="base-url" content="<?= e(BASE_URL) ?>">
  <meta name="theme-color" content="#1e3a30">
  <link rel="icon" href="<?= asset('assets/img/favicon.svg') ?>" type="image/svg+xml">
  <link rel="apple-touch-icon" href="<?= asset('assets/img/apple-touch-icon.png') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..500;1,9..144,300..500&family=Instrument+Sans:wght@400;500;600&family=Hind+Siliguri:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('styles.css') ?>">
  <script nonce="<?= CSP_NONCE ?>">document.addEventListener('error',function(e){if(e.target&&e.target.tagName==='IMG')e.target.style.opacity='0'},true);</script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="sr-only" href="#main">Skip to content</a>

<header class="nav <?= !empty($navOver) ? 'nav-over' : '' ?>" id="nav">
  <div class="wrap nav-inner">
    <a href="<?= url('index.php') ?>" class="brand" aria-label="HomeLandBD home">
      <span class="brand-mark"><?= brand_svg() ?></span><span>HomeLand<b>BD</b></span>
    </a>
    <nav class="nav-links" aria-label="Main">
      <?php foreach ($links as $key => [$href, $label]): ?>
        <a href="<?= url($href) ?>" class="<?= $active === $key ? 'active' : '' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="nav-right">
      <?php if (empty($navOver)): ?>
      <form class="nav-search" action="<?= url('buy.php') ?>" method="get" role="search">
        <?= icon('search', 16) ?>
        <input type="search" name="q" placeholder="Search city or area" aria-label="Search properties" value="<?= e($_GET['q'] ?? '') ?>">
      </form>
      <?php endif; ?>
      <?php if ($user): ?>
        <?php $unread = unread_notifications((int)$user['id']); ?>
        <a href="<?= url('notifications.php') ?>" class="icon-btn bell" title="Notifications" aria-label="Notifications<?= $unread ? ', ' . $unread . ' unread' : '' ?>"><?= icon('bell', 18) ?><?php if ($unread): ?><span class="bell-dot"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?></a>
        <a href="<?= url('wishlist.php') ?>" class="icon-btn hide-sm" title="Saved properties" aria-label="Saved properties"><?= icon('heart', 18) ?></a>
        <div class="menu" data-menu>
          <button class="avatar<?= !empty($user['avatar']) ? ' has-photo' : '' ?>" aria-haspopup="true" aria-expanded="false" aria-label="Account menu"><?php if (!empty($user['avatar'])): ?><img src="<?= e(url($user['avatar'])) ?>" alt=""><?php else: ?><?= e(initials($user)) ?><?php endif; ?></button>
          <div class="menu-panel" role="menu">
            <div class="menu-head"><strong><?= e($user['first_name'] . ' ' . $user['last_name']) ?></strong><span><?= e($user['email']) ?></span></div>
            <a href="<?= url('home.php') ?>" role="menuitem"><?= icon('grid', 16) ?> Dashboard</a>
            <a href="<?= url('profile.php') ?>" role="menuitem"><?= icon('user', 16) ?> My profile</a>
            <a href="<?= url('wishlist.php') ?>" role="menuitem"><?= icon('heart', 16) ?> Saved properties</a>
            <a href="<?= url('sell.php') ?>" role="menuitem"><?= icon('plus', 16) ?> List a property</a>
            <a href="<?= url('profile.php#investments') ?>" role="menuitem"><?= icon('trend', 16) ?> My investments</a>
            <a href="<?= url('payments.php') ?>" role="menuitem"><?= icon('wallet', 16) ?> Visits &amp; payments</a>
            <a href="<?= url('notifications.php') ?>" role="menuitem"><?= icon('bell', 16) ?> Notifications<?= $unread ? ' <span class="menu-count">' . $unread . '</span>' : '' ?></a>
            <a href="<?= url('help.php') ?>" role="menuitem"><?= icon('help', 16) ?> Help</a>
            <form action="<?= url('logout.php') ?>" method="post"><?= csrf_field() ?>
              <button type="submit" class="danger" role="menuitem"><?= icon('logout', 16) ?> Sign out</button>
            </form>
          </div>
        </div>
      <?php else: ?>
        <a href="<?= url('auth.php') ?>" class="btn btn-ghost btn-sm hide-sm">Sign in</a>
        <a href="<?= url('sell.php') ?>" class="btn btn-primary btn-sm hide-sm">List property</a>
      <?php endif; ?>
      <button class="icon-btn nav-burger" id="burger" aria-label="Open menu" aria-controls="drawer"><?= icon('menu', 20) ?></button>
    </div>
  </div>
</header>

<div class="drawer-overlay" data-drawer-close></div>
<aside class="drawer" id="drawer" aria-label="Menu">
  <div class="drawer-top">
    <a href="<?= url('index.php') ?>" class="brand"><span class="brand-mark"><?= brand_svg() ?></span><span>HomeLand<b>BD</b></span></a>
    <button class="icon-btn" data-drawer-close aria-label="Close menu"><?= icon('x', 18) ?></button>
  </div>
  <nav>
    <a href="<?= url('index.php') ?>"><?= icon('home', 20) ?> Home</a>
    <a href="<?= url('buy.php') ?>" class="<?= $active==='buy'?'active':'' ?>"><?= icon('search', 20) ?> Buy property</a>
    <a href="<?= url('sell.php') ?>" class="<?= $active==='sell'?'active':'' ?>"><?= icon('plus', 20) ?> Sell property</a>
    <a href="<?= url('development.php') ?>" class="<?= $active==='dev'?'active':'' ?>"><?= icon('crane', 20) ?> Development</a>
    <a href="<?= url('invest.php') ?>" class="<?= $active==='invest'?'active':'' ?>"><?= icon('trend', 20) ?> Hotel investment</a>
    <div class="label">Account</div>
    <?php if ($user): ?>
      <a href="<?= url('home.php') ?>"><?= icon('grid', 20) ?> Dashboard</a>
      <a href="<?= url('profile.php') ?>"><?= icon('user', 20) ?> My profile</a>
      <a href="<?= url('wishlist.php') ?>" class="<?= $active==='wish'?'active':'' ?>"><?= icon('heart', 20) ?> Saved properties</a>
      <a href="<?= url('payments.php') ?>"><?= icon('wallet', 20) ?> Visits &amp; payments</a>
      <a href="<?= url('notifications.php') ?>"><?= icon('bell', 20) ?> Notifications</a>
    <?php endif; ?>
    <a href="<?= url('help.php') ?>"><?= icon('help', 20) ?> Help</a>
    <a href="<?= url('about.php') ?>" class="<?= $active==='about'?'active':'' ?>"><?= icon('info', 20) ?> About</a>
    <a href="<?= url('developers.php') ?>" class="<?= $active==='developers'?'active':'' ?>"><?= icon('code', 20) ?> Developer</a>
  </nav>
  <div class="drawer-foot">
    <?php if ($user): ?>
      <form action="<?= url('logout.php') ?>" method="post"><?= csrf_field() ?>
        <button class="btn btn-ghost btn-block" type="submit"><?= icon('logout', 16) ?> Sign out</button>
      </form>
    <?php else: ?>
      <a href="<?= url('auth.php') ?>" class="btn btn-primary btn-block">Sign in or create account</a>
    <?php endif; ?>
  </div>
</aside>

<?php if ($successFlash || $errorFlash): ?>
<script nonce="<?= CSP_NONCE ?>">window.__flash = <?= json_encode(['ok' => $successFlash, 'err' => $errorFlash], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<?php endif; ?>
<main id="main">
