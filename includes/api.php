<?php
// includes/api.php – helpers for JSON endpoints
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function json_out(array $data, int $code = 200): never {
    http_response_code($code);
    exit(json_encode($data, JSON_UNESCAPED_UNICODE));
}

/** POST + CSRF + JSON body in one call. */
function api_input(bool $needLogin = true): array {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['success' => false, 'message' => 'Method not allowed'], 405);
    if ($needLogin && !isLoggedIn()) json_out(['success' => false, 'message' => 'Please sign in first.'], 401);
    require_csrf(true);
    $raw  = file_get_contents('php://input', false, null, 0, 20000);
    $body = json_decode($raw ?: '[]', true);
    return is_array($body) ? $body : [];
}
