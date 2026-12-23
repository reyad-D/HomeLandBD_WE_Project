<?php
// admin/invoice.php – any paid invoice, for admins
require '../config.php'; require 'admin_config.php'; requireAdmin();
require '../includes/payments.php';
$s = db()->prepare("SELECT a.*, p.title AS prop_title, p.address, p.city, u.first_name, u.last_name, u.email, u.nid_enc
                    FROM appointments a JOIN properties p ON p.id = a.property_id JOIN users u ON u.id = a.user_id
                    WHERE a.id = ? AND a.payment_status = 'paid'");
$s->execute([(int)($_GET['id'] ?? 0)]);
$a = $s->fetch();
if (!$a) { flash('error', 'Invoice not found.'); redirect('appointments.php'); }
$backUrl = BASE_ADMIN . 'appointments.php';
require '../includes/invoice_view.php';
