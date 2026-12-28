<?php
// admin/login.php – step 1: email + password, step 2: authenticator or recovery code
require '../config.php';
require 'admin_config.php';

if (isAdminLoggedIn() && currentAdmin()) { header('Location: index.php'); exit; }

$errors = [];
$email  = '';
$step   = !empty($_SESSION['admin_pending']) && time() - ($_SESSION['admin_pending']['at'] ?? 0) < 300 ? 2 : 1;
if ($step === 1) unset($_SESSION['admin_pending']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === 'cancel') {
    unset($_SESSION['admin_pending']);
    header('Location: login.php'); exit;
}

// ---------- Step 1: password ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 1) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw    = (string)($_POST['password'] ?? '');
    if ($email === '' || $pw === '') {
        $errors[] = 'Enter your email and password.';
    } elseif (login_locked($email, 'admin') || login_locked_globally($email, 'admin')) {
        audit_write(null, 'login_blocked', $email, 'rate limit');
        $errors[] = 'Too many failed attempts. Try again later.';
    } else {
        $stmt = db()->prepare('SELECT * FROM admin_users WHERE email = ?');
        $stmt->execute([$email]);
        $row  = $stmt->fetch();
        $hash = $row['password'] ?? '$argon2id$v=19$m=65536,t=4,p=1$c29tZXNhbHQ$dummydummydummydummydummydummydummydummydu';
        if ($row && password_verify($pw, $hash)) {
            if (password_upgrade_needed($row['password'])) {
                db()->prepare('UPDATE admin_users SET password = ? WHERE id = ?')->execute([hash_password($pw), $row['id']]);
            }
            if (!empty($row['totp_enabled'])) {
                session_regenerate_id(true);
                $_SESSION['admin_pending'] = ['id' => (int)$row['id'], 'at' => time(), 'tries' => 0];
                header('Location: login.php'); exit;
            }
            login_succeeded($email, 'admin');
            admin_start_session($row);
            header('Location: index.php'); exit;
        }
        login_failed($email, 'admin');
        audit_write(null, 'login_failed', $email);
        $errors[] = 'Invalid email or password.';
    }
}

// ---------- Step 2: second factor ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2 && ($_POST['step'] ?? '') === '2') {
    $p = &$_SESSION['admin_pending'];
    $s = db()->prepare('SELECT * FROM admin_users WHERE id = ?');
    $s->execute([$p['id']]);
    $row  = $s->fetch();
    $code = trim((string)($_POST['code'] ?? ''));
    $ok   = false;
    if ($row) {
        if (preg_match('/^[A-Fa-f0-9]{5}-?[A-Fa-f0-9]{5}$/', $code)) {          // recovery code
            $norm = strtoupper(substr(str_replace('-', '', $code), 0, 5) . '-' . substr(str_replace('-', '', $code), 5));
            $rc = db()->prepare('SELECT id, code_hash FROM admin_recovery_codes WHERE admin_id = ? AND used_at IS NULL');
            $rc->execute([$row['id']]);
            foreach ($rc as $r) if (password_verify($norm, $r['code_hash'])) {
                db()->prepare('UPDATE admin_recovery_codes SET used_at = NOW() WHERE id = ?')->execute([$r['id']]);
                audit_write((int)$row['id'], 'recovery_code_used', $row['email']);
                $ok = true; break;
            }
        } else {
            $stepNo = totp_verify(decrypt_secret($row['totp_secret']), $code, $row['totp_last_step'] !== null ? (int)$row['totp_last_step'] : null);
            if ($stepNo !== null) {
                db()->prepare('UPDATE admin_users SET totp_last_step = ? WHERE id = ?')->execute([$stepNo, $row['id']]);
                $ok = true;
            }
        }
    }
    if ($ok) {
        login_succeeded($row['email'], 'admin');
        admin_start_session($row);
        header('Location: index.php'); exit;
    }
    $p['tries']++;
    login_failed($row['email'] ?? 'unknown', 'admin');
    audit_write($row ? (int)$row['id'] : null, '2fa_failed', $row['email'] ?? null);
    if ($p['tries'] >= 5) { unset($_SESSION['admin_pending']); $step = 1; $errors[] = 'Too many wrong codes. Start again.'; }
    else $errors[] = 'That code is not valid. Codes change every 30 seconds.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Admin sign in · HomeLandBD</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500&family=Instrument+Sans:wght@400;500;600&family=Hind+Siliguri:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('admin/admin.css') ?>">
  <link rel="icon" href="<?= asset('assets/img/favicon.svg') ?>" type="image/svg+xml">
</head>
<body>
<div class="admin-login-page">
  <div class="login-card">
    <div class="login-logo"><span class="logo-icon"><?= brand_svg(29) ?></span><span>HomeLandBD</span></div>
    <?php $fl = flash('error'); if ($fl): ?><div class="alert alert-warning"><?= e($fl) ?></div><?php endif; ?>
    <?php if ($step === 1): ?>
      <h2 style="text-align:center;margin-bottom:6px">Admin panel</h2>
      <p class="login-sub">Authorised staff only. Every attempt is logged.</p>
      <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
      <form method="post" action="login.php" autocomplete="on">
        <?= csrf_field() ?>
        <div class="form-group-admin"><label class="form-label-admin" for="a-email">Email</label>
          <input type="email" id="a-email" name="email" class="form-input-admin" value="<?= e($email) ?>" required autofocus autocomplete="username"></div>
        <div class="form-group-admin"><label class="form-label-admin" for="a-pw">Password</label>
          <input type="password" id="a-pw" name="password" class="form-input-admin" required autocomplete="current-password"></div>
        <button type="submit" class="btn-admin btn-primary-admin btn-block-admin">Continue</button>
      </form>
    <?php else: ?>
      <h2 style="text-align:center;margin-bottom:6px">Two-step verification</h2>
      <p class="login-sub">Enter the 6-digit code from your authenticator app, or one of your recovery codes.</p>
      <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
      <form method="post" action="login.php" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="step" value="2">
        <div class="form-group-admin"><label class="form-label-admin" for="a-code">Verification code</label>
          <input type="text" id="a-code" name="code" class="form-input-admin otp-input" inputmode="numeric" autocomplete="one-time-code" maxlength="11" required autofocus placeholder="123 456"></div>
        <button type="submit" class="btn-admin btn-primary-admin btn-block-admin">Verify and sign in</button>
      </form>
      <form method="post" action="login.php" style="text-align:center;margin-top:12px"><?= csrf_field() ?><input type="hidden" name="step" value="cancel"><button class="link-btn" type="submit">Use a different account</button></form>
    <?php endif; ?>
    <div style="text-align:center;margin-top:22px;font-size:.82rem"><a href="<?= url('index.php') ?>" style="color:var(--primary);font-weight:600">← Back to website</a></div>
  </div>
</div>
</body>
</html>
