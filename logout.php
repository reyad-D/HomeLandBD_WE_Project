<?php
require 'config.php';
// Sign-out must be a POST with a valid token, so other sites can't log users out.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) redirect('index.php');
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
}
session_destroy();
redirect('auth.php');
