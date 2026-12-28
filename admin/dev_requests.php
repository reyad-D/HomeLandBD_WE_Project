<?php
require '../config.php';
require 'admin_config.php';
requireAdmin();

// DELETE
if (($delId = admin_action('delete')) !== null) {
    db()->prepare("DELETE FROM development_requests WHERE id=?")->execute([$delId]);
    flash('success','Request deleted.');
    redirect('dev_requests.php');
}

// UPDATE STATUS
if (($stId = admin_action('status')) !== null) {
    $allowed = ['pending','reviewing','approved','rejected'];
    $newStatus = $_POST['_val'] ?? '';
    if (in_array($newStatus, $allowed)) {
        $cur = db()->prepare('SELECT user_id, title, status FROM development_requests WHERE id = ?');
        $cur->execute([$stId]);
        $req = $cur->fetch();
        db()->prepare("UPDATE development_requests SET status=? WHERE id=?")
           ->execute([$newStatus, $stId]);
        flash('success', 'Status updated to: ' . ucfirst($newStatus));
        if ($req && $req['status'] !== $newStatus && !empty($req['user_id'])) {
            notify((int)$req['user_id'], 'dev', 'Development request ' . $newStatus,
                '"' . mb_strimwidth($req['title'], 0, 60, '…') . '" is now ' . $newStatus . '.', 'development.php?tab=mine');
        }
    }
    redirect('dev_requests.php');
}

// EDIT
$editing = null; $errors = [];
if (isset($_GET['edit'])) {
    $stmt = db()->prepare("SELECT * FROM development_requests WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
    if (!$editing) redirect('dev_requests.php');
}

// UPDATE FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = (int)($_POST['id'] ?? 0);
    $title    = trim($_POST['title'] ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $devType  = trim($_POST['dev_type'] ?? '');
    $budget   = (float)($_POST['budget'] ?? 0);
    $timeline = trim($_POST['timeline'] ?? '');
    $status   = trim($_POST['status'] ?? 'pending');
    $city     = trim($_POST['city'] ?? '');
    $state    = trim($_POST['state'] ?? '');

    if (!$title) $errors[] = 'Title required.';
    if (empty($errors)) {
        db()->prepare("UPDATE development_requests SET title=?,description=?,dev_type=?,budget=?,timeline=?,status=?,city=?,state=? WHERE id=?")
           ->execute([$title,$desc,$devType,$budget,$timeline,$status,$city,$state,$id]);
        flash('success','Request updated! ');
        redirect('dev_requests.php');
    }
}

// READ
$search = trim($_GET['q'] ?? '');
$statusF = trim($_GET['status_filter'] ?? '');
$page = max(1,(int)($_GET['page']??1));
$where = []; $params = [];
if ($search)  { $where[] = "(dr.title LIKE ? OR dr.city LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($statusF) { $where[] = "dr.status=?"; $params[] = $statusF; }
$whereSQL = $where ? "WHERE ".implode(" AND ",$where) : '';

$total = db()->prepare("SELECT COUNT(*) FROM development_requests dr $whereSQL");
$total->execute($params); $total = (int)$total->fetchColumn();
$pg = paginate($total,15,$page);

$stmt = db()->prepare("SELECT dr.*, u.first_name, u.last_name, u.email
    FROM development_requests dr JOIN users u ON u.id = dr.user_id
    $whereSQL ORDER BY dr.created_at DESC LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params,[$pg['perPage'],$pg['offset']]));
$requests = $stmt->fetchAll();

$pageTitle = 'Development Requests'; $activeMenu = 'dev_requests';
require 'includes/header.php';
?>

<?php if ($editing): ?>
<div class="form-card">
  <div class="form-card-title">Edit Development Request</div>
  <?php foreach($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="POST" action="dev_requests.php?edit=<?= $editing['id'] ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $editing['id'] ?>"/>
    <div class="form-row-admin c2">
      <div class="form-group-admin">
        <label class="form-label-admin">Title</label>
        <input type="text" name="title" class="form-input-admin"
               value="<?= e($editing['title']) ?>" required/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Development Type</label>
        <select name="dev_type" class="form-input-admin form-select-admin">
          <?php foreach(['Construction','Renovation','Interior Design','Landscaping','Electrical & Plumbing','Solar Installation','Security Systems','Architecture'] as $t): ?>
            <option value="<?= $t ?>" <?= $editing['dev_type']===$t?'selected':'' ?>><?= $t ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group-admin">
      <label class="form-label-admin">Description</label>
      <textarea name="description" class="form-input-admin form-textarea-admin"><?= e($editing['description']) ?></textarea>
    </div>
    <div class="form-row-admin c3">
      <div class="form-group-admin">
        <label class="form-label-admin">Budget ($)</label>
        <input type="number" name="budget" class="form-input-admin" value="<?= e($editing['budget']) ?>"/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Timeline</label>
        <input type="text" name="timeline" class="form-input-admin" value="<?= e($editing['timeline']) ?>"/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Status</label>
        <select name="status" class="form-input-admin form-select-admin">
          <?php foreach(['pending','reviewing','approved','rejected'] as $s): ?>
            <option value="<?= $s ?>" <?= $editing['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-row-admin c2">
      <div class="form-group-admin">
        <label class="form-label-admin">City</label>
        <input type="text" name="city" class="form-input-admin" value="<?= e($editing['city']) ?>"/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">State</label>
        <input type="text" name="state" class="form-input-admin" value="<?= e($editing['state']) ?>"/>
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn-admin btn-primary-admin">Save Changes</button>
      <a href="dev_requests.php" class="btn-admin btn-outline-admin">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="table-card">
  <div class="table-header">
    <div class="table-title">Development Requests (<?= $total ?>)</div>
    <form method="GET" action="dev_requests.php" style="display:flex;gap:8px;flex-wrap:wrap;">
      <div class="search-wrap">
        <span class="si"></span>
        <input type="text" name="q" class="table-search" placeholder="Search..." value="<?= e($search) ?>"/>
      </div>
      <select name="status_filter" class="table-search" style="padding-left:10px;" onchange="this.form.submit()">
        <option value="">All Statuses</option>
        <?php foreach(['pending','reviewing','approved','rejected'] as $s): ?>
          <option value="<?= $s ?>" <?= $statusF===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn-admin btn-primary-admin btn-sm-admin">Search</button>
      <?php if($search||$statusF): ?><a href="dev_requests.php" class="btn-admin btn-outline-admin btn-sm-admin"></a><?php endif; ?>
    </form>
  </div>
  <table>
    <thead><tr><th>#</th><th>Title</th><th>Type</th><th>Budget</th><th>Location</th><th>Submitted By</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if(empty($requests)): ?>
        <tr><td colspan="8" class="empty-table"><div></div>No requests found</td></tr>
      <?php else: ?>
        <?php foreach($requests as $r):
          $badgeMap = ['pending'=>'badge-yellow','reviewing'=>'badge-blue','approved'=>'badge-green','rejected'=>'badge-red'];
          $bClass   = $badgeMap[$r['status']] ?? 'badge-gray';
        ?>
        <tr>
          <td style="color:var(--gray-400);"><?= $r['id'] ?></td>
          <td><div class="td-name"><?= e(substr($r['title'],0,30)) ?></div>
              <div class="td-sub"><?= e($r['dev_type']) ?></div></td>
          <td><span class="badge badge-blue" style="font-size:0.7rem;"><?= e($r['dev_type']) ?></span></td>
          <td style="font-weight:700;color:var(--primary);"><?= formatPrice((float)$r['budget']) ?></td>
          <td style="font-size:0.8rem;color:var(--gray-500);"><?= e($r['city'].', '.$r['state']) ?></td>
          <td>
            <div style="font-size:0.82rem;font-weight:600;"><?= e($r['first_name'].' '.$r['last_name']) ?></div>
            <div style="font-size:0.75rem;color:var(--gray-400);"><?= e($r['email']) ?></div>
          </td>
          <td>
            <select class="badge <?= $bClass ?>" style="border:none;background:transparent;cursor:pointer;font-weight:700;font-size:0.72rem;"
                    onchange="adminPost('dev_requests.php','status',<?= (int)$r['id'] ?>,this.value)">
              <?php foreach(['pending','reviewing','approved','rejected'] as $s): ?>
                <option value="<?= $s ?>" <?= $r['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td>
            <div style="display:flex;gap:5px;">
              <a href="dev_requests.php?edit=<?= $r['id'] ?>" class="btn-admin btn-edit btn-sm-admin">Edit</a>
              <button class="btn-admin btn-danger btn-sm-admin"
                      onclick="confirmDelete('dev_requests.php', <?= (int)$r['id'] ?>,'<?= e(addslashes($r['title'])) ?>')">Delete</button>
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
      <a href="dev_requests.php?page=<?= $i ?>&q=<?= urlencode($search) ?>"
         class="page-btn <?= $i===$pg['current']?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
