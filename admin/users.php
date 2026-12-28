<?php
require '../config.php';
require 'admin_config.php';
requireAdmin();
// Deleting accounts or resetting passwords needs a fresh password check
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['_do'] ?? '') === 'delete' || !empty($_POST['password']))) requireSudo();

// ---- DELETE ----
if (($delId = admin_action('delete')) !== null) {
    $id = $delId;
    if (remove_user($id)) flash('success', 'User deleted successfully.');
    else flash('error', 'This user has payment records (paid visits or investments), so the account can\'t be deleted.');
    redirect('users.php');
}

// ---- CREATE / UPDATE ----
$editing = null;
$errors  = [];

if (isset($_GET['edit'])) {
    $stmt = db()->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
    if (!$editing) redirect('users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name']  ?? '');
    $email     = trim($_POST['email']      ?? '');
    $pw        = $_POST['password']         ?? '';
    $id        = (int)($_POST['id']        ?? 0);

    if (!$firstName || !$lastName) $errors[] = 'First and last name are required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';

    if (empty($errors)) {
        if ($action === 'create') {
            if ($pwErr = password_problem($pw)) { $errors[] = $pwErr; }
            else {
                // Check duplicate email
                $chk = db()->prepare("SELECT id FROM users WHERE email=?");
                $chk->execute([$email]);
                if ($chk->fetch()) { $errors[] = 'Email already exists.'; }
                else {
                    db()->prepare("INSERT INTO users (first_name,last_name,email,password) VALUES (?,?,?,?)")
                       ->execute([$firstName,$lastName,$email,hash_password($pw)]);
                    flash('success','User created successfully! ');
                    redirect('users.php');
                }
            }
        } elseif ($action === 'update') {
            $dup = db()->prepare("SELECT 1 FROM users WHERE email=? AND id<>?"); $dup->execute([$email,$id]);
            if ($dup->fetch()) { $errors[] = 'Email already exists.'; }
            elseif ($pw && ($pwErr = password_problem($pw))) { $errors[] = $pwErr; }
            elseif ($pw) {
                db()->prepare("UPDATE users SET first_name=?,last_name=?,email=?,password=? WHERE id=?")
                   ->execute([$firstName,$lastName,$email,hash_password($pw),$id]);
            } else {
                db()->prepare("UPDATE users SET first_name=?,last_name=?,email=? WHERE id=?")
                   ->execute([$firstName,$lastName,$email,$id]);
            }
            if (!$errors) { flash('success','User updated successfully! '); redirect('users.php'); }
        }
    }
}

// ---- READ (with search & pagination) ----
$search = trim($_GET['q'] ?? '');
$page   = max(1,(int)($_GET['page']??1));
$where  = $search ? "WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ?" : '';
$params = $search ? ["%$search%","%$search%","%$search%"] : [];

$total  = db()->prepare("SELECT COUNT(*) FROM users $where");
$total->execute($params); $total = (int)$total->fetchColumn();
$pg     = paginate($total, 15, $page);

$stmt   = db()->prepare("SELECT * FROM users $where ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params, [$pg['perPage'], $pg['offset']]));
$users  = $stmt->fetchAll();

$pageTitle  = 'Users';
$activeMenu = 'users';
require 'includes/header.php';
?>

<!-- CREATE / EDIT FORM -->
<div class="form-card">
  <div class="form-card-title">
    <?= $editing ? 'Edit User' : 'Add New User' ?>
  </div>

  <?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
  <?php endforeach; ?>

  <form method="POST" action="users.php<?= $editing ? '?edit='.$editing['id'] : '' ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>" />
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>" /><?php endif; ?>

    <div class="form-row-admin c3">
      <div class="form-group-admin">
        <label class="form-label-admin">First Name <span>*</span></label>
        <input type="text" name="first_name" class="form-input-admin"
               placeholder="John"
               value="<?= e($editing ? $editing['first_name'] : ($_POST['first_name']??'')) ?>" required />
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Last Name <span>*</span></label>
        <input type="text" name="last_name" class="form-input-admin"
               placeholder="Doe"
               value="<?= e($editing ? $editing['last_name'] : ($_POST['last_name']??'')) ?>" required />
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Email <span>*</span></label>
        <input type="email" name="email" class="form-input-admin"
               placeholder="user@email.com"
               value="<?= e($editing ? $editing['email'] : ($_POST['email']??'')) ?>" required />
      </div>
    </div>

    <div class="form-group-admin" style="max-width:300px;">
      <label class="form-label-admin">
        Password <?= $editing ? '(leave blank to keep current)' : '<span>*</span>' ?>
      </label>
      <input type="password" name="password" class="form-input-admin"
             placeholder="<?= $editing ? 'Leave blank to keep' : 'Min 6 characters' ?>"
             <?= $editing ? '' : 'required' ?> />
    </div>

    <div class="form-actions">
      <button type="submit" class="btn-admin btn-primary-admin">
        <?= $editing ? 'Save Changes' : 'Create User' ?>
      </button>
      <?php if ($editing): ?>
        <a href="users.php" class="btn-admin btn-outline-admin">Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- USERS TABLE -->
<div class="table-card">
  <div class="table-header">
    <div class="table-title">All Users (<?= $total ?>)</div>
    <form method="GET" action="users.php" style="display:flex;gap:8px;">
      <div class="search-wrap">
        <span class="si"></span>
        <input type="text" name="q" class="table-search" placeholder="Search users..."
               value="<?= e($search) ?>" />
      </div>
      <button type="submit" class="btn-admin btn-primary-admin btn-sm-admin">Search</button>
      <?php if ($search): ?>
        <a href="users.php" class="btn-admin btn-outline-admin btn-sm-admin">Clear</a>
      <?php endif; ?>
    </form>
  </div>

  <table id="usersTable">
    <thead>
      <tr>
        <th>#</th><th>Name</th><th>Email</th>
        <th>Properties</th><th>Investments</th><th>Joined</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($users)): ?>
        <tr><td colspan="7" class="empty-table"><div></div>No users found</td></tr>
      <?php else: ?>
        <?php foreach ($users as $u):
          $propCount = db()->prepare("SELECT COUNT(*) FROM properties WHERE user_id=?");
          $propCount->execute([$u['id']]); $propCount = $propCount->fetchColumn();
          $invCount  = db()->prepare("SELECT COUNT(*) FROM investments WHERE user_id=?");
          $invCount->execute([$u['id']]);  $invCount  = $invCount->fetchColumn();
        ?>
        <tr>
          <td style="color:var(--gray-400);"><?= $u['id'] ?></td>
          <td>
            <div class="td-name"><?= e($u['first_name'].' '.$u['last_name']) ?></div>
          </td>
          <td style="color:var(--gray-500);font-size:0.82rem;"><?= e($u['email']) ?></td>
          <td><span class="badge badge-blue"><?= $propCount ?></span></td>
          <td><span class="badge badge-green"><?= $invCount ?></span></td>
          <td style="font-size:0.78rem;color:var(--gray-400);">
            <?= date('M j, Y', strtotime($u['created_at'])) ?>
          </td>
          <td>
            <div style="display:flex;gap:6px;">
              <a href="users.php?edit=<?= $u['id'] ?>" class="btn-admin btn-edit btn-sm-admin">Edit</a>
              <button class="btn-admin btn-danger btn-sm-admin"
                      onclick="confirmDelete('users.php', <?= (int)$u['id'] ?>,'<?= e(addslashes($u['first_name'].' '.$u['last_name'])) ?>')">
                Delete Delete
              </button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- PAGINATION -->
  <?php if ($pg['pages'] > 1): ?>
  <div class="pagination">
    <span class="page-info">Showing <?= $pg['offset']+1 ?>–<?= min($pg['offset']+$pg['perPage'],$total) ?> of <?= $total ?></span>
    <?php for ($i = 1; $i <= $pg['pages']; $i++): ?>
      <a href="users.php?page=<?= $i ?>&q=<?= urlencode($search) ?>"
         class="page-btn <?= $i===$pg['current']?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
