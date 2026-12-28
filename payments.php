<?php
// payments.php – the user's visit bookings and booking-fee payments
require 'config.php';
require 'includes/payments.php';
requireLogin();
$uid = (int)$_SESSION['user_id'];

// ---- Owner answers a visit request on one of their own listings ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    deny_demo('payments.php#requests');
    $new = (string)($_POST['visit_status'] ?? '');
    $s = db()->prepare("SELECT a.*, p.title FROM appointments a JOIN properties p ON p.id = a.property_id
                        WHERE a.id = ? AND p.user_id = ? AND a.payment_status = 'paid'");
    $s->execute([(int)($_POST['id'] ?? 0), $uid]);
    $a = $s->fetch();
    if ($a && isset(visit_owner_steps($a['visit_status'])[$new]) && visit_set_status($a, $new)) {
        flash('success', 'Visit ' . $new . '. We\'ve told ' . $a['visitor_name'] . '.');
    } else {
        flash('error', 'That visit could not be changed. Refresh the page and try again.');
    }
    redirect('payments.php#requests');
}

$s = db()->prepare('SELECT a.*, p.title, p.city, p.image, p.type FROM appointments a JOIN properties p ON p.id = a.property_id
                    WHERE a.user_id = ? ORDER BY a.created_at DESC');
$s->execute([$_SESSION['user_id']]);
$rows = $s->fetchAll();
// Paid visits to my own listings, upcoming ones first
$r = db()->prepare("SELECT a.*, p.title FROM appointments a JOIN properties p ON p.id = a.property_id
                    WHERE p.user_id = ? AND a.payment_status = 'paid'
                    ORDER BY (a.visit_date >= CURDATE() AND a.visit_status IN ('requested','confirmed')) DESC, a.visit_date DESC LIMIT 100");
$r->execute([$uid]);
$requests = $r->fetchAll();
$paid = array_sum(array_map(fn($r) => $r['payment_status'] === 'paid' ? (float)$r['amount'] : 0, $rows));

$pageTitle = 'Payments';
require 'includes/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('home.php') ?>">Dashboard</a><?= icon('chev-r', 14) ?><span>Payments</span></div>
    <h1 data-words>Visits &amp; payments</h1>
    <p class="lede">Visits you've booked, requests on your own listings, and your invoices.</p>
  </div>
</section>
<section class="wrap section-sm">
  <div class="stat-row" style="margin-bottom:28px">
    <div class="stat"><div class="k">Bookings</div><div class="v num"><?= count($rows) ?></div></div>
    <div class="stat"><div class="k">Paid</div><div class="v num"><?= formatPrice($paid) ?></div></div>
    <div class="stat"><div class="k">Upcoming visits</div><div class="v num"><?= count(array_filter($rows, fn($r) => $r['payment_status'] === 'paid' && $r['visit_status'] !== 'cancelled' && $r['visit_date'] >= date('Y-m-d'))) ?></div></div>
  </div>
  <?php if ($requests): ?>
  <div class="panel" id="requests" style="margin-bottom:28px">
    <h3 style="margin-bottom:18px">Visits to your listings</h3>
    <?= demo_notice() ?>
    <div class="list-rows">
      <?php foreach ($requests as $q): $hide = is_demo_user(); ?>
        <div class="visit-row">
          <div>
            <div class="row wrap-row" style="gap:10px"><strong><?= e($hide ? first_name_only($q['visitor_name']) : $q['visitor_name']) ?></strong><?= status_badge($q['visit_status']) ?></div>
            <p class="small" style="margin-top:6px"><strong class="num"><?= date('l, j M Y', strtotime($q['visit_date'])) ?></strong> <span class="muted">· <a class="text-link" style="border:0" href="<?= url('property-detail.php?id=' . (int)$q['property_id']) ?>"><?= e(mb_strimwidth($q['title'], 0, 50, '…')) ?></a></span></p>
            <?php if (!$hide && $q['notes']): ?><p style="margin-top:8px"><?= nl2br(e($q['notes'])) ?></p><?php endif; ?>
            <p class="small" style="margin-top:8px"><?php if ($hide): ?><span class="muted">Phone number hidden</span><?php else: ?><a class="text-link" href="tel:<?= e($q['visitor_phone']) ?>"><?= icon('phone', 14) ?> <?= e($q['visitor_phone']) ?></a><?php endif; ?></p>
          </div>
          <?php if (!$hide && ($steps = visit_owner_steps($q['visit_status']))): ?>
          <div class="row wrap-row" style="gap:8px;align-self:start">
            <?php foreach ($steps as $to => $label): ?>
              <form method="post"<?= $to === 'cancelled' ? ' data-confirm="Cancel this visit? The visitor has already paid the booking fee."' : '' ?>><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$q['id'] ?>"><input type="hidden" name="visit_status" value="<?= $to ?>">
                <button class="btn btn-sm <?= $to === 'cancelled' ? 'btn-ghost' : 'btn-primary' ?>"><?= $label ?></button></form>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
  <div class="panel">
    <?php if ($requests): ?><h3 style="margin-bottom:18px">Your bookings</h3><?php endif; ?>
    <?php if (!$rows): ?>
      <p class="muted">No bookings yet. Open any property and choose <strong>Book a visit</strong>.</p>
      <a class="btn btn-primary" style="margin-top:16px" href="<?= url('buy.php') ?>">Browse properties</a>
    <?php else: ?>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Property</th><th>Visit</th><th>Amount</th><th>Payment</th><th>Visit status</th><th>Invoice</th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
          <tr>
            <td><a href="<?= url('property-detail.php?id=' . (int)$r['property_id']) ?>"><strong><?= e(mb_strimwidth($r['title'], 0, 44, '…')) ?></strong></a><div class="small muted"><?= e($r['city']) ?> · booked <?= date('j M Y', strtotime($r['created_at'])) ?></div></td>
            <td class="num"><?= date('j M Y', strtotime($r['visit_date'])) ?></td>
            <td class="num"><?= formatPrice((float)$r['amount']) ?><?= $r['gateway'] === 'demo' ? ' <span class="badge">demo</span>' : '' ?></td>
            <td><?= status_badge($r['payment_status']) ?></td>
            <td><?= $r['payment_status'] === 'paid' ? status_badge($r['visit_status']) : '<span class="muted small">–</span>' ?></td>
            <td><?php if ($r['payment_status'] === 'paid'): ?><a class="text-link small" href="<?= url('invoice.php?id=' . (int)$r['id']) ?>"><?= icon('doc', 14) ?> <?= e($r['invoice_no']) ?></a>
                <?php elseif ($r['payment_status'] === 'pending'): ?><a class="text-link small" href="<?= url('payment_result.php?t=' . urlencode($r['tran_id'])) ?>">Check status</a>
                <?php else: ?><a class="text-link small" href="<?= url('book.php?id=' . (int)$r['property_id']) ?>">Try again</a><?php endif; ?></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
