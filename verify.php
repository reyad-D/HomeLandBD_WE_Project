<?php
// verify.php – enter the 6-digit email code after registering (or signing in to an unverified account)
require 'config.php';

$uid = (int)($_SESSION['pending_verify'] ?? 0);
if (!$uid) redirect(isLoggedIn() ? 'home.php' : 'auth.php');
$s = db()->prepare("SELECT id, first_name, email, status, email_verified_at FROM users WHERE id = ?");
$s->execute([$uid]);
$u = $s->fetch();
if (!$u || $u['status'] !== 'active') { unset($_SESSION['pending_verify']); redirect('auth.php'); }

$errors = []; $info = '';
$redirect = safeRedirectTarget($_SESSION['pending_redirect'] ?? 'home.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'cancel') {
        unset($_SESSION['pending_verify'], $_SESSION['pending_redirect'], $_SESSION['dev_code']);
        redirect('auth.php');
    }
    if ($act === 'resend') {
        [$ok, $msg, $dev] = otp_send($u, 'verify');
        $ok ? $info = $msg : $errors[] = $msg;
        if ($dev) $_SESSION['dev_code'] = $dev;
    }
    if ($act === 'verify') {
        if ($err = otp_check($uid, 'verify', (string)($_POST['code'] ?? ''))) {
            $errors[] = $err;
        } else {
            db()->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = ?')->execute([$uid]);
            unset($_SESSION['pending_verify'], $_SESSION['pending_redirect'], $_SESSION['dev_code']);
            loginUser($uid, $u['first_name']);
            if (!empty($_SESSION['new_account'])) {
                unset($_SESSION['new_account']);
                notify($uid, 'account', 'Welcome to HomeLandBD', 'Your email is verified. Save homes you like, book visits and track everything from your dashboard.', 'home.php');
            }
            flash('success', 'Email verified. Welcome, ' . $u['first_name'] . '.');
            redirect($redirect);
        }
    }
}
$dev = $_SESSION['dev_code'] ?? null;

$pageTitle = 'Verify your email';
require 'includes/header.php';
?>
<section class="wrap section-sm" style="max-width:520px">
  <div class="panel">
    <span class="otp-ic" aria-hidden="true"><?= icon('mail', 26) ?></span>
    <h1 class="display-sm" style="margin-top:14px">Check your email</h1>
    <p class="muted" style="margin-top:8px">We sent a 6-digit code to <strong><?= e(mask_email($u['email'])) ?></strong>. It expires in <?= OTP_TTL_MIN ?> minutes.</p>
    <?php if ($dev): ?>
      <div class="notice notice-info" style="margin-top:16px"><strong>Local test mode:</strong> email isn't set up on this machine, so here is the code: <span class="num" style="font-size:1.1rem;letter-spacing:.2em"><?= e($dev) ?></span><br><span class="small">It is also written to storage/mail.log. This box never appears on a live site.</span></div>
    <?php endif; ?>
    <?php if ($info): ?><div class="notice notice-ok" style="margin-top:16px"><?= e($info) ?></div><?php endif; ?>
    <div style="margin-top:16px"><?= errors_box($errors) ?></div>
    <form method="post" data-once style="margin-top:8px">
      <?= csrf_field() ?><input type="hidden" name="action" value="verify">
      <div class="field"><label for="code">Verification code</label>
        <input class="input otp-field" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="\d{6}" maxlength="6" required autofocus placeholder="••••••"></div>
      <button class="btn btn-primary btn-lg btn-block" type="submit">Verify and continue</button>
    </form>
    <div class="row between wrap-row" style="margin-top:18px;gap:10px">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="resend"><button class="text-link small" style="background:none;border:0;padding:0;cursor:pointer">Send a new code</button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><button class="text-link small" style="background:none;border:0;padding:0;cursor:pointer">Use a different account</button></form>
    </div>
    <p class="hint" style="margin-top:16px">Can't find it? Check Spam and Promotions.</p>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
