<?php
require 'config.php';
requireLogin();

$errors  = [];
$success = false;

// ---- Handle form submit ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
    $parking  = isset($_POST['parking'])  ? 1 : 0;
    $furn     = isset($_POST['furnished']) ? 1 : 0;

    // Validation
    if (!$title)  $errors[] = 'Property title is required.';
    if (!$type)   $errors[] = 'Property type is required.';
    if (!$price || !is_numeric($price) || $price <= 0)
                  $errors[] = 'Please enter a valid price.';
    if (!$addr)   $errors[] = 'Street address is required.';
    if (!$city)   $errors[] = 'City is required.';
    if (!$area || $area <= 0) $errors[] = 'Property area is required.';

    // Image upload
    $imagePath = null;
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['image/jpeg','image/png','image/webp'];
        if (!in_array($_FILES['image']['type'], $allowed)) {
            $errors[] = 'Image must be JPG, PNG, or WebP.';
        } elseif ($_FILES['image']['size'] > 10 * 1024 * 1024) {
            $errors[] = 'Image must be under 10MB.';
        } else {
            $ext       = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename  = uniqid('prop_') . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_DIR . $filename)) {
                $imagePath = UPLOAD_URL . $filename;
            }
        }
    }

    if (empty($errors)) {
        $stmt = db()->prepare("
            INSERT INTO properties
              (user_id, title, description, type, price,
               address, city, state, zip,
               bedrooms, bathrooms, area, year_built,
               parking, furnished, image)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $title, $desc, $type, (float)$price,
            $addr, $city, $state, $zip,
            $beds, $baths, $area, $year,
            $parking, $furn, $imagePath
        ]);
        flash('success', 'Property listed successfully! 🎉');
        redirect('sell.php');
    }
}

// My listings
$myListings = db()->prepare(
    "SELECT * FROM properties WHERE user_id = ? ORDER BY created_at DESC LIMIT 10"
);
$myListings->execute([$_SESSION['user_id']]);
$myProps = $myListings->fetchAll();

$pageTitle  = 'Sell Property';
$activePage = 'sell';
require 'includes/header.php';
?>

<div class="page-header">
  <button class="back-btn" onclick="history.back()">←</button>
  <div>
    <div class="page-title">Sell Your Property</div>
    <div class="page-sub">List your property to reach thousands of buyers</div>
  </div>
</div>

<main class="main-content">
  <div class="two-col">

    <!-- FORM -->
    <div>
      <div style="background:var(--white);border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:24px;">

        <?php if ($errors): ?>
          <div style="background:#fef2f2;border:1.5px solid #fecaca;border-radius:8px;padding:12px 14px;margin-bottom:20px;">
            <?php foreach ($errors as $err): ?>
              <div style="color:#dc2626;font-size:0.85rem;">⚠ <?= e($err) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <h3 style="margin-bottom:4px;">Property Details</h3>
        <p style="font-size:0.82rem;color:var(--gray-500);margin-bottom:20px;">Fill in the details about your property</p>

        <form method="POST" action="sell.php" enctype="multipart/form-data">

          <h4 style="margin-bottom:14px;color:var(--gray-700);">Basic Information</h4>

          <div class="form-group">
            <label class="form-label">Property Title <span>*</span></label>
            <input type="text" name="title" class="form-input"
                   placeholder="e.g. Beautiful Family Home with Pool"
                   value="<?= e($_POST['title'] ?? '') ?>" required />
          </div>

          <div class="form-group">
            <label class="form-label">Description <span>*</span></label>
            <textarea name="description" class="form-input form-textarea"
                      placeholder="Describe your property in detail..."><?= e($_POST['description'] ?? '') ?></textarea>
          </div>

          <div class="form-row cols-2">
            <div class="form-group">
              <label class="form-label">Property Type <span>*</span></label>
              <select name="type" class="form-input form-select" required>
                <option value="">Select type</option>
                <?php foreach (['villa','apartment','house','commercial','land'] as $t): ?>
                  <option value="<?= $t ?>" <?= ($_POST['type']??'')===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Price (BDT ৳) <span>*</span></label>
              <input type="number" name="price" class="form-input"
                     placeholder="e.g. 5500000"
                     value="<?= e($_POST['price'] ?? '') ?>" required min="1" />
            </div>
          </div>

          <h4 class="section-divider">Location</h4>

          <div class="form-group">
            <label class="form-label">Street Address <span>*</span></label>
            <input type="text" name="address" class="form-input"
                   placeholder="e.g. 123 Main Street"
                   value="<?= e($_POST['address'] ?? '') ?>" required />
          </div>

          <div class="form-row cols-3">
            <div class="form-group">
              <label class="form-label">City <span>*</span></label>
              <input type="text" name="city" class="form-input"
                     placeholder="e.g. New York"
                     value="<?= e($_POST['city'] ?? '') ?>" required />
            </div>
            <div class="form-group">
              <label class="form-label">State</label>
              <input type="text" name="state" class="form-input"
                     placeholder="e.g. NY"
                     value="<?= e($_POST['state'] ?? '') ?>" />
            </div>
            <div class="form-group">
              <label class="form-label">Zip Code</label>
              <input type="text" name="zip" class="form-input"
                     placeholder="e.g. 10001"
                     value="<?= e($_POST['zip'] ?? '') ?>" />
            </div>
          </div>

          <h4 class="section-divider">Property Features</h4>

          <div class="form-row cols-3">
            <div class="form-group">
              <label class="form-label">Bedrooms</label>
              <input type="number" name="bedrooms" class="form-input"
                     placeholder="e.g. 3" min="0"
                     value="<?= e($_POST['bedrooms'] ?? '') ?>" />
            </div>
            <div class="form-group">
              <label class="form-label">Bathrooms</label>
              <input type="number" name="bathrooms" class="form-input"
                     placeholder="e.g. 2" min="0"
                     value="<?= e($_POST['bathrooms'] ?? '') ?>" />
            </div>
            <div class="form-group">
              <label class="form-label">Area (sqft) <span>*</span></label>
              <input type="number" name="area" class="form-input"
                     placeholder="e.g. 2000" min="1"
                     value="<?= e($_POST['area'] ?? '') ?>" required />
            </div>
          </div>

          <div class="form-row cols-2" style="align-items:end;">
            <div class="form-group">
              <label class="form-label">Year Built</label>
              <input type="number" name="year_built" class="form-input"
                     placeholder="e.g. 2020" min="1800" max="<?= date('Y') ?>"
                     value="<?= e($_POST['year_built'] ?? '') ?>" />
            </div>
            <div style="display:flex;gap:20px;padding-bottom:16px;">
              <label class="checkbox-group">
                <input type="checkbox" name="parking" <?= isset($_POST['parking'])?'checked':'' ?> />
                Parking
              </label>
              <label class="checkbox-group">
                <input type="checkbox" name="furnished" <?= isset($_POST['furnished'])?'checked':'' ?> />
                Furnished
              </label>
            </div>
          </div>

          <h4 class="section-divider">Property Image</h4>

          <div class="upload-area" onclick="document.getElementById('imgInput').click()">
            <div class="upload-icon">⬆</div>
            <div class="upload-text">Click to upload an image</div>
            <div class="upload-hint">PNG, JPG up to 10MB</div>
            <button type="button" class="btn btn-outline btn-sm">Select Image</button>
          </div>
          <input type="file" id="imgInput" name="image" accept="image/*" style="display:none"
                 onchange="previewImg(this)" />
          <div id="imgPreview" style="margin-top:10px;"></div>

          <div style="margin-top:24px;">
            <button type="submit" class="btn btn-primary btn-full btn-lg">+ List Property</button>
          </div>

        </form>
      </div>
    </div>

    <!-- SIDEBAR: MY LISTINGS -->
    <div class="sidebar-listing">
      <h4>My Listings</h4>
      <p class="sub">Your active property listings</p>
      <?php if (empty($myProps)): ?>
        <p style="font-size:0.85rem;color:var(--gray-500);text-align:center;padding:20px 0;">
          No listings yet. Add your first one!
        </p>
      <?php else: ?>
        <div class="mini-listing">
          <?php foreach ($myProps as $mp): ?>
            <div class="mini-prop">
              <?php
                $imgPfx = ['apartment'=>'a','house'=>'h','land'=>'l','villa'=>'v','commercial'=>'c'];
                $mPfx = $imgPfx[$mp['type']] ?? 'h';
                $mImg = $mp['image'] ?: "/realestate/assets/images/{$mPfx}1.jpg";
              ?>
              <img class="mini-prop-img" src="<?= e($mImg) ?>" alt="<?= e($mp['title']) ?>"
                   onerror="this.src='https://images.unsplash.com/photo-1570129477492-45c003edd2be?w=200&q=80'" />
              <div class="mini-prop-info">
                <div class="mini-prop-name"><?= e($mp['title']) ?></div>
                <div class="mini-prop-price"><?= formatPrice((float)$mp['price']) ?></div>
                <span class="mini-badge"><?= e($mp['status']) ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

  </div>
</main>

<?php
$extraJs = <<<JS
<script>
function previewImg(input) {
  const preview = document.getElementById('imgPreview');
  preview.innerHTML = '';
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = e => {
      const img = document.createElement('img');
      img.src = e.target.result;
      img.style.cssText = 'width:100%;height:180px;object-fit:cover;border-radius:10px;margin-top:8px;';
      preview.appendChild(img);
    };
    reader.readAsDataURL(input.files[0]);
    showToast('Image selected', 'success');
  }
}
</script>
JS;
require 'includes/footer.php';
?>
