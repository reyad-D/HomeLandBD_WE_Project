<?php
// payments.php – the user's visit bookings and booking-fee payments
require 'config.php';
requireLogin();

$s = db()->prepare('SELECT a.*, p.title, p.city, p.image, p.type FROM appointments a JOIN properties p ON p.id = a.property_id
                    WHERE a.user_id = ? ORDER BY a.created_at DESC');
$s->execute([$_SESSION['user_id']]);
$rows = $s->fetchAll();
$paid = array_sum(array_map(fn($r) => $r['payment_status'] === 'paid' ? (float)$r['amount'] : 0, $rows));

$pageTitle = 'Payments';
require 'includes/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('home.php') ?>">Dashboard</a><?= icon('chev-r', 14) ?><span>Payments</span></div>
    <h1 data-words>Visits &amp; payments</h1>
    <p class="lede">Every visit you've booked, what you paid, and your invoices.</p>
  </div>
</section>
<section class="wrap section-sm">
  <div class="stat-row" style="margin-bottom:28px">
    <div class="stat"><div class="k">Bookings</div><div class="v num"><?= count($rows) ?></div></div>
    <div class="stat"><div class="k">Paid</div><div class="v num"><?= formatPrice($paid) ?></div></div>
    <div class="stat"><div class="k">Upcoming visits</div><div class="v num"><?= count(array_filter($rows, fn($r) => $r['payment_status'] === 'paid' && $r['visit_status'] !== 'cancelled' && $r['visit_date'] >= date('Y-m-d'))) ?></div></div>
  </div>
  <div class="panel">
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
