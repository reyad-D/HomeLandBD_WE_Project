<?php
require 'config.php';
requireLogin();

// Only a POST with a valid token and the current password can delete an account.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('profile.php');
require_csrf();

deny_demo('profile.php');

$uid  = (int)$_SESSION['user_id'];
$stmt = db()->prepare('SELECT password FROM users WHERE id = ?');
$stmt->execute([$uid]);
$hash = $stmt->fetchColumn();

if (!$hash || !password_verify((string)($_POST['password'] ?? ''), $hash)) {
    flash('error', 'Password is incorrect. Your account was not deleted.');
    redirect('profile.php#danger');
}

// Unpaid bookings and reservations go with the account; paid ones are records we have to keep.
if (!remove_user($uid)) {
    flash('error', 'Your account has payment records (paid visits or hotel investments). Contact support to close it.');
    redirect('profile.php#danger');
}

$_SESSION = [];
session_destroy();
session_start();
flash('success', 'Your account and listings have been deleted.');
redirect('auth.php');
