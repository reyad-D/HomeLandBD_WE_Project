<?php
// api/inquiry.php – buyer sends a message to a property owner
require '../config.php';
require '../includes/api.php';

$b = api_input(false);
if (!empty($b['website'])) json_out(['success' => true, 'message' => 'Thanks, your message was sent.']); // honeypot

$pid   = (int)($b['property_id'] ?? 0);
$name  = trim((string)($b['name'] ?? ''));
$email = strtolower(trim((string)($b['email'] ?? '')));
$phone = preg_replace('/[^\d+]/', '', (string)($b['phone'] ?? ''));
$msg   = trim((string)($b['message'] ?? ''));

if ($name === '' || mb_strlen($name) > 120)        json_out(['success' => false, 'message' => 'Please enter your name.'], 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL))    json_out(['success' => false, 'message' => 'Please enter a valid email.'], 422);
if (mb_strlen($msg) < 10 || mb_strlen($msg) > 2000) json_out(['success' => false, 'message' => 'Message should be 10–2000 characters.'], 422);
if (strlen($phone) > 20) $phone = substr($phone, 0, 20);

$p = db()->prepare("SELECT user_id FROM properties WHERE id = ? AND status = 'available'");
$p->execute([$pid]);
$owner = $p->fetchColumn();
if ($owner === false) json_out(['success' => false, 'message' => 'This property is no longer available.'], 404);
if (isLoggedIn() && (int)$owner === (int)$_SESSION['user_id']) json_out(['success' => false, 'message' => 'This is your own listing.'], 422);

// Rate limit: 5 enquiries per IP per hour
$rl = db()->prepare('SELECT COUNT(*) FROM inquiries WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
$rl->execute([client_ip()]);
if ((int)$rl->fetchColumn() >= 5) json_out(['success' => false, 'message' => 'You have sent several enquiries already. Please try again later.'], 429);

db()->prepare('INSERT INTO inquiries (property_id, user_id, name, email, phone, message, ip) VALUES (?,?,?,?,?,?,?)')
    ->execute([$pid, isLoggedIn() ? $_SESSION['user_id'] : null, $name, $email, $phone ?: null, $msg, client_ip()]);

$t = db()->prepare('SELECT title FROM properties WHERE id = ?');
$t->execute([$pid]);
$demo = is_demo_user((int)$owner);   // anyone can read the demo account's notifications
notify((int)$owner, 'enquiry', 'New enquiry from ' . ($demo ? first_name_only($name) : $name), 'About "' . mb_strimwidth((string)$t->fetchColumn(), 0, 60, '…') . '"' . ($demo ? '.' : ': ' . mb_strimwidth($msg, 0, 140, '…')), 'profile.php#enquiries');

json_out(['success' => true, 'message' => 'Thanks ' . htmlspecialchars(explode(' ', $name)[0]) . ' – your message is with the owner. They usually reply within a day.']);
