<?php
require 'config.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('buy.php');

// Fetch property
$stmt = db()->prepare("
    SELECT p.*, u.first_name, u.last_name, u.email
    FROM properties p
    LEFT JOIN users u ON u.id = p.user_id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$prop = $stmt->fetch();

if (!$prop) {
    flash('error', 'Property not found.');
    redirect('buy.php');
}

// Check wishlist
$wq = db()->prepare("SELECT id FROM wishlist WHERE user_id=? AND property_id=?");
$wq->execute([$_SESSION['user_id'], $id]);
$wishlisted = (bool)$wq->fetch();

// Related properties (same type, different id)
$related = db()->prepare("
    SELECT * FROM properties
    WHERE type = ? AND id != ? AND status = 'available'
    ORDER BY RAND() LIMIT 3
");
$related->execute([$prop['type'], $id]);
$relatedProps = $related->fetchAll();

// Image helper - get correct local image path
function getPropImage($prop) {
    if ($prop['image']) return $prop['image'];
    $prefix = [
        'apartment'  => 'a',
        'house'      => 'h',
        'land'       => 'l',
        'villa'      => 'v',
        'commercial' => 'c',
    ];
    $p = $prefix[$prop['type']] ?? 'h';
    return "/realestate/assets/images/{$p}1.jpg";
}

$pageTitle  = e($prop['title']);
$activePage = 'buy';
require 'includes/header.php';
?>

<style>
.detail-hero {
  position: relative;
  width: 100%;
  height: 420px;
  background: var(--gray-200);
  overflow: hidden;
}
.detail-hero img {
  width: 100%; height: 100%;
  object-fit: cover;
}
.detail-hero-overlay {
  position: absolute;
  bottom: 0; left: 0; right: 0;
  background: linear-gradient(transparent, rgba(0,0,0,0.7));
  padding: 32px 24px 24px;
  color: white;
}
.detail-price {
  font-size: 2rem;
  font-weight: 800;
  color: white;
}
.detail-title {
  font-size: 1.4rem;
  font-weight: 700;
  margin-bottom: 6px;
}
.detail-location {
  font-size: 0.9rem;
  opacity: 0.85;
  display: flex;
  align-items: center;
  gap: 6px;
}
.detail-body {
  display: grid;
  grid-template-columns: 1fr 320px;
  gap: 24px;
  margin-top: 24px;
}
.detail-card {
  background: var(--white);
  border: 1.5px solid var(--gray-200);
  border-radius: var(--radius-lg);
  padding: 24px;
  margin-bottom: 20px;
}
.detail-card h3 {
  font-size: 1rem;
  font-weight: 700;
  margin-bottom: 16px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--gray-100);
  display: flex;
  align-items: center;
  gap: 8px;
}
.feature-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
}
.feature-item {
  background: var(--gray-50);
  border-radius: var(--radius);
  padding: 14px;
  text-align: center;
}
.feature-item .fi-icon { font-size: 1.3rem; margin-bottom: 6px; }
.feature-item .fi-val  { font-weight: 700; font-size: 0.95rem; }
.feature-item .fi-lbl  { font-size: 0.75rem; color: var(--gray-500); margin-top: 2px; }
.badge-check {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: var(--primary-light);
  color: var(--primary);
  font-size: 0.82rem;
  font-weight: 600;
  padding: 5px 12px;
  border-radius: 20px;
  margin: 4px;
}
.agent-card {
  background: var(--white);
  border: 1.5px solid var(--gray-200);
  border-radius: var(--radius-lg);
  padding: 20px;
  margin-bottom: 16px;
  text-align: center;
}
.agent-avatar {
  width: 64px; height: 64px;
  border-radius: 50%;
  background: var(--primary);
  color: white;
  font-size: 1.4rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 12px;
}
.contact-form input,
.contact-form textarea {
  width: 100%;
  padding: 9px 13px;
  border: 1.5px solid var(--gray-200);
  border-radius: 8px;
  font-size: 0.85rem;
  font-family: inherit;
  outline: none;
  margin-bottom: 10px;
  transition: border-color 0.2s;
}
.contact-form input:focus,
.contact-form textarea:focus { border-color: var(--primary); }
.contact-form textarea { min-height: 90px; resize: vertical; }
.related-grid {
  display: grid;
  grid-template-columns: repeat(3,1fr);
  gap: 16px;
  margin-top: 16px;
}
.status-pill {
  display: inline-block;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 0.78rem;
  font-weight: 700;
  margin-left: 10px;
}
.pill-available { background: #dcfce7; color: #16a34a; }
.pill-sold      { background: #fee2e2; color: #dc2626; }
.pill-pending   { background: #fef3c7; color: #b45309; }
@media(max-width:900px) {
  .detail-body { grid-template-columns: 1fr; }
  .feature-grid { grid-template-columns: repeat(2,1fr); }
  .related-grid { grid-template-columns: repeat(2,1fr); }
  .detail-hero { height: 260px; }
}
@media(max-width:600px) {
  .related-grid { grid-template-columns: 1fr; }
  .detail-price { font-size: 1.5rem; }
  .detail-title { font-size: 1.1rem; }
}
</style>

<!-- BACK BUTTON -->
<div style="max-width:1400px;margin:16px auto;padding:0 20px;">
  <button onclick="history.back()" class="btn btn-outline btn-sm">
    ← Back to Listings
  </button>
</div>

<!-- HERO IMAGE -->
<div class="detail-hero">
  <img src="<?= e(getPropImage($prop)) ?>"
       alt="<?= e($prop['title']) ?>"
       onerror="this.src='https://images.unsplash.com/photo-1570129477492-45c003edd2be?w=1200&q=80'" />
  <div class="detail-hero-overlay">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
      <span class="prop-badge badge-<?= e($prop['type']) ?>" style="position:static;">
        <?= ucfirst(e($prop['type'])) ?>
      </span>
      <span class="status-pill pill-<?= e($prop['status']) ?>">
        <?= ucfirst(e($prop['status'])) ?>
      </span>
    </div>
    <div class="detail-title"><?= e($prop['title']) ?></div>
    <div class="detail-location">📍 <?= e($prop['address'] ? $prop['address'].', ' : '') ?><?= e($prop['city'].', '.$prop['state']) ?></div>
    <div class="detail-price"><?= formatPrice((float)$prop['price']) ?></div>
  </div>
</div>

<!-- BODY -->
<main class="main-content" style="max-width:1400px;">
  <div class="detail-body">

    <!-- LEFT COLUMN -->
    <div>

      <!-- KEY FEATURES -->
      <div class="detail-card">
        <h3>🏠 Property Features</h3>
        <div class="feature-grid">
          <?php if ($prop['bedrooms']): ?>
          <div class="feature-item">
            <div class="fi-icon">🛏</div>
            <div class="fi-val"><?= (int)$prop['bedrooms'] ?></div>
            <div class="fi-lbl">Bedrooms</div>
          </div>
          <?php endif; ?>
          <?php if ($prop['bathrooms']): ?>
          <div class="feature-item">
            <div class="fi-icon">🚿</div>
            <div class="fi-val"><?= (int)$prop['bathrooms'] ?></div>
            <div class="fi-lbl">Bathrooms</div>
          </div>
          <?php endif; ?>
          <?php if ($prop['area']): ?>
          <div class="feature-item">
            <div class="fi-icon">📐</div>
            <div class="fi-val"><?= number_format((int)$prop['area']) ?></div>
            <div class="fi-lbl">Sqft Area</div>
          </div>
          <?php endif; ?>
          <?php if ($prop['year_built']): ?>
          <div class="feature-item">
            <div class="fi-icon">🏗</div>
            <div class="fi-val"><?= e($prop['year_built']) ?></div>
            <div class="fi-lbl">Year Built</div>
          </div>
          <?php endif; ?>
          <div class="feature-item">
            <div class="fi-icon"><?= $prop['parking'] ? '✅' : '❌' ?></div>
            <div class="fi-val"><?= $prop['parking'] ? 'Yes' : 'No' ?></div>
            <div class="fi-lbl">Parking</div>
          </div>
          <div class="feature-item">
            <div class="fi-icon"><?= $prop['furnished'] ? '✅' : '❌' ?></div>
            <div class="fi-val"><?= $prop['furnished'] ? 'Yes' : 'No' ?></div>
            <div class="fi-lbl">Furnished</div>
          </div>
        </div>
      </div>

      <!-- DESCRIPTION -->
      <?php if ($prop['description']): ?>
      <div class="detail-card">
        <h3>📝 Description</h3>
        <p style="font-size:0.9rem;color:var(--gray-600);line-height:1.8;">
          <?= nl2br(e($prop['description'])) ?>
        </p>
      </div>
      <?php endif; ?>

      <!-- LOCATION -->
      <div class="detail-card">
        <h3>📍 Location Details</h3>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <?php if ($prop['address']): ?>
          <div>
            <div style="font-size:0.75rem;color:var(--gray-500);margin-bottom:3px;">Street Address</div>
            <div style="font-weight:600;font-size:0.88rem;"><?= e($prop['address']) ?></div>
          </div>
          <?php endif; ?>
          <div>
            <div style="font-size:0.75rem;color:var(--gray-500);margin-bottom:3px;">City</div>
            <div style="font-weight:600;font-size:0.88rem;"><?= e($prop['city']) ?></div>
          </div>
          <div>
            <div style="font-size:0.75rem;color:var(--gray-500);margin-bottom:3px;">State</div>
            <div style="font-weight:600;font-size:0.88rem;"><?= e($prop['state']) ?></div>
          </div>
          <?php if ($prop['zip']): ?>
          <div>
            <div style="font-size:0.75rem;color:var(--gray-500);margin-bottom:3px;">Zip Code</div>
            <div style="font-weight:600;font-size:0.88rem;"><?= e($prop['zip']) ?></div>
          </div>
          <?php endif; ?>
        </div>

        <!-- OPENSTREETMAP via Leaflet.js -->
        <div id="propertyMap" style="margin-top:16px;height:260px;border-radius:var(--radius);overflow:hidden;border:1.5px solid var(--gray-200);z-index:0;"></div>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
        (function() {
          var address = <?= json_encode(($prop['address'] ? $prop['address'].', ' : '') . $prop['city'] . ', ' . $prop['state'] . ', Bangladesh') ?>;
          var city    = <?= json_encode($prop['city'] . ', Bangladesh') ?>;
          var label   = <?= json_encode(e($prop['title'])) ?>;
          var addr    = <?= json_encode(e(($prop['address'] ? $prop['address'].', ' : '') . $prop['city'])) ?>;

          // Default coords for Dhaka — overridden by geocoding below
          var defaultCoords = [23.8103, 90.4125];

          var cityCoords = {
            'Dhaka':      [23.8103, 90.4125],
            'Chattogram': [22.3569, 91.7832],
            'Chittagong': [22.3569, 91.7832],
            'Sylhet':     [24.8949, 91.8687],
            'Rajshahi':   [24.3745, 88.6042],
            'Khulna':     [22.8456, 89.5403],
            'Barishal':   [22.7010, 90.3535],
            'Mymensingh': [24.7471, 90.4203],
            'Rangpur':    [25.7439, 89.2752],
            'Comilla':    [23.4607, 91.1809],
          };

          var cityKey = <?= json_encode($prop['city']) ?>;
          var coords  = cityCoords[cityKey] || defaultCoords;

          var map = L.map('propertyMap', { zoomControl: true, scrollWheelZoom: false })
                     .setView(coords, 14);

          L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
          }).addTo(map);

          var icon = L.divIcon({
            html: '<div style="background:#0d9f6e;width:14px;height:14px;border-radius:50%;border:3px solid white;box-shadow:0 2px 6px rgba(0,0,0,0.4);"></div>',
            iconSize: [14, 14], iconAnchor: [7, 7], className: ''
          });

          L.marker(coords, {icon: icon}).addTo(map)
           .bindPopup('<strong>' + label + '</strong><br>' + addr)
           .openPopup();

          // Try Nominatim geocoding for more precise location
          fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(address))
            .then(r => r.json())
            .then(data => {
              if (data && data[0]) {
                var lat = parseFloat(data[0].lat);
                var lon = parseFloat(data[0].lon);
                map.setView([lat, lon], 15);
                map.eachLayer(function(layer) { if (layer instanceof L.Marker) map.removeLayer(layer); });
                L.marker([lat, lon], {icon: icon}).addTo(map)
                 .bindPopup('<strong>' + label + '</strong><br>' + addr)
                 .openPopup();
              }
            })
            .catch(function(){});
        })();
        </script>
      </div>

      <!-- ADDITIONAL INFO -->
      <div class="detail-card">
        <h3>ℹ Additional Information</h3>
        <div style="display:flex;flex-wrap:wrap;">
          <span class="badge-check">🏠 <?= ucfirst(e($prop['type'])) ?></span>
          <span class="badge-check">📊 <?= ucfirst(e($prop['status'])) ?></span>
          <?php if ($prop['parking']): ?>
            <span class="badge-check">🚗 Parking Available</span>
          <?php endif; ?>
          <?php if ($prop['furnished']): ?>
            <span class="badge-check">🛋 Furnished</span>
          <?php endif; ?>
          <?php if ($prop['year_built']): ?>
            <span class="badge-check">📅 Built in <?= e($prop['year_built']) ?></span>
          <?php endif; ?>
          <?php if ($prop['area']): ?>
            <span class="badge-check">📐 <?= number_format((int)$prop['area']) ?> sqft</span>
          <?php endif; ?>
        </div>
      </div>

    </div>

    <!-- RIGHT COLUMN -->
    <div>

      <!-- PRICE CARD -->
      <div class="detail-card" style="border-color:var(--primary);margin-bottom:16px;">
        <div style="text-align:center;margin-bottom:16px;">
          <div style="font-size:0.82rem;color:var(--gray-500);margin-bottom:4px;">Listing Price</div>
          <div style="font-size:2rem;font-weight:800;color:var(--primary);"><?= formatPrice((float)$prop['price']) ?></div>
          <?php if ($prop['area']): ?>
            <div style="font-size:0.78rem;color:var(--gray-400);margin-top:4px;">
              ৳<?= number_format($prop['price'] / $prop['area'], 0) ?> per sqft
            </div>
          <?php endif; ?>
        </div>

        <!-- WISHLIST BUTTON -->
        <button id="wishBtn" onclick="toggleWishlist(<?= $id ?>)"
          class="btn btn-full <?= $wishlisted ? 'btn-primary' : 'btn-outline' ?>"
          style="margin-bottom:10px;">
          <?= $wishlisted ? '❤️ Saved to Wishlist' : '🤍 Save to Wishlist' ?>
        </button>

        <!-- SHARE BUTTON -->
        <button class="btn btn-outline btn-full" onclick="copyLink()">
          🔗 Share This Property
        </button>
      </div>

      <!-- AGENT CARD -->
      <!-- AGENT CARD -->
      <div class="agent-card">
        <div style="width:72px;height:72px;border-radius:50%;overflow:hidden;margin:0 auto 12px;border:2px solid var(--gray-200);">
          <img src="/realestate/assets/logo/logo.jpg" alt="HomeLandBD"
               style="width:100%;height:100%;object-fit:cover;"
               onerror="this.parentElement.style.background='var(--primary)';this.style.display='none'" />
        </div>
        <div style="font-weight:700;font-size:0.95rem;margin-bottom:3px;">HomeLandBD Agent</div>
        <div style="font-size:0.78rem;color:var(--gray-500);margin-bottom:14px;">Verified Property Agent</div>

        <!-- BOOK APPOINTMENT -->
        <a href="book_appointment.php?property_id=<?= $id ?>" class="btn btn-primary btn-full" style="display:flex;align-items:center;justify-content:center;gap:8px;padding:14px;font-size:0.95rem;margin-top:8px;">
          📅 Book Appointment
        </a>
        <div style="font-size:0.75rem;color:var(--gray-400);text-align:center;margin-top:8px;">🔒 Secure payment · ৳500 booking fee · Instant confirmation</div>
      </div>

      <!-- LISTED DATE -->
      <div style="background:var(--gray-50);border-radius:var(--radius);padding:14px;font-size:0.82rem;color:var(--gray-500);text-align:center;">
        Listed on <?= date('F j, Y', strtotime($prop['created_at'])) ?>
      </div>

    </div>
  </div>

  <!-- RELATED PROPERTIES -->
  <?php if (!empty($relatedProps)): ?>
  <div style="margin-top:8px;">
    <div class="section-header">
      <h2>Similar Properties</h2>
      <a href="buy.php?type=<?= e($prop['type']) ?>" class="view-all-link">View All ›</a>
    </div>
    <div class="related-grid">
      <?php foreach ($relatedProps as $r):
        $prefix = ['apartment'=>'a','house'=>'h','land'=>'l','villa'=>'v','commercial'=>'c'];
        $rImg = $r['image'] ?: '/realestate/assets/images/'.($prefix[$r['type']]??'h').'1.jpg';
      ?>
        <div class="property-card" onclick="window.location.href='property-detail.php?id=<?= $r['id'] ?>'" style="cursor:pointer;">
          <div class="property-img-wrap">
            <img src="<?= e($rImg) ?>" alt="<?= e($r['title']) ?>"
                 onerror="this.src='https://images.unsplash.com/photo-1570129477492-45c003edd2be?w=600&q=80'" />
            <span class="prop-badge badge-<?= e($r['type']) ?>"><?= ucfirst(e($r['type'])) ?></span>
            <span class="status-badge">Available</span>
          </div>
          <div class="property-info">
            <div class="property-name"><?= e($r['title']) ?></div>
            <div class="property-location">📍 <?= e($r['city'].', '.$r['state']) ?></div>
            <div class="property-price"><?= formatPrice((float)$r['price']) ?></div>
            <div class="property-meta">
              <?php if ($r['bedrooms']): ?><span class="prop-meta-item">🛏 <?= $r['bedrooms'] ?></span><?php endif; ?>
              <?php if ($r['bathrooms']): ?><span class="prop-meta-item">🚿 <?= $r['bathrooms'] ?></span><?php endif; ?>
              <?php if ($r['area']): ?><span class="prop-meta-item">📐 <?= number_format($r['area']) ?> sqft</span><?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

</main>

<?php
$extraJs = <<<JS
<script>
// Wishlist toggle
function toggleWishlist(propId) {
  const btn = document.getElementById('wishBtn');
  fetch('api/wishlist.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({property_id: propId})
  })
  .then(r => r.json())
  .then(data => {
    if (data.action === 'added') {
      btn.className = 'btn btn-full btn-primary';
      btn.innerHTML = '❤️ Saved to Wishlist';
      showToast('Added to wishlist!', 'success');
    } else {
      btn.className = 'btn btn-full btn-outline';
      btn.innerHTML = '🤍 Save to Wishlist';
      showToast('Removed from wishlist');
    }
  })
  .catch(() => showToast('Please try again','error'));
}

// Copy link
function copyLink() {
  navigator.clipboard.writeText(window.location.href)
    .then(() => showToast('Link copied to clipboard! 🔗', 'success'))
    .catch(() => showToast('Could not copy link','error'));
}

// Send inquiry
function sendInquiry() {
  const name  = document.getElementById('cName').value.trim();
  const email = document.getElementById('cEmail').value.trim();
  if (!name || !email) {
    showToast('Please enter your name and email','error');
    return;
  }
  showToast('Inquiry sent successfully! Agent will contact you soon. 📩','success');
  document.getElementById('cName').value  = '';
  document.getElementById('cEmail').value = '';
  document.getElementById('cPhone').value = '';
}
</script>
JS;
require 'includes/footer.php';
?>
