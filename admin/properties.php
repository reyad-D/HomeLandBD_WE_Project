<?php
require '../config.php';
require 'admin_config.php';
requireAdmin();

// ---- DELETE ----
if (($delId = admin_action('delete')) !== null) {
    match (remove_property($delId, true)) {
        'deleted'  => flash('success', 'Property deleted.'),
        'archived' => flash('success', 'This property has visit payments, so it was archived instead of deleted.'),
        default    => flash('error', 'This property has visit payments. Apply the database update in the Security Center, then delete it again to archive it.'),
    };
    redirect('properties.php');
}

// ---- TOGGLE STATUS ----
if (($id = admin_action('toggle')) !== null) {
    $row = db()->prepare("SELECT status FROM properties WHERE id=?");
    $row->execute([$id]); $row = $row->fetch();
    if ($row) {
        $next = $row['status'] === 'available' ? 'sold' : 'available';
        db()->prepare("UPDATE properties SET status=? WHERE id=?")->execute([$next,$id]);
        if (can_archive()) db()->prepare('UPDATE properties SET removed_by_admin = 0 WHERE id = ?')->execute([$id]);   // an admin put it back
        flash('success',"Property status changed to $next.");
    }
    redirect('properties.php');
}

$editing = null;
$errors  = [];

// ---- EDIT FETCH ----
if (isset($_GET['edit'])) {
    $stmt = db()->prepare("SELECT * FROM properties WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
    if (!$editing) redirect('properties.php');
}

// ---- CREATE / UPDATE ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $title    = trim($_POST['title']       ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $type     = trim($_POST['type']        ?? '');
    $price    = trim($_POST['price']       ?? '');
    $addr     = trim($_POST['address']     ?? '');
    $city     = trim($_POST['city']        ?? '');
    $state    = trim($_POST['state']       ?? '');
    $zip      = trim($_POST['zip']         ?? '');
    $beds     = (int)($_POST['bedrooms']   ?? 0);
    $baths    = (int)($_POST['bathrooms']  ?? 0);
    $area     = (int)($_POST['area']       ?? 0);
    $year     = trim($_POST['year_built']  ?? '') ?: null;
    $parking  = isset($_POST['parking'])   ? 1 : 0;
    $furn     = isset($_POST['furnished']) ? 1 : 0;
    $status   = trim($_POST['status']      ?? 'available');
    $userId   = (int)($_POST['user_id']    ?? 1);
    $id       = (int)($_POST['id']         ?? 0);

    if (!$title)  $errors[] = 'Title required.';
    if (!$type)   $errors[] = 'Type required.';
    if (!$price || !is_numeric($price)) $errors[] = 'Valid price required.';
    if (!$city)   $errors[] = 'City required.';
    if (!$area)   $errors[] = 'Area required.';

    // Handle image upload
    $current = null;
    if ($id) { $ci = db()->prepare('SELECT image FROM properties WHERE id=?'); $ci->execute([$id]); $current = $ci->fetchColumn() ?: null; }
    if (!in_array($type, ['villa','apartment','house','commercial','land'], true)) $errors[] = 'Invalid type.';
    if (!in_array($status, array_merge(['available','pending','sold'], can_archive() ? ['archived'] : []), true)) $status = 'available';
    $imagePath = admin_image('image', 'prop', $current, $errors);

    if (empty($errors)) {
        if ($action === 'create') {
            db()->prepare("INSERT INTO properties
                (user_id,title,description,type,price,address,city,state,zip,
                 bedrooms,bathrooms,area,year_built,parking,furnished,status,image)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
               ->execute([$userId,$title,$desc,$type,$price,$addr,$city,$state,$zip,
                          $beds,$baths,$area,$year,$parking,$furn,$status,$imagePath]);
            flash('success','Property created! ');
            redirect('properties.php');
        } elseif ($action === 'update') {
            db()->prepare("UPDATE properties SET
                user_id=?,title=?,description=?,type=?,price=?,address=?,city=?,state=?,zip=?,
                bedrooms=?,bathrooms=?,area=?,year_built=?,parking=?,furnished=?,status=?,image=?
                WHERE id=?")
               ->execute([$userId,$title,$desc,$type,$price,$addr,$city,$state,$zip,
                          $beds,$baths,$area,$year,$parking,$furn,$status,$imagePath,$id]);
            if (can_archive()) db()->prepare("UPDATE properties SET removed_by_admin = (status = 'archived') WHERE id = ?")->execute([$id]);
            flash('success','Property updated! ');
            redirect('properties.php');
        }
    }
}

// ---- READ ----
$search = trim($_GET['q']    ?? '');
$typeF  = trim($_GET['type'] ?? '');
$page   = max(1,(int)($_GET['page']??1));
$where  = []; $params = [];
if ($search) { $where[] = "(title LIKE ? OR city LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($typeF)  { $where[] = "type=?"; $params[] = $typeF; }
$whereSQL = $where ? "WHERE ".implode(" AND ",$where) : '';

$total  = db()->prepare("SELECT COUNT(*) FROM properties $whereSQL");
$total->execute($params); $total = (int)$total->fetchColumn();
$pg     = paginate($total,15,$page);

$stmt   = db()->prepare("SELECT p.*, u.first_name, u.last_name FROM properties p
    LEFT JOIN users u ON u.id = p.user_id $whereSQL ORDER BY p.created_at DESC LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params,[$pg['perPage'],$pg['offset']]));
$props  = $stmt->fetchAll();

// Fetch users for dropdown
$allUsers = db()->query("SELECT id, first_name, last_name FROM users ORDER BY first_name")->fetchAll();

$pageTitle  = 'Properties';
$activeMenu = 'properties';
require 'includes/header.php';
?>

<!-- FORM -->
<div class="form-card" id="add">
  <div class="form-card-title"><?= $editing ? 'Edit Property' : 'Add New Property' ?></div>

  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

  <form method="POST" action="properties.php<?= $editing?'?edit='.$editing['id']:'' ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editing?'update':'create' ?>"/>
    <?php if($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>"/>
    <input type="hidden" name="existing_image" value="<?= e($editing['image']??'') ?>"/><?php endif; ?>

    <div class="form-row-admin c2">
      <div class="form-group-admin">
        <label class="form-label-admin">Title <span>*</span></label>
        <input type="text" name="title" class="form-input-admin" placeholder="Property title"
               value="<?= e($editing?$editing['title']:($_POST['title']??'')) ?>" required/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Owner (User)</label>
        <select name="user_id" class="form-input-admin form-select-admin">
          <?php foreach($allUsers as $u): ?>
            <option value="<?= $u['id'] ?>" <?= ($editing&&$editing['user_id']==$u['id'])||(!$editing&&($_POST['user_id']??'')==$u['id'])?'selected':'' ?>>
              <?= e($u['first_name'].' '.$u['last_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-group-admin">
      <label class="form-label-admin">Description</label>
      <textarea name="description" class="form-input-admin form-textarea-admin"
                placeholder="Property description..."><?= e($editing?$editing['description']:($_POST['description']??'')) ?></textarea>
    </div>

    <div class="form-row-admin c3">
      <div class="form-group-admin">
        <label class="form-label-admin">Type <span>*</span></label>
        <select name="type" class="form-input-admin form-select-admin" required>
          <option value="">Select type</option>
          <?php foreach(['villa','apartment','house','commercial','land'] as $t): ?>
            <option value="<?= $t ?>" <?= ($editing&&$editing['type']===$t)||(!$editing&&($_POST['type']??'')===$t)?'selected':'' ?>><?= ucfirst($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Price (BDT ৳) <span>*</span></label>
        <input type="number" name="price" class="form-input-admin" placeholder="5500000" min="1"
               value="<?= e($editing?$editing['price']:($_POST['price']??'')) ?>" required/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Status</label>
        <select name="status" class="form-input-admin form-select-admin">
          <?php foreach(array_merge(['available','sold','pending'], can_archive() ? ['archived'] : []) as $s): ?>
            <option value="<?= $s ?>" <?= ($editing&&$editing['status']===$s)||(!$editing&&'available'===$s)?'selected':'' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-row-admin c3">
      <div class="form-group-admin">
        <label class="form-label-admin">City <span>*</span></label>
        <input type="text" name="city" class="form-input-admin" placeholder="New York"
               value="<?= e($editing?$editing['city']:($_POST['city']??'')) ?>" required/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">State</label>
        <input type="text" name="state" class="form-input-admin" placeholder="NY"
               value="<?= e($editing?$editing['state']:($_POST['state']??'')) ?>"/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Zip Code</label>
        <input type="text" name="zip" class="form-input-admin" placeholder="10001"
               value="<?= e($editing?$editing['zip']:($_POST['zip']??'')) ?>"/>
      </div>
    </div>

    <div class="form-group-admin">
      <label class="form-label-admin">Street Address</label>
      <input type="text" name="address" class="form-input-admin" placeholder="123 Main Street"
             value="<?= e($editing?$editing['address']:($_POST['address']??'')) ?>"/>
    </div>

    <div class="form-row-admin c3">
      <div class="form-group-admin">
        <label class="form-label-admin">Bedrooms</label>
        <input type="number" name="bedrooms" class="form-input-admin" min="0"
               value="<?= e($editing?$editing['bedrooms']:($_POST['bedrooms']??0)) ?>"/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Bathrooms</label>
        <input type="number" name="bathrooms" class="form-input-admin" min="0"
               value="<?= e($editing?$editing['bathrooms']:($_POST['bathrooms']??0)) ?>"/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Area (sqft) <span>*</span></label>
        <input type="number" name="area" class="form-input-admin" min="1" placeholder="2000"
               value="<?= e($editing?$editing['area']:($_POST['area']??'')) ?>" required/>
      </div>
    </div>

    <div class="form-row-admin c2">
      <div class="form-group-admin">
        <label class="form-label-admin">Year Built</label>
        <input type="number" name="year_built" class="form-input-admin" min="1800" max="<?= date('Y') ?>"
               value="<?= e($editing?$editing['year_built']:($_POST['year_built']??'')) ?>"/>
      </div>
      <div class="form-group-admin" style="display:flex;gap:20px;align-items:flex-end;padding-bottom:18px;">
        <label style="display:flex;align-items:center;gap:6px;font-size:0.85rem;font-weight:600;cursor:pointer;">
          <input type="checkbox" name="parking" <?= ($editing&&$editing['parking'])||isset($_POST['parking'])?'checked':'' ?>/> Parking
        </label>
        <label style="display:flex;align-items:center;gap:6px;font-size:0.85rem;font-weight:600;cursor:pointer;">
          <input type="checkbox" name="furnished" <?= ($editing&&$editing['furnished'])||isset($_POST['furnished'])?'checked':'' ?>/> Furnished
        </label>
      </div>
    </div>

    <div class="form-group-admin">
      <label class="form-label-admin">Property Image</label>
      <?php if ($editing && $editing['image']): ?>
        <?php
          $eImgPfx = ['apartment'=>'a','house'=>'h','land'=>'l','villa'=>'v','commercial'=>'c'];
          $ePfx    = $eImgPfx[$editing['type']] ?? 'h';
          $eImg    = imageFor($editing);
        ?>
        <img src="<?= e($eImg) ?>" style="height:80px;border-radius:8px;margin-bottom:8px;object-fit:cover;width:120px;"
             onerror="this.src='';this.style.display='none'" />
        <div class="form-hint">Upload new image to replace existing one</div>
      <?php endif; ?>
      <input type="file" name="image" class="form-input-admin" accept="image/*" style="padding:6px;"/>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn-admin btn-primary-admin"><?= $editing?'Update Property':'Add Property' ?></button>
      <?php if($editing): ?><a href="properties.php" class="btn-admin btn-outline-admin">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>

<!-- TABLE -->
<div class="table-card">
  <div class="table-header">
    <div class="table-title">All Properties (<?= $total ?>)</div>
    <form method="GET" action="properties.php" style="display:flex;gap:8px;flex-wrap:wrap;">
      <div class="search-wrap">
        <span class="si"></span>
        <input type="text" name="q" class="table-search" placeholder="Search..." value="<?= e($search) ?>"/>
      </div>
      <select name="type" class="table-search" onchange="this.form.submit()" style="padding-left:10px;">
        <option value="">All Types</option>
        <?php foreach(['villa','apartment','house','commercial','land'] as $t): ?>
          <option value="<?= $t ?>" <?= $typeF===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn-admin btn-primary-admin btn-sm-admin">Search</button>
      <?php if($search||$typeF): ?><a href="properties.php" class="btn-admin btn-outline-admin btn-sm-admin"></a><?php endif; ?>
    </form>
  </div>
  <table>
    <thead>
      <tr><th>Image</th><th>Title</th><th>Type</th><th>Price</th><th>Location</th><th>Owner</th><th>Status</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php if(empty($props)): ?>
        <tr><td colspan="8" class="empty-table"><div></div>No properties found</td></tr>
      <?php else: ?>
        <?php foreach($props as $p): ?>
        <tr>
          <td>
            <?php
              $imgPfx = ['apartment'=>'a','house'=>'h','land'=>'l','villa'=>'v','commercial'=>'c'];
              $tPfx   = $imgPfx[$p['type']] ?? 'h';
              $tImg   = imageFor($p);
              $emoji  = ['villa'=>'','apartment'=>'','house'=>'','commercial'=>'','land'=>''][$p['type']] ?? '';
            ?>
            <div style="width:56px;height:42px;border-radius:6px;background:var(--gray-100);display:flex;align-items:center;justify-content:center;overflow:hidden;font-size:1.3rem;" title="<?= e($p['title']) ?>">
              <img src="<?= e($tImg) ?>" alt="<?= e($p['title']) ?>"
                   style="width:56px;height:42px;object-fit:cover;"
                   onerror="this.style.display='none';this.parentElement.innerText='<?= $emoji ?>'" />
            </div>
          </td>
          <td><div class="td-name"><?= e(substr($p['title'],0,28)) ?></div></td>
          <td><span class="badge badge-blue"><?= ucfirst(e($p['type'])) ?></span></td>
          <td style="font-weight:700;color:var(--primary);"><?= formatPrice((float)$p['price']) ?></td>
          <td style="font-size:0.8rem;color:var(--gray-500);"><?= e($p['city'].', '.$p['state']) ?></td>
          <td style="font-size:0.8rem;"><?= e(($p['first_name']??'').' '.($p['last_name']??'')) ?></td>
          <td>
            <a href="#" onclick="adminPost('properties.php','toggle',<?= (int)$p['id'] ?>);return false;"
               class="badge <?= $p['status']==='available'?'badge-green':'badge-yellow' ?>"
               style="cursor:pointer;" title="Click to toggle status">
              <?= ucfirst(e($p['status'])) ?>
            </a>
          </td>
          <td>
            <div style="display:flex;gap:5px;">
              <a href="properties.php?edit=<?= $p['id'] ?>" class="btn-admin btn-edit btn-sm-admin">Edit</a>
              <button class="btn-admin btn-danger btn-sm-admin"
                      onclick="confirmDelete('properties.php', <?= (int)$p['id'] ?>,'<?= e(addslashes($p['title'])) ?>')">Delete</button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
  <?php if($pg['pages']>1): ?>
  <div class="pagination">
    <span class="page-info">Showing <?= $pg['offset']+1 ?>–<?= min($pg['offset']+$pg['perPage'],$total) ?> of <?= $total ?></span>
    <?php for($i=1;$i<=$pg['pages'];$i++): ?>
      <a href="properties.php?page=<?= $i ?>&q=<?= urlencode($search) ?>&type=<?= urlencode($typeF) ?>"
         class="page-btn <?= $i===$pg['current']?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
