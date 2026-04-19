<?php
require 'config.php';
require 'payment_config.php';
requireLogin();

$propId = (int)($_GET['property_id'] ?? 0);
if (!$propId) redirect('buy.php');

// Fetch property
$stmt = db()->prepare("SELECT * FROM properties WHERE id=? AND status='available'");
$stmt->execute([$propId]);
$prop = $stmt->fetch();
if (!$prop) { flash('error','Property not found.'); redirect('buy.php'); }

$errors = [];

// Fetch logged-in user for pre-filling the form
$loggedUser = db()->prepare("SELECT first_name, last_name, email FROM users WHERE id=?");
$loggedUser->execute([$_SESSION['user_id']]);
$loggedUser = $loggedUser->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['visitor_name']  ?? '');
    $phone     = trim($_POST['visitor_phone'] ?? '');
    $visitDate = trim($_POST['visit_date']    ?? '');
    $notes     = trim($_POST['notes']         ?? '');

    if (!$name)      $errors[] = 'Your name is required.';
    if (!$phone)     $errors[] = 'Your phone number is required.';
    if (!$visitDate) $errors[] = 'Preferred visit date is required.';
    if ($visitDate && strtotime($visitDate) < strtotime('today'))
                     $errors[] = 'Visit date must be today or in the future.';

    if (empty($errors)) {
        // Generate unique transaction id and invoice number
        $tranId   = 'HLBD-' . strtoupper(uniqid());
        $invoiceNo = 'INV-' . date('Y') . '-' . str_pad(
            db()->query("SELECT COUNT(*)+1 FROM appointments")->fetchColumn(), 6, '0', STR_PAD_LEFT
        );

        // Fetch current user
        $u = db()->prepare("SELECT * FROM users WHERE id=?");
        $u->execute([$_SESSION['user_id']]);
        $user = $u->fetch();

        // Insert pending appointment
        db()->prepare("INSERT INTO appointments
            (user_id,property_id,amount,tran_id,status,visitor_name,visitor_phone,visit_date,notes,invoice_no)
            VALUES (?,?,?,?,'pending',?,?,?,?,?)")
            ->execute([
                $_SESSION['user_id'], $propId, BOOKING_FEE, $tranId,
                $name, $phone, $visitDate, $notes, $invoiceNo
            ]);

        // Build SSLCommerz POST data
        $post = [
            'store_id'          => SSLCZ_STORE_ID,
            'store_passwd'      => SSLCZ_STORE_PASS,
            'total_amount'      => BOOKING_FEE,
            'currency'          => 'BDT',
            'tran_id'           => $tranId,
            'success_url'       => SITE_BASE_URL . '/payment_success.php',
            'fail_url'          => SITE_BASE_URL . '/payment_fail.php?tran_id=' . urlencode($tranId),
            'cancel_url'        => SITE_BASE_URL . '/payment_cancel.php?tran_id=' . urlencode($tranId),
            'ipn_url'           => SITE_BASE_URL . '/payment_ipn.php',
            'cus_name'          => $name,
            'cus_email'         => $user['email'],
            'cus_add1'          => 'Dhaka',
            'cus_city'          => 'Dhaka',
            'cus_country'       => 'Bangladesh',
            'cus_phone'         => $phone,
            'product_name'      => 'Property Appointment: ' . substr($prop['title'], 0, 50),
            'product_category'  => 'Real Estate',
            'product_profile'   => 'general',
            'shipping_method'   => 'NO',
            'num_of_item'       => 1,
            'product_amount'    => BOOKING_FEE,
            'vat'               => 0,
            'discount_amount'   => 0,
            'convenience_fee'   => 0,
        ];

        // Send to SSLCommerz
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, SSLCZ_API_URL);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);

        if (isset($data['GatewayPageURL']) && $data['GatewayPageURL']) {
            // Redirect to SSLCommerz payment page
            header('Location: ' . $data['GatewayPageURL']);
            exit;
        } else {
            $errors[] = 'Payment gateway error. Please try again. (' . ($data['failedreason'] ?? 'unknown') . ')';
        }
    }
}

$pageTitle  = 'Book Appointment';
$activePage = 'buy';
require 'includes/header.php';
?>

<div class="page-header">
  <button class="back-btn" onclick="history.back()">←</button>
  <div>
    <div class="page-title">📅 Book Appointment</div>
    <div class="page-sub">Schedule a property visit and pay the booking fee</div>
  </div>
</div>

<main class="main-content">
  <div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start;">

    <!-- LEFT: FORM -->
    <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:28px;">
      <h3 style="margin-bottom:4px;">📋 Appointment Details</h3>
      <p style="font-size:0.83rem;color:var(--gray-500);margin-bottom:24px;">Fill in your details to schedule a visit</p>

      <?php foreach ($errors as $e): ?>
        <div style="background:#fef2f2;border:1.5px solid #fecaca;border-radius:8px;padding:11px 14px;margin-bottom:14px;color:#dc2626;font-size:0.85rem;">⚠ <?= e($e) ?></div>
      <?php endforeach; ?>

      <form method="POST">
        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Your Name <span style="color:red">*</span></label>
            <input type="text" name="visitor_name" class="form-input"
                   value="<?= e($_POST['visitor_name'] ?? (($loggedUser['first_name'] ?? '').' '.($loggedUser['last_name'] ?? ''))) ?>"
                   placeholder="Full name" required />
          </div>
          <div class="form-group">
            <label class="form-label">Phone Number <span style="color:red">*</span></label>
            <input type="tel" name="visitor_phone" class="form-input"
                   value="<?= e($_POST['visitor_phone'] ?? '') ?>"
                   placeholder="+880 1XXX-XXXXXX" required />
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Preferred Visit Date <span style="color:red">*</span></label>
          <input type="date" name="visit_date" class="form-input"
                 value="<?= e($_POST['visit_date'] ?? '') ?>"
                 min="<?= date('Y-m-d') ?>" required />
        </div>
        <div class="form-group">
          <label class="form-label">Notes / Message</label>
          <textarea name="notes" class="form-input" rows="3"
                    placeholder="Any special requests or questions..."><?= e($_POST['notes'] ?? '') ?></textarea>
        </div>

        <!-- PAYMENT INFO -->
        <div style="background:#f0fdf4;border:1.5px solid #86efac;border-radius:10px;padding:16px;margin-bottom:20px;">
          <div style="font-weight:700;font-size:0.9rem;color:#15803d;margin-bottom:8px;">💳 Payment Summary</div>
          <div style="display:flex;justify-content:space-between;font-size:0.85rem;margin-bottom:4px;">
            <span style="color:var(--gray-600);">Appointment Booking Fee</span>
            <span style="font-weight:700;">৳<?= number_format(BOOKING_FEE, 0) ?></span>
          </div>
          <div style="font-size:0.75rem;color:var(--gray-500);margin-top:8px;">
            💡 This fee confirms your appointment slot. Fully refundable if cancelled 48hrs in advance.
          </div>
        </div>

        <!-- PAYMENT METHOD -->
        <div style="margin-bottom:20px;">
          <label class="form-label">Payment Method</label>
          <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:8px;">
            <div style="border:2px solid var(--primary);border-radius:10px;padding:12px 18px;background:var(--primary-light);cursor:pointer;display:flex;align-items:center;gap:8px;">
              <span style="font-size:1.2rem;">💳</span>
              <span style="font-weight:700;font-size:0.85rem;color:var(--primary);">SSLCommerz</span>
              <span style="font-size:0.72rem;color:var(--gray-500);">(Card / Mobile Banking / Net Banking)</span>
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-full" style="font-size:1rem;padding:14px;">
          🔒 Proceed to Payment — ৳<?= number_format(BOOKING_FEE, 0) ?>
        </button>
        <p style="font-size:0.75rem;color:var(--gray-400);text-align:center;margin-top:10px;">
          🔐 Secured by SSLCommerz. Your payment info is encrypted.
        </p>
      </form>
    </div>

    <!-- RIGHT: PROPERTY SUMMARY -->
    <div>
      <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);overflow:hidden;">
        <img src="<?= e($prop['image'] ?? '') ?>"
             style="width:100%;height:180px;object-fit:cover;"
             onerror="this.src='https://images.unsplash.com/photo-1570129477492-45c003edd2be?w=600&q=80'" />
        <div style="padding:18px;">
          <div style="font-weight:800;font-size:0.95rem;margin-bottom:6px;"><?= e($prop['title']) ?></div>
          <div style="font-size:0.82rem;color:var(--gray-500);margin-bottom:10px;">📍 <?= e($prop['city'].', '.$prop['state']) ?></div>
          <div style="font-size:1.4rem;font-weight:800;color:var(--primary);margin-bottom:12px;">
            <?= formatPrice((float)$prop['price']) ?>
          </div>
          <div style="display:flex;gap:12px;font-size:0.8rem;color:var(--gray-600);flex-wrap:wrap;">
            <?php if ($prop['bedrooms']): ?><span>🛏 <?= $prop['bedrooms'] ?> Beds</span><?php endif; ?>
            <?php if ($prop['bathrooms']): ?><span>🚿 <?= $prop['bathrooms'] ?> Baths</span><?php endif; ?>
            <?php if ($prop['area']): ?><span>📐 <?= number_format($prop['area']) ?> sqft</span><?php endif; ?>
          </div>
        </div>
      </div>

      <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:16px;margin-top:14px;">
        <div style="font-weight:700;font-size:0.85rem;margin-bottom:10px;">🛡 Booking Protection</div>
        <div style="font-size:0.78rem;color:var(--gray-500);line-height:1.7;">
          ✅ Instant confirmation after payment<br>
          ✅ PDF invoice emailed to you<br>
          ✅ Cancel 48hrs before for full refund<br>
          ✅ Verified property visit guaranteed
        </div>
      </div>
    </div>

  </div>
</main>

<div id="toast" class="toast"></div>
<script src="app.js"></script>
</body></html>
