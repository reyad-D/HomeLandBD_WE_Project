<?php
// includes/invoice_view.php – printable invoice. Expects $a (appointment joined with property + user) and $backUrl.
$phone = is_demo_user((int)$a['user_id']) && empty($_SESSION['admin_id']) ? 'Phone hidden (demo account)' : $a['visitor_phone'];
$nid = !empty($a['nid_enc']) ? nid_mask($a['nid_enc']) : '';
send_csp();
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Invoice <?= e($a['invoice_no']) ?> · HomeLandBD</title>
  <meta name="robots" content="noindex">
  <link rel="icon" href="<?= asset('assets/img/favicon.svg') ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= asset('styles.css') ?>">
</head>
<body class="invoice-body">
<div class="invoice-tools no-print">
  <a class="btn btn-ghost btn-sm" href="<?= e($backUrl) ?>"><?= icon('arrow-l', 15) ?> Back</a>
  <button class="btn btn-primary btn-sm" id="printBtn"><?= icon('doc', 15) ?> Print / Save as PDF</button>
</div>
<main class="invoice">
  <header class="inv-head">
    <div class="brand"><span class="brand-mark"><?= brand_svg() ?></span><span>HomeLand<b>BD</b></span></div>
    <div class="inv-title">
      <h1>Invoice</h1>
      <p class="num"><?= e($a['invoice_no']) ?></p>
      <span class="badge badge-ok">Paid</span><?= $a['gateway'] === 'demo' ? ' <span class="badge badge-warn">Demo payment</span>' : '' ?>
    </div>
  </header>

  <section class="inv-parties">
    <div>
      <h4>Billed to</h4>
      <p><strong><?= e($a['first_name'] . ' ' . $a['last_name']) ?></strong><br><?= e($a['email']) ?><br><?= e($phone) ?><?= $nid ? '<br>NID ' . e($nid) : '' ?></p>
    </div>
    <div>
      <h4>From</h4>
      <p><strong>HomeLandBD</strong><br>Portfolio project · Dhaka, Bangladesh<br><?= e(parse_url(BASE_URL, PHP_URL_HOST) ?: 'homelandbd') ?></p>
    </div>
    <div>
      <h4>Details</h4>
      <p>Paid: <?= date('j M Y, g:i a', strtotime($a['paid_at'])) ?><br>Transaction: <span class="num"><?= e($a['tran_id']) ?></span><?= $a['bank_tran_id'] ? '<br>Bank ref: <span class="num">' . e($a['bank_tran_id']) . '</span>' : '' ?><br>Method: <?= $a['gateway'] === 'demo' ? 'Demo checkout' : 'SSLCommerz' . ($a['card_type'] ? ' · ' . e($a['card_type']) : '') ?></p>
    </div>
  </section>

  <table class="inv-table">
    <thead><tr><th>Description</th><th>Visit date</th><th class="r">Amount</th></tr></thead>
    <tbody>
      <tr>
        <td><strong>Property visit booking</strong><br><span class="muted small"><?= e($a['prop_title']) ?> – <?= e(property_location(['address' => $a['address'], 'city' => $a['city']])) ?></span></td>
        <td><?= date('j M Y', strtotime($a['visit_date'])) ?></td>
        <td class="r num"><?= formatPrice((float)$a['amount']) ?></td>
      </tr>
    </tbody>
    <tfoot><tr><td colspan="2" class="r">Total paid (<?= e($a['currency']) ?>)</td><td class="r num"><strong><?= formatPrice((float)$a['amount']) ?></strong></td></tr></tfoot>
  </table>

  <p class="inv-note small muted">This booking fee reserves a visit. HomeLandBD is a portfolio project: listings are sample data<?= $a['gateway'] === 'demo' ? ' and this demo payment moved no real money' : (sslcz_sandbox() ? ' and SSLCommerz is in sandbox (test) mode' : '') ?>.</p>
</main>
<script nonce="<?= CSP_NONCE ?>">document.getElementById('printBtn').addEventListener('click', () => window.print());</script>
</body>
</html>
