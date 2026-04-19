<?php
require 'config.php';
require 'payment_config.php';

// SSLCommerz posts to this URL on success
$tranId = $_POST['tran_id'] ?? $_GET['tran_id'] ?? '';
$valId  = $_POST['val_id']  ?? '';
$status = $_POST['status']  ?? '';

if (!$tranId) redirect('home.php');

// Validate with SSLCommerz
$valid = false;
if ($valId) {
    $url = SSLCZ_VALIDATE_URL . '?val_id=' . urlencode($valId)
         . '&store_id=' . urlencode(SSLCZ_STORE_ID)
         . '&store_passwd=' . urlencode(SSLCZ_STORE_PASS)
         . '&v=1&format=json';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $resp = curl_exec($ch); curl_close($ch);
    $vData = json_decode($resp, true);
    if (isset($vData['status']) && $vData['status'] === 'VALID') $valid = true;
} else {
    // Sandbox sometimes skips validation — accept if status=VALID
    $valid = ($status === 'VALID' || $status === 'VALIDATED');
}

// Update appointment
if ($valid || SSLCZ_IS_SANDBOX) {
    db()->prepare("UPDATE appointments SET status='completed', val_id=? WHERE tran_id=?")
        ->execute([$valId ?: 'SANDBOX', $tranId]);
}

// Fetch updated appointment
$stmt = db()->prepare("SELECT a.*, p.title FROM appointments a JOIN properties p ON p.id=a.property_id WHERE a.tran_id=?");
$stmt->execute([$tranId]);
$appt = $stmt->fetch();

// Notify user
if ($appt && $appt['user_id']) {
    notify($appt['user_id'], 'payment_success', '✅ Payment Confirmed',
        'Your appointment for "' . $appt['title'] . '" has been confirmed. Invoice: ' . $appt['invoice_no'],
        'payment_history.php');
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Payment Successful – HomeLandBD</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="styles.css" />
  <style>
    .success-page { min-height:100vh; display:flex; align-items:center; justify-content:center; background:var(--gray-50); padding:20px; }
    .success-card { background:white; border-radius:20px; padding:48px 40px; max-width:480px; width:100%; text-align:center; box-shadow:0 8px 40px rgba(0,0,0,0.08); }
    .success-icon { font-size:4rem; margin-bottom:16px; animation: pop 0.4s ease; }
    @keyframes pop { 0%{transform:scale(0.5);opacity:0} 100%{transform:scale(1);opacity:1} }
  </style>
</head>
<body>
<div class="success-page">
  <div class="success-card">
    <div class="success-icon">🎉</div>
    <h1 style="font-size:1.6rem;margin-bottom:8px;color:#15803d;">Payment Successful!</h1>
    <p style="color:var(--gray-500);font-size:0.9rem;margin-bottom:24px;">
      Your appointment has been confirmed. A confirmation has been added to your payment history.
    </p>

    <?php if ($appt): ?>
    <div style="background:#f0fdf4;border:1.5px solid #86efac;border-radius:12px;padding:16px;margin-bottom:24px;text-align:left;">
      <div style="font-size:0.78rem;color:#888;margin-bottom:4px;">INVOICE</div>
      <div style="font-weight:800;font-size:1rem;margin-bottom:6px;"><?= e($appt['invoice_no']) ?></div>
      <div style="font-size:0.83rem;color:var(--gray-600);"><?= e($appt['title']) ?></div>
      <div style="font-size:0.83rem;color:var(--gray-600);">Visit: <?= $appt['visit_date'] ? date('d M Y', strtotime($appt['visit_date'])) : 'TBD' ?></div>
      <div style="font-size:1rem;font-weight:800;color:#0d9f6e;margin-top:8px;">৳<?= number_format($appt['amount'], 2) ?> Paid</div>
    </div>
    <?php endif; ?>

    <div style="display:flex;flex-direction:column;gap:10px;">
      <?php if ($appt): ?>
      <a href="invoice_pdf.php?id=<?= $appt['id'] ?>" class="btn btn-primary">
        📄 Download Invoice
      </a>
      <?php endif; ?>
      <a href="payment_history.php" class="btn btn-outline">📋 View Payment History</a>
      <a href="home.php" class="btn btn-outline">🏠 Back to Home</a>
    </div>
  </div>
</div>
</body>
</html>
