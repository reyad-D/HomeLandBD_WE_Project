<?php
// payment_ipn.php – SSLCommerz's server-to-server notification (IPN). Same validation as the return page.
// Set this URL as the IPN listener in your SSLCommerz merchant panel: https://your-site/payment_ipn.php
require 'config.php';
require 'includes/payments.php';
header('Content-Type: text/plain');

$tranId = (string)($_POST['tran_id'] ?? '');
$valId  = (string)($_POST['val_id'] ?? '');
$status = (string)($_POST['status'] ?? '');
if (!preg_match('/^HLBD\d{6}[A-F0-9]{16}$/', $tranId)) { http_response_code(400); exit('bad tran_id'); }

try {
    if (in_array($status, ['VALID', 'VALIDATED'], true)) {
        $a = payment_confirm($tranId, $valId);
        exit(($a && $a['payment_status'] === 'paid') ? 'OK' : 'NOT VALID');
    }
    if (in_array($status, ['FAILED', 'CANCELLED', 'EXPIRED', 'UNATTEMPTED'], true)) {
        payment_close($tranId, $status === 'CANCELLED' ? 'cancelled' : 'failed');
        exit('OK');
    }
    exit('IGNORED');
} catch (Throwable $e) {
    error_log('IPN error: ' . $e->getMessage());
    http_response_code(500);
    exit('ERROR');
}
