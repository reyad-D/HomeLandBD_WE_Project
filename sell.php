<?php
require 'config.php';
requireLogin();

$uid    = (int)$_SESSION['user_id'];
$types  = ['villa','apartment','house','commercial','land'];
$divs   = ['Dhaka Division','Chattogram Division','Rajshahi Division','Khulna Division','Barishal Division','Sylhet Division','Rangpur Division','Mymensingh Division'];
$errors = [];

// Load one of MY listings for editing (never someone else's)
$editing = null;
if (isset($_GET['edit'])) {
    $s = db()->prepare('SELECT * FROM properties WHERE id = ? AND user_id = ?');
    $s->execute([(int)$_GET['edit'], $uid]);
    $editing = $s->fetch() ?: null;
    if (!$editing) { flash('error', 'Listing not found.'); redirect('sell.php'); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    deny_demo('sell.php');
    $action = $_POST['action'] ?? 'save';

    // ---- Quick actions on my own listing ----
    if (in_array($action, ['delete', 'status'], true)) {
        $s = db()->prepare('SELECT * FROM properties WHERE id = ? AND user_id = ?');
        $s->execute([(int)($_POST['id'] ?? 0), $uid]);
        $mine = $s->fetch();
        if (!$mine) { flash('error', 'Listing not found.'); redirect('sell.php'); }
        if (!empty($mine['removed_by_admin']) || ($mine['status'] === 'archived' && !can_archive())) { flash('error', 'An admin removed this listing, so it can\'t be changed. Contact support if you think this is a mistake.'); redirect('sell.php'); }
        if ($action === 'delete') {
            match (remove_property((int)$mine['id'])) {
                'deleted'  => flash('success', 'Listing deleted.'),
                'archived' => flash('success', 'Listing archived. It is hidden from buyers, and its visit payments are kept.'),
                default    => flash('error', 'People have paid to visit this property, so it can\'t be deleted. Mark it as sold instead.'),
            };
        } else {
            $st = in_array($_POST['status'] ?? '', ['available','pending','sold'], true) ? $_POST['status'] : 'available';
            // Checked again in the write itself, in case an admin removes the listing at the same moment
            db()->prepare('UPDATE properties SET status = ? WHERE id = ? AND user_id = ?' . (can_archive() ? ' AND removed_by_admin = 0' : " AND status <> 'archived'"))
                ->execute([$st, $mine['id'], $uid]);
            $now = db()->prepare('SELECT status FROM properties WHERE id = ?');
            $now->execute([$mine['id']]);
            if ($now->fetchColumn() === $st) flash('success', 'Listing marked as ' . $st . '.');
            else flash('error', 'That listing could not be changed. Refresh the page and try again.');
        }
        redirect('sell.php');
    }

    // ---- Create or update ----
    $id    = (int)($_POST['id'] ?? 0);
    $in = [
        'title'       => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'type'        => $_POST['type'] ?? '',
        'price'       => (float)str_replace(',', '', $_POST['price'] ?? '0'),
        'address'     => trim($_POST['address'] ?? ''),
        'city'        => trim($_POST['city'] ?? ''),
        'state'       => in_array($_POST['state'] ?? '', $divs, true) ? $_POST['state'] : '',
        'zip'         => preg_replace('/\D/', '', $_POST['zip'] ?? ''),
        'bedrooms'    => max(0, min(50, (int)($_POST['bedrooms'] ?? 0))),
        'bathrooms'   => max(0, min(50, (int)($_POST['bathrooms'] ?? 0))),
        'area'        => max(0, (int)($_POST['area'] ?? 0)),
        'year_built'  => ($_POST['year_built'] ?? '') !== '' ? (int)$_POST['year_built'] : null,
        'parking'     => isset($_POST['parking']) ? 1 : 0,
        'furnished'   => isset($_POST['furnished']) ? 1 : 0,
    ];

    if ($in['title'] === '' || mb_strlen($in['title']) > 200) $errors[] = 'Add a title (up to 200 characters).';
    if (!in_array($in['type'], $types, true))                  $errors[] = 'Choose a property type.';
    if ($in['price'] < 10000 || $in['price'] > 1e13)           $errors[] = 'Enter a realistic price in taka.';
    if ($in['address'] === '' || $in['city'] === '')           $errors[] = 'Address and city are required.';
    if ($in['area'] < 1)                                       $errors[] = 'Enter the area in square feet.';
    if ($in['year_built'] !== null && ($in['year_built'] < 1800 || $in['year_built'] > (int)date('Y') + 3)) $errors[] = 'Year built looks wrong.';
    if (mb_strlen($in['description']) > 5000)                  $errors[] = 'Description is too long (5000 characters max).';

    if ($id) {   // updating – confirm ownership again
        $s = db()->prepare('SELECT * FROM properties WHERE id = ? AND user_id = ?');
        $s->execute([$id, $uid]);
        $editing = $s->fetch() ?: null;
        if (!$editing) { flash('error', 'Listing not found.'); redirect('sell.php'); }
    }

    [$imgPath, $imgErr] = save_uploaded_image('image', 'prop');
    if ($imgErr) $errors[] = $imgErr;

    if (!$errors) {
        if ($editing) {
            $cols = array_keys($in);
            $sql  = 'UPDATE properties SET ' . implode(', ', array_map(fn($c) => "$c = ?", $cols)) . ($imgPath ? ', image = ?' : '') . ' WHERE id = ? AND user_id = ?';
            $vals = array_values($in);
            if ($imgPath) $vals[] = $imgPath;
            array_push($vals, $id, $uid);
            db()->prepare($sql)->execute($vals);
            if ($imgPath) delete_uploaded_image($editing['image']);
            flash('success', 'Listing updated.');
            redirect('property-detail.php?id=' . $id);
        } else {
            $cols = array_merge(['user_id'], array_keys($in), ['image']);
            $vals = array_merge([$uid], array_values($in), [$imgPath]);
            db()->prepare('INSERT INTO properties (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')')->execute($vals);
            $newId = (int)db()->lastInsertId();
            flash('success', 'Your property is live.');
            redirect('property-detail.php?id=' . $newId);
        }
    } elseif ($imgPath) {
        delete_uploaded_image($imgPath);   // don't keep orphan uploads when validation fails
    }
}

$mine = db()->prepare('
    SELECT p.*, (SELECT COUNT(*) FROM inquiries i WHERE i.property_id = p.id) AS enquiries
    FROM properties p WHERE user_id = ? ORDER BY created_at DESC');
$mine->execute([$uid]);
$myProps = $mine->fetchAll();

// Value shown in the form: POST > editing row > empty
$v = function (string $k) use ($editing) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') return e((string)($_POST[$k] ?? ''));
    return e((string)($editing[$k] ?? ''));
};
$checked = fn(string $k) => ($_SERVER['REQUEST_METHOD'] === 'POST' ? isset($_POST[$k]) : !empty($editing[$k])) ? 'checked' : '';

$pageTitle  = $editing ? 'Edit listing' : 'Sell property';
$activePage = 'sell';
require 'includes/header.php';
?>

<section class="page-head">
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><?= icon('chev-r', 14) ?><span>Sell</span></div>
    <h1><?= $editing ? 'Edit your listing' : 'List your property' ?></h1>
    <p class="lede"><?= $editing ? 'Changes go live as soon as you save.' : 'It takes about five minutes. Good photos and an honest description get the most enquiries.' ?></p>
  </div>
</section>

<section class="wrap" style="padding-top:40px">
  <div class="split">
    <form class="panel" method="post" enctype="multipart/form-data" data-once action="<?= url('sell.php' . ($editing ? '?edit=' . (int)$editing['id'] : '')) ?>">
      <?= csrf_field() ?>
      <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><?php endif; ?>
      <?= demo_notice() ?><?= errors_box($errors) ?>

      <h3 class="form-section">The basics</h3>
      <div class="field"><label for="f-title">Listing title <span class="req">*</span></label><input class="input" id="f-title" name="title" maxlength="200" required value="<?= $v('title') ?>" placeholder="e.g. South-facing 3-bed apartment, Bashundhara"></div>
      <div class="form-grid fg-2">
        <div class="field"><label for="f-type">Type <span class="req">*</span></label>
          <select class="select" id="f-type" name="type" required>
            <option value="">Choose…</option>
            <?php foreach ($types as $t): ?><option value="<?= $t ?>" <?= $v('type') === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label for="f-price">Asking price (৳) <span class="req">*</span></label><input class="input num" id="f-price" name="price" inputmode="numeric" required value="<?= $v('price') !== '' ? e(sprintf('%.0f', (float)$v('price'))) : '' ?>" placeholder="18500000"><span class="hint" id="priceHint"></span></div>
      </div>
      <div class="field"><label for="f-desc">Description</label><textarea class="textarea" id="f-desc" name="description" maxlength="5000" placeholder="Orientation, floor, nearby schools and hospitals, utilities, documents ready…"><?= $v('description') ?></textarea></div>

      <h3 class="form-section">Location</h3>
      <div class="field"><label for="f-addr">Street address <span class="req">*</span></label><input class="input" id="f-addr" name="address" required value="<?= $v('address') ?>" placeholder="House 12, Road 5, Gulshan 2"></div>
      <div class="form-grid fg-3">
        <div class="field"><label for="f-city">City <span class="req">*</span></label><input class="input" id="f-city" name="city" required value="<?= $v('city') ?>" placeholder="Dhaka" list="cityList"></div>
        <datalist id="cityList"><?php foreach (['Dhaka','Chattogram','Sylhet','Rajshahi','Khulna','Barishal','Rangpur','Mymensingh','Cumilla','Gazipur','Narayanganj',"Cox's Bazar"] as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
        <div class="field"><label for="f-state">Division</label>
          <select class="select" id="f-state" name="state"><option value="">Choose…</option><?php foreach ($divs as $d): ?><option <?= $v('state') === $d ? 'selected' : '' ?>><?= $d ?></option><?php endforeach; ?></select>
        </div>
        <div class="field"><label for="f-zip">Postcode</label><input class="input" id="f-zip" name="zip" inputmode="numeric" maxlength="4" value="<?= $v('zip') ?>" placeholder="1212"></div>
      </div>

      <h3 class="form-section">Features</h3>
      <div class="form-grid fg-3">
        <div class="field"><label for="f-beds">Bedrooms</label><input class="input" type="number" id="f-beds" name="bedrooms" min="0" max="50" value="<?= $v('bedrooms') ?>"></div>
        <div class="field"><label for="f-baths">Bathrooms</label><input class="input" type="number" id="f-baths" name="bathrooms" min="0" max="50" value="<?= $v('bathrooms') ?>"></div>
        <div class="field"><label for="f-area">Area (sqft) <span class="req">*</span></label><input class="input" type="number" id="f-area" name="area" min="1" required value="<?= $v('area') ?>"></div>
      </div>
      <div class="form-grid fg-3" style="align-items:center">
        <div class="field"><label for="f-year">Year built</label><input class="input" type="number" id="f-year" name="year_built" min="1800" max="<?= date('Y') + 3 ?>" value="<?= $v('year_built') ?>"></div>
        <label class="check"><input type="checkbox" name="parking" <?= $checked('parking') ?>> <?= icon('car', 18) ?> Parking</label>
        <label class="check"><input type="checkbox" name="furnished" <?= $checked('furnished') ?>> <?= icon('sofa', 18) ?> Furnished</label>
      </div>

      <h3 class="form-section">Photo</h3>
      <div class="drop" tabindex="0" role="button" data-drop="f-img" data-preview="imgPreview">
        <?= icon('upload', 26) ?>
        <strong><?= $editing && $editing['image'] ? 'Replace the current photo' : 'Drop a photo here or click to choose' ?></strong>
        <span class="small">JPG, PNG or WebP · up to 8MB · at least 1200px wide looks best</span>
      </div>
      <input type="file" id="f-img" name="image" accept="image/jpeg,image/png,image/webp" hidden>
      <div class="drop-preview" id="imgPreview" <?= $editing && $editing['image'] ? 'style="display:block"' : '' ?>><?php if ($editing && $editing['image']): ?><img src="<?= e(imageFor($editing)) ?>" alt="Current photo"><?php endif; ?></div>

      <div class="row" style="margin-top:30px">
        <button class="btn btn-primary btn-lg" type="submit"><?= $editing ? 'Save changes' : 'Publish listing' ?> <?= icon('arrow-r', 18, 'ic-move') ?></button>
        <?php if ($editing): ?><a href="<?= url('sell.php') ?>" class="btn btn-ghost btn-lg">Cancel</a><?php endif; ?>
      </div>
    </form>

    <aside class="sticky">
      <div class="panel panel-tight">
        <div class="row between"><h3>Your listings</h3><span class="badge"><?= count($myProps) ?></span></div>
        <?php if (!$myProps): ?>
          <p class="muted small" style="padding:18px 0 4px">Nothing listed yet. Your first property will show up here.</p>
        <?php else: ?>
          <div class="list-rows" style="margin-top:8px">
            <?php foreach ($myProps as $mp): ?>
              <div style="padding:14px 0">
                <a class="mini" style="padding:0" href="<?= url('property-detail.php?id=' . (int)$mp['id']) ?>">
                  <img src="<?= e(imageFor($mp)) ?>" alt="">
                  <div style="min-width:0"><div class="mini-title"><?= e(mb_strimwidth($mp['title'], 0, 42, '…')) ?></div>
                    <div class="small muted num"><?= shortPrice((float)$mp['price']) ?> · <?= (int)$mp['views'] ?> views · <?= (int)$mp['enquiries'] ?> enquiries</div></div>
                </a>
                <div class="row" style="margin-top:10px;gap:6px;flex-wrap:wrap">
                  <?= status_badge($mp['status']) ?>
                  <a class="chip" style="height:28px;font-size:.78rem" href="<?= url('sell.php?edit=' . (int)$mp['id']) ?>"><?= icon('edit', 13) ?> Edit</a>
                  <?php if (!empty($mp['removed_by_admin'])): ?><span class="small muted">Removed by an admin</span><?php else: ?>
                  <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$mp['id'] ?>">
                    <input type="hidden" name="status" value="<?= in_array($mp['status'], ['sold','archived'], true) ? 'available' : 'sold' ?>">
                    <button class="chip" style="height:28px;font-size:.78rem"><?= in_array($mp['status'], ['sold','archived'], true) ? 'Relist' : 'Mark sold' ?></button></form>
                  <?php endif; ?>
                  <?php if ($mp['status'] !== 'archived'): ?><form method="post" style="display:inline" data-confirm="Delete this listing? If someone has paid to visit it, it is archived instead."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$mp['id'] ?>">
                    <button class="chip" style="height:28px;font-size:.78rem;color:var(--danger)"><?= icon('trash', 13) ?> Delete</button></form><?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="panel panel-tight" style="margin-top:16px;background:var(--cream);border-color:var(--sand)">
        <h4 style="margin-bottom:8px">Tips that get more enquiries</h4>
        <ul class="small muted" style="padding-left:18px;display:grid;gap:6px">
          <li>Shoot photos in daylight with lights on.</li>
          <li>Mention the facing, floor and road width.</li>
          <li>Say which documents are ready (deed, mutation, khajna).</li>
        </ul>
      </div>
    </aside>
  </div>
</section>

<?php
$extraJs = <<<'JS'
<script>
const pr = document.getElementById('f-price'), ph = document.getElementById('priceHint');
const fmt = n => n >= 1e7 ? (n/1e7).toFixed(2).replace(/\.?0+$/,'') + ' crore' : n >= 1e5 ? (n/1e5).toFixed(1).replace(/\.0$/,'') + ' lakh' : n.toLocaleString('en-IN');
const upd = () => { const n = Number(pr.value.replace(/[^\d]/g,'')); ph.textContent = n ? '৳ ' + n.toLocaleString('en-IN') + ' · ' + fmt(n) : ''; };
pr.addEventListener('input', upd); upd();
</script>
JS;
require 'includes/footer.php';
