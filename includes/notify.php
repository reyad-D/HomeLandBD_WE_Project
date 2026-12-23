<?php
// includes/notify.php – in-app notifications (bell in the header)

function notify(int $userId, string $type, string $title, string $message, string $link = ''): void {
    try {
        db()->prepare('INSERT INTO notifications (user_id, type, title, message, link) VALUES (?, ?, ?, ?, ?)')
            ->execute([$userId, mb_substr($type, 0, 40), mb_substr($title, 0, 160), mb_substr($message, 0, 500), $link !== '' ? mb_substr($link, 0, 255) : null]);
    } catch (Throwable $e) {
        error_log('notify failed: ' . $e->getMessage());   // never break the page over a notification
    }
}

function unread_notifications(int $userId): int {
    static $cache = [];
    if (!isset($cache[$userId])) {
        try {
            $s = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
            $s->execute([$userId]);
            $cache[$userId] = (int)$s->fetchColumn();
        } catch (Throwable) { $cache[$userId] = 0; }   // table missing before update 004
    }
    return $cache[$userId];
}
