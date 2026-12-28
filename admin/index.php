<?php
require '../config.php';
require 'admin_config.php';
requireAdmin();

$pdo = db();
$k = $pdo->query("SELECT
    (SELECT COUNT(*) FROM users) users,
    (SELECT COUNT(*) FROM users WHERE created_at > NOW() - INTERVAL 7 DAY) users_7,
    (SELECT COUNT(*) FROM properties WHERE status='available') live,
    (SELECT COUNT(*) FROM properties) props,
    (SELECT COALESCE(SUM(price),0) FROM properties WHERE status='available') listed_value,
    (SELECT COALESCE(SUM(total_amount),0) FROM investments WHERE payment_status='paid') collected,
    (SELECT COALESCE(SUM(total_amount),0) FROM investments WHERE payment_status='pending') pending_amt,
    (SELECT COUNT(*) FROM investments WHERE payment_status='pending') pending_inv,
    (SELECT COUNT(*) FROM inquiries WHERE status='new') new_inq,
    (SELECT COUNT(*) FROM development_requests WHERE status='pending') dev_pending,
    (SELECT COUNT(*) FROM login_attempts WHERE attempted_at > NOW() - INTERVAL 1 DAY) failed_24")->fetch();

// 14-day sign-ups for the sparkline
$days = [];
for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0;
foreach ($pdo->query("SELECT DATE(created_at) d, COUNT(*) n FROM users WHERE created_at > NOW() - INTERVAL 14 DAY GROUP BY d") as $r) if (isset($days[$r['d']])) $days[$r['d']] = (int)$r['n'];
$maxDay = max(1, max($days));

$byType  = $pdo->query("SELECT type, COUNT(*) n FROM properties GROUP BY type ORDER BY n DESC")->fetchAll();
$maxType = max(1, ...array_map(fn($r) => (int)$r['n'], $byType ?: [['n' => 1]]));
$byCity  = $pdo->query("SELECT city, COUNT(*) n FROM properties WHERE city <> '' GROUP BY city ORDER BY n DESC LIMIT 5")->fetchAll();
$hotels  = $pdo->query("SELECT name, sold_shares, total_shares, expected_roi FROM hotels ORDER BY sold_shares/total_shares DESC")->fetchAll();

$recentInv = $pdo->query("SELECT i.reference, i.total_amount, i.payment_status, i.created_at, u.first_name, u.last_name, h.name hotel
    FROM investments i JOIN users u ON u.id=i.user_id JOIN hotels h ON h.id=i.hotel_id ORDER BY i.created_at DESC LIMIT 6")->fetchAll();
$recentProps = $pdo->query("SELECT id, title, type, price, city, image, status, created_at FROM properties ORDER BY created_at DESC LIMIT 5")->fetchAll();
$activity = $pdo->query("SELECT l.action, l.target, l.created_at, a.name FROM audit_log l LEFT JOIN admin_users a ON a.id=l.admin_id ORDER BY l.id DESC LIMIT 7")->fetchAll();

$me = currentAdmin();
$secIssues = [];
if (empty($me['totp_enabled'])) $secIssues[] = ['Turn on two-factor for your account', 'twofa.php'];
if (str_starts_with(strtolower((string)$pdo->query('SELECT CURRENT_USER()')->fetchColumn()), 'root@')) $secIssues[] = ['Site connects to MySQL as root', 'security.php'];
if (DB_PASS === '') $secIssues[] = ['Database password is empty', 'security.php'];
if (migrations_pending()) $secIssues[] = ['Database update waiting', 'security.php'];

// sparkline path
$w = 260; $h = 56; $pts = []; $i = 0; $n = count($days);
foreach ($days as $v) { $pts[] = round($i / ($n - 1) * $w, 1) . ',' . round($h - 4 - $v / $maxDay * ($h - 10), 1); $i++; }
$spark = 'M' . implode(' L', $pts);

$hour = (int)date('G');
$pageTitle = 'Dashboard'; $activeMenu = 'dashboard';
require 'includes/header.php';
?>
<div class="dash-hello">
  <div>
    <p class="eyebrow-admin"><?= date('l, j F Y') ?></p>
    <h1 class="dash-title"><?= $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening') ?>, <?= e(explode(' ', $me['name'])[0]) ?>.</h1>
  </div>
  <div class="dash-quick">
    <a class="btn-admin btn-outline-admin" href="properties.php#add"><?= icon('plus', 15) ?> Add property</a>
    <a class="btn-admin btn-primary-admin" href="investments.php?status=pending"><?= icon('wallet', 15) ?> <?= (int)$k['pending_inv'] ?> payments to confirm</a>
  </div>
</div>

<div class="kpi-grid">
  <a class="kpi-card" href="users.php">
    <div class="kpi-top"><span class="kpi-label">Members</span><span class="kpi-ic"><?= icon('user', 16) ?></span></div>
    <div class="kpi-val" data-count="<?= (int)$k['users'] ?>"><?= number_format($k['users']) ?></div>
    <div class="kpi-foot"><span class="up">+<?= (int)$k['users_7'] ?></span> this week</div>
    <svg class="spark" viewBox="0 0 <?= $w ?> <?= $h ?>" preserveAspectRatio="none" aria-hidden="true"><path d="<?= $spark ?> L<?= $w ?>,<?= $h ?> L0,<?= $h ?> Z" class="spark-fill"/><path d="<?= $spark ?>" class="spark-line"/></svg>
  </a>
  <a class="kpi-card" href="properties.php">
    <div class="kpi-top"><span class="kpi-label">Live listings</span><span class="kpi-ic"><?= icon('home', 16) ?></span></div>
    <div class="kpi-val"><?= number_format($k['live']) ?></div>
    <div class="kpi-foot"><?= shortPrice((float)$k['listed_value']) ?> listed value</div>
  </a>
  <a class="kpi-card" href="investments.php">
    <div class="kpi-top"><span class="kpi-label">Collected</span><span class="kpi-ic"><?= icon('trend', 16) ?></span></div>
    <div class="kpi-val"><?= shortPrice((float)$k['collected']) ?></div>
    <div class="kpi-foot"><?= shortPrice((float)$k['pending_amt']) ?> awaiting payment</div>
  </a>
  <a class="kpi-card" href="inquiries.php">
    <div class="kpi-top"><span class="kpi-label">New enquiries</span><span class="kpi-ic"><?= icon('message', 16) ?></span></div>
    <div class="kpi-val"><?= number_format($k['new_inq']) ?></div>
    <div class="kpi-foot"><?= (int)$k['dev_pending'] ?> dev requests pending</div>
  </a>
</div>

<div class="dash-grid-admin">
  <div class="panel-admin">
    <div class="panel-head"><h3>Listings by type</h3><a href="properties.php" class="td-sub">All →</a></div>
    <div class="bars">
      <?php foreach ($byType as $r): ?>
        <div class="bar-row"><span class="bar-k"><?= e(ucfirst($r['type'])) ?></span><span class="bar"><i style="--w:<?= round($r['n'] / $maxType * 100) ?>%"></i></span><span class="bar-v"><?= (int)$r['n'] ?></span></div>
      <?php endforeach; ?>
    </div>
    <div class="panel-head" style="margin-top:22px"><h3>Top cities</h3></div>
    <div class="city-pills"><?php foreach ($byCity as $c): ?><span><?= e($c['city']) ?> <b><?= (int)$c['n'] ?></b></span><?php endforeach; ?></div>
  </div>

  <div class="panel-admin">
    <div class="panel-head"><h3>Hotel funding</h3><a href="hotels.php" class="td-sub">Manage →</a></div>
    <?php foreach ($hotels as $h): $p = $h['total_shares'] ? round($h['sold_shares'] / $h['total_shares'] * 100) : 0; ?>
      <div class="fund-row">
        <div class="ring" style="--p:<?= $p ?>"><span><?= $p ?>%</span></div>
        <div style="min-width:0"><div class="td-name"><?= e($h['name']) ?></div><div class="td-sub"><?= number_format($h['sold_shares']) ?> / <?= number_format($h['total_shares']) ?> shares · <?= (float)$h['expected_roi'] ?>% yield</div></div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="panel-admin sec-panel <?= $secIssues ? 'has-issues' : '' ?>">
    <div class="panel-head"><h3>Security</h3><?php if ($me['role'] === 'superadmin'): ?><a href="security.php" class="td-sub">Security Center →</a><?php endif; ?></div>
    <?php if (!$secIssues): ?>
      <div class="sec-ok"><?= icon('shield', 28) ?><div><div class="td-name">All key protections on</div><div class="td-sub">2FA active, limited DB user, schema current.</div></div></div>
    <?php else: foreach ($secIssues as [$t, $href]): ?>
      <a class="sec-issue" href="<?= $href ?>"><span class="dot"></span><?= e($t) ?><span class="go">→</span></a>
    <?php endforeach; endif; ?>
    <div class="td-sub" style="margin-top:14px">Failed sign-in attempts (24h): <strong><?= (int)$k['failed_24'] ?></strong></div>
  </div>
</div>

<div class="dash-grid-admin two">
  <div class="table-card">
    <div class="table-header"><div class="table-title">Latest investments</div><a href="investments.php" class="btn-admin btn-outline-admin btn-sm-admin">View all</a></div>
    <table><thead><tr><th>Investor</th><th>Hotel</th><th>Amount</th><th>Status</th></tr></thead><tbody>
      <?php if (!$recentInv): ?><tr><td colspan="4" class="empty-table">No investments yet.</td></tr><?php endif; ?>
      <?php foreach ($recentInv as $r): ?>
        <tr><td><div class="td-name"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></div><div class="td-sub"><?= e($r['reference']) ?></div></td>
          <td class="td-sub"><?= e($r['hotel']) ?></td><td><strong><?= shortPrice((float)$r['total_amount']) ?></strong></td>
          <td><span class="badge badge-<?= ['paid' => 'green', 'pending' => 'yellow', 'failed' => 'red', 'refunded' => 'gray'][$r['payment_status']] ?>"><?= e($r['payment_status']) ?></span></td></tr>
      <?php endforeach; ?>
    </tbody></table>
  </div>
  <div class="panel-admin">
    <div class="panel-head"><h3>Admin activity</h3><?php if ($me['role'] === 'superadmin'): ?><a href="audit.php" class="td-sub">Audit log →</a><?php endif; ?></div>
    <ul class="timeline">
      <?php foreach ($activity as $a): ?>
        <li class="<?= preg_match('/fail|denied|blocked|delete/', $a['action']) ? 'warn' : '' ?>"><span class="t-dot"></span><div><div class="td-name" style="font-weight:500"><?= e(ucfirst(str_replace('_', ' ', $a['action']))) ?> <span class="td-sub"><?= e((string)$a['target']) ?></span></div><div class="td-sub"><?= e($a['name'] ?? 'Unknown') ?> · <?= date('j M, g:i a', strtotime($a['created_at'])) ?></div></div></li>
      <?php endforeach; ?>
      <?php if (!$activity): ?><li class="td-sub">Nothing yet.</li><?php endif; ?>
    </ul>
  </div>
</div>

<div class="table-card">
  <div class="table-header"><div class="table-title">Newest listings</div><a href="properties.php" class="btn-admin btn-outline-admin btn-sm-admin">Manage</a></div>
  <table><thead><tr><th>Property</th><th>Type</th><th>City</th><th>Price</th><th>Status</th><th>Listed</th></tr></thead><tbody>
    <?php foreach ($recentProps as $p): ?>
      <tr><td><div style="display:flex;gap:12px;align-items:center"><img class="td-img" src="<?= e(imageFor($p)) ?>" alt="" loading="lazy"><a class="td-name" href="<?= url('property-detail.php?id=' . (int)$p['id']) ?>" target="_blank"><?= e(mb_strimwidth($p['title'], 0, 44, '…')) ?></a></div></td>
        <td class="td-sub"><?= e(ucfirst($p['type'])) ?></td><td class="td-sub"><?= e($p['city']) ?></td><td><strong><?= shortPrice((float)$p['price']) ?></strong></td>
        <td><span class="badge badge-<?= ['available' => 'green', 'pending' => 'yellow', 'sold'=>'red','archived'=>'gray'][$p['status']] ?>"><?= e($p['status']) ?></span></td>
        <td class="td-sub"><?= date('j M Y', strtotime($p['created_at'])) ?></td></tr>
    <?php endforeach; ?>
  </tbody></table>
</div>
<?php require 'includes/footer.php'; ?>
