<?php
require 'config.php';

if (isLoggedIn()) redirect(safeRedirectTarget($_GET['redirect'] ?? 'home.php'));

$errors   = [];
$tab      = ($_GET['tab'] ?? 'login') === 'register' ? 'register' : 'login';
$redirect = safeRedirectTarget($_POST['redirect_to'] ?? $_GET['redirect'] ?? 'home.php');
$demoPass = env('DEMO_PASSWORD', 'Demo@2026');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    // ---------- LOGIN ----------
    if ($action === 'login') {
        $tab   = 'login';
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pw    = (string)($_POST['password'] ?? '');

        if ($email === '' || $pw === '') {
            $errors[] = 'Enter your email and password.';
        } elseif (login_locked($email)) {
            $errors[] = 'Too many failed attempts. Please wait ' . LOGIN_WINDOW_MIN . ' minutes and try again.';
        } else {
            $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $row = $stmt->fetch();
            // password_verify against a dummy hash when the user doesn't exist keeps timing similar
            $hash = $row['password'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
            if (password_verify($pw, $hash) && $row) {
                if ($row['status'] !== 'active') {
                    $errors[] = 'This account has been suspended. Please contact support.';
                } else {
                    if (password_upgrade_needed($row['password'])) {
                        db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([hash_password($pw), $row['id']]);
                    }
                    login_succeeded($email);
                    if (email_verification_required() && empty($row['email_verified_at'])) {
                        // Password is right, but the email was never confirmed: send a code first
                        $_SESSION['pending_verify'] = (int)$row['id'];
                        $_SESSION['pending_redirect'] = $redirect;
                        [, , $dev] = otp_send(['id' => $row['id'], 'first_name' => $row['first_name'], 'email' => $email], 'verify');
                        if ($dev) $_SESSION['dev_code'] = $dev;
                        redirect('verify.php');
                    }
                    loginUser((int)$row['id'], $row['first_name']);
                    flash('success', 'Welcome back, ' . $row['first_name'] . '.');
                    redirect($redirect);
                }
            } else {
                login_failed($email);
                $errors[] = 'That email and password don\'t match.';
            }
        }
    }

    // ---------- REGISTER ----------
    if ($action === 'register') {
        $tab       = 'register';
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name'] ?? '');
        $email     = strtolower(trim($_POST['email'] ?? ''));
        $phone     = preg_replace('/[^\d+]/', '', $_POST['phone'] ?? '');
        $pw        = (string)($_POST['password'] ?? '');
        $pw2       = (string)($_POST['password2'] ?? '');
        $nid       = nid_normalise((string)($_POST['nid'] ?? ''));

        if ($firstName === '' || $lastName === '' || $email === '' || $pw === '') $errors[] = 'Please fill in all required fields.';
        if (mb_strlen($firstName) > 80 || mb_strlen($lastName) > 80)        $errors[] = 'Name is too long.';
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL))            $errors[] = 'Enter a valid email address.';
        if ($phone && !preg_match('/^(\+?880|0)1[3-9]\d{8}$/', $phone))     $errors[] = 'Enter a valid Bangladeshi mobile number (e.g. 01712345678).';
        if ($pw && ($p = password_problem($pw)))                             $errors[] = $p;
        if ($pw !== $pw2)                                                    $errors[] = 'Passwords do not match.';
        if ($nid !== '' && !nid_valid($nid))                                 $errors[] = 'NID should be 10, 13 or 17 digits.';
        if (!isset($_POST['agree']))                                         $errors[] = 'Please accept the terms to continue.';

        if (!$errors) {
            $check = db()->prepare('SELECT 1 FROM users WHERE email = ?');
            $check->execute([$email]);
            $nidTaken = false;
            if ($nid !== '') {
                $n = db()->prepare('SELECT 1 FROM users WHERE nid_hash = ?');
                $n->execute([nid_hash($nid)]);
                $nidTaken = (bool)$n->fetch();
            }
            if ($check->fetch()) {
                $errors[] = 'An account with this email already exists. Try signing in.';
            } elseif ($nidTaken) {
                $errors[] = 'That NID is already linked to another account.';
            } else {
                $verify = email_verification_required();
                db()->prepare('INSERT INTO users (first_name,last_name,email,phone,nid_enc,nid_hash,password,email_verified_at) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$firstName, $lastName, $email, $phone ?: null,
                               $nid !== '' ? encrypt_secret($nid) : null, $nid !== '' ? nid_hash($nid) : null,
                               hash_password($pw), $verify ? null : date('Y-m-d H:i:s')]);
                $newId = (int)db()->lastInsertId();
                if ($verify) {
                    $_SESSION['pending_verify'] = $newId;
                    $_SESSION['pending_redirect'] = $redirect;
                    $_SESSION['new_account'] = true;
                    [$ok, $msg, $dev] = otp_send(['id' => $newId, 'first_name' => $firstName, 'email' => $email], 'verify');
                    if ($dev) $_SESSION['dev_code'] = $dev;
                    if (!$ok) flash('error', $msg);
                    redirect('verify.php');
                }
                loginUser($newId, $firstName);
                notify($newId, 'account', 'Welcome to HomeLandBD', 'Save homes you like, book visits and track everything from your dashboard.', 'home.php');
                flash('success', 'Your account is ready. Welcome, ' . $firstName . '.');
                redirect($redirect);
            }
        }
    }
}

$destNames = ['buy.php' => 'browse properties', 'sell.php' => 'list a property', 'development.php' => 'post a development request',
              'invest.php' => 'invest', 'wishlist.php' => 'see your saved properties', 'profile.php' => 'open your profile',
              'property-detail.php' => 'save this property', 'book.php' => 'book your visit', 'payments.php' => 'see your visits and payments',
              'hotel-detail.php' => 'invest in this hotel'];
$dest = isset($_GET['redirect']) ? ($destNames[strtok($redirect, '?')] ?? '') : '';
$old  = fn($k) => e($_POST[$k] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $tab === 'register' ? 'Create account' : 'Sign in' ?> · HomeLandBD</title>
  <meta name="csrf-token" content="<?= csrf_token() ?>"><meta name="base-url" content="<?= e(BASE_URL) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..500;1,9..144,300..500&family=Instrument+Sans:wght@400;500;600&family=Hind+Siliguri:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('styles.css') ?>">
</head>
<body>
<div class="auth">
  <div class="auth-art">
    <img src="https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?w=1400&q=75&auto=format&fit=crop" alt="">
    <div class="inner">
      <a href="<?= url('index.php') ?>" class="brand" style="color:var(--paper)"><span class="brand-mark" style="background:var(--paper);color:var(--forest);--mark-roof:#a8834a"><?= brand_svg() ?></span><span>HomeLand<b>BD</b></span></a>
      <div>
        <blockquote>“We found our flat in Bashundhara in a week, and spoke to the owner the same day.”</blockquote>
        <p style="margin-top:18px;opacity:.75" class="small">Sample testimonial · demo content</p>
      </div>
    </div>
  </div>

  <div class="auth-form">
    <div class="row between">
      <a href="<?= url('index.php') ?>" class="text-link small" style="border:0"><?= icon('arrow-l', 16) ?> Back to site</a>
    </div>
    <div class="box">
      <h1 class="display-sm" id="authTitle"><?= $tab === 'register' ? 'Create your account' : 'Welcome back' ?></h1>
      <p class="muted" style="margin-top:10px"><?= $dest ? 'Sign in to ' . e($dest) . '.' : 'Sign in to save homes, list property and track investments.' ?></p>

      <div class="seg" role="tablist">
        <button type="button" role="tab" data-tab="login" class="<?= $tab === 'login' ? 'active' : '' ?>">Sign in</button>
        <button type="button" role="tab" data-tab="register" class="<?= $tab === 'register' ? 'active' : '' ?>">Create account</button>
      </div>

      <?php if (!$errors && ($fe = flash('error'))): ?><div class="notice notice-err" role="alert"><?= e($fe) ?></div><?php endif; ?>
      <?php if ($fs = flash('success')): ?><div class="notice notice-ok" role="status"><?= e($fs) ?></div><?php endif; ?>
      <?= errors_box($errors) ?>

      <!-- LOGIN -->
      <form method="post" id="loginForm" <?= $tab === 'register' ? 'hidden' : '' ?> data-once novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="login">
        <input type="hidden" name="redirect_to" value="<?= e($redirect) ?>">
        <div class="field">
          <label for="login-email">Email</label>
          <input class="input" type="email" id="login-email" name="email" autocomplete="email" required value="<?= $tab === 'login' ? $old('email') : '' ?>">
        </div>
        <div class="field">
          <label for="login-password">Password</label>
          <div class="pw-wrap">
            <input class="input" type="password" id="login-password" name="password" autocomplete="current-password" required>
            <button type="button" class="pw-toggle" aria-label="Show password"><?= icon('eye', 18) ?></button>
          </div>
        </div>
        <button class="btn btn-primary btn-lg btn-block" type="submit" style="margin-top:6px">Sign in</button>
        <p class="hint" style="margin-top:14px;text-align:center"><a class="text-link" href="<?= url('forgot.php') ?>">Forgot your password?</a></p>
        <div class="demo-box">
          <span>Just looking around? Use the demo account.</span>
          <button type="button" class="btn btn-ghost btn-sm" id="fillDemo">Fill demo login</button>
        </div>
      </form>

      <!-- REGISTER -->
      <form method="post" id="registerForm" <?= $tab === 'login' ? 'hidden' : '' ?> data-once novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="register">
        <input type="hidden" name="redirect_to" value="<?= e($redirect) ?>">
        <div class="form-grid fg-2">
          <div class="field"><label for="r-first">First name <span class="req">*</span></label><input class="input" id="r-first" name="first_name" autocomplete="given-name" required maxlength="80" value="<?= $old('first_name') ?>"></div>
          <div class="field"><label for="r-last">Last name <span class="req">*</span></label><input class="input" id="r-last" name="last_name" autocomplete="family-name" required maxlength="80" value="<?= $old('last_name') ?>"></div>
        </div>
        <div class="field"><label for="r-email">Email <span class="req">*</span></label><input class="input" type="email" id="r-email" name="email" autocomplete="email" required value="<?= $tab === 'register' ? $old('email') : '' ?>"></div>
        <div class="field"><label for="r-phone">Mobile number</label><input class="input" type="tel" id="r-phone" name="phone" autocomplete="tel" placeholder="01XXXXXXXXX" value="<?= $old('phone') ?>"></div>
        <div class="field"><label for="r-nid">National ID (NID) <span class="muted small">– optional</span></label><input class="input" id="r-nid" name="nid" inputmode="numeric" maxlength="20" placeholder="10, 13 or 17 digits" value="<?= $old('nid') ?>"><span class="hint">Shown masked on your invoices. Stored encrypted.</span></div>
        <div class="form-grid fg-2">
          <div class="field">
            <label for="r-pw">Password <span class="req">*</span></label>
            <div class="pw-wrap"><input class="input" type="password" id="r-pw" name="password" autocomplete="new-password" required minlength="8"><button type="button" class="pw-toggle" aria-label="Show password"><?= icon('eye', 18) ?></button></div>
          </div>
          <div class="field">
            <label for="r-pw2">Confirm <span class="req">*</span></label>
            <div class="pw-wrap"><input class="input" type="password" id="r-pw2" name="password2" autocomplete="new-password" required><button type="button" class="pw-toggle" aria-label="Show password"><?= icon('eye', 18) ?></button></div>
          </div>
        </div>
        <p class="hint" style="margin:-8px 0 16px">At least 8 characters, with a letter and a number.</p>
        <label class="check" style="margin-bottom:22px"><input type="checkbox" name="agree" <?= isset($_POST['agree']) ? 'checked' : '' ?>> I agree to the terms of use and privacy policy</label>
        <button class="btn btn-primary btn-lg btn-block" type="submit">Create account</button>
      </form>
    </div>
  </div>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="<?= asset('app.js') ?>"></script>
<script nonce="<?= CSP_NONCE ?>">
(function () {
  const tabs = document.querySelectorAll('.seg [data-tab]');
  const forms = { login: document.getElementById('loginForm'), register: document.getElementById('registerForm') };
  const title = document.getElementById('authTitle');
  tabs.forEach(t => t.addEventListener('click', () => {
    tabs.forEach(x => x.classList.toggle('active', x === t));
    Object.entries(forms).forEach(([k, f]) => f.hidden = k !== t.dataset.tab);
    title.textContent = t.dataset.tab === 'login' ? 'Welcome back' : 'Create your account';
    document.querySelector('.notice-err')?.remove();
  }));
  document.getElementById('fillDemo').addEventListener('click', () => {
    document.getElementById('login-email').value = 'demo@homelandbd.com';
    document.getElementById('login-password').value = <?= json_encode($demoPass) ?>;
  });
})();
</script>
</body>
</html>
