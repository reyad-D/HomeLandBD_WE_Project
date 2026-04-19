<?php
// IPN (Instant Payment Notification) from SSLCommerz
require 'config.php';
require 'payment_config.php';

$tranId = $_POST['tran_id'] ?? '';
$valId  = $_POST['val_id']  ?? '';
$status = $_POST['status']  ?? '';

if ($tranId && ($status === 'VALID' || $status === 'VALIDATED')) {
    db()->prepare("UPDATE appointments SET status='completed', val_id=? WHERE tran_id=? AND status='pending'")
        ->execute([$valId, $tranId]);
}
echo 'OK';
