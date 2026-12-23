<?php
require 'config.php';
requireLogin();

// Only a POST with a valid token and the current password can delete an account.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('profile.php');
require_csrf();

$uid  = (int)$_SESSION['user_id'];
$stmt = db()->prepare('SELECT password FROM users WHERE id = ?');
$stmt->execute([$uid]);
$hash = $stmt->fetchColumn();

if (!$hash || !password_verify((string)($_POST['password'] ?? ''), $hash)) {
    flash('error', 'Password is incorrect. Your account was not deleted.');
    redirect('profile.php#danger');
}

// Investments reference hotels with RESTRICT, so keep a record by refusing if any are paid.
$paid = db()->prepare("SELECT COUNT(*) FROM investments WHERE user_id = ? AND payment_status = 'paid'");
$paid->execute([$uid]);
if ((int)$paid->fetchColumn() > 0) {
    flash('error', 'You have active hotel investments. Contact support to close them before deleting your account.');
    redirect('profile.php#danger');
}

// Remove uploaded photos, then the user (child rows cascade).
$imgs = db()->prepare('SELECT image FROM properties WHERE user_id = ?');
$imgs->execute([$uid]);
foreach ($imgs->fetchAll(PDO::FETCH_COLUMN) as $img) delete_uploaded_image($img);
$av = db()->prepare('SELECT avatar FROM users WHERE id = ?');
$av->execute([$uid]);
delete_uploaded_image($av->fetchColumn() ?: null);
db()->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);

$_SESSION = [];
session_destroy();
session_start();
flash('success', 'Your account and listings have been deleted.');
redirect('auth.php');
