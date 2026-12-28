<?php
// forgot.php – reset a forgotten password with a 6-digit email code
require 'config.php';
if (isLoggedIn()) redirect('profile.php#security');

$step   = isset($_SESSION['reset_email']) ? 2 : 1;
$errors = []; $info = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';

    if ($act === 'start') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter the email you registered with.';
        } elseif (login_locked($email, 'reset')) {
            $errors[] = 'Too many attempts. Please wait ' . LOGIN_WINDOW_MIN . ' minutes.';
        } else {
            login_failed($email, 'reset');           // counts reset requests per email + IP
            $s = db()->prepare("SELECT id, first_name, email FROM users WHERE email = ? AND status = 'active'");
            $s->execute([$email]);
            if (($u = $s->fetch()) && !is_demo_user((int)$u['id'])) {   // the shared demo password can't be reset
                [, , $dev] = otp_send($u, 'reset');
                if ($dev) $_SESSION['dev_code'] = $dev;
            }
            // Same answer whether or not the account exists, so nobody can test which emails are registered
            $_SESSION['reset_email'] = $email;
            $step = 2;
            $info = 'If an account uses ' . mask_email($email) . ', we\'ve emailed it a 6-digit code.';
        }
    }

    if ($act === 'reset' && $step === 2) {
        $email = $_SESSION['reset_email'];
        $new   = (string)($_POST['new_password'] ?? '');
        $s = db()->prepare("SELECT id, first_name FROM users WHERE email = ? AND status = 'active'");
        $s->execute([$email]);
        $u = $s->fetch();
        if ($p = password_problem($new))                      $errors[] = $p;
        elseif ($new !== ($_POST['new_password2'] ?? ''))     $errors[] = 'Passwords do not match.';
        elseif (!$u)                                          $errors[] = 'That code is no longer valid. Ask for a new one.';
        elseif ($err = otp_check((int)$u['id'], 'reset', (string)($_POST['code'] ?? ''))) $errors[] = $err;
        if (!$errors) {
            db()->prepare('UPDATE users SET password = ?, email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?')->execute([hash_password($new), $u['id']]);
            login_succeeded($email, 'reset');
            notify((int)$u['id'], 'account', 'Your password was changed', 'Your password was reset with an email code. If this wasn\'t you, reset it again and contact support.', 'profile.php#security');
            send_mail($email, 'Your HomeLandBD password was changed', "Hello {$u['first_name']},\n\nYour password was just reset using an email code. If this wasn't you, reset it again straight away.\n\n— HomeLandBD");
            unset($_SESSION['reset_email'], $_SESSION['dev_code']);
            flash('success', 'Password updated. Sign in with your new password.');
            redirect('auth.php');
        }
    }

    if ($act === 'restart') {
        unset($_SESSION['reset_email'], $_SESSION['dev_code']);
        redirect('forgot.php');
    }
}
$dev = $step === 2 ? ($_SESSION['dev_code'] ?? null) : null;

$pageTitle = 'Reset password';
require 'includes/header.php';
?>
<section class="wrap section-sm" style="max-width:520px">
  <div class="panel">
    <span class="otp-ic" aria-hidden="true"><?= icon('key', 26) ?></span>
    <h1 class="display-sm" style="margin-top:14px"><?= $step === 1 ? 'Forgot your password?' : 'Enter the code' ?></h1>
    <?php if ($step === 1): ?>
      <p class="muted" style="margin-top:8px">Enter your account email and we'll send you a code to set a new password.</p>
      <div style="margin-top:16px"><?= errors_box($errors) ?></div>
      <form method="post" data-once novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="start">
        <div class="field"><label for="f-email">Email</label><input class="input" type="email" id="f-email" name="email" autocomplete="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
        <button class="btn btn-primary btn-lg btn-block" type="submit">Send code</button>
      </form>
    <?php else: ?>
      <p class="muted" style="margin-top:8px"><?= $info ? e($info) : 'Enter the code we emailed to ' . e(mask_email($_SESSION['reset_email'])) . '.' ?></p>
      <?php if ($dev): ?><div class="notice notice-info" style="margin-top:16px"><strong>Local test mode:</strong> code <span class="num" style="letter-spacing:.2em"><?= e($dev) ?></span> (also in storage/mail.log).</div><?php endif; ?>
      <div style="margin-top:16px"><?= errors_box($errors) ?></div>
      <form method="post" data-once novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="reset">
        <div class="field"><label for="f-code">6-digit code</label><input class="input otp-field" id="f-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required placeholder="••••••"></div>
        <div class="field"><label for="f-new">New password</label><div class="pw-wrap"><input class="input" type="password" id="f-new" name="new_password" autocomplete="new-password" required minlength="8"><button type="button" class="pw-toggle" aria-label="Show password"><?= icon('eye', 18) ?></button></div><span class="hint">8+ characters with a letter and a number.</span></div>
        <div class="field"><label for="f-new2">Confirm new password</label><input class="input" type="password" id="f-new2" name="new_password2" autocomplete="new-password" required></div>
        <button class="btn btn-primary btn-lg btn-block" type="submit">Set new password</button>
      </form>
      <form method="post" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="action" value="restart"><button class="text-link small" style="background:none;border:0;padding:0;cursor:pointer">Use a different email</button></form>
    <?php endif; ?>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
