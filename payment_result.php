<?php
// payment_result.php – what the visitor sees after checkout (success, failed or cancelled)
require 'config.php';
require 'includes/payments.php';

$tran = (string)($_GET['t'] ?? '');
if (!isLoggedIn()) {          // details are private; send them to sign in and come back
    flash('error', 'Sign in to see your payment.');
    redirect('auth.php?redirect=' . urlencode('payment_result.php?t=' . $tran));
}
$s = db()->prepare('SELECT a.*, p.title FROM appointments a JOIN properties p ON p.id = a.property_id WHERE a.tran_id = ? AND a.user_id = ?');
$s->execute([$tran, $_SESSION['user_id']]);
$a = $s->fetch();
if (!$a) { flash('error', 'Payment not found.'); redirect('payments.php'); }

$state = $a['payment_status'];
$pageTitle = $state === 'paid' ? 'Payment received' : 'Payment ' . $state;
require 'includes/header.php';
?>
<section class="wrap section-sm" style="max-width:620px">
  <div class="panel result-card result-<?= e($state) ?>">
    <div class="result-icon" aria-hidden="true"><?= icon($state === 'paid' ? 'check' : ($state === 'pending' ? 'clock' : 'x'), 30) ?></div>
    <?php if ($state === 'paid'): ?>
      <h1 class="display-sm">Visit booked</h1>
      <p class="muted" style="margin-top:8px">We received <?= formatPrice((float)$a['amount']) ?>. The owner of <strong><?= e($a['title']) ?></strong> will confirm a time for <?= date('l, j F', strtotime($a['visit_date'])) ?>.</p>
      <dl class="kv" style="margin-top:22px">
        <div><dt>Invoice</dt><dd class="num"><?= e($a['invoice_no']) ?></dd></div>
        <div><dt>Transaction</dt><dd class="num small"><?= e($a['tran_id']) ?></dd></div>
        <div><dt>Paid with</dt><dd><?= $a['gateway'] === 'demo' ? 'Demo checkout' : e($a['card_type'] ?: 'SSLCommerz') ?></dd></div>
      </dl>
      <div class="row wrap-row" style="gap:10px;margin-top:24px">
        <a class="btn btn-primary" href="<?= url('invoice.php?id=' . (int)$a['id']) ?>"><?= icon('doc', 16) ?> View invoice</a>
        <a class="btn btn-ghost" href="<?= url('payments.php') ?>">All payments</a>
      </div>
    <?php elseif ($state === 'pending'): ?>
      <h1 class="display-sm">Checking your payment…</h1>
      <p class="muted" style="margin-top:8px">We haven't had confirmation from SSLCommerz yet. This page will show the result once it arrives – refresh in a minute. You have not been charged twice.</p>
      <div class="row" style="gap:10px;margin-top:24px"><a class="btn btn-primary" href="<?= url('payment_result.php?t=' . urlencode($tran)) ?>">Refresh</a><a class="btn btn-ghost" href="<?= url('payments.php') ?>">My payments</a></div>
    <?php else: ?>
      <h1 class="display-sm">Payment <?= $state === 'cancelled' ? 'cancelled' : 'didn\'t go through' ?></h1>
      <p class="muted" style="margin-top:8px">No money was taken. You can try again whenever you like.</p>
      <div class="row" style="gap:10px;margin-top:24px"><a class="btn btn-primary" href="<?= url('book.php?id=' . (int)$a['property_id']) ?>">Try again</a><a class="btn btn-ghost" href="<?= url('property-detail.php?id=' . (int)$a['property_id']) ?>">Back to property</a></div>
    <?php endif; ?>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
