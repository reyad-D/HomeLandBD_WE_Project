<?php
require 'config.php';
require 'includes/payments.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('
    SELECT p.*, u.first_name, u.last_name, u.created_at AS member_since
    FROM properties p JOIN users u ON u.id = p.user_id
    WHERE p.id = ?');
$stmt->execute([$id]);
$prop = $stmt->fetch();
if ($prop && $prop['status'] === 'archived') {   // hidden, except for the owner and people who booked a visit
    $b = db()->prepare("SELECT 1 FROM appointments WHERE property_id = ? AND user_id = ? AND payment_status = 'paid' LIMIT 1");
    $b->execute([$id, (int)($_SESSION['user_id'] ?? 0)]);
    if ((int)$prop['user_id'] !== (int)($_SESSION['user_id'] ?? 0) && !$b->fetchColumn()) $prop = false;
}
if (!$prop) {
    http_response_code(404);
    flash('error', 'That property is no longer listed.');
    redirect('buy.php');
}

// Count one view per visitor session
if (empty($_SESSION['viewed'][$id])) {
    $_SESSION['viewed'][$id] = true;
    db()->prepare('UPDATE properties SET views = views + 1 WHERE id = ?')->execute([$id]);
}

$isOwner = isLoggedIn() && (int)$prop['user_id'] === (int)$_SESSION['user_id'];
$wished  = in_array($id, wished_ids(), true);
$me      = currentUser();

$rel = db()->prepare("SELECT * FROM properties WHERE type = ? AND id <> ? AND status = 'available' ORDER BY ABS(price - ?) LIMIT 3");
$rel->execute([$prop['type'], $id, $prop['price']]);
$related = $rel->fetchAll();

$pricePerSqft = $prop['area'] ? $prop['price'] / $prop['area'] : 0;

$pageTitle  = $prop['title'];
$metaDesc   = mb_strimwidth(strip_tags((string)$prop['description']), 0, 155, '…');
$activePage = 'buy';
require 'includes/header.php';
?>

<section class="wrap" style="padding-top:28px">
  <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><?= icon('chev-r', 14) ?><a href="<?= url('buy.php') ?>">Buy</a><?= icon('chev-r', 14) ?><a href="<?= url('buy.php?q=' . urlencode($prop['city'])) ?>"><?= e($prop['city']) ?></a><?= icon('chev-r', 14) ?><span><?= e(mb_strimwidth($prop['title'], 0, 40, '…')) ?></span></div>

  <div class="gallery" style="grid-template-columns:1fr">
    <div><img src="<?= e(imageFor($prop)) ?>" alt="<?= e($prop['title']) ?>"></div>
  </div>

  <div class="detail-head">
    <div>
      <div class="row" style="gap:8px;margin-bottom:14px">
        <span class="badge"><?= e($prop['type']) ?></span>
        <?= status_badge($prop['status']) ?>
        <?php if ($prop['featured']): ?><span class="badge badge-warn">Featured</span><?php endif; ?>
      </div>
      <h1 class="display-sm" style="max-width:22ch"><?= e($prop['title']) ?></h1>
      <p class="p-loc" style="margin-top:12px;font-size:1rem"><?= icon('pin', 17) ?> <?= e(trim($prop['address'] . ', ' . $prop['city'], ', ')) ?></p>
    </div>
    <div class="detail-side">
      <div class="detail-price num"><?= formatPrice((float)$prop['price']) ?></div>
      <?php if ($prop['price'] >= 100000): ?><p class="detail-short num"><?= shortPrice((float)$prop['price']) ?></p><?php endif; ?>
      <?php if ($pricePerSqft): ?><p class="muted small" style="margin-top:8px"><?= formatPrice($pricePerSqft) ?> per sqft</p><?php endif; ?>
    </div>
  </div>

  <div class="split">
    <div>
      <div class="specs reveal">
        <div class="spec"><div class="k"><?= icon('bed', 15) ?>Bedrooms</div><div class="v"><?= (int)$prop['bedrooms'] ?: '—' ?></div></div>
        <div class="spec"><div class="k"><?= icon('bath', 15) ?>Bathrooms</div><div class="v"><?= (int)$prop['bathrooms'] ?: '—' ?></div></div>
        <div class="spec"><div class="k"><?= icon('area', 14) ?>Area</div><div class="v num"><?= number_format((int)$prop['area']) ?> <span class="small muted">sqft</span></div></div>
        <div class="spec"><div class="k"><?= icon('calendar', 15) ?>Built</div><div class="v"><?= $prop['year_built'] ? (int)$prop['year_built'] : '—' ?></div></div>
      </div>

      <h2 class="form-section" style="font-size:1.6rem">About this property</h2>
      <div class="prose"><?= nl2br(e($prop['description'] ?: 'The owner has not added a description yet.')) ?></div>

      <h2 class="form-section" style="font-size:1.6rem">Details</h2>
      <div class="facts">
        <div class="fact"><span>Property type</span><span><?= ucfirst(e($prop['type'])) ?></span></div>
        <div class="fact"><span>Status</span><span><?= ucfirst(e($prop['status'])) ?></span></div>
        <div class="fact"><span>Parking</span><span><?= $prop['parking'] ? 'Yes' : 'No' ?></span></div>
        <div class="fact"><span>Furnished</span><span><?= $prop['furnished'] ? 'Yes' : 'No' ?></span></div>
        <div class="fact"><span>Listed on</span><span><?= date('j M Y', strtotime($prop['created_at'])) ?></span></div>
        <div class="fact"><span>Listing ID</span><span class="num">HL-<?= str_pad((string)$id, 5, '0', STR_PAD_LEFT) ?></span></div>
        <div class="fact"><span>Views</span><span class="num"><?= number_format((int)$prop['views']) ?></span></div>
      </div>

      <h2 class="form-section" style="font-size:1.6rem">Location</h2>
      <div class="facts">
        <div class="fact"><span>Street address</span><span style="text-align:right"><?= e($prop['address'] ?: '—') ?></span></div>
        <div class="fact"><span>City</span><span><?= e($prop['city'] ?: '—') ?></span></div>
        <div class="fact"><span>Division</span><span><?= e($prop['state'] ?: '—') ?></span></div>
        <div class="fact"><span>Postcode</span><span><?= e($prop['zip'] ?: '—') ?></span></div>
      </div>
      <?php $mapQ = urlencode(trim($prop['address'] . ', ' . $prop['city'] . ', Bangladesh', ', ')); ?>
      <div class="map-embed reveal">
        <iframe src="https://maps.google.com/maps?q=<?= $mapQ ?>&amp;z=15&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map of <?= e($prop['title']) ?>"></iframe>
      </div>
      <p class="small muted" style="margin-top:10px"><?= icon('pin', 14) ?> Approximate location from the listed address. <a class="text-link" style="border:0" href="https://www.google.com/maps/search/?api=1&amp;query=<?= $mapQ ?>" target="_blank" rel="noopener">Open in Google Maps</a></p>
    </div>

    <aside class="sticky" id="contact">
      <div class="panel">
        <div class="agent">
          <span class="avatar"><?= e(initials($prop)) ?></span>
          <div><strong><?= e($prop['first_name'] . ' ' . $prop['last_name']) ?></strong><div class="small muted">Owner · member since <?= date('Y', strtotime($prop['member_since'])) ?></div></div>
        </div>

        <?php if ($isOwner): ?>
          <p class="muted small" style="margin-bottom:16px">This is your listing. Enquiries from buyers appear in your profile.</p>
          <a href="<?= url('profile.php#enquiries') ?>" class="btn btn-primary btn-block">View enquiries</a>
          <a href="<?= url('sell.php') ?>" class="btn btn-ghost btn-block" style="margin-top:10px">Manage my listings</a>
        <?php elseif ($prop['status'] !== 'available'): ?>
          <p class="muted">This property is <?= e($prop['status']) ?> and no longer taking enquiries.</p>
        <?php else: ?>
          <?php if (payments_available()): ?>
          <div class="book-cta">
            <div><strong>Visit in person</strong><div class="small muted">Pick a day · <?= formatPrice(booking_fee()) ?> booking fee</div></div>
            <a class="btn btn-primary" href="<?= url('book.php?id=' . $id) ?>"><?= icon('calendar', 17) ?> Book a visit</a>
          </div>
          <?php endif; ?>
          <h3 style="margin-bottom:16px">Ask the owner</h3>
          <form id="inquiryForm" novalidate>
            <input type="hidden" name="property_id" value="<?= $id ?>">
            <div class="field"><label for="q-name">Your name</label><input class="input" id="q-name" name="name" required maxlength="120" value="<?= e($me ? $me['first_name'] . ' ' . $me['last_name'] : '') ?>"></div>
            <div class="field"><label for="q-email">Email</label><input class="input" type="email" id="q-email" name="email" required value="<?= e($me['email'] ?? '') ?>"></div>
            <div class="field"><label for="q-phone">Mobile (optional)</label><input class="input" type="tel" id="q-phone" name="phone" value="<?= e($me['phone'] ?? '') ?>"></div>
            <div class="field"><label for="q-msg">Message</label><textarea class="textarea" id="q-msg" name="message" required maxlength="2000" style="min-height:100px">Hello, I'm interested in "<?= e($prop['title']) ?>". Is it still available, and when could I visit?</textarea></div>
            <input type="text" name="website" tabindex="-1" autocomplete="off" class="sr-only" aria-hidden="true">
            <button class="btn btn-primary btn-block" type="submit"><?= icon('message', 17) ?> Send enquiry</button>
          </form>
        <?php endif; ?>

        <div class="row" style="margin-top:12px">
          <?php if (!$isOwner): ?>
            <button class="btn btn-ghost" style="flex:1" data-wish="<?= $id ?>" aria-pressed="<?= $wished ? 'true' : 'false' ?>"><?= icon('heart', 17) ?> <span data-wish-label><?= $wished ? 'Saved' : 'Save' ?></span></button>
          <?php endif; ?>
          <button class="btn btn-ghost" style="flex:1" data-copy-link><?= icon('share', 17) ?> Share</button>
        </div>
      </div>
      <p class="small muted" style="margin-top:14px;display:flex;gap:8px"><?= icon('shield', 16) ?> Never send money before visiting a property and checking the deed.</p>
    </aside>
  </div>
</section>

<?php if (!$isOwner && $prop['status'] === 'available'): ?>
<div class="buy-bar" id="buyBar">
  <span class="bb-price num"><?= shortPrice((float)$prop['price']) ?></span>
  <a class="btn btn-ghost" href="#inquiryForm">Enquire</a>
  <?php if (payments_available()): ?><a class="btn btn-primary" href="<?= url('book.php?id=' . $id) ?>">Book a visit</a><?php endif; ?>
</div>
<?php endif; ?>

<?php if ($related): ?>
<section class="section-sm" style="margin-top:60px;border-top:1px solid var(--line)">
  <div class="wrap">
    <div class="rail-head" style="margin-top:30px"><h2>Similar <?= e($prop['type']) ?>s</h2><a href="<?= url('buy.php?type=' . $prop['type']) ?>" class="text-link">See all <?= icon('arrow-r', 16) ?></a></div>
    <div class="cards"><?php foreach ($related as $r) echo property_card($r, in_array((int)$r['id'], wished_ids(), true), 'reveal'); ?></div>
  </div>
</section>
<?php endif; ?>

<?php
$extraJs = <<<'JS'
<script>
// The mobile bar steps aside while the real booking and enquiry panel is on screen
const bar = document.getElementById('buyBar'), contact = document.getElementById('contact');
if (bar && contact && 'IntersectionObserver' in window) {
  new IntersectionObserver(es => bar.classList.toggle('is-off', es[0].isIntersecting), { rootMargin: '0px 0px -80px 0px' }).observe(contact);
}
const f = document.getElementById('inquiryForm');
if (f) f.addEventListener('submit', async e => {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(f));
  if (!data.name.trim() || !/^\S+@\S+\.\S+$/.test(data.email) || data.message.trim().length < 10) {
    toast('Add your name, a valid email and a short message', 'error'); return;
  }
  const btn = f.querySelector('button[type=submit]');
  btn.classList.add('is-loading');
  try {
    const r = await postJSON('api/inquiry.php', data);
    f.innerHTML = '<div class="notice notice-ok" style="margin:0">' + r.message + '</div>';
  } catch (err) { toast(err.message, 'error'); }
  finally { btn.classList.remove('is-loading'); }
});
</script>
JS;
require 'includes/footer.php';
