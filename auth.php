<?php
require 'config.php';
require 'otp_mailer.php';

if (isLoggedIn()) redirect('home.php');

$errors = [];
$tab    = $_GET['tab'] ?? 'login';
if (!in_array($tab, ['login','register'])) $tab = 'login';

$otpStage = $_SESSION['otp_stage'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // STEP 1-A: LOGIN
    if ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $pw    = $_POST['password'] ?? '';
        if (!$email || !$pw) {
            $errors[] = 'Please enter your email and password.';
        } else {
            $stmt = db()->prepare('SELECT id, first_name, password FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $row = $stmt->fetch();
            if ($row && password_verify($pw, $row['password'])) {
                $redirectTo = $_POST['redirect_to'] ?? 'home.php';
                sendOtp((int)$row['id'], $email, $row['first_name'], 'login');
                $_SESSION['otp_stage']    = 'login_otp';
                $_SESSION['otp_uid']      = (int)$row['id'];
                $_SESSION['otp_email']    = $email;
                $_SESSION['otp_name']     = $row['first_name'];
                $_SESSION['otp_redirect'] = $redirectTo;
                $otpStage = 'login_otp';
            } else {
                $errors[] = 'Invalid email or password.';
                $tab = 'login';
            }
        }
    }

    // STEP 1-B: REGISTER
    if ($action === 'register') {
        $tab       = 'register';
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name']  ?? '');
        $email     = trim($_POST['email']      ?? '');
        $nid       = trim($_POST['nid_number'] ?? '');
        $pw        = $_POST['password']         ?? '';
        $pw2       = $_POST['password2']        ?? '';
        $agree     = isset($_POST['agree']);

        if (!$firstName || !$lastName || !$email || !$pw || !$nid) {
            $errors[] = 'Please fill in all required fields including NID number.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (!preg_match('/^\d{10,17}$/', $nid)) {
            $errors[] = 'NID number must be 10 to 17 digits.';
        } elseif (strlen($pw) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        } elseif ($pw !== $pw2) {
            $errors[] = 'Passwords do not match.';
        } elseif (!$agree) {
            $errors[] = 'You must agree to the Terms & Conditions.';
        } else {
            $check = db()->prepare('SELECT id FROM users WHERE email = ?');
            $check->execute([$email]);
            if ($check->fetch()) {
                $errors[] = 'This email address is already registered.';
            } else {
                $nidCheck = db()->prepare('SELECT id FROM users WHERE nid_number = ?');
                $nidCheck->execute([$nid]);
                if ($nidCheck->fetch()) {
                    $errors[] = 'This NID number is already registered.';
                } else {
                    $hash = password_hash($pw, PASSWORD_DEFAULT);
                    $ins  = db()->prepare(
                        'INSERT INTO users (first_name,last_name,email,password,nid_number,email_verified)
                         VALUES (?,?,?,?,?,0)'
                    );
                    $ins->execute([$firstName,$lastName,$email,$hash,$nid]);
                    $newId = (int)db()->lastInsertId();
                    $redirectTo = $_POST['redirect_to'] ?? 'home.php';
                    sendOtp($newId, $email, $firstName, 'register');
                    $_SESSION['otp_stage']    = 'register_otp';
                    $_SESSION['otp_uid']      = $newId;
                    $_SESSION['otp_email']    = $email;
                    $_SESSION['otp_name']     = $firstName;
                    $_SESSION['otp_redirect'] = $redirectTo;
                    $otpStage = 'register_otp';
                }
            }
        }
    }

    // STEP 2: VERIFY OTP
    if ($action === 'verify_otp') {
        $entered  = trim($_POST['otp_code'] ?? '');
        $uid      = (int)($_SESSION['otp_uid'] ?? 0);
        $stage    = $_SESSION['otp_stage'] ?? '';
        $otpStage = $stage;
        if (!$uid || !$stage) {
            $errors[] = 'Session expired. Please try again.';
            unset($_SESSION['otp_stage'],$_SESSION['otp_uid'],$_SESSION['otp_email'],$_SESSION['otp_name'],$_SESSION['otp_redirect']);
            $otpStage = '';
        } elseif (!$entered || strlen($entered) !== 6) {
            $errors[] = 'Please enter the 6-digit code.';
        } elseif (!verifyOtp($uid, $entered)) {
            $errors[] = 'Invalid or expired code. Please check your email or resend.';
        } else {
            if ($stage === 'register_otp') {
                db()->prepare("UPDATE users SET email_verified=1 WHERE id=?")->execute([$uid]);
            }
            $u = db()->prepare("SELECT first_name FROM users WHERE id=?");
            $u->execute([$uid]);
            $u = $u->fetch();
            $_SESSION['user_id']   = $uid;
            $_SESSION['user_name'] = $u['first_name'] ?? 'User';
            $redirectTo = $_SESSION['otp_redirect'] ?? 'home.php';
            unset($_SESSION['otp_stage'],$_SESSION['otp_uid'],$_SESSION['otp_email'],$_SESSION['otp_name'],$_SESSION['otp_redirect']);
            $allowed = ['home.php','buy.php','sell.php','development.php','invest.php',
                        'wishlist.php','profile.php','about.php','developers.php'];
            $redirectTo = in_array(strtok($redirectTo,'?'), $allowed) ? $redirectTo : 'home.php';
            $greeting = ($stage === 'register_otp')
                ? 'Account created! Welcome, '.$_SESSION['user_name'].'! 🎉'
                : 'Welcome back, '.$_SESSION['user_name'].'! 👋';
            flash('success', $greeting);
            redirect($redirectTo);
        }
    }

    // RESEND OTP
    if ($action === 'resend_otp') {
        $uid   = (int)($_SESSION['otp_uid']   ?? 0);
        $email = $_SESSION['otp_email'] ?? '';
        $name  = $_SESSION['otp_name']  ?? '';
        $stage = $_SESSION['otp_stage'] ?? '';
        $otpStage = $stage;
        if ($uid && $email) {
            $purpose = ($stage === 'register_otp') ? 'register' : 'login';
            sendOtp($uid, $email, $name, $purpose);
            flash('success', 'A new code has been sent to '.$email.' ✉');
        } else {
            $errors[] = 'Session expired. Please start over.';
            $otpStage = '';
        }
        redirect('auth.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login / Register – HomeLandBD</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="styles.css" />
  <style>
    .otp-inputs{display:flex;gap:10px;justify-content:center;margin:20px 0;}
    .otp-inputs input{width:48px;height:56px;text-align:center;font-size:1.4rem;font-weight:800;
      border:2px solid var(--gray-300);border-radius:10px;outline:none;transition:border-color .2s;}
    .otp-inputs input:focus{border-color:var(--primary);}
    .otp-info-box{background:#f0f9ff;border:1.5px solid #bae6fd;border-radius:10px;
      padding:14px 16px;margin-bottom:18px;font-size:0.85rem;color:#0369a1;}
    .nid-hint{font-size:0.75rem;color:var(--gray-400);margin-top:4px;}
  </style>
</head>
<body>
<div class="auth-page">
  <nav class="auth-nav">
    <a href="index.php" class="navbar-logo">
      <img src="/realestate/assets/logo/logo.jpg" alt="HomeLandBD" style="height:36px;object-fit:contain;" onerror="this.style.display='none'" />HomeLandBD
    </a>
    <a href="index.php" style="font-size:0.88rem;color:var(--gray-600);font-weight:600;">← Back to Home</a>
  </nav>
  <div class="auth-body">
    <div class="auth-card">

      <?php $flashMsg = flash('success'); if ($flashMsg): ?>
        <div style="background:#f0fdf4;border:1.5px solid #86efac;border-radius:8px;padding:12px 14px;margin-bottom:16px;color:#15803d;font-size:0.85rem;">✅ <?= e($flashMsg) ?></div>
      <?php endif; ?>

      <?php if ($errors): ?>
        <div style="background:#fef2f2;border:1.5px solid #fecaca;border-radius:8px;padding:12px 14px;margin-bottom:16px;">
          <?php foreach ($errors as $err): ?>
            <div style="color:#dc2626;font-size:0.85rem;">⚠ <?= e($err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($otpStage): ?>
        <!-- OTP PANEL -->
        <div style="text-align:center;margin-bottom:20px;">
          <div style="font-size:2.5rem;margin-bottom:8px;">✉</div>
          <h2 style="font-size:1.3rem;margin-bottom:6px;">Check your email</h2>
          <p style="font-size:0.85rem;color:var(--gray-500);">
            We sent a 6-digit verification code to<br>
            <strong style="color:var(--gray-700);"><?= e($_SESSION['otp_email'] ?? '') ?></strong>
          </p>
        </div>
        <div class="otp-info-box">💡 Enter the 6-digit code below. Expires in <strong>10 minutes</strong>.</div>
        <form method="POST" action="auth.php" id="otpForm">
          <input type="hidden" name="action" value="verify_otp" />
          <div class="otp-inputs">
            <input type="text" maxlength="1" class="otp-digit" inputmode="numeric" autocomplete="one-time-code" />
            <input type="text" maxlength="1" class="otp-digit" inputmode="numeric" />
            <input type="text" maxlength="1" class="otp-digit" inputmode="numeric" />
            <input type="text" maxlength="1" class="otp-digit" inputmode="numeric" />
            <input type="text" maxlength="1" class="otp-digit" inputmode="numeric" />
            <input type="text" maxlength="1" class="otp-digit" inputmode="numeric" />
          </div>
          <input type="hidden" name="otp_code" id="otpHidden" />
          <button type="submit" class="btn btn-primary btn-full" style="margin-top:8px;">✅ Verify Code</button>
        </form>
        <div style="font-size:0.83rem;color:var(--gray-500);text-align:center;margin-top:16px;">
          Didn't receive a code?
          <form method="POST" action="auth.php" style="display:inline;">
            <input type="hidden" name="action" value="resend_otp" />
            <button type="submit" style="background:none;border:none;color:var(--primary);font-weight:600;cursor:pointer;font-size:0.83rem;padding:0;">Resend code</button>
          </form>
        </div>
        <div style="text-align:center;margin-top:14px;">
          <a href="auth.php" style="font-size:0.82rem;color:var(--gray-400);">← Start over</a>
        </div>

      <?php else: ?>
        <!-- NORMAL TABS -->
        <div style="text-align:center;margin-bottom:24px;">
          <?php
            $redirectPage = $_GET['redirect'] ?? $_POST['redirect_to'] ?? '';
            $pageNames = ['buy.php'=>'Buy Property','sell.php'=>'Sell Property',
              'development.php'=>'Development','invest.php'=>'Invest',
              'wishlist.php'=>'Wishlist','home.php'=>'Home','profile.php'=>'Profile'];
            $destName = $pageNames[strtok($redirectPage,'?')] ?? '';
          ?>
          <?php if ($destName): ?>
            <div style="background:#fef3c7;border:1.5px solid #fcd34d;border-radius:10px;padding:10px 14px;margin-bottom:16px;font-size:0.85rem;color:#92400e;display:flex;align-items:center;gap:8px;">
              🔒 Please sign in to access <strong><?= e($destName) ?></strong>
            </div>
          <?php endif; ?>
          <h2 style="font-size:1.4rem;margin-bottom:6px;">Welcome</h2>
          <p style="font-size:0.85rem;color:var(--gray-500);">Sign in to your account or create a new one</p>
        </div>

        <div class="auth-tabs">
          <div class="auth-tab <?= $tab==='login'?'active':'' ?>" data-tab="login">Login</div>
          <div class="auth-tab <?= $tab==='register'?'active':'' ?>" data-tab="register">Create Account</div>
        </div>

        <!-- LOGIN FORM -->
        <div id="loginForm" <?= $tab==='register'?'style="display:none"':'' ?>>
          <form method="POST" action="auth.php">
            <input type="hidden" name="action" value="login" />
            <input type="hidden" name="redirect_to" value="<?= e($_GET['redirect'] ?? $_POST['redirect_to'] ?? 'home.php') ?>" />
            <div class="form-group">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-input" placeholder="your@email.com" value="<?= e($_POST['email'] ?? '') ?>" required />
            </div>
            <div class="form-group">
              <label class="form-label">Password</label>
              <div class="input-pw-wrap">
                <input type="password" name="password" class="form-input" placeholder="••••••••" required />
                <button type="button" class="pw-toggle">👁</button>
              </div>
            </div>
            <div style="display:flex;justify-content:flex-end;margin-bottom:18px;">
              <a href="#" style="font-size:0.82rem;color:var(--primary);font-weight:600;" onclick="showToast('Password reset link sent!','success');return false;">Forgot password?</a>
            </div>
            <div style="background:#f0f9ff;border:1.5px solid #bae6fd;border-radius:8px;padding:10px 12px;margin-bottom:16px;font-size:0.82rem;color:#0369a1;">
              🔐 An OTP will be sent to your email after password verification.
            </div>
            <button type="submit" class="btn btn-primary btn-full">Sign In →</button>
            <p class="auth-demo">Demo login: <strong>demo@realestate.com</strong> / <strong>demo1234</strong></p>
          </form>
        </div>

        <!-- REGISTER FORM -->
        <div id="registerForm" <?= $tab==='login'?'style="display:none"':'' ?>>
          <form method="POST" action="auth.php">
            <input type="hidden" name="action" value="register" />
            <input type="hidden" name="redirect_to" value="<?= e($_GET['redirect'] ?? $_POST['redirect_to'] ?? 'home.php') ?>" />
            <div class="form-row cols-2">
              <div class="form-group">
                <label class="form-label">First Name <span style="color:red">*</span></label>
                <input type="text" name="first_name" class="form-input" placeholder="First name" value="<?= e($_POST['first_name'] ?? '') ?>" required />
              </div>
              <div class="form-group">
                <label class="form-label">Last Name <span style="color:red">*</span></label>
                <input type="text" name="last_name" class="form-input" placeholder="Last name" value="<?= e($_POST['last_name'] ?? '') ?>" required />
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Email <span style="color:red">*</span></label>
              <input type="email" name="email" class="form-input" placeholder="your@email.com" value="<?= e($_POST['email'] ?? '') ?>" required />
            </div>
            <div class="form-group">
              <label class="form-label">NID Number <span style="color:red">*</span></label>
              <input type="text" name="nid_number" class="form-input" placeholder="e.g. 1234567890"
                     value="<?= e($_POST['nid_number'] ?? '') ?>" inputmode="numeric" pattern="\d{10,17}" required />
              <div class="nid-hint">📋 Enter your 10–17 digit National Identity (NID) number. Cannot be changed after registration.</div>
            </div>
            <div class="form-group">
              <label class="form-label">Password <span style="color:red">*</span></label>
              <div class="input-pw-wrap">
                <input type="password" name="password" class="form-input" placeholder="Min 6 characters" required />
                <button type="button" class="pw-toggle">👁</button>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Confirm Password <span style="color:red">*</span></label>
              <div class="input-pw-wrap">
                <input type="password" name="password2" class="form-input" placeholder="Repeat password" required />
                <button type="button" class="pw-toggle">👁</button>
              </div>
            </div>
            <div class="form-group">
              <label class="checkbox-group">
                <input type="checkbox" name="agree" <?= isset($_POST['agree'])?'checked':'' ?> />
                I agree to the <a href="#" style="color:var(--primary);font-weight:600;margin-left:4px;">Terms &amp; Conditions</a>
              </label>
            </div>
            <div style="background:#f0f9ff;border:1.5px solid #bae6fd;border-radius:8px;padding:10px 12px;margin-bottom:16px;font-size:0.82rem;color:#0369a1;">
              ✉ An OTP will be sent to your email to verify your account.
            </div>
            <button type="submit" class="btn btn-primary btn-full">Create Account →</button>
          </form>
        </div>
      <?php endif; ?>

    </div>
  </div>
  <footer style="text-align:center;padding:16px;font-size:0.8rem;color:var(--gray-400);border-top:1px solid var(--gray-200);">
    © <?= date('Y') ?> HomeLandBD. All rights reserved.
  </footer>
</div>

<div id="toast" class="toast"></div>
<script src="app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  initAuthTabs();
  initPwToggle();

  const digits  = document.querySelectorAll('.otp-digit');
  const hidden  = document.getElementById('otpHidden');
  const otpForm = document.getElementById('otpForm');

  if (digits.length && hidden && otpForm) {
    digits.forEach((inp, i) => {
      inp.addEventListener('input', () => {
        inp.value = inp.value.replace(/\D/g,'').slice(-1);
        if (inp.value && i < digits.length-1) digits[i+1].focus();
        hidden.value = Array.from(digits).map(d=>d.value).join('');
      });
      inp.addEventListener('keydown', (e) => {
        if (e.key==='Backspace' && !inp.value && i>0) digits[i-1].focus();
      });
      inp.addEventListener('paste', (e) => {
        e.preventDefault();
        const p = (e.clipboardData||window.clipboardData).getData('text').replace(/\D/g,'').slice(0,6);
        p.split('').forEach((ch,j)=>{ if(digits[j]) digits[j].value=ch; });
        hidden.value = p.padEnd(6,'').slice(0,6);
        digits[Math.min(p.length,5)].focus();
      });
    });
    otpForm.addEventListener('submit', (e) => {
      hidden.value = Array.from(digits).map(d=>d.value).join('');
      if (hidden.value.length!==6){ e.preventDefault(); digits[0].focus(); }
    });
    digits[0].focus();
  }
});
</script>
</body>
</html>
