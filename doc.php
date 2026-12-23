<?php
// doc.php – download a private development document (owner of the request or an admin only)
require 'config.php';

$id = (int)($_GET['id'] ?? 0);
$s = db()->prepare('SELECT d.*, r.user_id FROM dev_documents d JOIN development_requests r ON r.id = d.request_id WHERE d.id = ?');
$s->execute([$id]);
$doc = $s->fetch();

$isOwner = $doc && isLoggedIn() && (int)$doc['user_id'] === (int)$_SESSION['user_id'];
$isAdmin = !empty($_SESSION['admin_id']);
$path    = $doc ? UPLOAD_DIR . 'docs/' . $doc['stored_name'] : '';

if (!$doc || !($isOwner || $isAdmin) || !is_file($path)) {
    http_response_code(404);
    exit('Document not found.');
}
header('Content-Type: ' . $doc['mime']);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . ($doc['mime'] === 'application/pdf' ? 'inline' : 'attachment') . '; filename="' . addcslashes($doc['original_name'], '"\\') . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
