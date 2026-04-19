<?php
require 'config.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];

// Mark all as read
if (isset($_GET['mark_all'])) {
    db()->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$userId]);
    redirect('notifications.php');
}

// Mark single as read
if (isset($_GET['read']) && isset($_GET['link'])) {
    db()->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")
       ->execute([(int)$_GET['read'], $userId]);
    $link = $_GET['link'];
    redirect($link ?: 'notifications.php');
}

// Delete single
if (isset($_GET['delete'])) {
    db()->prepare("DELETE FROM notifications WHERE id=? AND user_id=?")->execute([(int)$_GET['delete'], $userId]);
    redirect('notifications.php');
}

// Fetch all notifications
$notifs = db()->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$notifs->execute([$userId]);
$notifs = $notifs->fetchAll();

$unread = array_filter($notifs, fn($n) => !$n['is_read']);

$pageTitle  = 'Notifications';
$activePage = 'notifications';
require 'includes/header.php';
?>

<style>
.notif-wrap { max-width: 720px; margin: 0 auto; padding: 28px 20px 60px; }
.notif-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
.notif-header h1 { font-size:1.4rem; font-weight:800; color:#1a1a2e; display:flex; align-items:center; gap:10px; }
.notif-badge { background:#ef4444; color:#fff; font-size:.72rem; font-weight:800; padding:3px 9px; border-radius:20px; }
.notif-mark-all { font-size:.84rem; color:#0d9f6e; font-weight:600; text-decoration:none; }
.notif-mark-all:hover { text-decoration:underline; }

.notif-empty { text-align:center; padding:60px 20px; color:#9ca3af; }
.notif-empty .icon { font-size:3.5rem; margin-bottom:14px; }

.notif-item {
  background:#fff; border-radius:12px;
  box-shadow:0 2px 8px rgba(0,0,0,.06);
  padding:16px 18px; margin-bottom:10px;
  display:flex; gap:14px; align-items:flex-start;
  border-left:4px solid transparent;
  transition:box-shadow .15s;
}
.notif-item.unread { border-left-color:#0d9f6e; background:#fafffe; }
.notif-item:hover  { box-shadow:0 4px 16px rgba(0,0,0,.1); }

.notif-icon-wrap {
  width:42px; height:42px; border-radius:50%;
  display:flex; align-items:center; justify-content:center;
  flex-shrink:0; font-size:1.2rem;
}
.notif-icon-wrap.green  { background:#d1fae5; }
.notif-icon-wrap.red    { background:#fee2e2; }
.notif-icon-wrap.blue   { background:#dbeafe; }
.notif-icon-wrap.purple { background:#ede9fe; }
.notif-icon-wrap.gray   { background:#f3f4f6; }

.notif-body { flex:1; min-width:0; }
.notif-title { font-size:.9rem; font-weight:700; color:#1a1a2e; margin-bottom:4px; }
.notif-msg   { font-size:.82rem; color:#6b7280; line-height:1.55; margin-bottom:6px; }
.notif-time  { font-size:.74rem; color:#9ca3af; }
.notif-item.unread .notif-title { color:#0d9f6e; }

.notif-actions { display:flex; flex-direction:column; gap:5px; align-items:flex-end; flex-shrink:0; }
.notif-btn {
  font-size:.74rem; padding:4px 10px; border-radius:6px;
  text-decoration:none; border:none; cursor:pointer;
  font-family:inherit; white-space:nowrap;
}
.notif-btn-view   { background:#f0fdf4; color:#0d9f6e; }
.notif-btn-delete { background:#fef2f2; color:#dc2626; }
.notif-btn-view:hover   { background:#dcfce7; }
.notif-btn-delete:hover { background:#fee2e2; }

.unread-dot { width:8px; height:8px; border-radius:50%; background:#0d9f6e; flex-shrink:0; margin-top:6px; }
</style>

<div class="notif-wrap">
  <div class="notif-header">
    <h1>
      <img src="/realestate/assets/icons/bell.svg" style="width:24px;height:24px;" alt="Notifications" />
      Notifications
      <?php if (count($unread) > 0): ?>
        <span class="notif-badge"><?= count($unread) ?> new</span>
      <?php endif; ?>
    </h1>
    <?php if (!empty($notifs)): ?>
      <a href="notifications.php?mark_all=1" class="notif-mark-all">Mark all as read</a>
    <?php endif; ?>
  </div>

  <?php if (empty($notifs)): ?>
    <div class="notif-empty">
      <div class="icon">
        <img src="/realestate/assets/icons/bell.svg" style="width:56px;height:56px;opacity:.3;" alt="" />
      </div>
      <p style="font-size:.95rem;font-weight:600;margin-bottom:6px;">No notifications yet</p>
      <p style="font-size:.84rem;">When an admin approves or updates your requests, you'll see notifications here.</p>
    </div>
  <?php else: ?>

    <?php
    $typeConfig = [
      'booking_confirmed' => ['icon'=>'check',   'color'=>'green'],
      'booking_cancelled' => ['icon'=>'close',   'color'=>'red'],
      'booking_completed' => ['icon'=>'check',   'color'=>'purple'],
      'dev_approved'      => ['icon'=>'check',   'color'=>'green'],
      'dev_rejected'      => ['icon'=>'close',   'color'=>'red'],
      'default'           => ['icon'=>'bell',    'color'=>'blue'],
    ];
    foreach ($notifs as $n):
      $cfg = $typeConfig[$n['type']] ?? $typeConfig['default'];
      $timeAgo = function($ts) {
        $diff = time() - strtotime($ts);
        if ($diff < 60)     return 'Just now';
        if ($diff < 3600)   return floor($diff/60)   . 'm ago';
        if ($diff < 86400)  return floor($diff/3600)  . 'h ago';
        if ($diff < 604800) return floor($diff/86400) . 'd ago';
        return date('M j, Y', strtotime($ts));
      };
    ?>
    <div class="notif-item <?= !$n['is_read'] ? 'unread' : '' ?>">
      <div class="notif-icon-wrap <?= $cfg['color'] ?>">
        <img src="/realestate/assets/icons/<?= $cfg['icon'] ?>.svg" style="width:22px;height:22px;" alt="" />
      </div>
      <div class="notif-body">
        <div class="notif-title"><?= e($n['title']) ?></div>
        <div class="notif-msg"><?= e($n['message']) ?></div>
        <div class="notif-time"><?= $timeAgo($n['created_at']) ?> · <?= date('M j, Y g:i A', strtotime($n['created_at'])) ?></div>
      </div>
      <div class="notif-actions">
        <?php if (!$n['is_read']): ?>
          <div class="unread-dot"></div>
        <?php endif; ?>
        <?php if ($n['link']): ?>
          <a href="notifications.php?read=<?= $n['id'] ?>&link=<?= urlencode($n['link']) ?>"
             class="notif-btn notif-btn-view">View →</a>
        <?php else: ?>
          <a href="notifications.php?read=<?= $n['id'] ?>&link="
             class="notif-btn notif-btn-view" onclick="event.preventDefault();fetch('notifications.php?read=<?= $n['id'] ?>&link=')">Mark read</a>
        <?php endif; ?>
        <a href="notifications.php?delete=<?= $n['id'] ?>"
           class="notif-btn notif-btn-delete"
           onclick="return confirm('Delete this notification?')">Delete</a>
      </div>
    </div>
    <?php endforeach; ?>

  <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
