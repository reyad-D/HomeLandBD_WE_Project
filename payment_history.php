<?php
require 'config.php';
requireLogin();

$page    = max(1,(int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page-1)*$perPage;

$total = db()->prepare("SELECT COUNT(*) FROM appointments WHERE user_id=?");
$total->execute([$_SESSION['user_id']]); $total = (int)$total->fetchColumn();
$pages = ceil($total / $perPage);

$stmt = db()->prepare("
    SELECT a.*, p.title AS prop_title, p.city, p.state, p.image AS prop_image
    FROM appointments a
    JOIN properties p ON p.id = a.property_id
    WHERE a.user_id = ?
    ORDER BY a.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$_SESSION['user_id'], $perPage, $offset]);
$appointments = $stmt->fetchAll();

$pageTitle  = 'Payment History';
$activePage = '';
require 'includes/header.php';
?>

<div class="page-header">
  <button class="back-btn" onclick="history.back()">←</button>
  <div>
    <div class="page-title">💳 Payment History</div>
    <div class="page-sub">Your appointment bookings and payment records</div>
  </div>
</div>

<main class="main-content">

  <?php $flash = flash('success'); if ($flash): ?>
    <div style="background:#f0fdf4;border:1.5px solid #86efac;border-radius:8px;padding:12px 16px;margin-bottom:20px;color:#15803d;">✅ <?= e($flash) ?></div>
  <?php endif; ?>

  <?php if (empty($appointments)): ?>
    <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:60px;text-align:center;">
      <div style="font-size:3rem;margin-bottom:16px;">💳</div>
      <div style="font-size:1.1rem;font-weight:700;margin-bottom:8px;">No payments yet</div>
      <div style="font-size:0.85rem;color:var(--gray-500);margin-bottom:20px;">Book an appointment on any property to get started.</div>
      <a href="buy.php" class="btn btn-primary">🏠 Browse Properties</a>
    </div>
  <?php else: ?>

    <!-- SUMMARY CARDS -->
    <?php
      $totals = db()->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(amount),0) as total FROM appointments WHERE user_id=? AND status='completed'");
      $totals->execute([$_SESSION['user_id']]); $totals = $totals->fetch();
      $pending = db()->prepare("SELECT COUNT(*) FROM appointments WHERE user_id=? AND status='pending'");
      $pending->execute([$_SESSION['user_id']]); $pending = $pending->fetchColumn();
    ?>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:24px;">
      <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:18px;text-align:center;">
        <div style="font-size:1.5rem;margin-bottom:4px;">✅</div>
        <div style="font-size:1.4rem;font-weight:800;color:var(--primary);"><?= $totals['cnt'] ?></div>
        <div style="font-size:0.78rem;color:var(--gray-500);">Completed</div>
      </div>
      <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:18px;text-align:center;">
        <div style="font-size:1.5rem;margin-bottom:4px;">💰</div>
        <div style="font-size:1.4rem;font-weight:800;color:var(--primary);">৳<?= number_format($totals['total'], 0) ?></div>
        <div style="font-size:0.78rem;color:var(--gray-500);">Total Paid</div>
      </div>
      <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:18px;text-align:center;">
        <div style="font-size:1.5rem;margin-bottom:4px;">⏳</div>
        <div style="font-size:1.4rem;font-weight:800;color:#b45309;"><?= $pending ?></div>
        <div style="font-size:0.78rem;color:var(--gray-500);">Pending</div>
      </div>
    </div>

    <!-- TABLE -->
    <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);overflow:hidden;">
      <?php foreach ($appointments as $a): ?>
        <?php
          $statusColor = [
            'completed' => ['bg'=>'#dcfce7','color'=>'#15803d','label'=>'✅ Completed'],
            'pending'   => ['bg'=>'#fef3c7','color'=>'#b45309','label'=>'⏳ Pending'],
            'failed'    => ['bg'=>'#fee2e2','color'=>'#dc2626','label'=>'❌ Failed'],
            'cancelled' => ['bg'=>'#f3f4f6','color'=>'#6b7280','label'=>'🚫 Cancelled'],
          ][$a['status']] ?? ['bg'=>'#f3f4f6','color'=>'#6b7280','label'=>ucfirst($a['status'])];
        ?>
        <div style="display:grid;grid-template-columns:60px 1fr auto;gap:14px;align-items:center;padding:16px 20px;border-bottom:1px solid var(--gray-100);">
          <!-- Property thumbnail -->
          <img src="<?= e($a['prop_image'] ?? '') ?>"
               style="width:56px;height:44px;object-fit:cover;border-radius:8px;flex-shrink:0;"
               onerror="this.src='https://images.unsplash.com/photo-1570129477492-45c003edd2be?w=200&q=60'" />
          <!-- Info -->
          <div>
            <div style="font-weight:700;font-size:0.9rem;margin-bottom:2px;"><?= e($a['prop_title']) ?></div>
            <div style="font-size:0.78rem;color:var(--gray-500);">📍 <?= e($a['city'].', '.$a['state']) ?></div>
            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:4px;">
              <span style="font-size:0.75rem;color:var(--gray-400);">🆔 <?= e($a['invoice_no']) ?></span>
              <span style="font-size:0.75rem;color:var(--gray-400);">📅 Visit: <?= $a['visit_date'] ? date('d M Y', strtotime($a['visit_date'])) : 'TBD' ?></span>
              <span style="font-size:0.75rem;color:var(--gray-400);">🕐 <?= date('d M Y', strtotime($a['created_at'])) ?></span>
            </div>
          </div>
          <!-- Right side: amount + status + action -->
          <div style="text-align:right;min-width:120px;">
            <div style="font-weight:800;font-size:1rem;color:var(--primary);margin-bottom:4px;">৳<?= number_format($a['amount'], 0) ?></div>
            <span style="background:<?= $statusColor['bg'] ?>;color:<?= $statusColor['color'] ?>;font-size:0.72rem;font-weight:700;padding:3px 8px;border-radius:20px;display:inline-block;margin-bottom:6px;">
              <?= $statusColor['label'] ?>
            </span>
            <?php if ($a['status'] === 'completed'): ?>
              <div>
                <a href="invoice_pdf.php?id=<?= $a['id'] ?>"
                   style="font-size:0.78rem;color:var(--primary);font-weight:600;text-decoration:none;"
                   target="_blank">📄 Invoice</a>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- PAGINATION -->
    <?php if ($pages > 1): ?>
    <div style="display:flex;justify-content:center;gap:8px;margin-top:20px;">
      <?php for ($i=1; $i<=$pages; $i++): ?>
        <a href="?page=<?= $i ?>" style="width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:8px;text-decoration:none;font-weight:700;font-size:0.85rem;
          <?= $i===$page ? 'background:var(--primary);color:white;' : 'background:white;border:1.5px solid var(--gray-200);color:var(--gray-600);' ?>">
          <?= $i ?>
        </a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>

  <?php endif; ?>
</main>

<footer class="footer">© <?= date('Y') ?> HomeLandBD. All rights reserved.</footer>
<div id="toast" class="toast"></div>
<script src="app.js"></script>
</body></html>
