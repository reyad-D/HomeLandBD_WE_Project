<?php
// admin/twofa.php – turn two-factor authentication on or off for your own admin account
require '../config.php'; require 'admin_config.php'; requireAdmin();
if (!admin_has_2fa_columns()) { flash('error', 'Run the pending database update first (Security Center).'); header('Location: security.php'); exit; }

$a = currentAdmin();
$error = null; $codes = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'enable' && empty($a['totp_enabled'])) {
        $secret = (string)($_SESSION['totp_setup'] ?? '');
        $step = $secret ? totp_verify($secret, (string)($_POST['code'] ?? '')) : null;
        if ($step === null) {
            $error = 'That code did not match. Make sure your phone\'s clock is set automatically, then try the newest code.';
        } else {
            $codes = totp_recovery_codes();
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE admin_users SET totp_secret = ?, totp_enabled = 1, totp_last_step = ? WHERE id = ?')->execute([encrypt_secret($secret), $step, $a['id']]);
            $pdo->prepare('DELETE FROM admin_recovery_codes WHERE admin_id = ?')->execute([$a['id']]);
            $ins = $pdo->prepare('INSERT INTO admin_recovery_codes (admin_id, code_hash) VALUES (?, ?)');
            foreach ($codes as $c) $ins->execute([$a['id'], password_hash($c, PASSWORD_DEFAULT)]);
            $pdo->commit();
            unset($_SESSION['totp_setup']);
            audit('2fa_enabled', $a['email']);
            $a['totp_enabled'] = 1;
        }
    }
    if ($action === 'disable' && !empty($a['totp_enabled'])) {
        if (env('ADMIN_REQUIRE_2FA', '0') === '1') {
            $error = 'Two-factor authentication is required on this site and cannot be turned off.';
        } elseif ($e = admin_reverify((string)($_POST['password'] ?? ''), (string)($_POST['code'] ?? ''))) {
            $error = $e;
        } else {
            db()->prepare('UPDATE admin_users SET totp_secret = NULL, totp_enabled = 0, totp_last_step = NULL WHERE id = ?')->execute([$a['id']]);
            db()->prepare('DELETE FROM admin_recovery_codes WHERE admin_id = ?')->execute([$a['id']]);
            audit('2fa_disabled', $a['email']);
            flash('success', 'Two-factor authentication turned off.');
            header('Location: twofa.php'); exit;
        }
    }
}

if (empty($a['totp_enabled']) && !$codes) {
    if (empty($_SESSION['totp_setup'])) $_SESSION['totp_setup'] = totp_new_secret();
    $secret = $_SESSION['totp_setup'];
    $uri    = totp_uri($secret, $a['email']);
}
$left = 0;
if (!empty($a['totp_enabled'])) {
    $s = db()->prepare('SELECT COUNT(*) FROM admin_recovery_codes WHERE admin_id = ? AND used_at IS NULL');
    $s->execute([$a['id']]); $left = (int)$s->fetchColumn();
}

$pageTitle = 'Two-factor authentication'; $activeMenu = 'twofa';
require 'includes/header.php';
?>
<div class="grid-2">
  <div class="form-card">
    <?php if ($codes): ?>
      <div class="form-card-title">Two-factor is on <span class="badge badge-green">Protected</span></div>
      <p class="td-sub" style="margin-bottom:14px">Save these recovery codes somewhere safe (a password manager or printed). Each works once if you lose your phone. <strong>They won't be shown again.</strong></p>
      <div class="codes"><?php foreach ($codes as $c): ?><code><?= e($c) ?></code><?php endforeach; ?></div>
      <div class="form-actions" style="margin-top:18px"><button class="btn-admin btn-outline-admin" onclick="navigator.clipboard.writeText(<?= e(json_encode(implode("\n", $codes))) ?>).then(()=>adminToast('Codes copied'))">Copy codes</button><a class="btn-admin btn-primary-admin" href="index.php">I've saved them</a></div>
    <?php elseif (!empty($a['totp_enabled'])): ?>
      <div class="form-card-title">Two-factor is on <span class="badge badge-green">Protected</span></div>
      <p class="td-sub" style="margin-bottom:6px">Signing in needs your password and a code from your authenticator app.</p>
      <p class="td-sub" style="margin-bottom:18px">Recovery codes left: <strong><?= $left ?></strong> of 8</p>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <?php if (env('ADMIN_REQUIRE_2FA', '0') !== '1'): ?>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="disable">
        <div class="form-row-admin c2">
          <div class="form-group-admin"><label class="form-label-admin">Password</label><input class="form-input-admin" type="password" name="password" required autocomplete="current-password"></div>
          <div class="form-group-admin"><label class="form-label-admin">Current code</label><input class="form-input-admin otp-input" name="code" inputmode="numeric" maxlength="6" required></div>
        </div>
        <button class="btn-admin btn-danger" type="submit">Turn off two-factor</button>
      </form>
      <?php else: ?><p class="td-sub">Required for all admins on this site (ADMIN_REQUIRE_2FA=1).</p><?php endif; ?>
    <?php else: ?>
      <div class="form-card-title">Set up two-factor authentication</div>
      <ol class="steps-admin">
        <li>Install Google Authenticator, Microsoft Authenticator or Authy on your phone.</li>
        <li>Scan this QR code, or type the key by hand.</li>
        <li>Enter the 6-digit code the app shows.</li>
      </ol>
      <div class="qr-wrap"><div id="qr" data-uri="<?= e($uri) ?>"></div>
        <div><span class="form-label-admin">Setup key</span><code class="secret"><?= e(trim(chunk_split($secret, 4, ' '))) ?></code></div></div>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post" style="margin-top:16px">
        <?= csrf_field() ?><input type="hidden" name="action" value="enable">
        <div class="form-group-admin"><label class="form-label-admin" for="t-code">Code from the app</label><input class="form-input-admin otp-input" id="t-code" name="code" inputmode="numeric" maxlength="6" required autocomplete="one-time-code" placeholder="123456"></div>
        <button class="btn-admin btn-primary-admin" type="submit">Turn on two-factor</button>
      </form>
    <?php endif; ?>
  </div>
  <div class="form-card info-card">
    <div class="form-card-title">Why this matters</div>
    <p class="td-sub">A stolen or guessed password is the most common way admin panels get taken over. With two-factor on, a password alone isn't enough: the attacker would also need your phone.</p>
    <ul class="check-list">
      <li>Codes change every 30 seconds and each one works only once.</li>
      <li>Your secret key is stored encrypted (AES-256-GCM), not in plain text.</li>
      <li>Recovery codes are stored as one-way hashes.</li>
      <li>Every sign-in, failed code and change here is written to the audit log.</li>
    </ul>
  </div>
</div>
<?php if (!empty($uri)): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" nonce="<?= CSP_NONCE ?>"></script>
<script nonce="<?= CSP_NONCE ?>">
(function(){ const el = document.getElementById('qr'); if (window.QRCode && el) new QRCode(el, { text: el.dataset.uri, width: 176, height: 176, colorDark: '#17201c', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M }); else if (el) el.textContent = 'QR unavailable – type the key instead.'; })();
</script>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
