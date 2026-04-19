<?php
require 'config.php';
requireLogin();

$errors  = [];
$success = false;

// ---- Handle profile update ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';

    // ---- Update Profile ----
    if ($action === 'update_profile') {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name']  ?? '');
        $email     = trim($_POST['email']      ?? '');

        if (!$firstName || !$lastName) $errors[] = 'First and last name are required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';

        if (empty($errors)) {
            // Check email uniqueness (excluding current user)
            $chk = db()->prepare("SELECT id FROM users WHERE email=? AND id!=?");
            $chk->execute([$email, $_SESSION['user_id']]);
            if ($chk->fetch()) {
                $errors[] = 'That email is already used by another account.';
            } else {
                db()->prepare("UPDATE users SET first_name=?, last_name=?, email=? WHERE id=?")
                   ->execute([$firstName, $lastName, $email, $_SESSION['user_id']]);
                flash('success', 'Profile updated successfully! ✅');
                redirect('profile.php');
            }
        }
    }

    // ---- Upload Profile Picture ----
    if ($action === 'upload_picture') {
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $file     = $_FILES['profile_picture'];
            $allowed  = ['image/jpeg','image/jpg','image/png','image/gif','image/webp'];
            $maxSize  = 2 * 1024 * 1024; // 2MB

            if (!in_array($file['type'], $allowed)) {
                $errors[] = 'Only JPG, PNG, GIF or WEBP images are allowed.';
            } elseif ($file['size'] > $maxSize) {
                $errors[] = 'Image must be smaller than 2MB.';
            } else {
                // Delete old picture if exists
                $old = db()->prepare("SELECT profile_picture FROM users WHERE id=?");
                $old->execute([$_SESSION['user_id']]); $old = $old->fetchColumn();
                if ($old && file_exists(UPLOAD_DIR . $old)) unlink(UPLOAD_DIR . $old);

                // Save new picture
                $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'avatar_' . $_SESSION['user_id'] . '_' . time() . '.' . strtolower($ext);
                $dest     = UPLOAD_DIR . $filename;

                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    db()->prepare("UPDATE users SET profile_picture=? WHERE id=?")
                        ->execute([$filename, $_SESSION['user_id']]);
                    $_SESSION['user_name'] = $_SESSION['user_name']; // keep session
                    flash('success', 'Profile picture updated! 📸');
                    redirect('profile.php');
                } else {
                    $errors[] = 'Failed to save image. Please try again.';
                }
            }
        } else {
            $errors[] = 'Please select an image to upload.';
        }
    }

    // ---- Remove Profile Picture ----
    if ($action === 'remove_picture') {
        $old = db()->prepare("SELECT profile_picture FROM users WHERE id=?");
        $old->execute([$_SESSION['user_id']]); $old = $old->fetchColumn();
        if ($old && file_exists(UPLOAD_DIR . $old)) unlink(UPLOAD_DIR . $old);
        db()->prepare("UPDATE users SET profile_picture=NULL WHERE id=?")->execute([$_SESSION['user_id']]);
        flash('success', 'Profile picture removed.');
        redirect('profile.php');
    }

    // ---- Change Password ----
    if ($action === 'change_password') {
        $currentPw = $_POST['current_password'] ?? '';
        $newPw     = $_POST['new_password']     ?? '';
        $newPw2    = $_POST['new_password2']    ?? '';

        // Verify current password
        $stmt = db()->prepare("SELECT password FROM users WHERE id=?");
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch();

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
            redirect('profile.php');
        }
    }
}

// ---- Fetch full user data into $profile (avoids conflict with header.php $user) ----
$stmt = db()->prepare("SELECT * FROM users WHERE id=?"); // includes profile_picture
$stmt->execute([$_SESSION['user_id']]);
$profile = $stmt->fetch();
if (!$profile) redirect('auth.php');

// ---- User stats ----
$myPropsCount  = db()->prepare("SELECT COUNT(*) FROM properties WHERE user_id=?");
$myPropsCount->execute([$_SESSION['user_id']]); $myPropsCount = $myPropsCount->fetchColumn();

$myInvestCount = db()->prepare("SELECT COUNT(*), COALESCE(SUM(total_amount),0) FROM investments WHERE user_id=?");
$myInvestCount->execute([$_SESSION['user_id']]); [$myInvestCount, $myInvestTotal] = $myInvestCount->fetch(PDO::FETCH_NUM);

$myWishCount   = db()->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id=?");
$myWishCount->execute([$_SESSION['user_id']]); $myWishCount = $myWishCount->fetchColumn();

$myDevCount    = db()->prepare("SELECT COUNT(*) FROM development_requests WHERE user_id=?");
$myDevCount->execute([$_SESSION['user_id']]); $myDevCount = $myDevCount->fetchColumn();

// ---- Recent activity ----
$recentProps = db()->prepare("SELECT * FROM properties WHERE user_id=? ORDER BY created_at DESC LIMIT 3");
$recentProps->execute([$_SESSION['user_id']]); $recentProps = $recentProps->fetchAll();

$recentInvest = db()->prepare(
    "SELECT i.*, h.name AS hotel_name, h.expected_roi
     FROM investments i JOIN hotels h ON h.id=i.hotel_id
     WHERE i.user_id=? ORDER BY i.created_at DESC LIMIT 3"
);
$recentInvest->execute([$_SESSION['user_id']]); $recentInvest = $recentInvest->fetchAll();

$pageTitle  = 'My Profile';
$activePage = '';
require 'includes/header.php';
// Restore full profile data (header.php overwrites $user with limited fields)
$profile = $profile ?? [];
?>

<div class="page-header">
  <button class="back-btn" onclick="history.back()">←</button>
  <div>
    <div class="page-title">My Profile</div>
    <div class="page-sub">Manage your account and view activity</div>
  </div>
</div>

<main class="main-content">

  <!-- STATS ROW -->
  <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px;">
    <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius);padding:16px;text-align:center;">
      <div style="font-size:1.5rem;margin-bottom:4px;">🏠</div>
      <div style="font-size:1.4rem;font-weight:800;color:var(--primary);"><?= $myPropsCount ?></div>
      <div style="font-size:0.78rem;color:var(--gray-500);">Properties Listed</div>
    </div>
    <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius);padding:16px;text-align:center;">
      <div style="font-size:1.5rem;margin-bottom:4px;">📈</div>
      <div style="font-size:1.4rem;font-weight:800;color:var(--primary);"><?= $myInvestCount ?></div>
      <div style="font-size:0.78rem;color:var(--gray-500);">Investments</div>
    </div>
    <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius);padding:16px;text-align:center;">
      <div style="font-size:1.5rem;margin-bottom:4px;">❤</div>
      <div style="font-size:1.4rem;font-weight:800;color:var(--primary);"><?= $myWishCount ?></div>
      <div style="font-size:0.78rem;color:var(--gray-500);">Saved Properties</div>
    </div>
    <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius);padding:16px;text-align:center;">
      <div style="font-size:1.5rem;margin-bottom:4px;">🏗</div>
      <div style="font-size:1.4rem;font-weight:800;color:var(--primary);"><?= $myDevCount ?></div>
      <div style="font-size:0.78rem;color:var(--gray-500);">Dev Requests</div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start;">

    <!-- LEFT COL -->
    <div>

      <!-- PROFILE PICTURE CARD -->
      <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:24px;margin-bottom:20px;">
        <h3 style="margin-bottom:4px;display:flex;align-items:center;gap:8px;">📸 Profile Picture</h3>
        <p style="font-size:0.82rem;color:var(--gray-500);margin-bottom:20px;">Upload a photo to personalise your account</p>

        <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
          <!-- Current avatar preview -->
          <div id="avatarPreview" style="width:80px;height:80px;border-radius:50%;overflow:hidden;
               background:var(--primary);display:flex;align-items:center;justify-content:center;
               font-size:1.6rem;font-weight:800;color:white;flex-shrink:0;border:3px solid var(--gray-200);">
            <?php if (!empty($profile['profile_picture'])): ?>
              <img src="/realestate/uploads/<?= e($profile['profile_picture']) ?>"
                   style="width:100%;height:100%;object-fit:cover;" alt="Profile" id="avatarImg" />
            <?php else: ?>
              <span id="avatarInitials"><?= strtoupper(substr($profile['first_name'],0,1).substr($profile['last_name'],0,1)) ?></span>
            <?php endif; ?>
          </div>

          <div style="flex:1;min-width:200px;">
            <form method="POST" action="profile.php" enctype="multipart/form-data">
              <input type="hidden" name="action" value="upload_picture" />
              <div style="margin-bottom:10px;">
                <label class="form-label">Choose Image</label>
                <input type="file" name="profile_picture" id="picInput" accept="image/*"
                       class="form-input" style="padding:6px;"
                       onchange="previewPic(this)" />
                <div style="font-size:0.72rem;color:var(--gray-400);margin-top:4px;">JPG, PNG, GIF or WEBP · Max 2MB</div>
              </div>
              <button type="submit" class="btn btn-primary" style="margin-right:8px;">📤 Upload Photo</button>
            </form>
            <?php if (!empty($profile['profile_picture'])): ?>
            <form method="POST" action="profile.php" style="display:inline;">
              <input type="hidden" name="action" value="remove_picture" />
              <button type="submit" class="btn btn-outline" style="border-color:var(--red);color:var(--red);font-size:0.82rem;"
                      onclick="return confirm('Remove your profile picture?')">🗑 Remove</button>
            </form>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- PROFILE FORM -->
      <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:24px;margin-bottom:20px;">
        <h3 style="margin-bottom:4px;display:flex;align-items:center;gap:8px;">👤 Personal Information</h3>
        <p style="font-size:0.82rem;color:var(--gray-500);margin-bottom:20px;">Update your name and email address</p>

        <?php foreach ($errors as $err): ?>
          <div style="background:#fef2f2;border:1.5px solid #fecaca;border-radius:8px;padding:10px 14px;margin-bottom:14px;color:#dc2626;font-size:0.85rem;">⚠ <?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="POST" action="profile.php">
          <input type="hidden" name="action" value="update_profile"/>
          <div class="form-row cols-2">
            <div class="form-group">
              <label class="form-label">First Name <span style="color:red">*</span></label>
              <input type="text" name="first_name" class="form-input"
                     value="<?= e($profile['first_name'] ?? '') ?>" required/>
            </div>
            <div class="form-group">
              <label class="form-label">Last Name <span style="color:red">*</span></label>
              <input type="text" name="last_name" class="form-input"
                     value="<?= e($profile['last_name'] ?? '') ?>" required/>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address <span style="color:red">*</span></label>
            <input type="email" name="email" class="form-input"
                   value="<?= e($profile['email'] ?? '') ?>" required/>
          </div>
          <div class="form-group">
            <label class="form-label">NID Number
              <span style="font-size:0.72rem;background:#fef3c7;color:#92400e;padding:2px 7px;border-radius:20px;font-weight:600;margin-left:6px;">🔒 Cannot be changed</span>
            </label>
            <input type="text" class="form-input" readonly
                   value="<?= e($profile['nid_number'] ?? 'Not provided') ?>"
                   style="background:var(--gray-50);color:var(--gray-600);letter-spacing:0.04em;font-weight:600;"/>
            <div style="font-size:0.75rem;color:var(--gray-400);margin-top:4px;">📋 Your National Identity number is stored securely and cannot be modified.</div>
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Member Since</label>
            <input type="text" class="form-input" readonly
                   value="<?= isset($profile['created_at']) ? date('F j, Y', strtotime($profile['created_at'])) : 'N/A' ?>"
                   style="background:var(--gray-50);color:var(--gray-500);"/>
          </div>
          <div class="form-group" style="margin-top:12px;margin-bottom:0;">
            <label class="form-label">Email Verification</label>
            <?php if (!empty($profile['email_verified'])): ?>
              <div style="display:inline-flex;align-items:center;gap:6px;background:#f0fdf4;border:1.5px solid #86efac;border-radius:8px;padding:8px 14px;font-size:0.85rem;color:#15803d;font-weight:600;">
                ✅ Email Verified
              </div>
            <?php else: ?>
              <div style="display:inline-flex;align-items:center;gap:6px;background:#fef2f2;border:1.5px solid #fecaca;border-radius:8px;padding:8px 14px;font-size:0.85rem;color:#dc2626;font-weight:600;">
                ⚠ Email Not Verified — please log out and log in again to trigger verification.
              </div>
            <?php endif; ?>
          </div>
          <div style="margin-top:20px;">
            <button type="submit" class="btn btn-primary">💾 Save Changes</button>
          </div>
        </form>
      </div>

      <!-- CHANGE PASSWORD -->
      <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:24px;">
        <h3 style="margin-bottom:4px;display:flex;align-items:center;gap:8px;">🔒 Change Password</h3>
        <p style="font-size:0.82rem;color:var(--gray-500);margin-bottom:20px;">Keep your account secure</p>

        <form method="POST" action="profile.php">
          <input type="hidden" name="action" value="change_password"/>
          <div class="form-group">
            <label class="form-label">Current Password <span style="color:red">*</span></label>
            <div class="input-pw-wrap">
              <input type="password" name="current_password" class="form-input" placeholder="Enter current password" required/>
              <button type="button" class="pw-toggle">👁</button>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">New Password <span style="color:red">*</span></label>
            <div class="input-pw-wrap">
              <input type="password" name="new_password" class="form-input" placeholder="Min 6 characters" required/>
              <button type="button" class="pw-toggle">👁</button>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Confirm New Password <span style="color:red">*</span></label>
            <div class="input-pw-wrap">
              <input type="password" name="new_password2" class="form-input" placeholder="Repeat new password" required/>
              <button type="button" class="pw-toggle">👁</button>
            </div>
          </div>
          <button type="submit" class="btn btn-primary">🔒 Update Password</button>
        </form>
      </div>

    </div>

    <!-- RIGHT COL: ACTIVITY -->
    <div>

      <!-- QUICK LINKS -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px;">
        <a href="sell.php" style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius);padding:14px;text-decoration:none;color:inherit;display:flex;align-items:center;gap:10px;transition:all 0.2s ease;" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--gray-200)'">
          <span style="font-size:1.3rem;">🏠</span>
          <div><div style="font-weight:700;font-size:0.85rem;">My Listings</div><div style="font-size:0.75rem;color:var(--gray-500);"><?= $myPropsCount ?> properties</div></div>
        </a>
        <a href="wishlist.php" style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius);padding:14px;text-decoration:none;color:inherit;display:flex;align-items:center;gap:10px;transition:all 0.2s ease;" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--gray-200)'">
          <span style="font-size:1.3rem;">❤</span>
          <div><div style="font-weight:700;font-size:0.85rem;">Wishlist</div><div style="font-size:0.75rem;color:var(--gray-500);"><?= $myWishCount ?> saved</div></div>
        </a>
        <a href="invest.php" style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius);padding:14px;text-decoration:none;color:inherit;display:flex;align-items:center;gap:10px;transition:all 0.2s ease;" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--gray-200)'">
          <span style="font-size:1.3rem;">📈</span>
          <div><div style="font-weight:700;font-size:0.85rem;">Investments</div><div style="font-size:0.75rem;color:var(--gray-500);">৳<?= number_format((float)$myInvestTotal) ?> total</div></div>
        </a>
        <a href="development.php" style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius);padding:14px;text-decoration:none;color:inherit;display:flex;align-items:center;gap:10px;transition:all 0.2s ease;" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--gray-200)'">
          <span style="font-size:1.3rem;">🏗</span>
          <div><div style="font-weight:700;font-size:0.85rem;">Dev Requests</div><div style="font-size:0.75rem;color:var(--gray-500);"><?= $myDevCount ?> submitted</div></div>
        </a>
      </div>

      <!-- RECENT PROPERTIES -->
      <?php if (!empty($recentProps)): ?>
      <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:20px;margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
          <h4>🏠 Recent Listings</h4>
          <a href="sell.php" style="font-size:0.8rem;color:var(--primary);font-weight:600;">View All ›</a>
        </div>
        <?php foreach ($recentProps as $p): ?>
        <div style="display:flex;gap:10px;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);">
          <img src="<?= e($p['image'] ?? '') ?>"
               style="width:56px;height:44px;object-fit:cover;border-radius:8px;flex-shrink:0;"
               onerror="this.style.background='var(--gray-200)';this.src=''" />
          <div style="flex:1;min-width:0;">
            <div style="font-weight:700;font-size:0.85rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($p['title']) ?></div>
            <div style="font-size:0.75rem;color:var(--gray-500);"><?= e($p['city'].', '.$p['state']) ?></div>
          </div>
          <div style="text-align:right;flex-shrink:0;">
            <div style="font-weight:800;font-size:0.88rem;color:var(--primary);"><?= formatPrice((float)$p['price']) ?></div>
            <span style="background:<?= $p['status']==='available'?'#dcfce7':'#fef3c7' ?>;
                         color:<?= $p['status']==='available'?'#16a34a':'#b45309' ?>;
                         font-size:0.68rem;font-weight:700;padding:1px 6px;border-radius:20px;">
              <?= ucfirst($p['status']) ?>
            </span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- RECENT INVESTMENTS -->
      <?php if (!empty($recentInvest)): ?>
      <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
          <h4>📈 Recent Investments</h4>
          <a href="invest.php" style="font-size:0.8rem;color:var(--primary);font-weight:600;">View All ›</a>
        </div>
        <?php foreach ($recentInvest as $inv): ?>
        <div style="padding:10px 0;border-bottom:1px solid var(--gray-100);">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;">
            <div>
              <div style="font-weight:700;font-size:0.85rem;"><?= e(substr($inv['hotel_name'],0,28)) ?></div>
              <div style="font-size:0.75rem;color:var(--gray-500);"><?= number_format($inv['shares']) ?> shares • ROI: <span style="color:var(--primary);font-weight:600;"><?= $inv['expected_roi'] ?>%</span></div>
            </div>
            <div style="text-align:right;">
              <div style="font-weight:800;color:var(--primary);font-size:0.88rem;">৳<?= number_format($inv['total_amount']) ?></div>
              <div style="font-size:0.72rem;color:var(--gray-400);"><?= date('M j, Y',strtotime($inv['created_at'])) ?></div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- DANGER ZONE -->
      <div style="background:white;border:1.5px solid #fecaca;border-radius:var(--radius-lg);padding:20px;margin-top:20px;">
        <h4 style="color:var(--red);margin-bottom:8px;">⚠ Danger Zone</h4>
        <p style="font-size:0.82rem;color:var(--gray-500);margin-bottom:14px;">Permanently delete your account and all your data.</p>
        <button class="btn btn-outline" style="border-color:var(--red);color:var(--red);"
                onclick="if(confirm('Are you sure? This will permanently delete your account and ALL your data. This cannot be undone.')) window.location.href='delete_account.php'">
          🗑 Delete My Account
        </button>
      </div>

    </div>
  </div>

</main>

<footer class="footer">© <?= date('Y') ?> HomeLandBD. All rights reserved.</footer>
<div id="toast" class="toast"></div>
<script src="app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  initPwToggle();
});
function previewPic(input) {
  if (input.files && input.files[0]) {
    var reader = new FileReader();
    reader.onload = function(e) {
      var preview = document.getElementById('avatarPreview');
      preview.innerHTML = '<img src="' + e.target.result + '" style="width:100%;height:100%;object-fit:cover;" />';
    };
    reader.readAsDataURL(input.files[0]);
  }
}
</script>
</body>
</html>
