<?php // admin/inquiries.php – buyer enquiries across all listings
require '../config.php'; require 'admin_config.php'; requireAdmin();

if (($id = admin_action('status')) !== null) {
    $v = in_array($_POST['_val'] ?? '', ['new','contacted','closed'], true) ? $_POST['_val'] : 'new';
    db()->prepare('UPDATE inquiries SET status = ? WHERE id = ?')->execute([$v, $id]);
    flash('success', 'Enquiry updated.');
    redirect('inquiries.php');
}
if (($id = admin_action('delete')) !== null) {
    db()->prepare('DELETE FROM inquiries WHERE id = ?')->execute([$id]);
    flash('success', 'Enquiry deleted.');
    redirect('inquiries.php');
}

$page = max(1, (int)($_GET['page'] ?? 1));
$total = (int)db()->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
$pg = paginate($total, 20, $page);
$rows = db()->query("SELECT i.*, p.title, u.first_name AS owner_first, u.last_name AS owner_last
    FROM inquiries i JOIN properties p ON p.id = i.property_id JOIN users u ON u.id = p.user_id
    ORDER BY i.created_at DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}")->fetchAll();

$pageTitle = 'Enquiries'; $activeMenu = 'inquiries';
require 'includes/header.php';
?>
<div class="table-card">
  <div class="table-header"><div class="table-title">Enquiries (<?= $total ?>)</div></div>
  <div style="overflow-x:auto"><table>
    <thead><tr><th>From</th><th>Property · owner</th><th>Message</th><th>Date</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="6" class="empty-table">No enquiries yet.</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><div class="td-name"><?= e($r['name']) ?></div><div class="td-sub"><?= e($r['email']) ?><?= $r['phone'] ? ' · ' . e($r['phone']) : '' ?></div></td>
          <td><div class="td-name"><a href="<?= url('property-detail.php?id=' . (int)$r['property_id']) ?>" target="_blank"><?= e(mb_strimwidth($r['title'], 0, 40, '…')) ?></a></div><div class="td-sub"><?= e($r['owner_first'] . ' ' . $r['owner_last']) ?></div></td>
          <td style="max-width:360px;font-size:.85rem"><?= e(mb_strimwidth($r['message'], 0, 160, '…')) ?></td>
          <td class="td-sub"><?= date('j M Y, g:i a', strtotime($r['created_at'])) ?></td>
          <td><select class="form-input-admin form-select-admin" style="width:auto;padding:6px 30px 6px 10px" onchange="adminPost('inquiries.php','status',<?= (int)$r['id'] ?>,this.value)" aria-label="Status">
            <?php foreach (['new','contacted','closed'] as $s): ?><option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></td>
          <td><button class="btn-admin btn-danger btn-sm-admin" onclick="confirmDelete('inquiries.php', <?= (int)$r['id'] ?>,'this enquiry')">Delete</button></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
  <?php if ($pg['pages'] > 1): ?><div class="pagination"><?php for ($i = 1; $i <= $pg['pages']; $i++): ?><a href="?page=<?= $i ?>" class="page-btn <?= $i === $pg['current'] ? 'active' : '' ?>"><?= $i ?></a><?php endfor; ?></div><?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
