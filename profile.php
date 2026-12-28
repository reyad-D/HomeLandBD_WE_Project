<?php
require 'config.php';
requireLogin();

$uid    = (int)$_SESSION['user_id'];
$errors = [];
$which  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    deny_demo('profile.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $which = 'profile';
        $first = trim($_POST['first_name'] ?? '');
        $last  = trim($_POST['last_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = preg_replace('/[^\d+]/', '', $_POST['phone'] ?? '');
        if ($first === '' || $last === '')                                   $errors[] = 'First and last name are required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))                      $errors[] = 'Enter a valid email.';
        if ($phone && !preg_match('/^(\+?880|0)1[3-9]\d{8}$/', $phone))     $errors[] = 'Enter a valid Bangladeshi mobile number.';
        if (!$errors) {
            $chk = db()->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
            $chk->execute([$email, $uid]);
            if ($chk->fetch()) $errors[] = 'That email belongs to another account.';
        }
        if (!$errors) {
            db()->prepare('UPDATE users SET first_name=?, last_name=?, email=?, phone=? WHERE id=?')->execute([$first, $last, $email, $phone ?: null, $uid]);
            $_SESSION['user_name'] = $first;
            flash('success', 'Profile updated.');
            redirect('profile.php');
        }
    }

    if ($action === 'change_password') {
        $which = 'password';
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $s = db()->prepare('SELECT password FROM users WHERE id = ?');
        $s->execute([$uid]);
        if (!password_verify($cur, (string)$s->fetchColumn()))  $errors[] = 'Current password is incorrect.';
        elseif ($p = password_problem($new))                     $errors[] = $p;
        elseif ($new !== ($_POST['new_password2'] ?? ''))        $errors[] = 'New passwords do not match.';
        elseif ($new === $cur)                                   $errors[] = 'Choose a password you haven\'t used here.';
        if (!$errors) {
            db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([hash_password($new), $uid]);
            session_regenerate_id(true);
            flash('success', 'Password changed.');
            redirect('profile.php');
        }
    }

    if ($action === 'avatar') {
        $which = 'avatar';
        [$path, $err] = save_uploaded_image('avatar', 'avatar', 4);
        if ($err) $errors[] = $err;
        elseif (!$path) $errors[] = 'Choose a photo first.';
        else {
            $o = db()->prepare('SELECT avatar FROM users WHERE id = ?');
            $o->execute([$uid]);
            delete_uploaded_image($o->fetchColumn() ?: null);
            db()->prepare('UPDATE users SET avatar = ? WHERE id = ?')->execute([$path, $uid]);
            flash('success', 'Profile photo updated.');
            redirect('profile.php#details');
        }
    }

    if ($action === 'remove_avatar') {
        $o = db()->prepare('SELECT avatar FROM users WHERE id = ?');
        $o->execute([$uid]);
        delete_uploaded_image($o->fetchColumn() ?: null);
        db()->prepare('UPDATE users SET avatar = NULL WHERE id = ?')->execute([$uid]);
        flash('success', 'Profile photo removed.');
        redirect('profile.php#details');
    }

    if ($action === 'set_nid') {
        $which = 'nid';
        $nid = nid_normalise((string)($_POST['nid'] ?? ''));
        $o = db()->prepare('SELECT nid_hash FROM users WHERE id = ?');
        $o->execute([$uid]);
        if ($o->fetchColumn())   $errors[] = 'Your NID is already saved and can\'t be changed. Contact support if it is wrong.';
        elseif (!nid_valid($nid)) $errors[] = 'NID should be 10, 13 or 17 digits.';
        else {
            $t = db()->prepare('SELECT 1 FROM users WHERE nid_hash = ?');
            $t->execute([nid_hash($nid)]);
            if ($t->fetch()) $errors[] = 'That NID is already linked to another account.';
        }
        if (!$errors) {
            db()->prepare('UPDATE users SET nid_enc = ?, nid_hash = ? WHERE id = ? AND nid_hash IS NULL')->execute([encrypt_secret($nid), nid_hash($nid), $uid]);
            flash('success', 'NID saved.');
            redirect('profile.php#details');
        }
    }

    if ($action === 'inquiry_status') {
        // Only the owner of the property may change the status of its enquiries
        $st = in_array($_POST['status'] ?? '', ['new','contacted','closed'], true) ? $_POST['status'] : 'new';
        db()->prepare('UPDATE inquiries i JOIN properties p ON p.id = i.property_id SET i.status = ? WHERE i.id = ? AND p.user_id = ?')
            ->execute([$st, (int)($_POST['id'] ?? 0), $uid]);
        redirect('profile.php#enquiries');
    }
}

$s = db()->prepare('SELECT * FROM users WHERE id = ?');
$s->execute([$uid]);
$profile = $s->fetch();

$counts = db()->prepare("
    SELECT
      (SELECT COUNT(*) FROM properties WHERE user_id = ?) AS listings,
      (SELECT COUNT(*) FROM wishlist WHERE user_id = ?) AS saved,
      (SELECT COALESCE(SUM(total_amount),0) FROM investments WHERE user_id = ? AND payment_status <> 'failed') AS invested,
      (SELECT COUNT(*) FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE p.user_id = ? AND i.status = 'new') AS new_inq
");
$counts->execute([$uid, $uid, $uid, $uid]);
$c = $counts->fetch();

$inv = db()->prepare('SELECT i.*, h.name, h.expected_roi FROM investments i JOIN hotels h ON h.id = i.hotel_id WHERE i.user_id = ? ORDER BY i.created_at DESC');
$inv->execute([$uid]);
$investments = $inv->fetchAll();

$inq = db()->prepare('SELECT i.*, p.title FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE p.user_id = ? ORDER BY i.created_at DESC LIMIT 30');
$inq->execute([$uid]);
$enquiries = $inq->fetchAll();

$ml = db()->prepare('SELECT p.id, p.title, p.price, p.status, p.views, p.image, p.type, (SELECT COUNT(*) FROM inquiries i WHERE i.property_id = p.id) AS enq FROM properties p WHERE p.user_id = ? ORDER BY p.created_at DESC');
$ml->execute([$uid]);
$myListings = $ml->fetchAll();

$pv = fn($k) => e((string)($which === 'profile' ? ($_POST[$k] ?? '') : ($profile[$k] ?? '')));

$pageTitle = 'My profile';
require 'includes/header.php';
?>

<section class="page-head">
  <div class="wrap">
    <div class="profile-hero">
      <span class="avatar<?= $profile['avatar'] ? ' has-photo' : '' ?>"><?php if ($profile['avatar']): ?><img src="<?= e(url($profile['avatar'])) ?>" alt=""><?php else: ?><?= e(initials($profile)) ?><?php endif; ?></span>
      <div>
        <h1 style="font-size:clamp(2rem,4vw,3rem)"><?= e($profile['first_name'] . ' ' . $profile['last_name']) ?></h1>
        <p class="muted" style="margin-top:6px"><?= e($profile['email']) ?> <?= $profile['email_verified_at'] ? '<span class="badge badge-ok">verified</span>' : '<span class="badge">not verified</span>' ?> · member since <?= date('F Y', strtotime($profile['created_at'])) ?></p>
      </div>
    </div>
  </div>
</section>

<section class="wrap">
  <?= demo_notice() ?>
  <div class="stat-row">
    <a class="stat" href="<?= url('sell.php') ?>"><div class="k">Listings</div><div class="v num"><?= (int)$c['listings'] ?></div></a>
    <a class="stat" href="<?= url('wishlist.php') ?>"><div class="k">Saved</div><div class="v num"><?= (int)$c['saved'] ?></div></a>
    <a class="stat" href="#investments"><div class="k">Invested</div><div class="v num"><?= shortPrice((float)$c['invested']) ?></div></a>
    <a class="stat" href="#enquiries"><div class="k">New enquiries</div><div class="v num"><?= (int)$c['new_inq'] ?></div></a>
  </div>

  <div class="acct">
  <aside class="acct-nav" aria-label="Account sections">
    <a href="#investments" class="on"><?= icon('trend', 17) ?> Investments</a>
    <a href="#enquiries"><?= icon('message', 17) ?> Enquiries<?php if ((int)$c['new_inq']): ?><span class="acct-badge"><?= (int)$c['new_inq'] ?></span><?php endif; ?></a>
    <a href="#listings"><?= icon('home', 17) ?> My listings</a>
    <a href="<?= url('payments.php') ?>"><?= icon('wallet', 17) ?> Visits &amp; payments</a>
    <a href="<?= url('notifications.php') ?>"><?= icon('bell', 17) ?> Notifications<?php if ($nUnread = unread_notifications($uid)): ?><span class="acct-badge"><?= $nUnread ?></span><?php endif; ?></a>
    <a href="#details"><?= icon('user', 17) ?> Personal details</a>
    <a href="#security"><?= icon('lock', 17) ?> Password &amp; security</a>
    <a href="#danger" class="danger-link"><?= icon('trash', 17) ?> Delete account</a>
  </aside>
  <div class="grid acct-main" style="gap:28px">
    <div class="panel" id="investments">
      <div class="row between" style="margin-bottom:18px"><h3>My investments</h3><a href="<?= url('invest.php') ?>" class="text-link small">Browse hotels <?= icon('arrow-r', 14) ?></a></div>
      <?php if (!$investments): ?><p class="muted">No investments yet.</p><?php else: ?>
        <div class="table-wrap"><table class="table">
          <thead><tr><th>Hotel</th><th>Shares</th><th>Amount</th><th>Expected / yr</th><th>Reference</th><th>Status</th><th>Date</th></tr></thead>
          <tbody><?php foreach ($investments as $i): ?>
            <tr><td><a href="<?= url('hotel-detail.php?id=' . (int)$i['hotel_id']) ?>"><strong><?= e($i['name']) ?></strong></a></td>
              <td class="num"><?= number_format((int)$i['shares']) ?></td>
              <td class="num"><?= formatPrice((float)$i['total_amount']) ?></td>
              <td class="num"><?= formatPrice($i['total_amount'] * $i['expected_roi'] / 100) ?></td>
              <td class="num small"><?= e($i['reference']) ?></td>
              <td><?= status_badge($i['payment_status']) ?></td>
              <td class="muted small"><?= date('j M Y', strtotime($i['created_at'])) ?></td></tr>
          <?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
    </div>

    <div class="panel" id="enquiries">
      <h3 style="margin-bottom:18px">Enquiries on my listings</h3>
      <?php if (!$enquiries): ?><p class="muted">When buyers message you about a listing, it shows up here.</p><?php else: ?>
        <div class="list-rows">
          <?php foreach ($enquiries as $q):
            if (is_demo_user()) $q = array_merge($q, ['name' => first_name_only($q['name']), 'email' => '', 'phone' => '', 'message' => 'Message hidden in the demo account.']); ?>
            <div style="padding:18px 0;display:grid;grid-template-columns:1fr auto;gap:16px">
              <div>
                <div class="row" style="gap:10px;flex-wrap:wrap"><strong><?= e($q['name']) ?></strong><?= status_badge($q['status']) ?><span class="small muted">about <a class="text-link" style="border:0" href="<?= url('property-detail.php?id=' . (int)$q['property_id']) ?>"><?= e(mb_strimwidth($q['title'], 0, 40, '…')) ?></a> · <?= date('j M, g:i a', strtotime($q['created_at'])) ?></span></div>
                <p style="margin-top:8px"><?= nl2br(e($q['message'])) ?></p>
                <p class="small" style="margin-top:8px"><?php if ($q['email']): ?><a class="text-link" href="mailto:<?= e($q['email']) ?>"><?= icon('mail', 14) ?> <?= e($q['email']) ?></a><?php endif; ?><?php if ($q['phone']): ?> &nbsp; <a class="text-link" href="tel:<?= e($q['phone']) ?>"><?= icon('phone', 14) ?> <?= e($q['phone']) ?></a><?php endif; ?></p>
              </div>
              <form method="post" class="row" style="align-self:start"><?= csrf_field() ?><input type="hidden" name="action" value="inquiry_status"><input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
                <select name="status" class="select" style="height:38px;width:auto" data-autosubmit aria-label="Enquiry status">
                  <?php foreach (['new','contacted','closed'] as $st): ?><option value="<?= $st ?>" <?= $q['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option><?php endforeach; ?>
                </select></form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="panel" id="listings">
      <div class="row between" style="margin-bottom:18px"><h3>My listings</h3><a href="<?= url('sell.php') ?>" class="btn btn-primary btn-sm"><?= icon('plus', 15) ?> New listing</a></div>
      <?php if (!$myListings): ?><p class="muted">You haven't listed anything yet.</p><?php else: ?>
        <div class="mini-grid">
          <?php foreach ($myListings as $l): ?>
            <a class="mini-card tilt" href="<?= url('property-detail.php?id=' . (int)$l['id']) ?>">
              <div class="p-media"><img src="<?= e(imageFor($l)) ?>" alt="" loading="lazy"><span class="p-tag<?= $l['status'] === 'available' ? '' : ' sold' ?>"><?= e($l['status']) ?></span></div>
              <div class="mini-body"><div class="mini-title"><?= e(mb_strimwidth($l['title'], 0, 46, '…')) ?></div>
                <div class="small muted num"><?= shortPrice((float)$l['price']) ?> · <?= (int)$l['views'] ?> views · <?= (int)$l['enq'] ?> enquiries</div></div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="panel avatar-panel">
      <span class="avatar avatar-lg<?= $profile['avatar'] ? ' has-photo' : '' ?>"><?php if ($profile['avatar']): ?><img src="<?= e(url($profile['avatar'])) ?>" alt="Your profile photo"><?php else: ?><?= e(initials($profile)) ?><?php endif; ?></span>
      <div style="flex:1;min-width:220px">
        <h3>Profile photo</h3>
        <p class="muted small" style="margin-top:4px">JPG, PNG or WebP, up to 4 MB. We re-save it to strip hidden data like location.</p>
        <?= $which === 'avatar' ? errors_box($errors) : '' ?>
        <form method="post" enctype="multipart/form-data" class="row wrap-row" style="gap:10px;margin-top:12px" data-once>
          <?= csrf_field() ?><input type="hidden" name="action" value="avatar">
          <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required class="file-input" aria-label="Choose a photo">
          <button class="btn btn-primary btn-sm" type="submit"><?= icon('camera', 15) ?> Upload</button>
        </form>
        <?php if ($profile['avatar']): ?><form method="post" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="action" value="remove_avatar"><button class="text-link small" style="background:none;border:0;padding:0;cursor:pointer">Remove photo</button></form><?php endif; ?>
      </div>
    </div>

    <div class="grid g-2" style="gap:28px">
      <form class="panel" id="details" method="post" data-once>
        <?= csrf_field() ?><input type="hidden" name="action" value="update_profile">
        <h3 style="margin-bottom:18px">Personal details</h3>
        <?= $which === 'profile' ? errors_box($errors) : '' ?>
        <div class="form-grid fg-2">
          <div class="field"><label for="p-first">First name</label><input class="input" id="p-first" name="first_name" required value="<?= $pv('first_name') ?>"></div>
          <div class="field"><label for="p-last">Last name</label><input class="input" id="p-last" name="last_name" required value="<?= $pv('last_name') ?>"></div>
        </div>
        <div class="field"><label for="p-email">Email</label><input class="input" type="email" id="p-email" name="email" required value="<?= $pv('email') ?>"></div>
        <div class="field"><label for="p-phone">Mobile</label><input class="input" type="tel" id="p-phone" name="phone" value="<?= $pv('phone') ?>" placeholder="01XXXXXXXXX"></div>
        <button class="btn btn-primary" type="submit">Save details</button>

        <div class="sub-block">
          <h4>National ID (NID)</h4>
          <?php if ($profile['nid_enc']): ?>
            <p class="small"><span class="num"><?= e(nid_mask($profile['nid_enc'])) ?></span> <span class="muted">· saved, encrypted, shown masked on invoices</span></p>
          <?php else: ?>
            <?= $which === 'nid' ? errors_box($errors) : '' ?>
            <p class="small muted">Optional. Once saved it can't be changed.</p>
            <div class="row" style="gap:8px;margin-top:8px"><input class="input" name="nid" form="nidForm" inputmode="numeric" maxlength="20" placeholder="10, 13 or 17 digits" aria-label="NID number" style="flex:1"><button class="btn btn-ghost" form="nidForm" type="submit">Save NID</button></div>
          <?php endif; ?>
        </div>
      </form>
      <form id="nidForm" method="post" hidden><?= csrf_field() ?><input type="hidden" name="action" value="set_nid"></form>

      <form class="panel" id="security" method="post" data-once>
        <?= csrf_field() ?><input type="hidden" name="action" value="change_password">
        <div class="sec-line"><?= icon('shield', 18) ?><span>Last sign-in: <strong><?= $profile['last_login_at'] ? date('j M Y, g:i a', strtotime($profile['last_login_at'])) : 'now' ?></strong></span></div>
        <h3 style="margin-bottom:18px">Password</h3>
        <?= $which === 'password' ? errors_box($errors) : '' ?>
        <div class="field"><label for="p-cur">Current password</label><div class="pw-wrap"><input class="input" type="password" id="p-cur" name="current_password" autocomplete="current-password" required><button type="button" class="pw-toggle" aria-label="Show password"><?= icon('eye', 18) ?></button></div></div>
        <div class="field"><label for="p-new">New password</label><div class="pw-wrap"><input class="input" type="password" id="p-new" name="new_password" autocomplete="new-password" required minlength="8"><button type="button" class="pw-toggle" aria-label="Show password"><?= icon('eye', 18) ?></button></div><span class="hint">8+ characters with a letter and a number.</span></div>
        <div class="field"><label for="p-new2">Confirm new password</label><input class="input" type="password" id="p-new2" name="new_password2" autocomplete="new-password" required></div>
        <button class="btn btn-primary" type="submit">Update password</button>
      </form>
    </div>

    <form class="panel" id="danger" method="post" action="<?= url('delete_account.php') ?>" data-confirm="This deletes your account, listings and saved properties. Continue?" style="border-color:#ebcdc5">
      <?= csrf_field() ?>
      <div class="row between wrap-row" style="gap:20px">
        <div><h3>Delete account</h3><p class="muted small" style="margin-top:6px">Removes your profile, listings and saved properties for good.</p></div>
        <div class="row wrap-row">
          <input class="input" type="password" name="password" placeholder="Confirm with your password" required style="width:260px" autocomplete="current-password">
          <button class="btn btn-danger" type="submit"><?= icon('trash', 16) ?> Delete</button>
        </div>
      </div>
    </form>
  </div>
</div>
</section>
<?php require 'includes/footer.php'; ?>
