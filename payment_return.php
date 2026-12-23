<?php
// payment_return.php – SSLCommerz sends the visitor back here (POST) after paying, failing or cancelling.
// The POST comes from SSLCommerz's site, so there is no CSRF token and the session cookie may not be sent.
// We never trust the posted status: success is confirmed by asking SSLCommerz's validation API.
require 'config.php';
require 'includes/payments.php';

$r      = $_GET['r'] ?? '';
$tranId = (string)($_POST['tran_id'] ?? '');
$valId  = (string)($_POST['val_id'] ?? '');

if (!preg_match('/^HLBD\d{6}[A-F0-9]{16}$/', $tranId)) { http_response_code(400); exit('Bad request'); }

try {
    if ($r === 'success')    payment_confirm($tranId, $valId);
    elseif ($r === 'fail')   payment_close($tranId, 'failed');
    elseif ($r === 'cancel') payment_close($tranId, 'cancelled');
} catch (Throwable $e) {
    error_log('Payment return error: ' . $e->getMessage());   // the IPN or a retry can still confirm it
}
// 303 → a normal GET, so the visitor's (SameSite=Lax) login cookie is sent again
header('Location: ' . url('payment_result.php?t=' . urlencode($tranId)), true, 303);
exit;
