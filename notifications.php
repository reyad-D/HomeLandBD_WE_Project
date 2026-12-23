<?php
// notifications.php – the user's notifications (payments, visit updates, enquiries, investments…)
require 'config.php';
requireLogin();
$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    $id  = (int)($_POST['id'] ?? 0);
    if ($act === 'read_all') db()->prepare('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL')->execute([$uid]);
    if ($act === 'delete')   db()->prepare('DELETE FROM notifications WHERE id = ? AND user_id = ?')->execute([$id, $uid]);
    if ($act === 'clear')    db()->prepare('DELETE FROM notifications WHERE user_id = ? AND read_at IS NOT NULL')->execute([$uid]);
    if ($act === 'open') {
        $s = db()->prepare('SELECT link FROM notifications WHERE id = ? AND user_id = ?');
        $s->execute([$id, $uid]);
        $link = (string)$s->fetchColumn();
        db()->prepare('UPDATE notifications SET read_at = COALESCE(read_at, NOW()) WHERE id = ? AND user_id = ?')->execute([$id, $uid]);
        // links are stored by our own code; still only allow local relative paths
        redirect($link !== '' && preg_match('~^[a-z_]+\.php(\?[\w=&%.-]*)?(#[\w-]+)?$~i', $link) ? $link : 'notifications.php');
    }
    redirect('notifications.php');
}

$s = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 100');
$s->execute([$uid]);
$rows = $s->fetchAll();
$unread = count(array_filter($rows, fn($n) => !$n['read_at']));
$icons = ['payment' => 'wallet', 'visit' => 'calendar', 'enquiry' => 'message', 'investment' => 'trend', 'dev' => 'crane', 'account' => 'shield'];

$pageTitle = 'Notifications';
require 'includes/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('home.php') ?>">Dashboard</a><?= icon('chev-r', 14) ?><span>Notifications</span></div>
    <h1 data-words>Notifications</h1>
    <p class="lede"><?= $unread ? $unread . ' unread' : 'You\'re all caught up.' ?></p>
  </div>
</section>
<section class="wrap section-sm" style="max-width:860px">
  <?php if ($rows): ?>
    <div class="row between wrap-row" style="margin-bottom:16px;gap:10px">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="btn btn-ghost btn-sm" <?= $unread ? '' : 'disabled' ?>><?= icon('check', 15) ?> Mark all as read</button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-ghost btn-sm"><?= icon('trash', 15) ?> Clear read</button></form>
    </div>
  <?php endif; ?>
  <div class="panel" style="padding:8px 0">
    <?php if (!$rows): ?>
      <p class="muted" style="padding:20px 28px">Nothing here yet. Bookings, replies and investment updates will show up here.</p>
    <?php else: foreach ($rows as $n): ?>
      <div class="notif <?= $n['read_at'] ? '' : 'unread' ?>">
        <span class="notif-ic"><?= icon($icons[$n['type']] ?? 'info', 18) ?></span>
        <form method="post" class="notif-main"><?= csrf_field() ?><input type="hidden" name="action" value="open"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
          <button type="submit" class="notif-btn">
            <strong><?= e($n['title']) ?></strong>
            <span><?= e($n['message']) ?></span>
            <time class="small muted" datetime="<?= e(date('c', strtotime($n['created_at']))) ?>"><?= date('j M Y, g:i a', strtotime($n['created_at'])) ?></time>
          </button>
        </form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
          <button class="icon-btn" aria-label="Delete notification"><?= icon('x', 16) ?></button></form>
      </div>
    <?php endforeach; endif; ?>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
