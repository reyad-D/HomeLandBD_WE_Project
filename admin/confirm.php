<?php
// admin/confirm.php – re-enter password (and 2FA code) before sensitive pages ("sudo mode")
require '../config.php'; require 'admin_config.php'; requireAdmin();

$next = (string)($_GET['next'] ?? 'index.php');
if (!preg_match('/^[a-z_]+\.php(\?[\w=&%.\-]*)?$/i', $next)) $next = 'index.php';   // local admin pages only
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $err = admin_reverify((string)($_POST['password'] ?? ''), (string)($_POST['code'] ?? ''));
    if ($err === null) {
        $_SESSION['admin_sudo'] = time();
        audit('sudo', $next);
        header('Location: ' . $next); exit;
    }
    audit('sudo_failed', $next);
}
$a = currentAdmin();
$pageTitle = 'Confirm it\'s you'; $activeMenu = '';
require 'includes/header.php';
?>
<div class="form-card" style="max-width:460px;margin:30px auto">
  <div class="form-card-title">Confirm it's you</div>
  <p class="td-sub" style="margin-bottom:18px">This area changes admin accounts or security settings, so we ask for your password again. You won't be asked again for 10 minutes.</p>
  <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-group-admin"><label class="form-label-admin" for="c-pw">Password</label><input class="form-input-admin" type="password" id="c-pw" name="password" required autofocus autocomplete="current-password"></div>
    <?php if (!empty($a['totp_enabled'])): ?>
      <div class="form-group-admin"><label class="form-label-admin" for="c-code">Authenticator code</label><input class="form-input-admin otp-input" id="c-code" name="code" inputmode="numeric" maxlength="6" required autocomplete="one-time-code"></div>
    <?php endif; ?>
    <div class="form-actions"><button class="btn-admin btn-primary-admin" type="submit">Confirm</button><a class="btn-admin btn-outline-admin" href="index.php">Cancel</a></div>
  </form>
</div>
<?php require 'includes/footer.php'; ?>
