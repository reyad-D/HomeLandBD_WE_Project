<?php
// help.php – FAQ with instant search
require 'config.php';
require 'includes/payments.php';
$fee = formatPrice(booking_fee());

$sections = [
  ['buying', 'search', 'Buying', [
    ['How do I find a property?', 'Open Buy and filter by type, city, price and bedrooms, or type an area like "Gulshan" in the search box. Click any card for photos, details and the map.'],
    ['How do I book a visit?', "Open a property and choose Book a visit. Pick a date, pay the $fee booking fee, and the owner confirms a time with you. You can follow it under Payments in your account."],
    ['Can I talk to the owner first?', 'Yes. Every listing has a Send enquiry form. The owner sees your message in their profile and replies by email or phone.'],
    ['How do I save properties?', 'Tap the heart on any card or detail page. Your saved homes are under Saved properties.'],
  ]],
  ['selling', 'plus', 'Selling', [
    ['How do I list a property?', 'Choose List property, fill in the details and add a photo. It goes live straight away and you can edit, mark it sold or delete it from Sell → My listings.'],
    ['Is listing free?', 'Yes. Listing is free. Buyers pay the visit booking fee when they book a visit.'],
    ['Where do I see buyer messages?', 'In My profile → Enquiries. You also get a notification for each new enquiry.'],
  ]],
  ['payments', 'wallet', 'Payments & invoices', [
    ['Which payment methods work?', sslcz_configured() ? 'Payments go through SSLCommerz: Visa, Mastercard, bKash, Nagad, Rocket and internet banking.' . (sslcz_sandbox() ? ' This site uses the SSLCommerz sandbox, so only test payments work and no real money moves.' : '') : 'This demo site has no payment keys, so checkout is simulated and no real money moves. A live install uses SSLCommerz (cards, bKash, Nagad, Rocket, net banking).'],
    ['Where is my invoice?', 'Right after paying, and anytime under Payments. Open the invoice and use Print / Save as PDF.'],
    ['My payment failed – was I charged?', 'No. A failed or cancelled payment takes no money. You can try again from the same property.'],
    ['Is my card information stored here?', 'No. Card and wallet details are entered on SSLCommerz\'s page, never on HomeLandBD. We only keep the transaction reference.'],
  ]],
  ['investing', 'trend', 'Hotel investment', [
    ['How do hotel shares work?', 'Each hotel is split into shares with a fixed price and an expected yearly return. Buy as many shares as you like while they last; your holdings are under My profile → Investments.'],
    ['Is the return guaranteed?', 'No. The expected return is an estimate shown for each hotel. This is a portfolio project with sample data – nothing here is a real investment offer.'],
  ]],
  ['account', 'user', 'Your account', [
    ['Why do I need to verify my email?', 'So we know the address is yours before we send invoices and password resets to it. Enter the 6-digit code we email you; it expires in 10 minutes.'],
    ['I forgot my password.', 'On the sign-in page choose Forgot your password?, enter your email, and set a new password with the code we send.'],
    ['What is my NID used for?', 'It is optional. If you add it, it appears masked (only the last 4 digits) on your invoices. It is stored encrypted and can\'t be changed once saved.'],
    ['How do I delete my account?', 'My profile → Delete account. It removes your profile, listings, saved homes and bookings for good.'],
  ]],
];

$pageTitle = 'Help';
$metaDesc  = 'Answers about buying, selling, booking visits, payments and your HomeLandBD account.';
require 'includes/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <h1 data-words>How can we help?</h1>
    <p class="lede">Short answers about buying, selling, visits, payments and your account.</p>
    <div class="help-search"><?= icon('search', 18) ?><input class="input" type="search" id="helpQ" placeholder="Search, e.g. invoice, password, bKash" aria-label="Search help"></div>
    <div class="chip-row" style="margin-top:16px">
      <?php foreach ($sections as [$id, $ic, $title]): ?><a class="chip" href="#<?= $id ?>"><?= icon($ic, 15) ?> <?= $title ?></a><?php endforeach; ?>
    </div>
  </div>
</section>
<section class="wrap section-sm help-grid">
  <div id="helpList">
    <?php foreach ($sections as [$id, $ic, $title, $faqs]): ?>
      <div class="panel help-sec reveal" id="<?= $id ?>">
        <h2 class="help-h"><?= icon($ic, 20) ?> <?= $title ?></h2>
        <?php foreach ($faqs as [$q, $a]): ?>
          <details class="faq" data-text="<?= e(mb_strtolower($q . ' ' . $a)) ?>">
            <summary><?= e($q) ?><?= icon('chev-d', 16) ?></summary>
            <p><?= e($a) ?></p>
          </details>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
    <p class="muted" id="helpNone" hidden>No answers match that. Try another word, or contact us.</p>
  </div>
  <aside class="panel help-side">
    <h3>Still stuck?</h3>
    <p class="muted small" style="margin-top:6px">Send a message and we'll get back to you.</p>
    <a class="btn btn-primary btn-block" style="margin-top:16px" href="<?= url('developers.php') ?>"><?= icon('mail', 16) ?> Contact</a>
    <div class="help-links">
      <a href="<?= url(isLoggedIn() ? 'payments.php' : 'auth.php') ?>"><?= icon('wallet', 16) ?> My payments</a>
      <a href="<?= url(isLoggedIn() ? 'notifications.php' : 'auth.php') ?>"><?= icon('bell', 16) ?> Notifications</a>
      <a href="<?= url('forgot.php') ?>"><?= icon('key', 16) ?> Reset password</a>
    </div>
  </aside>
</section>
<?php
$extraJs = <<<'JS'
<script>
(function () {
  const q = document.getElementById('helpQ'), none = document.getElementById('helpNone');
  q.addEventListener('input', () => {
    const t = q.value.trim().toLowerCase(); let any = false;
    document.querySelectorAll('.help-sec').forEach(sec => {
      let shown = 0;
      sec.querySelectorAll('.faq').forEach(f => {
        const hit = !t || f.dataset.text.includes(t);
        f.hidden = !hit; if (hit) shown++;
        if (t && hit) f.open = true;
      });
      sec.hidden = shown === 0; if (shown) any = true;
    });
    none.hidden = any;
  });
})();
</script>
JS;
require 'includes/footer.php';
