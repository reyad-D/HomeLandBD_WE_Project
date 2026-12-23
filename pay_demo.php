<?php
// pay_demo.php – stand-in checkout used only when no SSLCommerz keys are configured.
// Clearly labelled as a demo; no money moves. Disable with PAYMENT_DEMO=0.
require 'config.php';
require 'includes/payments.php';
requireLogin();
if (!payment_demo_allowed()) redirect('payments.php');

$tran = (string)($_GET['t'] ?? $_POST['t'] ?? '');
$s = db()->prepare("SELECT a.*, p.title FROM appointments a JOIN properties p ON p.id = a.property_id
                    WHERE a.tran_id = ? AND a.user_id = ? AND a.gateway = 'demo'");
$s->execute([$tran, $_SESSION['user_id']]);
$appt = $s->fetch();
if (!$appt) { flash('error', 'Payment not found.'); redirect('payments.php'); }
if ($appt['payment_status'] !== 'pending') redirect('payment_result.php?t=' . urlencode($tran));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $choice = $_POST['choice'] ?? '';
    if ($choice === 'pay')         payment_confirm($tran, 'DEMO-' . strtoupper(bin2hex(random_bytes(6))), 'demo');
    elseif ($choice === 'fail')    payment_close($tran, 'failed');
    else                           payment_close($tran, 'cancelled');
    redirect('payment_result.php?t=' . urlencode($tran));
}

$pageTitle = 'Demo checkout';
require 'includes/header.php';
?>
<section class="wrap section-sm" style="max-width:560px">
  <div class="panel demo-pay">
    <span class="badge badge-warn">Demo checkout · no real money</span>
    <h1 class="display-sm" style="margin-top:14px">Pay <?= formatPrice((float)$appt['amount']) ?></h1>
    <p class="muted" style="margin-top:8px">Visit booking for <strong><?= e($appt['title']) ?></strong> on <?= date('j M Y', strtotime($appt['visit_date'])) ?>.</p>
    <p class="small muted" style="margin-top:14px">On the live site this step is SSLCommerz. This site has no payment keys set, so this page simulates the result. Choose what should happen:</p>
    <form method="post" class="grid" style="gap:10px;margin-top:22px" data-once>
      <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($tran) ?>">
      <button class="btn btn-primary btn-lg btn-block" name="choice" value="pay"><?= icon('check', 17) ?> Simulate successful payment</button>
      <button class="btn btn-ghost btn-block" name="choice" value="fail">Simulate a failed payment</button>
      <button class="btn btn-ghost btn-block" name="choice" value="cancel">Cancel</button>
    </form>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
