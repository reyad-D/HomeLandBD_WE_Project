<?php
// admin/includes/header.php
$admin = currentAdmin();
$activeMenu = $activeMenu ?? '';
$newInq = (int)db()->query("SELECT COUNT(*) FROM inquiries WHERE status='new'")->fetchColumn();
$pendInv = (int)db()->query("SELECT COUNT(*) FROM investments WHERE payment_status='pending'")->fetchColumn();
try { $newVisits = (int)db()->query("SELECT COUNT(*) FROM appointments WHERE payment_status='paid' AND visit_status='requested'")->fetchColumn(); }
catch (Throwable) { $newVisits = 0; }   // before database update 004
$secCount = ($admin['role'] ?? '') === 'superadmin' ? count(migrations_pending()) : 0;
$idleLeft = ADMIN_IDLE_SECONDS;
$nav = [
  'Overview' => [['index.php','dashboard','grid','Dashboard',0]],
  'Manage'   => [
    ['users.php','users','user','Users',0],
    ['properties.php','properties','home','Properties',0],
    ['inquiries.php','inquiries','message','Enquiries',$newInq],
    ['hotels.php','hotels','hotel','Hotels',0],
    ['investments.php','investments','trend','Investments',$pendInv],
    ['appointments.php','appointments','calendar','Visits & payments',$newVisits],
    ['dev_requests.php','dev_requests','crane','Dev requests',0],
    ['wishlist.php','wishlist','heart','Wishlists',0],
  ],
  'Security' => array_values(array_filter([
    ($admin['role'] ?? '') === 'superadmin' ? ['security.php','security','shield','Security Center',$secCount] : null,
    ($admin['role'] ?? '') === 'superadmin' ? ['audit.php','audit','doc','Audit log',0] : null,
    ['twofa.php','twofa','lock','My two-factor', empty($admin['totp_enabled']) ? '!' : 0],
    ($admin['role'] ?? '') === 'superadmin' ? ['admins.php','admins','key','Admin accounts',0] : null,
  ])),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <meta name="csrf-token" content="<?= csrf_token() ?>">
  <title><?= e($pageTitle ?? 'Admin') ?> · HomeLandBD Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500&family=Instrument+Sans:wght@400;500;600&family=Hind+Siliguri:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('admin/admin.css') ?>">
  <link rel="icon" href="<?= asset('assets/img/favicon.svg') ?>" type="image/svg+xml">
</head>
<body>
<div class="admin-layout">
<aside class="admin-sidebar" id="adminSidebar">
  <div class="sidebar-logo"><span class="logo-icon"><?= brand_svg(29) ?></span><div><span>HomeLandBD</span><br><span class="badge">Admin</span></div></div>
  <?php foreach ($nav as $label => $navItems): if (!$navItems) continue; ?>
    <div class="sidebar-section">
      <div class="sidebar-section-label"><?= $label ?></div>
      <?php foreach ($navItems as [$href, $key, $ic, $text, $count]): ?>
        <a href="<?= $href ?>" class="sidebar-nav-item <?= $activeMenu === $key ? 'active' : '' ?>"><span class="nav-icon"><?= icon($ic, 17) ?></span><?= $text ?><?php if ($count): ?><span class="nav-count"><?= $count ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <div class="sidebar-section">
    <a href="<?= url('index.php') ?>" class="sidebar-nav-item" target="_blank" rel="noopener"><span class="nav-icon"><?= icon('arrow-ur', 17) ?></span>View website</a>
  </div>
  <div class="sidebar-footer">
    <div class="admin-avatar">
      <div class="avatar-circle"><?= e(strtoupper(mb_substr($admin['name'] ?? 'A', 0, 2))) ?></div>
      <div><div class="avatar-name"><?= e($admin['name'] ?? 'Admin') ?></div><div class="avatar-role"><?= e(ucfirst($admin['role'] ?? 'admin')) ?></div></div>
    </div>
  </div>
</aside>

<div class="admin-main">
  <header class="admin-topbar">
    <div style="display:flex;align-items:center;gap:14px">
      <button class="menu-toggle" onclick="document.getElementById('adminSidebar').classList.toggle('open')" aria-label="Menu"><?= icon('menu', 20) ?></button>
      <div><div class="topbar-title"><?= e($pageTitle ?? '') ?></div><div class="topbar-breadcrumb">Admin / <?= e($pageTitle ?? '') ?></div></div>
    </div>
    <div class="topbar-actions">
      <span class="session-pill" title="You'll be signed out after 30 minutes without activity"><?= icon('clock', 14) ?> <span id="idleTimer" data-left="<?= $idleLeft ?>">30:00</span></span>
      <?php if (!empty($admin['totp_enabled'])): ?><span class="session-pill ok" title="Two-factor authentication is on"><?= icon('shield', 14) ?> 2FA</span><?php endif; ?>
      <form method="post" action="logout.php"><?= csrf_field() ?><button class="btn-admin btn-outline-admin btn-sm-admin" type="submit"><?= icon('logout', 15) ?> Sign out</button></form>
    </div>
  </header>
  <?php $sFlash = flash('success'); $eFlash = flash('error'); if ($sFlash || $eFlash): ?>
  <div style="padding:0 28px;margin-top:18px">
    <?php if ($sFlash): ?><div class="alert alert-success"><?= icon('check', 16) ?> <?= e($sFlash) ?></div><?php endif; ?>
    <?php if ($eFlash): ?><div class="alert alert-error"><?= icon('info', 16) ?> <?= e($eFlash) ?></div><?php endif; ?>
  </div>
  <?php endif; ?>
  <div class="admin-content">
