<?php // admin/investments.php – confirm payments, release shares on failure/refund
require '../config.php'; require 'admin_config.php'; requireAdmin();
release_expired_reservations();

if (($id = admin_action('status')) !== null) {
    $new = $_POST['_val'] ?? '';
    if (!in_array($new, ['pending','paid','failed','refunded'], true)) redirect('investments.php');
    $pdo = db();
    $pdo->beginTransaction();
    $s = $pdo->prepare('SELECT * FROM investments WHERE id = ? FOR UPDATE');
    $s->execute([$id]);
    $inv = $s->fetch();
    if ($inv && $inv['payment_status'] !== $new) {
        $wasHolding = in_array($inv['payment_status'], ['pending','paid'], true);
        $nowHolding = in_array($new, ['pending','paid'], true);
        // Give shares back to the pool when a reservation fails or is refunded (and take them again if reversed)
        if ($wasHolding && !$nowHolding) {
            $pdo->prepare('UPDATE hotels SET sold_shares = GREATEST(0, CAST(sold_shares AS SIGNED) - ?) WHERE id = ?')->execute([$inv['shares'], $inv['hotel_id']]);
        } elseif (!$wasHolding && $nowHolding) {
            $h = $pdo->prepare('SELECT total_shares - sold_shares FROM hotels WHERE id = ? FOR UPDATE');
            $h->execute([$inv['hotel_id']]);
            if ((int)$h->fetchColumn() < (int)$inv['shares']) {
                $pdo->rollBack();
                flash('error', 'Not enough shares left to restore this investment.');
                redirect('investments.php');
            }
            $pdo->prepare('UPDATE hotels SET sold_shares = sold_shares + ? WHERE id = ?')->execute([$inv['shares'], $inv['hotel_id']]);
        }
        $pdo->prepare('UPDATE investments SET payment_status = ? WHERE id = ?')->execute([$new, $id]);
        // Set back to pending by hand: no deadline, it waits for an admin
        if ($new === 'pending' && reservations_can_expire()) $pdo->prepare('UPDATE investments SET expires_at = NULL WHERE id = ?')->execute([$id]);
        flash('success', 'Investment ' . $inv['reference'] . ' marked as ' . $new . '.');
        $notifyInv = $inv;
    }
    $pdo->commit();
    if (!empty($notifyInv)) {
        $words = ['paid' => 'confirmed – your shares are yours', 'failed' => 'marked as failed and the shares were released', 'refunded' => 'refunded', 'pending' => 'back to pending'];
        notify((int)$notifyInv['user_id'], 'investment', 'Investment ' . $notifyInv['reference'] . ' updated',
            'Your investment of ' . formatPrice((float)$notifyInv['total_amount']) . ' was ' . $words[$new] . '.', 'profile.php#investments');
    }
    redirect('investments.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$search  = trim($_GET['q'] ?? '');
$statusF = in_array($_GET['status'] ?? '', ['pending','paid','failed','refunded'], true) ? $_GET['status'] : '';
$page    = max(1, (int)($_GET['page'] ?? 1));
$where = []; $params = [];
if ($search)  { $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR h.name LIKE ? OR i.reference LIKE ?)'; array_push($params, "%$search%", "%$search%", "%$search%", "%$search%"); }
if ($statusF) { $where[] = 'i.payment_status = ?'; $params[] = $statusF; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = db()->prepare("SELECT COUNT(*) FROM investments i JOIN users u ON u.id=i.user_id JOIN hotels h ON h.id=i.hotel_id $w");
$total->execute($params); $total = (int)$total->fetchColumn();
$pg = paginate($total, 15, $page);

$stmt = db()->prepare("SELECT i.*, u.first_name, u.last_name, u.email, h.name AS hotel_name, h.expected_roi
    FROM investments i JOIN users u ON u.id=i.user_id JOIN hotels h ON h.id=i.hotel_id
    $w ORDER BY i.created_at DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$stmt->execute($params);
$investments = $stmt->fetchAll();

$totals = db()->query("SELECT
    SUM(payment_status='pending') AS pending, SUM(payment_status='paid') AS paid,
    COALESCE(SUM(CASE WHEN payment_status='paid' THEN total_amount END),0) AS paid_amount,
    COALESCE(SUM(CASE WHEN payment_status='pending' THEN total_amount END),0) AS pending_amount
    FROM investments")->fetch();

$pageTitle = 'Investments'; $activeMenu = 'investments';
require 'includes/header.php';
?>
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr)">
  <div class="stat-card-admin"><div><div class="stat-card-label">Awaiting payment</div><div class="stat-card-value"><?= (int)$totals['pending'] ?></div></div></div>
  <div class="stat-card-admin"><div><div class="stat-card-label">Pending amount</div><div class="stat-card-value"><?= shortPrice((float)$totals['pending_amount']) ?></div></div></div>
  <div class="stat-card-admin"><div><div class="stat-card-label">Confirmed</div><div class="stat-card-value"><?= (int)$totals['paid'] ?></div></div></div>
  <div class="stat-card-admin"><div><div class="stat-card-label">Collected</div><div class="stat-card-value"><?= shortPrice((float)$totals['paid_amount']) ?></div></div></div>
</div>

<div class="table-card">
  <div class="table-header">
    <div class="table-title">Investments (<?= $total ?>)</div>
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap">
      <select name="status" class="form-input-admin form-select-admin" style="width:auto" onchange="this.form.submit()">
        <option value="">All statuses</option>
        <?php foreach (['pending','paid','failed','refunded'] as $s): ?><option value="<?= $s ?>" <?= $statusF === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
      </select>
      <div class="search-wrap"><input type="text" name="q" class="table-search" placeholder="Name, hotel or reference" value="<?= e($search) ?>"></div>
      <button type="submit" class="btn-admin btn-primary-admin btn-sm-admin">Search</button>
      <?php if ($search || $statusF): ?><a href="investments.php" class="btn-admin btn-outline-admin btn-sm-admin">Clear</a><?php endif; ?>
    </form>
  </div>
  <div style="overflow-x:auto"><table>
    <thead><tr><th>Reference</th><th>Investor</th><th>Hotel</th><th>Shares</th><th>Amount</th><th>Method</th><th>Date</th><th>Payment status</th></tr></thead>
    <tbody>
      <?php if (!$investments): ?>
        <tr><td colspan="8" class="empty-table">No investments match.</td></tr>
      <?php else: foreach ($investments as $inv): ?>
        <tr>
          <td class="td-sub" style="font-family:monospace"><?= e($inv['reference']) ?></td>
          <td><div class="td-name"><?= e($inv['first_name'] . ' ' . $inv['last_name']) ?></div><div class="td-sub"><?= e($inv['email']) ?></div></td>
          <td><div class="td-name"><?= e($inv['hotel_name']) ?></div><div class="td-sub"><?= (float)$inv['expected_roi'] ?>% expected</div></td>
          <td><?= number_format((int)$inv['shares']) ?></td>
          <td><strong><?= formatPrice((float)$inv['total_amount']) ?></strong></td>
          <td><?= e($inv['payment_method']) ?></td>
          <td class="td-sub"><?= date('j M Y', strtotime($inv['created_at'])) ?></td>
          <td>
            <select class="form-input-admin form-select-admin" style="width:auto;padding:6px 30px 6px 10px" onchange="adminPost('investments.php<?= $statusF ? '?status=' . $statusF : '' ?>','status',<?= (int)$inv['id'] ?>,this.value)" aria-label="Payment status">
              <?php foreach (['pending','paid','failed','refunded'] as $s): ?><option value="<?= $s ?>" <?= $inv['payment_status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
            </select>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
  <?php if ($pg['pages'] > 1): ?>
  <div class="pagination">
    <span class="page-info">Showing <?= $pg['offset'] + 1 ?>–<?= min($pg['offset'] + $pg['perPage'], $total) ?> of <?= $total ?></span>
    <?php for ($i = 1; $i <= $pg['pages']; $i++): ?><a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&status=<?= $statusF ?>" class="page-btn <?= $i === $pg['current'] ? 'active' : '' ?>"><?= $i ?></a><?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
<p class="td-sub" style="margin-top:14px">Marking a reservation <strong>failed</strong> or <strong>refunded</strong> returns its shares to the hotel automatically. Unpaid reservations are released after <?= RESERVE_HOURS ?> hours.</p>
<?php require 'includes/footer.php'; ?>
