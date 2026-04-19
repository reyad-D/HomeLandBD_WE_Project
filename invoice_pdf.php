<?php
// ============================================================
//  invoice_pdf.php  — Generate & download appointment invoice
//  Usage: invoice_pdf.php?id=APPOINTMENT_ID
//  Access: frontend user (own invoices) OR any logged-in admin
// ============================================================
require 'config.php';

// Allow access for frontend users OR admins
$isAdmin     = isset($_SESSION['admin_id']);
$isFrontUser = isset($_SESSION['user_id']);

if (!$isAdmin && !$isFrontUser) {
    // Not logged in at all — redirect to login
    redirect('auth.php');
}

$apptId = (int)($_GET['id'] ?? 0);
if (!$apptId) {
    redirect($isAdmin ? 'admin/payments.php' : 'payment_history.php');
}

// Fetch appointment — admins can view any invoice, users only their own
if ($isAdmin) {
    // Admin: fetch any completed appointment by id
    $stmt = db()->prepare("
        SELECT a.*, p.title AS prop_title, p.address, p.city, p.state, p.type, p.price AS prop_price,
               u.first_name, u.last_name, u.email, u.nid_number
        FROM appointments a
        JOIN properties p ON p.id = a.property_id
        JOIN users u ON u.id = a.user_id
        WHERE a.id = ? AND a.status = 'completed'
    ");
    $stmt->execute([$apptId]);
} else {
    // Frontend user: only their own invoices
    $stmt = db()->prepare("
        SELECT a.*, p.title AS prop_title, p.address, p.city, p.state, p.type, p.price AS prop_price,
               u.first_name, u.last_name, u.email, u.nid_number
        FROM appointments a
        JOIN properties p ON p.id = a.property_id
        JOIN users u ON u.id = a.user_id
        WHERE a.id = ? AND a.user_id = ? AND a.status = 'completed'
    ");
    $stmt->execute([$apptId, $_SESSION['user_id']]);
}
$appt = $stmt->fetch();

if (!$appt) {
    flash('error', 'Invoice not found or payment not completed.');
    redirect($isAdmin ? '../admin/payments.php' : 'payment_history.php');
}

// ---- Pure-PHP PDF generation (no library needed) ----
// We generate an HTML page that auto-triggers browser print-to-PDF
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Invoice <?= e($appt['invoice_no']) ?></title>
  <style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family: Arial, sans-serif; font-size: 13px; color: #1a1a1a; background: #fff; }
    .invoice-wrap { max-width: 750px; margin: 0 auto; padding: 40px; }

    /* Header */
    .inv-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:32px; padding-bottom:20px; border-bottom:3px solid #0d9f6e; }
    .inv-logo { font-size:1.6rem; font-weight:900; color:#0d9f6e; }
    .inv-logo span { color:#1a1a1a; }
    .inv-logo-sub { font-size:0.72rem; color:#888; margin-top:2px; }
    .inv-title-box { text-align:right; }
    .inv-title { font-size:1.8rem; font-weight:900; color:#0d9f6e; letter-spacing:2px; }
    .inv-no { font-size:0.85rem; color:#555; margin-top:4px; }
    .inv-status { display:inline-block; background:#dcfce7; color:#15803d; font-size:0.72rem; font-weight:700; padding:3px 10px; border-radius:20px; margin-top:6px; }

    /* Two-column info */
    .inv-info { display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:28px; }
    .inv-box { background:#f9fafb; border-radius:8px; padding:14px 16px; }
    .inv-box-title { font-size:0.72rem; font-weight:700; color:#888; text-transform:uppercase; letter-spacing:1px; margin-bottom:8px; }
    .inv-box p { font-size:0.83rem; color:#333; margin-bottom:3px; }
    .inv-box strong { color:#1a1a1a; }

    /* Property box */
    .inv-property { background:#f0fdf4; border:1.5px solid #86efac; border-radius:8px; padding:16px; margin-bottom:24px; }
    .inv-property-title { font-size:0.72rem; font-weight:700; color:#15803d; text-transform:uppercase; letter-spacing:1px; margin-bottom:8px; }
    .inv-property-name { font-size:1rem; font-weight:800; color:#1a1a1a; margin-bottom:4px; }
    .inv-property-loc { font-size:0.83rem; color:#555; }

    /* Table */
    table { width:100%; border-collapse:collapse; margin-bottom:20px; }
    thead th { background:#0d9f6e; color:white; padding:10px 12px; text-align:left; font-size:0.8rem; font-weight:700; }
    tbody td { padding:10px 12px; border-bottom:1px solid #e5e7eb; font-size:0.83rem; }
    tbody tr:last-child td { border-bottom:none; }
    .total-row td { font-weight:800; font-size:0.9rem; background:#f9fafb; }

    /* Footer */
    .inv-footer { margin-top:32px; padding-top:16px; border-top:1.5px solid #e5e7eb; text-align:center; font-size:0.75rem; color:#aaa; }

    /* Print button — hidden on print */
    .print-btn { display:block; text-align:center; margin:20px auto; }
    .print-btn button {
      background:#0d9f6e; color:white; border:none; padding:12px 32px;
      border-radius:8px; font-size:0.95rem; font-weight:700; cursor:pointer;
    }
    .back-link { display:block; text-align:center; margin-bottom:16px; font-size:0.83rem; color:#0d9f6e; }
    @media print {
      .print-btn, .back-link { display:none !important; }
      body { padding:0; }
      .invoice-wrap { padding:20px; }
    }
  </style>
</head>
<body>

<div class="print-btn">
  <?php if ($isAdmin): ?>
  <a href="/realestate/admin/payments.php" class="back-link">← Back to Admin Payments</a>
  <?php elseif ($isFrontUser): ?>
  <a href="payment_history.php" class="back-link">← Back to Payment History</a>
  <?php endif; ?>
  <button onclick="window.print()">🖨 Print / Download PDF</button>
</div>

<div class="invoice-wrap">

  <!-- HEADER -->
  <div class="inv-header">
    <div>
      <div class="inv-logo">Home<span>LandBD</span></div>
      <div class="inv-logo-sub">Real Estate &amp; Investment Platform</div>
      <div class="inv-logo-sub">Dhaka, Bangladesh</div>
    </div>
    <div class="inv-title-box">
      <div class="inv-title">INVOICE</div>
      <div class="inv-no"><?= e($appt['invoice_no']) ?></div>
      <div class="inv-no">Date: <?= date('d M Y', strtotime($appt['created_at'])) ?></div>
      <div><span class="inv-status">✅ PAID</span></div>
    </div>
  </div>

  <!-- BILL TO / PAYMENT INFO -->
  <div class="inv-info">
    <div class="inv-box">
      <div class="inv-box-title">Bill To</div>
      <p><strong><?= e($appt['first_name'].' '.$appt['last_name']) ?></strong></p>
      <p><?= e($appt['email']) ?></p>
      <p>Phone: <?= e($appt['visitor_phone']) ?></p>
      <?php if ($appt['nid_number']): ?>
      <p>NID: <?= e($appt['nid_number']) ?></p>
      <?php endif; ?>
    </div>
    <div class="inv-box">
      <div class="inv-box-title">Payment Info</div>
      <p><strong>Transaction ID:</strong> <?= e($appt['tran_id']) ?></p>
      <?php if ($appt['val_id']): ?>
      <p><strong>Validation ID:</strong> <?= e($appt['val_id']) ?></p>
      <?php endif; ?>
      <p><strong>Method:</strong> SSLCommerz</p>
      <p><strong>Visit Date:</strong> <?= $appt['visit_date'] ? date('d M Y', strtotime($appt['visit_date'])) : 'TBD' ?></p>
    </div>
  </div>

  <!-- PROPERTY -->
  <div class="inv-property">
    <div class="inv-property-title">Property Details</div>
    <div class="inv-property-name"><?= e($appt['prop_title']) ?></div>
    <div class="inv-property-loc">
      📍 <?= e($appt['address'] ? $appt['address'].', ' : '') ?><?= e($appt['city'].', '.$appt['state']) ?>
    </div>
    <div style="font-size:0.8rem;color:#555;margin-top:4px;">
      Type: <?= ucfirst(e($appt['type'])) ?> &nbsp;|&nbsp;
      Listing Price: <strong>৳<?= number_format($appt['prop_price'], 0) ?></strong>
    </div>
  </div>

  <!-- LINE ITEMS -->
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Description</th>
        <th style="text-align:center;">Qty</th>
        <th style="text-align:right;">Amount (BDT)</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>1</td>
        <td>
          Property Appointment Booking Fee<br>
          <span style="font-size:0.75rem;color:#888;">Visit on <?= $appt['visit_date'] ? date('d M Y', strtotime($appt['visit_date'])) : 'TBD' ?></span>
        </td>
        <td style="text-align:center;">1</td>
        <td style="text-align:right;">৳<?= number_format($appt['amount'], 2) ?></td>
      </tr>
      <tr class="total-row">
        <td colspan="3" style="text-align:right;">Total Paid</td>
        <td style="text-align:right;color:#0d9f6e;">৳<?= number_format($appt['amount'], 2) ?></td>
      </tr>
    </tbody>
  </table>

  <?php if ($appt['notes']): ?>
  <div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:6px;padding:12px;margin-bottom:20px;font-size:0.82rem;">
    <strong>Notes:</strong> <?= e($appt['notes']) ?>
  </div>
  <?php endif; ?>

  <!-- FOOTER -->
  <div class="inv-footer">
    <p style="margin-bottom:4px;">Thank you for choosing HomeLandBD!</p>
    <p>This is a computer-generated invoice and does not require a signature.</p>
    <p style="margin-top:6px;">HomeLandBD | Dhaka, Bangladesh | support@homelandbd.com</p>
  </div>

</div>

</body>
</html>
