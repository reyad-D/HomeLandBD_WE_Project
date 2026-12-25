<?php
require '../config.php'; require 'admin_config.php'; requireSuperadmin(); requireSudo();

// Only superadmin can manage admins
$me = currentAdmin();

// DELETE (cannot delete self)
if (($delId = admin_action('delete')) !== null) {
    $id = $delId;
    if ($id === (int)$_SESSION['admin_id']) {
        flash('error','You cannot delete your own account.');
    } else {
        try {
            db()->prepare("DELETE FROM admin_users WHERE id=?")->execute([$id]);
            flash('success','Admin account deleted.');
        } catch (PDOException $e) {
            // the database trigger refuses to remove the last super admin
            flash('error', str_contains($e->getMessage(), 'last super admin') ? 'You cannot delete the last super admin.' : 'Could not delete this admin.');
        }
    }
    redirect('admins.php');
}

$editing = null; $errors = [];

if (isset($_GET['edit'])) {
    $stmt = db()->prepare("SELECT * FROM admin_users WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
    if (!$editing) redirect('admins.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name   = trim($_POST['name']  ?? '');
    $email  = trim($_POST['email'] ?? '');
    $pw     = $_POST['password']   ?? '';
    $role   = in_array($_POST['role'] ?? '', ['admin','superadmin'], true) ? $_POST['role'] : 'admin';
    if ((int)($_POST['id'] ?? 0) === (int)$_SESSION['admin_id']) $role = $me['role'];   // you can't change your own role
    $id     = (int)($_POST['id']   ?? 0);

    if (!$name)  $errors[] = 'Name required.';
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';

    if (empty($errors)) {
        if ($action === 'create') {
            if ($pwErr = password_problem($pw)) { $errors[] = $pwErr; }
            else {
                $chk = db()->prepare("SELECT id FROM admin_users WHERE email=?");
                $chk->execute([$email]);
                if ($chk->fetch()) { $errors[] = 'Email already exists.'; }
                else {
                    db()->prepare("INSERT INTO admin_users (name,email,password,role) VALUES (?,?,?,?)")
                       ->execute([$name,$email,hash_password($pw),$role]);
                    flash('success','Admin account created! ');
                    redirect('admins.php');
                }
            }
        } elseif ($action === 'update') {
            $dup = db()->prepare("SELECT 1 FROM admin_users WHERE email=? AND id<>?"); $dup->execute([$email,$id]);
            if ($dup->fetch()) { $errors[] = 'Email already exists.'; }
            elseif ($pw && ($pwErr = password_problem($pw))) { $errors[] = $pwErr; }
            else {
                try {
                    if ($pw) {
                        db()->prepare("UPDATE admin_users SET name=?,email=?,password=?,role=? WHERE id=?")
                           ->execute([$name,$email,hash_password($pw),$role,$id]);
                    } else {
                        db()->prepare("UPDATE admin_users SET name=?,email=?,role=? WHERE id=?")
                           ->execute([$name,$email,$role,$id]);
                    }
                } catch (PDOException $e) {
                    $errors[] = str_contains($e->getMessage(), 'last super admin') ? 'There must always be at least one super admin.' : 'Could not update this admin.';
                }
            }
            if (!$errors) { flash('success','Admin updated! '); redirect('admins.php'); }
        }
    }
}

$admins = db()->query("SELECT * FROM admin_users ORDER BY created_at")->fetchAll();
$pageTitle = 'Admin Accounts'; $activeMenu = 'admins';
require 'includes/header.php';
?>

<div class="form-card">
  <div class="form-card-title"><?= $editing ? 'Edit Admin Account' : 'Add Admin Account' ?></div>
  <?php foreach($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="POST" action="admins.php<?= $editing?'?edit='.$editing['id']:'' ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editing?'update':'create' ?>"/>
    <?php if($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>"/><?php endif; ?>
    <div class="form-row-admin c3">
      <div class="form-group-admin">
        <label class="form-label-admin">Full Name <span>*</span></label>
        <input type="text" name="name" class="form-input-admin" placeholder="Admin Name"
               value="<?= e($editing?$editing['name']:($_POST['name']??'')) ?>" required/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Email <span>*</span></label>
        <input type="email" name="email" class="form-input-admin" placeholder="admin@email.com"
               value="<?= e($editing?$editing['email']:($_POST['email']??'')) ?>" required/>
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Role</label>
        <select name="role" class="form-input-admin form-select-admin">
          <option value="admin"      <?= (!$editing||$editing['role']==='admin')?'selected':'' ?>>Admin</option>
          <option value="superadmin" <?= ($editing&&$editing['role']==='superadmin')?'selected':'' ?>>Super Admin</option>
        </select>
      </div>
    </div>
    <div class="form-group-admin" style="max-width:300px;">
      <label class="form-label-admin">Password <?= $editing?'(leave blank to keep)':'<span>*</span>' ?></label>
      <input type="password" name="password" class="form-input-admin"
             placeholder="<?= $editing?'Leave blank to keep':'Min 6 chars' ?>"
             <?= $editing?'':'required' ?>/>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn-admin btn-primary-admin"><?= $editing?'Save':'Create Admin' ?></button>
      <?php if($editing): ?><a href="admins.php" class="btn-admin btn-outline-admin">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="table-card">
  <div class="table-header">
    <div class="table-title">Admin Accounts (<?= count($admins) ?>)</div>
  </div>
  <table>
    <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($admins as $a): ?>
      <tr <?= $a['id']===$_SESSION['admin_id']?'style="background:#f0fdf9;"':'' ?>>
        <td style="color:var(--gray-400);"><?= $a['id'] ?></td>
        <td>
          <div class="td-name"><?= e($a['name']) ?></div>
          <?php if($a['id']===(int)$_SESSION['admin_id']): ?>
            <span class="badge badge-green" style="font-size:0.65rem;">You</span>
          <?php endif; ?>
        </td>
        <td style="font-size:0.82rem;color:var(--gray-500);"><?= e($a['email']) ?></td>
        <td>
          <span class="badge <?= $a['role']==='superadmin'?'badge-blue':'badge-gray' ?>">
            <?= ucfirst($a['role']) ?>
          </span>
        </td>
        <td style="font-size:0.78rem;color:var(--gray-400);"><?= date('M j, Y',strtotime($a['created_at'])) ?></td>
        <td>
          <div style="display:flex;gap:5px;">
            <a href="admins.php?edit=<?= $a['id'] ?>" class="btn-admin btn-edit btn-sm-admin">Edit</a>
            <?php if($a['id']!==(int)$_SESSION['admin_id']): ?>
              <button class="btn-admin btn-danger btn-sm-admin"
                      onclick="confirmDelete('admins.php', <?= (int)$a['id'] ?>,'<?= e(addslashes($a['name'])) ?>')">Delete</button>
            <?php else: ?>
              <span class="btn-admin btn-outline-admin btn-sm-admin" style="opacity:0.4;cursor:not-allowed;">Delete</span>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require 'includes/footer.php'; ?>
