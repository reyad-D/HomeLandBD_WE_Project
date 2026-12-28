<?php
require 'config.php';
requireLogin();

$stmt = db()->prepare('
    SELECT p.* FROM wishlist w JOIN properties p ON p.id = w.property_id
    WHERE w.user_id = ? AND p.status <> "archived" ORDER BY w.created_at DESC');
$stmt->execute([$_SESSION['user_id']]);
$items = $stmt->fetchAll();

$pageTitle  = 'Saved properties';
$activePage = 'wish';
require 'includes/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><?= icon('chev-r', 14) ?><span>Saved</span></div>
    <h1>Saved properties</h1>
    <p class="lede"><?= count($items) ? count($items) . ' ' . (count($items) === 1 ? 'property' : 'properties') . ' on your shortlist.' : 'Your shortlist is empty.' ?></p>
  </div>
</section>
<section class="wrap" style="padding-top:44px">
  <?php if (!$items): ?>
    <div class="empty">
      <div class="ring"><?= icon('heart', 28) ?></div>
      <h3>Nothing saved yet</h3>
      <p>Tap the heart on any listing to keep it here for later.</p>
      <a href="<?= url('buy.php') ?>" class="btn btn-primary">Browse properties</a>
    </div>
  <?php else: ?>
    <div class="cards" data-remove-on-unsave>
      <?php foreach ($items as $p) echo property_card($p, true); ?>
    </div>
  <?php endif; ?>
</section>
<?php require 'includes/footer.php'; ?>
