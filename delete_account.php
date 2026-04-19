<?php
require 'config.php';
requireLogin();

// Delete all user data and account
$uid = (int)$_SESSION['user_id'];
db()->prepare("DELETE FROM wishlist          WHERE user_id=?")->execute([$uid]);
db()->prepare("DELETE FROM investments       WHERE user_id=?")->execute([$uid]);
db()->prepare("DELETE FROM development_requests WHERE user_id=?")->execute([$uid]);
db()->prepare("DELETE FROM properties        WHERE user_id=?")->execute([$uid]);
db()->prepare("DELETE FROM users             WHERE id=?")->execute([$uid]);

session_destroy();
header('Location: auth.php?msg=deleted');
exit;
