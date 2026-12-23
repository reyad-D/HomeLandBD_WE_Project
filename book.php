<?php
// book.php – book a visit to a property and pay the booking fee (SSLCommerz, or demo checkout)
require 'config.php';
require 'includes/payments.php';

$pid = (int)($_GET['id'] ?? $_POST['property_id'] ?? 0);
if (!isLoggedIn()) {
    flash('error', 'Sign in to book a visit.');
    redirect('auth.php?redirect=' . urlencode('book.php?id=' . $pid));
}
$me = currentUser();
$s = db()->prepare("SELECT p.*, u.first_name AS owner_first FROM properties p JOIN users u ON u.id = p.user_id WHERE p.id = ?");
$s->execute([$pid]);
$prop = $s->fetch();
if (!$prop || $prop['status'] !== 'available') { flash('error', 'That property is not taking visits right now.'); redirect('buy.php'); }
if ((int)$prop['user_id'] === (int)$me['id']) { flash('error', 'This is your own listing.'); redirect('property-detail.php?id=' . $pid); }
if (!payments_available()) { flash('error', 'Online booking is switched off on this site.'); redirect('property-detail.php?id=' . $pid); }

$fee    = booking_fee();
$errors = [];
$minDay = date('Y-m-d', strtotime('+1 day'));
$maxDay = date('Y-m-d', strtotime('+60 days'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name  = trim($_POST['visitor_name'] ?? '');
    $phone = preg_replace('/[^\d+]/', '', $_POST['visitor_phone'] ?? '');
    $date  = (string)($_POST['visit_date'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($name === '' || mb_strlen($name) > 120)                        $errors[] = 'Enter your name.';
    if (!preg_match('/^(\+?880|0)1[3-9]\d{8}$/', $phone))              $errors[] = 'Enter a valid Bangladeshi mobile number (e.g. 01712345678).';
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date || $date < $minDay || $date > $maxDay) $errors[] = 'Pick a visit date between tomorrow and 60 days from now.';
    if (mb_strlen($notes) > 1000)                                      $errors[] = 'Notes can be up to 1000 characters.';

    // Max 5 unpaid attempts per hour per user – stops someone flooding the gateway
    $rl = db()->prepare("SELECT COUNT(*) FROM appointments WHERE user_id = ? AND payment_status <> 'paid' AND created_at > (NOW() - INTERVAL 1 HOUR)");
    $rl->execute([$me['id']]);
    if ((int)$rl->fetchColumn() >= 5) $errors[] = 'Too many unfinished bookings in the last hour. Please try again later.';

    if (!$errors) {
        $tran    = new_tran_id();
        $gateway = sslcz_configured() ? 'sslcommerz' : 'demo';
        db()->prepare('INSERT INTO appointments (user_id, property_id, tran_id, amount, gateway, visitor_name, visitor_phone, visit_date, notes)
                       VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([$me['id'], $pid, $tran, $fee, $gateway, $name, $phone, $date, $notes !== '' ? $notes : null]);
        $appt = ['id' => (int)db()->lastInsertId(), 'tran_id' => $tran, 'amount' => $fee, 'visitor_name' => $name, 'visitor_phone' => $phone];

        if ($gateway === 'demo') redirect('pay_demo.php?t=' . urlencode($tran));
        try {
            $go = sslcz_start($appt, $me, $prop);
            header('Location: ' . $go, true, 303);
            exit;
        } catch (Throwable $e) {
            error_log('SSLCommerz start failed: ' . $e->getMessage());
            payment_close($tran, 'failed');
            $errors[] = 'We couldn\'t reach the payment gateway. Please try again in a minute.'
                      . (env('APP_ENV') === 'local' ? ' (' . $e->getMessage() . ')' : '');
        }
    }
}
$v = fn($k, $d = '') => e($_POST[$k] ?? $d);

$pageTitle = 'Book a visit';
$activePage = 'buy';
require 'includes/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('buy.php') ?>">Buy</a><?= icon('chev-r', 14) ?><a href="<?= url('property-detail.php?id=' . $pid) ?>"><?= e(mb_strimwidth($prop['title'], 0, 40, '…')) ?></a><?= icon('chev-r', 14) ?><span>Book a visit</span></div>
    <h1 class="display-sm" data-words>Book a visit</h1>
    <p class="lede">Pick a day, pay the <?= formatPrice($fee) ?> booking fee, and the owner confirms a time with you.</p>
  </div>
</section>

<section class="wrap section-sm">
  <div class="book-grid">
    <form class="panel" method="post" data-once novalidate>
      <?= csrf_field() ?><input type="hidden" name="property_id" value="<?= $pid ?>">
      <?= errors_box($errors) ?>
      <div class="form-grid fg-2">
        <div class="field"><label for="b-name">Your name <span class="req">*</span></label><input class="input" id="b-name" name="visitor_name" required maxlength="120" autocomplete="name" value="<?= $v('visitor_name', $me['first_name'] . ' ' . $me['last_name']) ?>"></div>
        <div class="field"><label for="b-phone">Mobile <span class="req">*</span></label><input class="input" id="b-phone" name="visitor_phone" type="tel" required autocomplete="tel" placeholder="01XXXXXXXXX" value="<?= $v('visitor_phone', (string)($me['phone'] ?? '')) ?>"></div>
      </div>
      <div class="field"><label for="b-date">Preferred visit date <span class="req">*</span></label><input class="input" id="b-date" name="visit_date" type="date" required min="<?= $minDay ?>" max="<?= $maxDay ?>" value="<?= $v('visit_date') ?>"></div>
      <div class="field"><label for="b-notes">Anything the owner should know?</label><textarea class="textarea" id="b-notes" name="notes" rows="3" maxlength="1000" placeholder="Best time to call, questions about the property…"><?= $v('notes') ?></textarea></div>

      <div class="pay-summary">
        <div class="row between"><span>Visit booking fee</span><strong class="num"><?= formatPrice($fee) ?></strong></div>
        <p class="small muted" style="margin-top:8px">Paid once per visit. The owner gets your details after payment.</p>
      </div>

      <button class="btn btn-primary btn-lg btn-block" type="submit"><?= icon('lock', 17) ?> Continue to payment · <?= formatPrice($fee) ?></button>
      <p class="hint" style="text-align:center;margin-top:12px">
        <?php if (sslcz_configured()): ?>
          Secure checkout by SSLCommerz – cards, bKash, Nagad, Rocket and net banking.<?= sslcz_sandbox() ? ' <strong>Sandbox mode: test payments only, no real money.</strong>' : '' ?>
        <?php else: ?>
          <strong>Demo checkout:</strong> this site has no payment keys set, so no real money moves.
        <?php endif; ?>
      </p>
    </form>

    <aside class="panel book-prop">
      <div class="p-media" style="border-radius:14px;overflow:hidden;aspect-ratio:4/3"><img src="<?= e(imageFor($prop)) ?>" alt=""></div>
      <h3 style="margin-top:16px"><?= e($prop['title']) ?></h3>
      <p class="muted small" style="margin-top:6px"><?= icon('pin', 14) ?> <?= e(property_location($prop)) ?></p>
      <p class="num" style="font-size:1.4rem;margin-top:10px"><?= formatPrice((float)$prop['price']) ?></p>
      <ul class="tick-list small" style="margin-top:16px">
        <li><?= icon('check', 15) ?> Instant invoice after payment</li>
        <li><?= icon('check', 15) ?> The owner confirms the time with you</li>
        <li><?= icon('check', 15) ?> Track it under Payments in your account</li>
      </ul>
    </aside>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
