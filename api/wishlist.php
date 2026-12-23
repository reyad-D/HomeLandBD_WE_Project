<?php
// api/wishlist.php – toggle a saved property
require '../config.php';
require '../includes/api.php';

$body = api_input();
$pid  = (int)($body['property_id'] ?? 0);
$uid  = (int)$_SESSION['user_id'];

$exists = db()->prepare('SELECT 1 FROM properties WHERE id = ?');
$exists->execute([$pid]);
if (!$exists->fetch()) json_out(['success' => false, 'message' => 'Property not found.'], 404);

$del = db()->prepare('DELETE FROM wishlist WHERE user_id = ? AND property_id = ?');
$del->execute([$uid, $pid]);
if ($del->rowCount() > 0) json_out(['success' => true, 'action' => 'removed']);

// INSERT IGNORE + unique key makes double-clicks harmless
db()->prepare('INSERT IGNORE INTO wishlist (user_id, property_id) VALUES (?, ?)')->execute([$uid, $pid]);
json_out(['success' => true, 'action' => 'added']);
