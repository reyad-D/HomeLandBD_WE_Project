<?php
require 'config.php';
requireLogin();

// ---- Build dynamic query with filters ----
$where  = ["p.status = 'available'"];
$params = [];

$q     = trim($_GET['q']     ?? '');
$type  = trim($_GET['type']  ?? '');
$price = trim($_GET['price'] ?? '');
$beds  = trim($_GET['beds']  ?? '');

if ($q) {
    $where[]  = "(p.title LIKE ? OR p.city LIKE ? OR p.address LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($type) {
    $where[]  = "p.type = ?";
    $params[] = $type;
}
switch ($price) {
    case '0-3000000':     $where[] = "p.price <= 3000000";              break;
    case '3000000-8000000': $where[] = "p.price BETWEEN 3000000 AND 8000000"; break;
    case '8000000+':      $where[] = "p.price >= 8000000";              break;
}
if ($beds) {
    $where[]  = "p.bedrooms >= ?";
    $params[] = (int)$beds;
}

$sql  = "SELECT p.*, (SELECT id FROM wishlist WHERE user_id=? AND property_id=p.id LIMIT 1) AS wished
         FROM properties p
         WHERE " . implode(' AND ', $where) . "
         ORDER BY p.created_at DESC";

array_unshift($params, $_SESSION['user_id']);

$stmt = db()->prepare($sql);
$stmt->execute($params);
$props = $stmt->fetchAll();
$total = count($props);

$pageTitle  = 'Buy Property';
$activePage = 'buy';
require 'includes/header.php';
?>

<!-- PAGE HEADER -->
<div class="page-header">
  <button class="back-btn" onclick="history.back()">←</button>
  <div>
    <div class="page-title">Buy Property</div>
    <div class="page-sub"><?= $total ?> propert<?= $total===1?'y':'ies' ?> available</div>
  </div>
</div>

<main class="main-content">

  <!-- FILTER BAR (GET form) -->
  <form method="GET" action="buy.php" id="filterForm">
    <div class="filter-bar">
      <div class="filter-search">
        <span class="fi">🔍</span>
        <input type="text" name="q" placeholder="Search by location, property name..."
               value="<?= e($q) ?>" />
      </div>
      <select name="type" class="filter-select" onchange="this.form.submit()">
        <option value="">All Types</option>
        <?php foreach (['villa','apartment','house','commercial','land'] as $t): ?>
          <option value="<?= $t ?>" <?= $type===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="price" class="filter-select" onchange="this.form.submit()">
        <option value="">All Prices</option>
        <option value="0-300000"      <?= $price==='0-300000'?'selected':'' ?>>Under ৳3L</option>
        <option value="300000-700000" <?= $price==='300000-700000'?'selected':'' ?>>৳3L – ৳7L</option>
        <option value="700000+"       <?= $price==='700000+'?'selected':'' ?>>৳7L+</option>
      </select>
      <button type="button" class="filter-btn" onclick="openModal('filterModal')">⚙ More Filters</button>
      <?php if ($q || $type || $price || $beds): ?>
        <a href="buy.php" class="btn btn-outline btn-sm">✕ Clear</a>
      <?php endif; ?>
    </div>
  </form>

  <!-- RESULTS -->
  <?php if (empty($props)): ?>
    <div style="text-align:center;padding:60px 20px;color:var(--gray-500);">
      <div style="font-size:2.5rem;margin-bottom:12px;">🏚</div>
      <h3>No properties found</h3>
      <p style="margin-top:6px;">Try adjusting your search or filters.</p>
      <a href="buy.php" class="btn btn-primary" style="margin-top:20px;">Clear Filters</a>
    </div>
  <?php else: ?>
    <div class="property-grid">
      <?php foreach ($props as $p):
        $wishlisted = !empty($p['wished']);
      ?>
        <div class="property-card" onclick="window.location.href='property-detail.php?id=<?= $p['id'] ?>'" style="cursor:pointer;">
          <div class="property-img-wrap">
            <?php
              $imgPrefix = ['apartment'=>'a','house'=>'h','land'=>'l','villa'=>'v','commercial'=>'c'];
              $pfx = $imgPrefix[$p['type']] ?? 'h';
              static $typeCount = [];
              $typeCount[$p['type']] = ($typeCount[$p['type']] ?? 0) + 1;
              $propImg = $p['image'] ?: "/realestate/assets/images/{$pfx}{$typeCount[$p['type']]}.jpg";
            ?>
            <img src="<?= e($propImg) ?>"
                 alt="<?= e($p['title']) ?>" loading="lazy"
                 onerror="this.src='https://images.unsplash.com/photo-1570129477492-45c003edd2be?w=600&q=80'" />
            <span class="prop-badge badge-<?= e($p['type']) ?>"><?= ucfirst(e($p['type'])) ?></span>
            <span class="status-badge"><?= ucfirst(e($p['status'])) ?></span>
            <button class="wishlist-btn <?= $wishlisted?'active':'' ?>"
                    onclick="toggleWishlist(event,<?= $p['id'] ?>,this)">
              <?= $wishlisted ? '❤️' : '🤍' ?>
            </button>
          </div>
          <div class="property-info">
            <div class="property-name"><?= e($p['title']) ?></div>
            <div class="property-location">📍 <?= e($p['city'] . ', ' . $p['state']) ?></div>
            <div class="property-price"><?= formatPrice((float)$p['price']) ?></div>
            <div class="property-meta">
              <?php if ($p['bedrooms']): ?>
                <span class="prop-meta-item">🛏 <?= (int)$p['bedrooms'] ?> Beds</span>
              <?php endif; ?>
              <?php if ($p['bathrooms']): ?>
                <span class="prop-meta-item">🚿 <?= (int)$p['bathrooms'] ?> Baths</span>
              <?php endif; ?>
              <?php if ($p['area']): ?>
                <span class="prop-meta-item">📐 <?= number_format((int)$p['area']) ?> sqft</span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</main>

<!-- MORE FILTERS MODAL -->
<div class="modal-overlay" id="filterModal">
  <div class="modal">
    <div class="modal-header">
      <h3>More Filters</h3>
      <button class="modal-close" data-modal-close="filterModal">✕</button>
    </div>
    <form method="GET" action="buy.php">
      <input type="hidden" name="q"     value="<?= e($q) ?>" />
      <input type="hidden" name="type"  value="<?= e($type) ?>" />
      <input type="hidden" name="price" value="<?= e($price) ?>" />
      <div class="form-group">
        <label class="form-label">Min Bedrooms</label>
        <select name="beds" class="form-input form-select">
          <option value="">Any</option>
          <?php foreach ([1,2,3,4,5] as $n): ?>
            <option value="<?= $n ?>" <?= $beds==(string)$n?'selected':'' ?>><?= $n ?>+</option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-full">Apply Filters</button>
    </form>
  </div>
</div>

<?php
$extraJs = <<<JS
<script>
function toggleWishlist(e, propId, btn) {
  e.stopPropagation();
  fetch('api/wishlist.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({property_id: propId})
  })
  .then(r => r.json())
  .then(data => {
    if (data.action === 'added') {
      btn.classList.add('active'); btn.textContent = '❤️';
      showToast('Added to wishlist!', 'success');
    } else {
      btn.classList.remove('active'); btn.textContent = '🤍';
      showToast('Removed from wishlist');
    }
  });
}
</script>
JS;
require 'includes/footer.php';
?>
