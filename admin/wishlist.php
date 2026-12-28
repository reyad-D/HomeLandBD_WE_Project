<?php // wishlist.php (admin view)
require '../config.php'; require 'admin_config.php'; requireAdmin();

if (($delId = admin_action('delete')) !== null) {
    db()->prepare("DELETE FROM wishlist WHERE id=?")->execute([$delId]);
    flash('success','Wishlist entry removed.');
    redirect('wishlist.php');
}

$stmt = db()->query("SELECT w.*, u.first_name, u.last_name, p.title as prop_title, p.price, p.city, p.type
    FROM wishlist w JOIN users u ON u.id=w.user_id JOIN properties p ON p.id=w.property_id
    ORDER BY w.created_at DESC");
$items = $stmt->fetchAll();
$pageTitle = 'Wishlist'; $activeMenu = 'wishlist';
require 'includes/header.php';
?>

<div class="table-card">
  <div class="table-header">
    <div class="table-title">Wishlist Entries (<?= count($items) ?>)</div>
  </div>
  <table>
    <thead><tr><th>#</th><th>User</th><th>Property</th><th>Type</th><th>Price</th><th>Saved On</th><th>Action</th></tr></thead>
    <tbody>
      <?php if(empty($items)): ?>
        <tr><td colspan="7" class="empty-table"><div></div>No wishlist entries</td></tr>
      <?php else: ?>
        <?php foreach($items as $w): ?>
        <tr>
          <td style="color:var(--gray-400);"><?= $w['id'] ?></td>
          <td><div class="td-name"><?= e($w['first_name'].' '.$w['last_name']) ?></div></td>
          <td><div class="td-name"><?= e($w['prop_title']) ?></div>
              <div class="td-sub"><?= e($w['city']) ?></div></td>
          <td><span class="badge badge-blue"><?= ucfirst(e($w['type'])) ?></span></td>
          <td style="font-weight:700;color:var(--primary);"><?= formatPrice((float)$w['price']) ?></td>
          <td style="font-size:0.78rem;color:var(--gray-400);"><?= date('M j, Y',strtotime($w['created_at'])) ?></td>
          <td><button class="btn-admin btn-danger btn-sm-admin"
                      onclick="confirmDelete('wishlist.php', <?= (int)$w['id'] ?>,'this wishlist entry')">Delete</button></td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require 'includes/footer.php'; ?>
