<?php
require '../config.php';
require 'admin_config.php';
requireAdmin();

// DELETE
if (($delId = admin_action('delete')) !== null) {
    $has = db()->prepare('SELECT COUNT(*) FROM investments WHERE hotel_id=?'); $has->execute([$delId]);
    if ((int)$has->fetchColumn() > 0) {
        db()->prepare("UPDATE hotels SET status='closed' WHERE id=?")->execute([$delId]);
        flash('success', 'This hotel has investors, so it was closed instead of deleted.');
        redirect('hotels.php');
    }
    db()->prepare("DELETE FROM hotels WHERE id=?")->execute([$delId]);
    flash('success','Hotel deleted.');
    redirect('hotels.php');
}

$editing = null; $errors = [];

// EDIT FETCH
if (isset($_GET['edit'])) {
    $stmt = db()->prepare("SELECT * FROM hotels WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
    if (!$editing) redirect('hotels.php');
}

// CREATE / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action']        ?? '';
    $name     = trim($_POST['name']     ?? '');
    $location = trim($_POST['location'] ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $pps      = (float)($_POST['price_per_share'] ?? 0);
    $roi      = (float)($_POST['expected_roi']     ?? 0);
    $total    = (int)($_POST['total_shares']        ?? 0);
    $sold     = (int)($_POST['sold_shares']         ?? 0);
    // Amenities are typed as a comma-separated list and stored as a JSON array
    $amenList = array_values(array_filter(array_map('trim', explode(',', (string)($_POST['amenities'] ?? ''))), 'strlen'));
    $amenJson = json_encode(array_slice($amenList, 0, 20), JSON_UNESCAPED_UNICODE);
    $status   = in_array($_POST['status'] ?? '', ['available','closed'], true) ? $_POST['status'] : 'available';
    $id       = (int)($_POST['id'] ?? 0);

    if (!$name)    $errors[] = 'Hotel name required.';
    if ($pps <= 0) $errors[] = 'Valid price per share required.';
    if ($roi <= 0) $errors[] = 'Valid ROI required.';
    if ($total < 1) $errors[] = 'Total shares required.';

    $current = null;
    if ($id) { $ci = db()->prepare('SELECT image FROM hotels WHERE id=?'); $ci->execute([$id]); $current = $ci->fetchColumn() ?: null; }
    if ($sold > $total) $errors[] = 'Sold shares cannot be more than total shares.';
    $imagePath = admin_image('image', 'hotel', $current, $errors);

    if (empty($errors)) {
        if ($action === 'create') {
            db()->prepare("INSERT INTO hotels (name,location,description,price_per_share,expected_roi,total_shares,sold_shares,image,amenities,status) VALUES (?,?,?,?,?,?,?,?,?,?)")
               ->execute([$name,$location,$desc,$pps,$roi,$total,$sold,$imagePath,$amenJson,$status]);
            flash('success','Hotel created! '); redirect('hotels.php');
        } elseif ($action === 'update') {
            db()->prepare("UPDATE hotels SET name=?,location=?,description=?,price_per_share=?,expected_roi=?,total_shares=?,sold_shares=?,image=?,amenities=?,status=? WHERE id=?")
               ->execute([$name,$location,$desc,$pps,$roi,$total,$sold,$imagePath,$amenJson,$status,$id]);
            flash('success','Hotel updated! '); redirect('hotels.php');
        }
    }
}

$hotels = db()->query("SELECT * FROM hotels ORDER BY id")->fetchAll();
$pageTitle = 'Hotels'; $activeMenu = 'hotels';
require 'includes/header.php';
?>

<div class="form-card">
  <div class="form-card-title"><?= $editing ? 'Edit Hotel' : 'Add Hotel' ?></div>
  <?php foreach($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="POST" action="hotels.php<?= $editing?'?edit='.$editing['id']:'' ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editing?'update':'create' ?>"/>
    <?php if($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>"/>
    <input type="hidden" name="existing_image" value="<?= e($editing['image']??'') ?>"/><?php endif; ?>

    <div class="form-row-admin c2">
      <div class="form-group-admin">
        <label class="form-label-admin">Hotel Name <span>*</span></label>
        <input type="text" name="name" class="form-input-admin" placeholder="Grand Paradise Resort"
               value="<?= e($editing?$editing['name']:($_POST['name']??'')) ?>" required/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Location</label>
        <input type="text" name="location" class="form-input-admin" placeholder="Maldives"
               value="<?= e($editing?$editing['location']:($_POST['location']??'')) ?>"/>
      </div>
    </div>
    <div class="form-group-admin">
      <label class="form-label-admin">Description</label>
      <textarea name="description" class="form-input-admin form-textarea-admin"><?= e($editing?$editing['description']:($_POST['description']??'')) ?></textarea>
    </div>
    <div class="form-row-admin c3">
      <div class="form-group-admin">
        <label class="form-label-admin">Price per Share ($) <span>*</span></label>
        <input type="number" name="price_per_share" class="form-input-admin" min="1" step="0.01"
               value="<?= e($editing?$editing['price_per_share']:($_POST['price_per_share']??'')) ?>" required/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Expected ROI (%) <span>*</span></label>
        <input type="number" name="expected_roi" class="form-input-admin" min="0" step="0.1"
               value="<?= e($editing?$editing['expected_roi']:($_POST['expected_roi']??'')) ?>" required/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Status</label>
        <select name="status" class="form-input-admin form-select-admin">
          <option value="available" <?= (!$editing||$editing['status']==='available')?'selected':'' ?>>Available</option>
          <option value="closed"    <?= ($editing&&$editing['status']==='closed')?'selected':'' ?>>Closed</option>
        </select>
      </div>
    </div>
    <div class="form-row-admin c2">
      <div class="form-group-admin">
        <label class="form-label-admin">Total Shares <span>*</span></label>
        <input type="number" name="total_shares" class="form-input-admin" min="1"
               value="<?= e($editing?$editing['total_shares']:($_POST['total_shares']??'')) ?>" required/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Sold Shares</label>
        <input type="number" name="sold_shares" class="form-input-admin" min="0"
               value="<?= e($editing?$editing['sold_shares']:($_POST['sold_shares']??0)) ?>"/>
      </div>
    </div>
    <div class="form-group-admin">
      <label class="form-label-admin">Amenities (comma separated)</label>
      <input type="text" name="amenities" class="form-input-admin"
             placeholder="Beach Access, Spa, Pool"
             value="<?= e($editing ? implode(', ', json_decode($editing['amenities'] ?? '[]', true) ?: []) : ($_POST['amenities'] ?? '')) ?>"/>
      <div class="form-hint">e.g. ["Beach Access","Spa","Pool","Restaurant"]</div>
    </div>
    <div class="form-group-admin">
      <label class="form-label-admin">Hotel Image</label>
      <?php if($editing&&$editing['image']): ?>
        <img src="<?= e(imageFor($editing, 'hotel')) ?>" style="height:80px;border-radius:8px;margin-bottom:8px;object-fit:cover;"/>
      <?php endif; ?>
      <input type="file" name="image" class="form-input-admin" accept="image/*" style="padding:6px;"/>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn-admin btn-primary-admin"><?= $editing?'Update Hotel':'Add Hotel' ?></button>
      <?php if($editing): ?><a href="hotels.php" class="btn-admin btn-outline-admin">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="table-card">
  <div class="table-header">
    <div class="table-title">All Hotels (<?= count($hotels) ?>)</div>
  </div>
  <table>
    <thead><tr><th>Image</th><th>Name</th><th>Location</th><th>Price/Share</th><th>ROI</th><th>Shares</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if(empty($hotels)): ?>
        <tr><td colspan="8" class="empty-table"><div></div>No hotels found</td></tr>
      <?php else: ?>
        <?php foreach($hotels as $h):
          $pct = $h['total_shares']>0 ? round($h['sold_shares']/$h['total_shares']*100) : 0;
        ?>
        <tr>
          <td>
            <div style="width:56px;height:42px;border-radius:6px;background:var(--gray-100);overflow:hidden;display:flex;align-items:center;justify-content:center;font-size:1.3rem;">
              <img src="<?= e(imageFor($h, 'hotel')) ?>"
                   alt="<?= e($h['name']) ?>"
                   style="width:56px;height:42px;object-fit:cover;"
                   onerror="this.style.display='none';this.parentElement.innerText=''" />
            </div>
          </td>
          <td><div class="td-name"><?= e($h['name']) ?></div><div class="td-sub"><?= e($h['location']) ?></div></td>
          <td style="font-size:0.8rem;color:var(--gray-500);"><?= e($h['location']) ?></td>
          <td style="font-weight:700;"><?= formatPrice((float)$h['price_per_share']) ?></td>
          <td><span style="color:var(--primary);font-weight:700;"><?= $h['expected_roi'] ?>%</span></td>
          <td>
            <div style="font-size:0.78rem;"><?= number_format($h['sold_shares']) ?> / <?= number_format($h['total_shares']) ?></div>
            <div style="height:4px;background:var(--gray-200);border-radius:4px;margin-top:4px;width:80px;">
              <div style="height:100%;background:var(--primary);border-radius:4px;width:<?= $pct ?>%"></div>
            </div>
          </td>
          <td><span class="badge <?= $h['status']==='available'?'badge-green':'badge-gray' ?>"><?= ucfirst($h['status']) ?></span></td>
          <td>
            <div style="display:flex;gap:5px;">
              <a href="hotels.php?edit=<?= $h['id'] ?>" class="btn-admin btn-edit btn-sm-admin">Edit</a>
              <button class="btn-admin btn-danger btn-sm-admin"
                      onclick="confirmDelete('hotels.php', <?= (int)$h['id'] ?>,'<?= e(addslashes($h['name'])) ?>')">Delete</button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require 'includes/footer.php'; ?>
