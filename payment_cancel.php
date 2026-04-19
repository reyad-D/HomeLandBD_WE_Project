<?php
require 'config.php';
$tranId = $_POST['tran_id'] ?? $_GET['tran_id'] ?? '';
if ($tranId) {
    db()->prepare("UPDATE appointments SET status='cancelled' WHERE tran_id=?")->execute([$tranId]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Payment Cancelled – HomeLandBD</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="styles.css" />
  <style>.fp{min-height:100vh;display:flex;align-items:center;justify-content:center;background:var(--gray-50);padding:20px;}.fc{background:white;border-radius:20px;padding:48px 40px;max-width:440px;width:100%;text-align:center;box-shadow:0 8px 40px rgba(0,0,0,.08);}</style>
</head>
<body>
<div class="fp"><div class="fc">
  <div style="font-size:4rem;margin-bottom:16px;">🚫</div>
  <h1 style="font-size:1.5rem;margin-bottom:8px;color:#b45309;">Payment Cancelled</h1>
  <p style="color:var(--gray-500);font-size:0.88rem;margin-bottom:28px;">You cancelled the payment. No charges were made.</p>
  <div style="display:flex;flex-direction:column;gap:10px;">
    <a href="javascript:history.back()" class="btn btn-primary">← Go Back</a>
    <a href="home.php" class="btn btn-outline">🏠 Back to Home</a>
  </div>
</div></div>
</body></html>
