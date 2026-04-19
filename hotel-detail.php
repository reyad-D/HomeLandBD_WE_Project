<?php
require 'config.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('invest.php');

// ── Handle Book Now POST ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'book') {

    $guestName  = trim($_POST['guest_name']  ?? '');
    $guestEmail = trim($_POST['guest_email'] ?? '');
    $guestPhone = trim($_POST['guest_phone'] ?? '');
    $notes      = trim($_POST['notes']       ?? '');

    $bookErrors = [];
    if (!$guestName)  $bookErrors[] = 'Full name is required.';
    if (!filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) $bookErrors[] = 'Valid email is required.';
    if (!$guestPhone) $bookErrors[] = 'Phone number is required.';

    if (empty($bookErrors)) {
        // Combine shares interest + notes into a single notes field
        $sharesInterest = (int)($_POST['shares_interest'] ?? 0);
        $fullNotes = '';
        if ($sharesInterest > 0) $fullNotes .= 'Shares: ' . $sharesInterest . '. ';
        if ($notes) $fullNotes .= $notes;
        $fullNotes = trim($fullNotes);

        // Determine user_id: only set if the session user actually exists in DB
        $userId = null;
        if (isLoggedIn() && !empty($_SESSION['user_id'])) {
            $chk = db()->prepare("SELECT id FROM users WHERE id = ?");
            $chk->execute([(int)$_SESSION['user_id']]);
            if ($chk->fetch()) {
                $userId = (int)$_SESSION['user_id'];
            }
        }

        if ($userId !== null) {
            db()->prepare(
                "INSERT INTO hotel_bookings
                 (hotel_id, user_id, guest_name, guest_email, guest_phone, notes, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'pending')"
            )->execute([$id, $userId, $guestName, $guestEmail, $guestPhone, $fullNotes]);
        } else {
            // Guest — exclude user_id column entirely so it defaults to NULL
            db()->prepare(
                "INSERT INTO hotel_bookings
                 (hotel_id, guest_name, guest_email, guest_phone, notes, status)
                 VALUES (?, ?, ?, ?, ?, 'pending')"
            )->execute([$id, $guestName, $guestEmail, $guestPhone, $fullNotes]);
        }

        flash('success', 'Share booking request submitted! Our team will connect you with the hotel company shortly. ✅');
        redirect('hotel-detail.php?id=' . $id . '&booked=1');
    }
}

// ── Fetch hotel ───────────────────────────────────────────────
$stmt = db()->prepare("SELECT * FROM hotels WHERE id = ?");
$stmt->execute([$id]);
$hotel = $stmt->fetch();
if (!$hotel) { flash('error', 'Hotel not found.'); redirect('invest.php'); }

$amenities = json_decode($hotel['amenities'] ?? '[]', true) ?: [];
$available = $hotel['total_shares'] - $hotel['sold_shares'];
$pctSold   = $hotel['total_shares'] > 0 ? round($hotel['sold_shares'] / $hotel['total_shares'] * 100) : 0;

// My booking
$myBooking = null;
if (isLoggedIn()) {
    $mb = db()->prepare("SELECT * FROM hotel_bookings WHERE hotel_id=? AND user_id=? ORDER BY created_at DESC LIMIT 1");
    $mb->execute([$id, $_SESSION['user_id']]);
    $myBooking = $mb->fetch();
}

// Other hotels
$others = db()->prepare("SELECT * FROM hotels WHERE id != ? AND status='available' ORDER BY RAND() LIMIT 3");
$others->execute([$id]);
$otherHotels = $others->fetchAll();

$roi     = (float)$hotel['expected_roi'];
$stars   = $roi >= 14 ? 5 : ($roi >= 11 ? 4 : 3);
$starStr = str_repeat('★', $stars) . str_repeat('☆', 5 - $stars);

$amenityIcons = [
    'Beach Access' => '🏖', 'Spa' => '💆', 'Pool' => '🏊', 'Restaurant' => '🍽',
    'Rooftop Bar' => '🍹', 'Fitness Center' => '🏋', 'Ski Access' => '⛷',
    'Convention Center' => '🎪', 'Business Center' => '💼', 'Conference' => '📋',
    'Concierge' => '🛎', 'Multiple Restaurants' => '🍴', 'Adventure Tours' => '🧗',
    'Parking' => '🚗', 'Wifi' => '📶', 'Bar' => '🍸', 'Gym' => '🏋',
    'Sauna' => '🧖', 'Kids Club' => '🧒', 'Golf' => '⛳',
];

// Pre-fill from logged-in user
$prefillName  = '';
$prefillEmail = '';
if (isLoggedIn()) {
    $cu = currentUser();
    $prefillName  = trim(($cu['first_name'] ?? '') . ' ' . ($cu['last_name'] ?? ''));
    $prefillEmail = $cu['email'] ?? '';
}

$pageTitle  = e($hotel['name']);
$activePage = 'invest';
require 'includes/header.php';
?>

<style>
.hd-wrap { max-width: 1100px; margin: 0 auto; padding: 0 20px 60px; }

.hd-hero {
  width: 100%; height: 420px; position: relative; overflow: hidden;
  border-radius: 0 0 20px 20px; margin-bottom: 32px; background: #1a1a2e;
}
.hd-hero img { width:100%; height:100%; object-fit:cover; opacity:.82; display:block; }
.hd-hero-overlay {
  position:absolute; inset:0;
  background:linear-gradient(to top,rgba(0,0,0,.78) 0%,rgba(0,0,0,.1) 55%,transparent 100%);
  display:flex; flex-direction:column; justify-content:flex-end;
  padding:32px 36px; color:#fff;
}
.hd-back-btn {
  position:absolute; top:20px; left:20px;
  background:rgba(255,255,255,.18); backdrop-filter:blur(6px);
  border:1px solid rgba(255,255,255,.3); color:#fff;
  border-radius:8px; padding:8px 16px; font-size:.85rem; font-weight:600;
  cursor:pointer; text-decoration:none;
}
.hd-hero-title  { font-size:2rem; font-weight:800; margin-bottom:6px; text-shadow:0 2px 8px rgba(0,0,0,.4); }
.hd-hero-loc    { font-size:.95rem; opacity:.9; margin-bottom:10px; }
.hd-hero-stars  { color:#f59e0b; font-size:1.1rem; letter-spacing:2px; }

.hd-body { display:grid; grid-template-columns:1fr 340px; gap:28px; }
@media(max-width:860px){ .hd-body { grid-template-columns:1fr; } }

.hd-card { background:#fff; border-radius:14px; box-shadow:0 2px 12px rgba(0,0,0,.07); padding:22px; margin-bottom:20px; }
.hd-card h3 { font-size:1rem; font-weight:700; margin-bottom:14px; color:#1a1a2e; }
.hd-desc { font-size:.9rem; color:#4b5563; line-height:1.75; }

/* Middleman notice banner */
.hd-middleman-banner {
  background:linear-gradient(135deg,#f0fdf4,#e0f7ef);
  border:1.5px solid #6ee7b7;
  border-radius:12px; padding:16px 20px; margin-bottom:20px;
  display:flex; gap:14px; align-items:flex-start;
}
.hd-middleman-banner .icon { font-size:1.6rem; flex-shrink:0; margin-top:2px; }
.hd-middleman-banner h4 { font-size:.9rem; font-weight:700; color:#065f46; margin-bottom:4px; }
.hd-middleman-banner p  { font-size:.82rem; color:#047857; line-height:1.5; margin:0; }

.hd-metrics { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; margin-bottom:20px; }
@media(max-width:560px){ .hd-metrics { grid-template-columns:repeat(2,1fr); } }
.hd-metric { background:#f8fafc; border-radius:10px; padding:14px 16px; text-align:center; }
.hd-metric-label { font-size:.72rem; color:#9ca3af; text-transform:uppercase; letter-spacing:.04em; margin-bottom:4px; }
.hd-metric-value { font-size:1.05rem; font-weight:800; color:#1a1a2e; }
.hd-metric-value.green { color:#0d9f6e; }

.hd-progress-bar { height:8px; background:#e5e7eb; border-radius:10px; overflow:hidden; margin:8px 0 4px; }
.hd-progress-fill { height:100%; background:#0d9f6e; border-radius:10px; }

.amenity-grid { display:flex; flex-wrap:wrap; gap:10px; }
.amenity-pill {
  display:inline-flex; align-items:center; gap:6px;
  background:#f0fdf4; border:1px solid #d1fae5; color:#065f46;
  border-radius:20px; padding:6px 14px; font-size:.82rem; font-weight:600;
}

/* How it works steps */
.how-steps { display:flex; flex-direction:column; gap:12px; }
.how-step { display:flex; gap:14px; align-items:flex-start; }
.how-step-num {
  width:28px; height:28px; border-radius:50%;
  background:#0d9f6e; color:#fff;
  font-size:.8rem; font-weight:800;
  display:flex; align-items:center; justify-content:center;
  flex-shrink:0; margin-top:2px;
}
.how-step-text h5 { font-size:.85rem; font-weight:700; color:#1a1a2e; margin-bottom:2px; }
.how-step-text p  { font-size:.8rem; color:#6b7280; margin:0; line-height:1.5; }

/* Book Now sidebar */
.hd-book-card { background:#fff; border-radius:14px; box-shadow:0 2px 18px rgba(0,0,0,.09); padding:24px; margin-bottom:20px; }
.hd-book-title { font-size:1.05rem; font-weight:700; color:#1a1a2e; margin-bottom:4px; }
.hd-book-sub   { font-size:.82rem; color:#9ca3af; margin-bottom:18px; }

.hd-field { margin-bottom:13px; }
.hd-field label { display:block; font-size:.8rem; font-weight:600; color:#374151; margin-bottom:5px; }
.hd-field input, .hd-field textarea {
  width:100%; padding:10px 13px;
  border:1.5px solid #e5e7eb; border-radius:8px;
  font-size:.88rem; font-family:inherit; outline:none;
  box-sizing:border-box; transition:border-color .15s;
}
.hd-field input:focus { border-color:#0d9f6e; }

.btn-book-now {
  width:100%; padding:13px;
  background:#0d9f6e; color:#fff;
  border:none; border-radius:10px;
  font-size:.95rem; font-weight:700;
  cursor:pointer; font-family:inherit;
  transition:background .15s; margin-top:4px;
}
.btn-book-now:hover { background:#0a7d57; }

.booked-badge { background:#d1fae5; color:#065f46; border-radius:10px; padding:12px 14px; font-size:.85rem; font-weight:600; margin-bottom:12px; text-align:center; }

.hd-info-row { display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid #f3f4f6; font-size:.85rem; }
.hd-info-row:last-child { border-bottom:none; }
.hd-info-label { color:#9ca3af; }
.hd-info-value { font-weight:600; color:#1a1a2e; }

.other-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:18px; margin-top:14px; }
@media(max-width:760px){ .other-grid { grid-template-columns:1fr 1fr; } }
@media(max-width:480px){ .other-grid { grid-template-columns:1fr; } }
.other-card { border-radius:12px; overflow:hidden; background:#fff; box-shadow:0 2px 10px rgba(0,0,0,.07); cursor:pointer; transition:transform .15s; text-decoration:none; display:block; color:inherit; }
.other-card:hover { transform:translateY(-3px); }
.other-card img { width:100%; height:140px; object-fit:cover; display:block; }
.other-card-body { padding:12px 14px; }
.other-card-name { font-weight:700; font-size:.88rem; margin-bottom:2px; }
.other-card-loc  { font-size:.76rem; color:#9ca3af; margin-bottom:4px; }
.other-card-roi  { font-size:.82rem; color:#0d9f6e; font-weight:700; }
</style>

<?php $sf = flash('success'); $ef = flash('error'); ?>

<!-- HERO -->
<div class="hd-hero">
  <img src="<?= !empty($hotel['image']) ? e($hotel['image']) : 'assets/images/h1.png' ?>"
       alt="<?= e($hotel['name']) ?>"
       onerror="this.src='assets/images/h1.png'" />
  <a href="invest.php" class="hd-back-btn">← Back</a>
  <div class="hd-hero-overlay">
    <div class="hd-hero-title"><?= e($hotel['name']) ?></div>
    <div class="hd-hero-loc">📍 <?= e($hotel['location']) ?></div>
    <div class="hd-hero-stars"><?= $starStr ?> &nbsp;<?= $stars ?> Star Hotel</div>
  </div>
</div>

<div class="hd-wrap">

  <?php if ($sf): ?>
    <div class="alert alert-success" style="margin-bottom:20px;">✅ <?= e($sf) ?></div>
  <?php endif; ?>
  <?php if ($ef): ?>
    <div class="alert alert-error" style="margin-bottom:20px;">❌ <?= e($ef) ?></div>
  <?php endif; ?>
  <?php if (!empty($bookErrors ?? [])): ?>
    <?php foreach ($bookErrors as $be): ?>
      <div class="alert alert-error" style="margin-bottom:8px;">❌ <?= e($be) ?></div>
    <?php endforeach; ?>
  <?php endif; ?>

  <!-- Middleman notice -->
  <div class="hd-middleman-banner">
    <div class="icon">🤝</div>
    <div>
      <h4>How HomeLandBD Investment Works</h4>
      <p>We act as a trusted <strong>middleman</strong> between you and the hotel company. Submit your share booking interest below — our team will verify your request and connect you directly with <strong><?= e($hotel['name']) ?></strong> to complete the transaction.</p>
    </div>
  </div>

  <div class="hd-body">

    <!-- ── LEFT ── -->
    <div>

      <!-- Metrics -->
      <div class="hd-metrics">
        <div class="hd-metric">
          <div class="hd-metric-label">Price / Share</div>
          <div class="hd-metric-value">৳<?= number_format((float)$hotel['price_per_share'],0) ?></div>
        </div>
        <div class="hd-metric">
          <div class="hd-metric-label">Expected ROI</div>
          <div class="hd-metric-value green"><?= $roi ?>%</div>
        </div>
        <div class="hd-metric">
          <div class="hd-metric-label">Total Shares</div>
          <div class="hd-metric-value"><?= number_format($hotel['total_shares']) ?></div>
        </div>
        <div class="hd-metric">
          <div class="hd-metric-label">Shares Available</div>
          <div class="hd-metric-value green"><?= number_format($available) ?></div>
        </div>
        <div class="hd-metric">
          <div class="hd-metric-label">Funded</div>
          <div class="hd-metric-value"><?= $pctSold ?>%</div>
        </div>
        <div class="hd-metric">
          <div class="hd-metric-label">Status</div>
          <div class="hd-metric-value" style="color:<?= $hotel['status']==='available'?'#0d9f6e':'#ef4444' ?>">
            <?= ucfirst(e($hotel['status'])) ?>
          </div>
        </div>
      </div>

      <!-- Progress bar -->
      <div class="hd-card" style="padding:18px 22px;">
        <div style="display:flex;justify-content:space-between;font-size:.82rem;color:#6b7280;margin-bottom:4px;">
          <span>Share Availability</span>
          <span><?= number_format($hotel['sold_shares']) ?> / <?= number_format($hotel['total_shares']) ?> shares reserved</span>
        </div>
        <div class="hd-progress-bar">
          <div class="hd-progress-fill" style="width:<?= $pctSold ?>%"></div>
        </div>
        <div style="font-size:.78rem;color:#9ca3af;margin-top:4px;"><?= 100-$pctSold ?>% still available for booking</div>
      </div>

      <!-- Description -->
      <div class="hd-card">
        <h3>About This Hotel</h3>
        <p class="hd-desc"><?= nl2br(e($hotel['description'])) ?></p>
      </div>

      <!-- Amenities -->
      <?php if (!empty($amenities)): ?>
      <div class="hd-card">
        <h3>Amenities &amp; Features</h3>
        <div class="amenity-grid">
          <?php foreach ($amenities as $am): ?>
            <span class="amenity-pill"><?= $amenityIcons[$am] ?? '✔' ?> <?= e($am) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- How it works -->
      <div class="hd-card">
        <h3>How the Investment Process Works</h3>
        <div class="how-steps">
          <div class="how-step">
            <div class="how-step-num">1</div>
            <div class="how-step-text">
              <h5>Submit Your Booking Interest</h5>
              <p>Fill in your name, email and phone number in the form. Tell us how many shares you are interested in purchasing.</p>
            </div>
          </div>
          <div class="how-step">
            <div class="how-step-num">2</div>
            <div class="how-step-text">
              <h5>HomeLandBD Verifies &amp; Connects</h5>
              <p>Our team reviews your request and contacts you within 24–48 hours to confirm the share details and pricing.</p>
            </div>
          </div>
          <div class="how-step">
            <div class="how-step-num">3</div>
            <div class="how-step-text">
              <h5>Deal with the Hotel Company</h5>
              <p>We connect you directly with <?= e($hotel['name']) ?>. The actual share purchase and payment happen between you and the hotel.</p>
            </div>
          </div>
          <div class="how-step">
            <div class="how-step-num">4</div>
            <div class="how-step-text">
              <h5>Earn Your Returns</h5>
              <p>Once the share deal is finalised with the hotel company, you start earning your expected ROI of <?= $roi ?>% per year.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Other hotels -->
      <?php if (!empty($otherHotels)): ?>
      <div style="margin-top:8px;">
        <h3 style="font-size:1rem;font-weight:700;margin-bottom:14px;color:#1a1a2e;">Other Investment Opportunities</h3>
        <div class="other-grid">
          <?php foreach ($otherHotels as $i2 => $oh):
            $oImg = !empty($oh['image']) ? e($oh['image']) : 'assets/images/h' . (($i2%4)+1) . '.png';
          ?>
            <a class="other-card" href="hotel-detail.php?id=<?= $oh['id'] ?>">
              <img src="<?= $oImg ?>" alt="<?= e($oh['name']) ?>" onerror="this.src='assets/images/h1.png'" />
              <div class="other-card-body">
                <div class="other-card-name"><?= e($oh['name']) ?></div>
                <div class="other-card-loc">📍 <?= e($oh['location']) ?></div>
                <div class="other-card-roi">ROI: <?= (float)$oh['expected_roi'] ?>% / yr</div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

    </div><!-- /left -->

    <!-- ── RIGHT ── -->
    <div>

      <!-- BOOK NOW CARD -->
      <div class="hd-book-card">
        <div class="hd-book-title">📋 Book Your Share Interest</div>
        <div class="hd-book-sub">We'll connect you with <?= e($hotel['name']) ?></div>

        <?php if ($myBooking && $myBooking['status'] === 'pending' && !isset($_GET['rebook'])): ?>
          <div class="booked-badge">
            ✅ Your booking interest is submitted!<br>
            <span style="font-weight:400;font-size:.8rem;">Our team will contact you within 24–48 hours.</span>
          </div>
          <a href="hotel-detail.php?id=<?= $id ?>&rebook=1"
             style="font-size:.82rem;color:#0d9f6e;display:block;text-align:center;margin-top:6px;">
            Submit another request
          </a>
        <?php else: ?>

          <form method="POST" action="hotel-detail.php?id=<?= $id ?>">
            <input type="hidden" name="action" value="book" />

            <div class="hd-field">
              <label>Full Name *</label>
              <input type="text" name="guest_name" placeholder="Your full name"
                     value="<?= e($prefillName) ?>" required />
            </div>

            <div class="hd-field">
              <label>Email Address *</label>
              <input type="email" name="guest_email" placeholder="your@email.com"
                     value="<?= e($prefillEmail) ?>" required />
            </div>

            <div class="hd-field">
              <label>Phone Number *</label>
              <input type="text" name="guest_phone" placeholder="+880 1xxx-xxxxxx" required />
            </div>

            <div class="hd-field">
              <label>Number of Shares Interested In</label>
              <input type="number" name="shares_interest" min="1"
                     max="<?= $available ?>" placeholder="e.g. 10" />
            </div>

            <div class="hd-field">
              <label>Message <span style="color:#9ca3af;font-weight:400;">(optional)</span></label>
              <input type="text" name="notes" placeholder="Any questions or specific requirements..." />
            </div>

            <button type="submit" class="btn-book-now">📋 Book Now</button>
          </form>

        <?php endif; ?>
      </div>

      <!-- Quick Info -->
      <div class="hd-card">
        <h3>Quick Info</h3>
        <div class="hd-info-row">
          <span class="hd-info-label">Location</span>
          <span class="hd-info-value">📍 <?= e($hotel['location']) ?></span>
        </div>
        <div class="hd-info-row">
          <span class="hd-info-label">Rating</span>
          <span class="hd-info-value" style="color:#f59e0b;"><?= str_repeat('★',$stars) ?> <?= $stars ?> Star</span>
        </div>
        <div class="hd-info-row">
          <span class="hd-info-label">Price / Share</span>
          <span class="hd-info-value" style="color:#0d9f6e;">৳<?= number_format((float)$hotel['price_per_share'],0) ?></span>
        </div>
        <div class="hd-info-row">
          <span class="hd-info-label">Expected ROI</span>
          <span class="hd-info-value" style="color:#0d9f6e;"><?= $roi ?>% / year</span>
        </div>
        <div class="hd-info-row">
          <span class="hd-info-label">Availability</span>
          <span class="hd-info-value"><?= number_format($available) ?> shares left</span>
        </div>
        <div class="hd-info-row">
          <span class="hd-info-label">Our Role</span>
          <span class="hd-info-value">Middleman 🤝</span>
        </div>
      </div>

      <!-- Disclaimer -->
      <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:14px 16px;font-size:.78rem;color:#92400e;line-height:1.6;">
        ⚠️ <strong>Disclaimer:</strong> HomeLandBD facilitates connections between investors and hotel companies. We do not directly handle share purchases or guarantee returns. All transactions are between the investor and the hotel company.
      </div>

    </div><!-- /right -->
  </div>
</div>

<?php require 'includes/footer.php'; ?>
