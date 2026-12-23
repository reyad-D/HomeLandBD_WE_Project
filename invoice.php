<?php
// invoice.php – a user's own invoice (admins use admin/invoice.php)
require 'config.php';
require 'includes/payments.php';
requireLogin();
$s = db()->prepare("SELECT a.*, p.title AS prop_title, p.address, p.city, u.first_name, u.last_name, u.email, u.nid_enc
                    FROM appointments a JOIN properties p ON p.id = a.property_id JOIN users u ON u.id = a.user_id
                    WHERE a.id = ? AND a.user_id = ? AND a.payment_status = 'paid'");
$s->execute([(int)($_GET['id'] ?? 0), $_SESSION['user_id']]);
$a = $s->fetch();
if (!$a) { flash('error', 'Invoice not found.'); redirect('payments.php'); }
$backUrl = url('payments.php');
require 'includes/invoice_view.php';
