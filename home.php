<?php
// home.php – signed-in member dashboard (guests see the landing page instead)
require 'config.php';
if (!isLoggedIn()) redirect('index.php');
$me  = currentUser();
if (!$me) redirect('auth.php');
$uid = (int)$me['id'];

$c = db()->prepare("
    SELECT
      (SELECT COUNT(*) FROM properties WHERE user_id = ?) AS listings,
      (SELECT COUNT(*) FROM wishlist WHERE user_id = ?) AS saved,
      (SELECT COALESCE(SUM(total_amount),0) FROM investments WHERE user_id = ? AND payment_status <> 'failed') AS invested,
      (SELECT COUNT(*) FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE p.user_id = ? AND i.status = 'new') AS new_inq,
      (SELECT COUNT(*) FROM development_requests WHERE user_id = ?) AS dev");
$c->execute([$uid, $uid, $uid, $uid, $uid]);
$c = $c->fetch();

// Recent activity across the member's account
try {
    $act = db()->prepare("
        (SELECT 'enquiry' k, CONCAT(SUBSTRING_INDEX(i.name, ' ', 1), ' asked about ', LEFT(p.title, 40)) t, i.created_at w, CONCAT('profile.php#enquiries') href FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE p.user_id = ?)
        UNION ALL
        (SELECT 'invest', CONCAT('Reserved ', i.shares, ' shares in ', h.name, ' (', i.payment_status, ')'), i.created_at, CONCAT('hotel-detail.php?id=', h.id) FROM investments i JOIN hotels h ON h.id = i.hotel_id WHERE i.user_id = ?)
        UNION ALL
        (SELECT 'saved', CONCAT('Saved ', LEFT(p.title, 44)), w.created_at, CONCAT('property-detail.php?id=', p.id) FROM wishlist w JOIN properties p ON p.id = w.property_id WHERE w.user_id = ?)
        UNION ALL
        (SELECT 'listed', CONCAT('Listed ', LEFT(title, 44)), created_at, CONCAT('property-detail.php?id=', id) FROM properties WHERE user_id = ?)
        UNION ALL
        (SELECT 'dev', CONCAT('Development request: ', LEFT(title, 40)), created_at, 'development.php?tab=mine' FROM development_requests WHERE user_id = ?)
        UNION ALL
        (SELECT 'visit', CONCAT('Visit booked: ', LEFT(p.title, 40), ' on ', DATE_FORMAT(a.visit_date, '%e %b')), COALESCE(a.paid_at, a.created_at), 'payments.php' FROM appointments a JOIN properties p ON p.id = a.property_id WHERE a.user_id = ? AND a.payment_status = 'paid')
        ORDER BY w DESC LIMIT 7");
    $act->execute([$uid, $uid, $uid, $uid, $uid, $uid]);
} catch (PDOException $e) {   // appointments table not reachable yet (update 004 not applied or not granted)
    $act = db()->prepare("
        (SELECT 'enquiry' k, CONCAT(SUBSTRING_INDEX(i.name, ' ', 1), ' asked about ', LEFT(p.title, 40)) t, i.created_at w, CONCAT('profile.php#enquiries') href FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE p.user_id = ?)
        UNION ALL
        (SELECT 'invest', CONCAT('Reserved ', i.shares, ' shares in ', h.name, ' (', i.payment_status, ')'), i.created_at, CONCAT('hotel-detail.php?id=', h.id) FROM investments i JOIN hotels h ON h.id = i.hotel_id WHERE i.user_id = ?)
        UNION ALL
        (SELECT 'saved', CONCAT('Saved ', LEFT(p.title, 44)), w.created_at, CONCAT('property-detail.php?id=', p.id) FROM wishlist w JOIN properties p ON p.id = w.property_id WHERE w.user_id = ?)
        UNION ALL
        (SELECT 'listed', CONCAT('Listed ', LEFT(title, 44)), created_at, CONCAT('property-detail.php?id=', id) FROM properties WHERE user_id = ?)
        UNION ALL
        (SELECT 'dev', CONCAT('Development request: ', LEFT(title, 40)), created_at, 'development.php?tab=mine' FROM development_requests WHERE user_id = ?)
    
        ORDER BY w DESC LIMIT 7");
    $act->execute([$uid, $uid, $uid, $uid, $uid]);
}
$activity = $act->fetchAll();
$actIcon = ['enquiry' => 'message', 'invest' => 'trend', 'saved' => 'heart', 'listed' => 'home', 'dev' => 'crane', 'visit' => 'calendar'];
$ago = function (string $ts): string {
    $d = time() - strtotime($ts);
    return $d < 3600 ? max(1, intdiv($d, 60)) . 'm ago' : ($d < 86400 ? intdiv($d, 3600) . 'h ago' : ($d < 604800 ? intdiv($d, 86400) . 'd ago' : date('j M', strtotime($ts))));
};

$featured = db()->query("SELECT * FROM properties WHERE status = 'available' ORDER BY featured DESC, created_at DESC LIMIT 6")->fetchAll();
$wished   = wished_ids();
$pick     = fn(string $type) => imageFor(['image' => null, 'type' => $type]);
$hour     = (int)date('G');
$greet    = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

$pageTitle  = 'Dashboard';
$activePage = 'home';
require 'includes/header.php';
?>
<section class="page-head" style="border:0;padding-bottom:20px">
  <div class="wrap">
    <p class="eyebrow"><?= date('l, j F') ?></p>
    <h1><?= $greet ?>, <em><?= e($me['first_name']) ?></em>.</h1>
    <p class="lede">What would you like to do today?</p>
  </div>
</section>

<section class="wrap">
  <div class="dash-grid">
    <?php foreach ([
      ['buy.php', 'Buy', 'Find property', $pick('villa')],
      ['sell.php', 'Sell', 'List property', $pick('house')],
      ['development.php', 'Development', 'Request or post', $pick('commercial')],
      ['invest.php', 'Invest', 'Hotel shares', $pick('hotel')],
    ] as $i => [$href, $t, $sub, $img]): ?>
      <a class="dash-card reveal reveal-d<?= $i ?>" href="<?= url($href) ?>">
        <img src="<?= e($img) ?>" alt="" loading="lazy">
        <span class="go"><?= icon('arrow-ur', 18) ?></span>
        <div><h3><?= $t ?></h3><span class="small"><?= $sub ?></span></div>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="stat-row">
    <a class="stat" href="<?= url('sell.php') ?>"><div class="k">My listings</div><div class="v num"><?= (int)$c['listings'] ?></div></a>
    <a class="stat" href="<?= url('wishlist.php') ?>"><div class="k">Saved</div><div class="v num"><?= (int)$c['saved'] ?></div></a>
    <a class="stat" href="<?= url('profile.php#investments') ?>"><div class="k">Invested</div><div class="v num"><?= shortPrice((float)$c['invested']) ?></div></a>
    <a class="stat" href="<?= url('profile.php#enquiries') ?>"><div class="k">New enquiries</div><div class="v num"><?= (int)$c['new_inq'] ?></div></a>
  </div>

  <div class="dash-two">
    <div class="panel">
      <div class="row between" style="margin-bottom:10px"><h3>Recent activity</h3><a href="<?= url('profile.php') ?>" class="text-link small">My profile <?= icon('arrow-r', 14) ?></a></div>
      <?php if (!$activity): ?>
        <p class="muted" style="padding:14px 0">Nothing yet. Save a property, list your own or reserve hotel shares and it will show here.</p>
      <?php else: ?>
        <ul class="activity">
          <?php foreach ($activity as $a): ?>
            <li class="reveal"><span class="a-ic"><?= icon($actIcon[$a['k']] ?? 'info', 16) ?></span><a class="a-t" href="<?= url($a['href']) ?>"><?= e($a['t']) ?></a><span class="a-when"><?= $ago($a['w']) ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
    <div class="panel" style="background:var(--forest);color:var(--paper);border-color:var(--forest);position:relative;overflow:hidden">
      <p class="eyebrow" style="color:var(--brass-2)">Account safety</p>
      <h3 style="font-size:1.6rem;margin:4px 0 12px">Your account is protected.</h3>
      <ul class="small" style="list-style:none;display:grid;gap:10px;opacity:.85;position:relative;z-index:1">
        <li><?= icon('check', 15) ?> Password stored with Argon2id hashing</li>
        <li><?= icon('check', 15) ?> Sign-in locked after repeated wrong passwords</li>
        <li><?= icon('check', 15) ?> Every form protected against cross-site attacks</li>
        <li><?= icon('check', 15) ?> Last sign-in: <?= $me['last_login_at'] ?? '' ? date('j M, g:i a', strtotime($me['last_login_at'])) : 'just now' ?></li>
      </ul>
      <a href="<?= url('profile.php#security') ?>" class="btn btn-light btn-sm" style="margin-top:20px;position:relative;z-index:1">Change password</a>
      <div style="position:absolute;right:-30px;bottom:-40px;width:240px;opacity:.18"><?= skyline_svg() ?></div>
    </div>
  </div>

  <div class="rail-head" style="margin-top:20px">
    <h2>Featured properties</h2>
    <a href="<?= url('buy.php') ?>" class="text-link">View all <?= icon('arrow-r', 16) ?></a>
  </div>
  <div class="cards">
    <?php foreach ($featured as $p) echo property_card($p, in_array((int)$p['id'], $wished, true), 'reveal'); ?>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
