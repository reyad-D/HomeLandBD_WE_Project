<?php
require 'config.php';
requireLogin();

// Fetch wishlist
$stmt = db()->prepare("
    SELECT p.*, w.id AS wish_id
    FROM wishlist w
    JOIN properties p ON p.id = w.property_id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$items = $stmt->fetchAll();

$pageTitle  = 'My Wishlist';
$activePage = 'wish';
require 'includes/header.php';
?>

<div class="page-header">
  <button class="back-btn" onclick="history.back()">←</button>
  <div>
    <div class="page-title">My Wishlist ❤</div>
    <div class="page-sub"><?= count($items) ?> saved propert<?= count($items)===1?'y':'ies' ?></div>
  </div>
</div>

<main class="main-content">

  <?php if (empty($items)): ?>
    <div style="text-align:center;padding:80px 20px;color:var(--gray-500);">
      <div style="font-size:3rem;margin-bottom:16px;">🤍</div>
      <h3>No saved properties</h3>
      <p style="margin-top:8px;">Browse properties and click ❤ to save them here.</p>
      <a href="buy.php" class="btn btn-primary" style="margin-top:20px;">Browse Properties</a>
    </div>
  <?php else: ?>
    <div class="property-grid">
      <?php foreach ($items as $p): ?>
        <div class="property-card" id="wcard-<?= $p['id'] ?>" onclick="window.location.href='property-detail.php?id=<?= $p['id'] ?>'" style="cursor:pointer;">
          <div class="property-img-wrap">
            <?php
            $imgPrefix2 = ['apartment'=>'a','house'=>'h','land'=>'l','villa'=>'v','commercial'=>'c'];
            $pfx2 = $imgPrefix2[$p['type']] ?? 'h';
            $wImg = $p['image'] ?: "/realestate/assets/images/{$pfx2}1.jpg";
          ?>
          <img src="<?= e($wImg) ?>" alt="<?= e($p['title']) ?>" loading="lazy"
               onerror="this.src='https://images.unsplash.com/photo-1570129477492-45c003edd2be?w=600&q=80'" />
            <span class="prop-badge badge-<?= e($p['type']) ?>"><?= ucfirst(e($p['type'])) ?></span>
            <span class="status-badge"><?= ucfirst(e($p['status'])) ?></span>
            <button class="wishlist-btn active"
                    onclick="removeWish(event,<?= $p['id'] ?>,this)">❤️</button>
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

<?php
$extraJs = <<<JS
<script>
function removeWish(e, propId, btn) {
  e.stopPropagation();
  fetch('api/wishlist.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({property_id: propId})
  })
  .then(r => r.json())
  .then(data => {
    if (data.action === 'removed') {
      const card = document.getElementById('wcard-' + propId);
      card.style.opacity = '0';
      card.style.transform = 'scale(0.95)';
      card.style.transition = 'all 0.3s ease';
      setTimeout(() => card.remove(), 300);
      showToast('Removed from wishlist');
    }
  });
}
</script>
JS;
require 'includes/footer.php';
?>
