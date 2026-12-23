<?php // admin/appointments.php – property visit bookings and their booking-fee payments
require '../config.php'; require 'admin_config.php'; requireAdmin();
require '../includes/payments.php';

if (($id = admin_action('visit')) !== null) {
    $v = $_POST['_val'] ?? '';
    if (in_array($v, ['requested','confirmed','visited','cancelled'], true)) {
        $s = db()->prepare("SELECT a.*, p.title FROM appointments a JOIN properties p ON p.id = a.property_id WHERE a.id = ?");
        $s->execute([$id]);
        $a = $s->fetch();
        if ($a && $a['payment_status'] === 'paid' && $a['visit_status'] !== $v) {
            db()->prepare('UPDATE appointments SET visit_status = ? WHERE id = ?')->execute([$v, $id]);
            audit('appointment_visit', 'appointment#' . $id, $a['visit_status'] . ' -> ' . $v);
            $msg = ['confirmed' => 'is confirmed for ' . date('j M Y', strtotime($a['visit_date'])) . '. The owner will call you about the time.',
                    'visited' => 'is marked as done. We hope it went well.',
                    'cancelled' => 'was cancelled. Contact us about a refund of the booking fee.',
                    'requested' => 'is back to waiting for confirmation.'][$v];
            notify((int)$a['user_id'], 'visit', 'Visit ' . $v, 'Your visit to "' . mb_strimwidth($a['title'], 0, 50, '…') . '" ' . $msg, 'payments.php');
            flash('success', 'Visit ' . ($a['invoice_no'] ?: '#' . $id) . ' marked ' . $v . '.');
        } elseif ($a && $a['payment_status'] !== 'paid') {
            flash('error', 'Only paid bookings can be confirmed.');
        }
    }
    redirect('appointments.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$status = in_array($_GET['status'] ?? '', ['pending','paid','failed','cancelled'], true) ? $_GET['status'] : '';
$q      = trim($_GET['q'] ?? '');
$where = []; $params = [];
if ($status) { $where[] = 'a.payment_status = ?'; $params[] = $status; }
if ($q !== '') { $where[] = '(a.invoice_no LIKE ? OR a.tran_id LIKE ? OR a.visitor_name LIKE ? OR u.email LIKE ? OR p.title LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%"); }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$cnt = db()->prepare("SELECT COUNT(*) FROM appointments a JOIN users u ON u.id = a.user_id JOIN properties p ON p.id = a.property_id $w");
$cnt->execute($params);
$total = (int)$cnt->fetchColumn();
$pg = paginate($total, 20, max(1, (int)($_GET['page'] ?? 1)));
$s = db()->prepare("SELECT a.*, u.first_name, u.last_name, u.email, p.title FROM appointments a
     JOIN users u ON u.id = a.user_id JOIN properties p ON p.id = a.property_id $w
     ORDER BY a.created_at DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$s->execute($params);
$rows = $s->fetchAll();
$sum = db()->query("SELECT COUNT(*) AS n, COALESCE(SUM(amount),0) AS total, SUM(gateway='demo') AS demo FROM appointments WHERE payment_status = 'paid'")->fetch();

$pageTitle = 'Visits & payments'; $activeMenu = 'appointments';
require 'includes/header.php';
?>
<div class="kpi-grid" style="grid-template-columns:repeat(3,1fr)">
  <div class="kpi-card"><div class="kpi-top"><span class="kpi-label">Paid bookings</span><span class="kpi-ic"><?= icon('calendar', 16) ?></span></div><div class="kpi-val"><?= (int)$sum['n'] ?></div></div>
  <div class="kpi-card"><div class="kpi-top"><span class="kpi-label">Collected</span><span class="kpi-ic"><?= icon('wallet', 16) ?></span></div><div class="kpi-val"><?= formatPrice((float)$sum['total']) ?></div></div>
  <div class="kpi-card"><div class="kpi-top"><span class="kpi-label">Gateway</span><span class="kpi-ic"><?= icon('lock', 16) ?></span></div><div class="kpi-val" style="font-size:1.25rem"><?= sslcz_configured() ? 'SSLCommerz ' . (sslcz_sandbox() ? 'sandbox' : 'live') : 'Demo checkout' ?></div><div class="kpi-foot"><?= (int)$sum['demo'] ?> demo payments</div></div>
</div>
<div class="table-card">
  <div class="table-header">
    <div class="table-title">Visits &amp; payments (<?= $total ?>)</div>
    <form method="get" style="display:flex;gap:8px;flex-wrap:wrap">
      <input class="form-input-admin" name="q" value="<?= e($q) ?>" placeholder="Invoice, name, email…" style="width:220px">
      <select class="form-input-admin form-select-admin" name="status" style="width:auto"><option value="">All payments</option><?php foreach (['pending','paid','failed','cancelled'] as $o): ?><option value="<?= $o ?>" <?= $status === $o ? 'selected' : '' ?>><?= ucfirst($o) ?></option><?php endforeach; ?></select>
      <button class="btn-admin btn-outline-admin">Filter</button>
    </form>
  </div>
  <div style="overflow-x:auto"><table>
    <thead><tr><th>Invoice / ref</th><th>Visitor</th><th>Property</th><th>Visit date</th><th>Amount</th><th>Payment</th><th>Visit</th><th></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty-table">No bookings yet.</td></tr>
    <?php else: foreach ($rows as $r): ?>
      <tr>
        <td><div class="td-name"><?= e($r['invoice_no'] ?: '—') ?></div><div class="td-sub"><?= e($r['tran_id']) ?></div></td>
        <td><div class="td-name"><?= e($r['visitor_name']) ?></div><div class="td-sub"><?= e($r['email']) ?> · <?= e($r['visitor_phone']) ?></div></td>
        <td><a href="<?= url('property-detail.php?id=' . (int)$r['property_id']) ?>" target="_blank"><?= e(mb_strimwidth($r['title'], 0, 36, '…')) ?></a></td>
        <td class="td-sub"><?= date('j M Y', strtotime($r['visit_date'])) ?></td>
        <td><?= formatPrice((float)$r['amount']) ?><?= $r['gateway'] === 'demo' ? '<div class="td-sub">demo</div>' : '' ?></td>
        <td><span class="badge <?= ['paid'=>'badge-green','pending'=>'badge-yellow','failed'=>'badge-red','cancelled'=>'badge-gray'][$r['payment_status']] ?>"><?= e($r['payment_status']) ?></span></td>
        <td><?php if ($r['payment_status'] === 'paid'): ?><select class="form-input-admin form-select-admin" style="width:auto;padding:6px 30px 6px 10px" onchange="adminPost('appointments.php','visit',<?= (int)$r['id'] ?>,this.value)" aria-label="Visit status">
            <?php foreach (['requested','confirmed','visited','cancelled'] as $o): ?><option value="<?= $o ?>" <?= $r['visit_status'] === $o ? 'selected' : '' ?>><?= ucfirst($o) ?></option><?php endforeach; ?></select><?php else: ?><span class="td-sub">–</span><?php endif; ?></td>
        <td><?php if ($r['payment_status'] === 'paid'): ?><a class="btn-admin btn-outline-admin btn-sm-admin" href="invoice.php?id=<?= (int)$r['id'] ?>" target="_blank">Invoice</a><?php endif; ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table></div>
  <?php if ($pg['pages'] > 1): ?><div class="pagination"><?php for ($i = 1; $i <= $pg['pages']; $i++): ?><a href="?page=<?= $i ?>&status=<?= urlencode($status) ?>&q=<?= urlencode($q) ?>" class="page-btn <?= $i === $pg['current'] ? 'active' : '' ?>"><?= $i ?></a><?php endfor; ?></div><?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
