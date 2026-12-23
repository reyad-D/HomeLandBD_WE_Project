<?php
// admin/audit.php – admin activity (hash-chained) + database change log (triggers)
require '../config.php'; require 'admin_config.php'; requireSuperadmin(); requireSudo();

$tab  = ($_GET['tab'] ?? 'activity') === 'db' ? 'db' : 'activity';
$q    = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per  = 30;

[$chainOk, $chainRows, $chainBad] = column_exists('audit_log', 'row_hash') ? audit_verify() : [null, 0, null];
$hasDcl = table_exists('db_change_log');

if ($tab === 'activity') {
    $w = $q ? 'WHERE l.action LIKE ? OR l.target LIKE ? OR l.ip LIKE ? OR a.email LIKE ?' : '';
    $p = $q ? array_fill(0, 4, "%$q%") : [];
    $c = db()->prepare("SELECT COUNT(*) FROM audit_log l LEFT JOIN admin_users a ON a.id = l.admin_id $w"); $c->execute($p);
    $pg = paginate((int)$c->fetchColumn(), $per, $page);
    $cols = column_exists('audit_log', 'details') ? 'l.details,' : 'NULL AS details,';
    $s = db()->prepare("SELECT l.id, l.action, l.target, $cols l.ip, l.created_at, a.name, a.email FROM audit_log l LEFT JOIN admin_users a ON a.id = l.admin_id $w ORDER BY l.id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
    $s->execute($p); $rows = $s->fetchAll();
} elseif ($hasDcl) {
    $w = $q ? 'WHERE table_name LIKE ? OR summary LIKE ? OR db_user LIKE ?' : '';
    $p = $q ? array_fill(0, 3, "%$q%") : [];
    $c = db()->prepare("SELECT COUNT(*) FROM db_change_log $w"); $c->execute($p);
    $pg = paginate((int)$c->fetchColumn(), $per, $page);
    $s = db()->prepare("SELECT * FROM db_change_log $w ORDER BY id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
    $s->execute($p); $rows = $s->fetchAll();
} else { $rows = []; $pg = paginate(0, $per, 1); }

$danger = ['login_failed', '2fa_failed', 'sudo_failed', 'denied', 'login_blocked', 'delete', '2fa_disabled', 'recovery_code_used'];
$appUser = strtolower((string)db()->query('SELECT USER()')->fetchColumn());

$pageTitle = 'Audit log'; $activeMenu = 'audit';
require 'includes/header.php';
?>
<div class="integrity <?= $chainOk === false ? 'bad' : 'good' ?>">
  <?php if ($chainOk === null): ?>
    <strong>Integrity check unavailable.</strong> Apply database update 003 in the Security Center.
  <?php elseif ($chainOk): ?>
    <strong>Log intact.</strong> <?= number_format($chainRows) ?> entries verified – each is sealed with a SHA-256 hash of the one before it, and the database refuses edits or deletions.
  <?php else: ?>
    <strong>Tampering detected at entry #<?= (int)$chainBad ?>.</strong> A log row was changed or removed outside the application. Investigate database access immediately.
  <?php endif; ?>
</div>

<div class="table-card">
  <div class="table-header">
    <div class="tab-row">
      <a href="?tab=activity" class="<?= $tab === 'activity' ? 'active' : '' ?>">Admin activity</a>
      <a href="?tab=db" class="<?= $tab === 'db' ? 'active' : '' ?>">Database changes</a>
    </div>
    <form method="get" style="display:flex;gap:8px"><input type="hidden" name="tab" value="<?= $tab ?>">
      <div class="search-wrap"><input class="table-search" name="q" value="<?= e($q) ?>" placeholder="<?= $tab === 'db' ? 'Table, change or DB user' : 'Action, admin, IP' ?>"></div>
      <button class="btn-admin btn-primary-admin btn-sm-admin">Filter</button></form>
  </div>
  <div style="overflow-x:auto"><table>
    <?php if ($tab === 'activity'): ?>
      <thead><tr><th>#</th><th>When</th><th>Admin</th><th>Action</th><th>Target</th><th>Details</th><th>IP</th></tr></thead><tbody>
      <?php if (!$rows): ?><tr><td colspan="7" class="empty-table">Nothing logged yet.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= in_array($r['action'], $danger, true) ? 'row-alert' : '' ?>">
          <td class="td-sub"><?= (int)$r['id'] ?></td>
          <td class="td-sub"><?= date('j M, g:i:s a', strtotime($r['created_at'])) ?></td>
          <td><?= $r['email'] ? '<div class="td-name">' . e($r['name']) . '</div><div class="td-sub">' . e($r['email']) . '</div>' : '<span class="td-sub">—</span>' ?></td>
          <td><span class="badge badge-<?= in_array($r['action'], $danger, true) ? 'red' : 'gray' ?>"><?= e(str_replace('_', ' ', $r['action'])) ?></span></td>
          <td class="td-sub"><?= e($r['target'] ?? '') ?></td>
          <td class="td-sub" style="max-width:280px"><?= e(mb_strimwidth((string)$r['details'], 0, 90, '…')) ?></td>
          <td class="td-sub" style="font-family:monospace"><?= e($r['ip']) ?></td>
        </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <thead><tr><th>#</th><th>When</th><th>Table</th><th>Change</th><th>Row</th><th>Made by (DB user)</th></tr></thead><tbody>
      <?php if (!$hasDcl): ?><tr><td colspan="6" class="empty-table">Apply database update 003 to start recording database changes.</td></tr>
      <?php elseif (!$rows): ?><tr><td colspan="6" class="empty-table">No changes recorded yet.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): $outside = strtolower(explode('@', $r['db_user'])[0]) !== strtolower(explode('@', $appUser)[0]); ?>
        <tr class="<?= $outside ? 'row-alert' : '' ?>">
          <td class="td-sub"><?= (int)$r['id'] ?></td>
          <td class="td-sub"><?= date('j M, g:i:s a', strtotime($r['changed_at'])) ?></td>
          <td><span class="badge badge-blue"><?= e($r['table_name']) ?></span></td>
          <td><span class="badge badge-<?= $r['op'] === 'DELETE' ? 'red' : 'gray' ?>"><?= e($r['op']) ?></span> <span class="td-sub"><?= e($r['summary']) ?></span></td>
          <td class="td-sub"><?= (int)$r['row_id'] ?></td>
          <td class="td-sub" style="font-family:monospace"><?= e($r['db_user']) ?><?= $outside ? ' <span class="badge badge-red">outside app</span>' : '' ?></td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
  </table></div>
  <?php if ($pg['pages'] > 1): ?><div class="pagination"><span class="page-info"><?= number_format($pg['total']) ?> entries</span>
    <?php for ($i = max(1, $pg['current'] - 4); $i <= min($pg['pages'], $pg['current'] + 4); $i++): ?><a class="page-btn <?= $i === $pg['current'] ? 'active' : '' ?>" href="?tab=<?= $tab ?>&q=<?= urlencode($q) ?>&page=<?= $i ?>"><?= $i ?></a><?php endfor; ?></div><?php endif; ?>
</div>
<p class="td-sub">Rows marked red are failed sign-ins, denied actions, deletions – or database changes made by a different MySQL user than the website (for example someone editing in phpMyAdmin).</p>
<?php require 'includes/footer.php'; ?>
