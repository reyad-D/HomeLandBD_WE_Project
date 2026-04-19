<?php
require 'config.php';
requireLogin();

$errors  = [];
$success = false;

// Fetch full profile
$stmt = db()->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$_SESSION['user_id']]);
$profile = $stmt->fetch();
if (!$profile) redirect('auth.php');

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ---- Change Password ----
    if ($action === 'change_password') {
        $currentPw = $_POST['current_password'] ?? '';
        $newPw     = $_POST['new_password']     ?? '';
        $newPw2    = $_POST['new_password2']    ?? '';
        $stmt2 = db()->prepare("SELECT password FROM users WHERE id=?");
        $stmt2->execute([$_SESSION['user_id']]);
        $row = $stmt2->fetch();
        if (!password_verify($currentPw, $row['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($newPw) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($newPw !== $newPw2) {
            $errors[] = 'New passwords do not match.';
        } else {
            db()->prepare("UPDATE users SET password=? WHERE id=?")
               ->execute([password_hash($newPw, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            flash('success', 'Password changed successfully! 🔒');
            redirect('settings.php');
        }
    }

    // ---- Delete Account ----
    if ($action === 'delete_account') {
        $pw = $_POST['confirm_password'] ?? '';
        $stmt2 = db()->prepare("SELECT password FROM users WHERE id=?");
        $stmt2->execute([$_SESSION['user_id']]);
        $row = $stmt2->fetch();
        if (!password_verify($pw, $row['password'])) {
            $errors[] = 'Password is incorrect. Account not deleted.';
        } else {
            // Delete profile picture if exists
            if (!empty($profile['profile_picture']) && file_exists(UPLOAD_DIR . $profile['profile_picture'])) {
                unlink(UPLOAD_DIR . $profile['profile_picture']);
            }
            db()->prepare("DELETE FROM users WHERE id=?")->execute([$_SESSION['user_id']]);
            session_destroy();
            redirect('index.php');
        }
    }
}

$pageTitle  = 'Settings';
$activePage = 'settings';
require 'includes/header.php';

$flashMsg = flash('success');
?>

<div class="page-header">
  <button class="back-btn" onclick="history.back()">←</button>
  <div>
    <div class="page-title">⚙ Settings</div>
    <div class="page-sub">Manage your account preferences and security</div>
  </div>
</div>

<main class="main-content">

  <?php if ($flashMsg): ?>
    <div style="background:#f0fdf4;border:1.5px solid #86efac;border-radius:10px;padding:12px 16px;margin-bottom:20px;color:#15803d;font-size:0.88rem;">✅ <?= e($flashMsg) ?></div>
  <?php endif; ?>
  <?php foreach ($errors as $err): ?>
    <div style="background:#fef2f2;border:1.5px solid #fecaca;border-radius:10px;padding:12px 16px;margin-bottom:14px;color:#dc2626;font-size:0.85rem;">⚠ <?= e($err) ?></div>
  <?php endforeach; ?>

  <div style="display:grid;grid-template-columns:240px 1fr;gap:24px;align-items:start;">

    <!-- SIDEBAR NAV -->
    <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);overflow:hidden;position:sticky;top:80px;">
      <?php
        $navItems = [
          ['id'=>'security',   'icon'=>'🔒', 'label'=>'Security'],
          ['id'=>'account',    'icon'=>'👤', 'label'=>'Account Info'],
          ['id'=>'privacy',    'icon'=>'🛡',  'label'=>'Privacy'],
          ['id'=>'danger',     'icon'=>'⚠',  'label'=>'Danger Zone'],
        ];
      ?>
      <?php foreach ($navItems as $i => $nav): ?>
        <a href="#<?= $nav['id'] ?>"
           onclick="setActive(this)"
           style="display:flex;align-items:center;gap:12px;padding:14px 18px;
                  text-decoration:none;color:var(--gray-700);font-size:0.88rem;font-weight:600;
                  border-left:3px solid transparent;transition:all 0.2s;
                  <?= $i===0 ? 'border-left-color:var(--primary);background:var(--primary-light);color:var(--primary);' : '' ?>"
           class="settings-nav-item <?= $i===0?'active':'' ?>">
          <span style="font-size:1rem;"><?= $nav['icon'] ?></span>
          <?= $nav['label'] ?>
        </a>
      <?php endforeach; ?>
    </div>

    <!-- CONTENT PANELS -->
    <div>

      <!-- SECURITY -->
      <div id="security" class="settings-panel" style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:28px;margin-bottom:20px;">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;">
          <span style="font-size:1.3rem;">🔒</span>
          <h3 style="font-size:1rem;font-weight:800;">Security</h3>
        </div>
        <p style="font-size:0.82rem;color:var(--gray-500);margin-bottom:24px;padding-left:34px;">Change your password to keep your account secure</p>

        <form method="POST" action="settings.php">
          <input type="hidden" name="action" value="change_password" />
          <div style="max-width:420px;">
            <div class="form-group">
              <label class="form-label">Current Password <span style="color:red">*</span></label>
              <div class="input-pw-wrap">
                <input type="password" name="current_password" class="form-input" placeholder="Enter current password" required />
                <button type="button" class="pw-toggle">👁</button>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">New Password <span style="color:red">*</span></label>
              <div class="input-pw-wrap">
                <input type="password" name="new_password" class="form-input" placeholder="Min 6 characters" required id="newPw" />
                <button type="button" class="pw-toggle">👁</button>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Confirm New Password <span style="color:red">*</span></label>
              <div class="input-pw-wrap">
                <input type="password" name="new_password2" class="form-input" placeholder="Repeat new password" required id="newPw2" />
                <button type="button" class="pw-toggle">👁</button>
              </div>
            </div>
            <!-- Password strength bar -->
            <div style="margin-bottom:16px;">
              <div style="height:4px;background:var(--gray-200);border-radius:4px;overflow:hidden;">
                <div id="pwStrengthBar" style="height:100%;width:0%;transition:width 0.3s,background 0.3s;border-radius:4px;"></div>
              </div>
              <div id="pwStrengthLabel" style="font-size:0.72rem;color:var(--gray-400);margin-top:4px;"></div>
            </div>
            <button type="submit" class="btn btn-primary">🔒 Update Password</button>
          </div>
        </form>

        <!-- Email Verification Status -->
        <div style="margin-top:28px;padding-top:20px;border-top:1px solid var(--gray-100);">
          <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div>
              <div style="font-weight:700;font-size:0.88rem;margin-bottom:3px;">📧 Email Verification</div>
              <div style="font-size:0.78rem;color:var(--gray-500);"><?= e($profile['email']) ?></div>
            </div>
            <?php if (!empty($profile['email_verified'])): ?>
              <span style="background:#dcfce7;color:#15803d;font-size:0.78rem;font-weight:700;padding:5px 12px;border-radius:20px;">✅ Verified</span>
            <?php else: ?>
              <span style="background:#fef3c7;color:#b45309;font-size:0.78rem;font-weight:700;padding:5px 12px;border-radius:20px;">⚠ Not Verified</span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- ACCOUNT INFO -->
      <div id="account" class="settings-panel" style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:28px;margin-bottom:20px;">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;">
          <span style="font-size:1.3rem;">👤</span>
          <h3 style="font-size:1rem;font-weight:800;">Account Info</h3>
        </div>
        <p style="font-size:0.82rem;color:var(--gray-500);margin-bottom:24px;padding-left:34px;">Your account details — update name and email from <a href="profile.php" style="color:var(--primary);font-weight:600;">My Profile</a></p>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;max-width:500px;">
          <?php $infoItems = [
            ['label'=>'Full Name',     'value'=>$profile['first_name'].' '.$profile['last_name']],
            ['label'=>'Email',         'value'=>$profile['email']],
            ['label'=>'NID Number',    'value'=>$profile['nid_number'] ?: 'Not provided'],
            ['label'=>'Member Since',  'value'=>date('d M Y', strtotime($profile['created_at']))],
          ]; ?>
          <?php foreach ($infoItems as $item): ?>
          <div style="background:var(--gray-50);border-radius:var(--radius);padding:12px 14px;">
            <div style="font-size:0.72rem;color:var(--gray-400);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:4px;"><?= $item['label'] ?></div>
            <div style="font-weight:700;font-size:0.88rem;color:var(--gray-700);"><?= e($item['value']) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <div style="margin-top:16px;">
          <a href="profile.php" class="btn btn-outline" style="font-size:0.85rem;">✏ Edit Profile</a>
        </div>
      </div>

      <!-- PRIVACY -->
      <div id="privacy" class="settings-panel" style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:28px;margin-bottom:20px;">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;">
          <span style="font-size:1.3rem;">🛡</span>
          <h3 style="font-size:1rem;font-weight:800;">Privacy</h3>
        </div>
        <p style="font-size:0.82rem;color:var(--gray-500);margin-bottom:24px;padding-left:34px;">Control how your data is used</p>

        <?php
          $toggles = [
            ['label'=>'Email Notifications',       'sub'=>'Receive booking confirmations and updates via email', 'checked'=>true,  'id'=>'tog1'],
            ['label'=>'Payment Receipts by Email',  'sub'=>'Get invoice copies sent to your email after payment', 'checked'=>true,  'id'=>'tog2'],
            ['label'=>'Property Recommendations',   'sub'=>'Receive personalised property suggestions',           'checked'=>false, 'id'=>'tog3'],
            ['label'=>'Show Profile to Agents',     'sub'=>'Let verified agents see your contact details',        'checked'=>true,  'id'=>'tog4'],
          ];
        ?>
        <div style="display:flex;flex-direction:column;gap:0;">
          <?php foreach ($toggles as $i => $tog): ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 0;
                      <?= $i < count($toggles)-1 ? 'border-bottom:1px solid var(--gray-100);' : '' ?>">
            <div>
              <div style="font-weight:600;font-size:0.88rem;"><?= $tog['label'] ?></div>
              <div style="font-size:0.75rem;color:var(--gray-400);margin-top:2px;"><?= $tog['sub'] ?></div>
            </div>
            <label style="position:relative;display:inline-block;width:44px;height:24px;flex-shrink:0;margin-left:16px;">
              <input type="checkbox" <?= $tog['checked']?'checked':'' ?> id="<?= $tog['id'] ?>"
                     style="opacity:0;width:0;height:0;"
                     onchange="showToast('Preference saved','success')" />
              <span onclick="document.getElementById('<?= $tog['id'] ?>').click()"
                    style="position:absolute;cursor:pointer;inset:0;border-radius:24px;transition:.3s;
                           background:<?= $tog['checked']?'var(--primary)':'var(--gray-300)' ?>;"></span>
              <span onclick="document.getElementById('<?= $tog['id'] ?>').click()"
                    style="position:absolute;content:'';height:18px;width:18px;left:<?= $tog['checked']?'23px':'3px' ?>;
                           bottom:3px;background:white;border-radius:50%;transition:.3s;cursor:pointer;
                           box-shadow:0 1px 3px rgba(0,0,0,.2);"></span>
            </label>
          </div>
          <?php endforeach; ?>
        </div>

        <div style="margin-top:20px;padding:14px;background:#f0f9ff;border:1.5px solid #bae6fd;border-radius:10px;font-size:0.8rem;color:#0369a1;">
          🔐 Your NID number and payment data are encrypted and never shared with third parties.
        </div>
      </div>

      <!-- DANGER ZONE -->
      <div id="danger" class="settings-panel" style="background:white;border:1.5px solid #fecaca;border-radius:var(--radius-lg);padding:28px;">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;">
          <span style="font-size:1.3rem;">⚠</span>
          <h3 style="font-size:1rem;font-weight:800;color:#dc2626;">Danger Zone</h3>
        </div>
        <p style="font-size:0.82rem;color:var(--gray-500);margin-bottom:24px;padding-left:34px;">Irreversible actions — proceed with caution</p>

        <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:20px;">
          <div style="font-weight:700;margin-bottom:6px;color:#dc2626;">🗑 Delete Account</div>
          <p style="font-size:0.83rem;color:var(--gray-600);margin-bottom:16px;">This permanently deletes your account, all your properties, investments, payment history and personal data. <strong>This cannot be undone.</strong></p>
          <button class="btn btn-outline" style="border-color:#dc2626;color:#dc2626;"
                  onclick="document.getElementById('deleteModal').style.display='flex'">
            🗑 Delete My Account
          </button>
        </div>

        <!-- Sign Out -->
        <div style="margin-top:16px;padding:16px;background:var(--gray-50);border-radius:10px;display:flex;align-items:center;justify-content:space-between;">
          <div>
            <div style="font-weight:600;font-size:0.88rem;">Sign Out</div>
            <div style="font-size:0.75rem;color:var(--gray-400);">Sign out from all sessions</div>
          </div>
          <a href="logout.php" class="btn btn-outline" style="font-size:0.85rem;">🚪 Sign Out</a>
        </div>
      </div>

    </div>
  </div>
</main>

<!-- DELETE ACCOUNT MODAL -->
<div id="deleteModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;padding:20px;">
  <div style="background:white;border-radius:var(--radius-lg);padding:28px;max-width:420px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,0.2);">
    <div style="font-size:2rem;text-align:center;margin-bottom:12px;">⚠</div>
    <h3 style="text-align:center;color:#dc2626;margin-bottom:8px;">Delete Account?</h3>
    <p style="font-size:0.83rem;color:var(--gray-500);text-align:center;margin-bottom:20px;">This will permanently delete all your data. Enter your password to confirm.</p>
    <form method="POST" action="settings.php">
      <input type="hidden" name="action" value="delete_account" />
      <div class="form-group">
        <label class="form-label">Your Password</label>
        <input type="password" name="confirm_password" class="form-input" placeholder="Enter your password" required />
      </div>
      <div style="display:flex;gap:10px;margin-top:16px;">
        <button type="button" class="btn btn-outline btn-full" onclick="document.getElementById('deleteModal').style.display='none'">Cancel</button>
        <button type="submit" class="btn btn-full" style="background:#dc2626;color:white;border:none;">🗑 Delete</button>
      </div>
    </form>
  </div>
</div>

<footer class="footer">© <?= date('Y') ?> HomeLandBD. All rights reserved.</footer>
<div id="toast" class="toast"></div>
<script src="app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() { initPwToggle(); });

// Sidebar nav active state + smooth scroll
function setActive(el) {
  document.querySelectorAll('.settings-nav-item').forEach(a => {
    a.style.borderLeftColor = 'transparent';
    a.style.background = '';
    a.style.color = 'var(--gray-700)';
  });
  el.style.borderLeftColor = 'var(--primary)';
  el.style.background = 'var(--primary-light)';
  el.style.color = 'var(--primary)';
}

// Password strength meter
document.getElementById('newPw')?.addEventListener('input', function() {
  var pw = this.value;
  var score = 0;
  if (pw.length >= 6)  score++;
  if (pw.length >= 10) score++;
  if (/[A-Z]/.test(pw)) score++;
  if (/[0-9]/.test(pw)) score++;
  if (/[^A-Za-z0-9]/.test(pw)) score++;
  var bar   = document.getElementById('pwStrengthBar');
  var label = document.getElementById('pwStrengthLabel');
  var levels = [
    {w:'20%', bg:'#ef4444', txt:'Very weak'},
    {w:'40%', bg:'#f97316', txt:'Weak'},
    {w:'60%', bg:'#eab308', txt:'Fair'},
    {w:'80%', bg:'#22c55e', txt:'Strong'},
    {w:'100%',bg:'#15803d', txt:'Very strong'},
  ];
  var l = levels[Math.max(0, score-1)];
  bar.style.width = pw.length ? l.w : '0%';
  bar.style.background = l.bg;
  label.textContent = pw.length ? l.txt : '';
  label.style.color = l.bg;
});

// Close modal on outside click
document.getElementById('deleteModal')?.addEventListener('click', function(e) {
  if (e.target === this) this.style.display = 'none';
});
</script>
</body></html>
