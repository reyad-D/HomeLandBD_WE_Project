<?php
// includes/records.php – the shared demo account, records that must be kept, and share reservations

// ---------- Public demo account ----------
// Its password is on the sign-in page, so the account is read-only and never shows other people's contact details.
function demo_email(): string { return strtolower((string)env('DEMO_EMAIL', 'demo@homelandbd.com')); }

function is_demo_user(?int $userId = null): bool {
    if ($userId === null) return strtolower((string)(currentUser()['email'] ?? '')) === demo_email();
    static $cache = [];
    if (!isset($cache[$userId])) {
        $s = db()->prepare('SELECT email FROM users WHERE id = ?');
        $s->execute([$userId]);
        $cache[$userId] = strtolower((string)$s->fetchColumn()) === demo_email();
    }
    return $cache[$userId];
}

/** Call at the top of a POST handler that changes the account or its listings. */
function deny_demo(string $back): void {
    if (!is_demo_user()) return;
    flash('error', 'The demo account is read-only. Create a free account to try this.');
    redirect($back);
}

function demo_notice(): string {
    return is_demo_user()
        ? '<div class="notice notice-info">' . icon('info', 18) . '<span>You\'re using the shared demo account. It is read-only, and visitors\' contact details are hidden.</span></div>'
        : '';
}

/** First name only, for places anyone can see. */
function first_name_only(string $name): string { return explode(' ', trim($name))[0]; }

// ---------- Records that must survive a delete ----------
// Paid bookings are kept, and so are gateway payments started in the last day (the confirmation may still arrive).
const KEEP_VISIT_SQL = "(a.payment_status = 'paid' OR (a.payment_status = 'pending' AND a.gateway = 'sslcommerz' AND a.created_at > NOW() - INTERVAL 1 DAY))";

function property_has_records(int $propertyId): bool {
    $s = db()->prepare('SELECT 1 FROM appointments a WHERE a.property_id = ? AND ' . KEEP_VISIT_SQL . ' LIMIT 1');
    $s->execute([$propertyId]);
    return (bool)$s->fetchColumn();
}

/** True when the user paid for something, or when someone paid to visit one of the user's listings. */
function user_has_records(int $userId): bool {
    $s = db()->prepare('SELECT 1 FROM appointments a JOIN properties p ON p.id = a.property_id
                        WHERE (a.user_id = ? OR p.user_id = ?) AND ' . KEEP_VISIT_SQL . ' LIMIT 1');
    $s->execute([$userId, $userId]);
    if ($s->fetchColumn()) return true;
    $i = db()->prepare("SELECT 1 FROM investments WHERE user_id = ? AND payment_status IN ('paid','refunded') LIMIT 1");
    $i->execute([$userId]);
    return (bool)$i->fetchColumn();
}

/** True once updates 005 ('archived' status) and 006 (removed_by_admin) are both applied. */
function can_archive(): bool {
    static $ok = null;
    return $ok ??= str_contains((string)db()->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'status'")->fetchColumn(), 'archived')
        && (bool)db()->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'removed_by_admin'")->fetchColumn();
}

/** Deletes a listing, or archives it when it has payment records. Returns 'deleted', 'archived' or 'kept'. */
function remove_property(int $id, bool $byAdmin = false): string {
    $s = db()->prepare('SELECT image FROM properties WHERE id = ?');
    $s->execute([$id]);
    $image = $s->fetchColumn() ?: null;
    if (property_has_records($id)) {
        if (!can_archive()) return 'kept';
        db()->prepare("UPDATE properties SET status = 'archived', removed_by_admin = GREATEST(removed_by_admin, ?) WHERE id = ?")->execute([(int)$byAdmin, $id]);
        return 'archived';
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE a FROM appointments a WHERE a.property_id = ? AND NOT ' . KEEP_VISIT_SQL)->execute([$id]);
        $pdo->prepare('DELETE FROM properties WHERE id = ?')->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    delete_uploaded_image($image);
    return 'deleted';
}

/** Deletes a user and everything they own. Returns false (and changes nothing) when payment records must be kept. */
function remove_user(int $id): bool {
    if (user_has_records($id)) return false;
    $f = db()->prepare('SELECT image FROM properties WHERE user_id = ? UNION ALL SELECT avatar FROM users WHERE id = ?');
    $f->execute([$id, $id]);
    $files = $f->fetchAll(PDO::FETCH_COLUMN);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Shares held by unpaid reservations go back to the hotels before the rows disappear
        $r = $pdo->prepare("SELECT id FROM investments WHERE user_id = ? AND payment_status = 'pending'");
        $r->execute([$id]);
        foreach ($r->fetchAll(PDO::FETCH_COLUMN) as $inv) release_reservation((int)$inv);
        $pdo->prepare('DELETE a FROM appointments a JOIN properties p ON p.id = a.property_id
                       WHERE (a.user_id = ? OR p.user_id = ?) AND NOT ' . KEEP_VISIT_SQL)->execute([$id, $id]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    foreach ($files as $file) delete_uploaded_image($file ?: null);
    return true;
}

// ---------- Hotel share reservations ----------
const RESERVE_HOURS      = 48;   // unpaid reservations are released after this
const RESERVE_HOURS_DEMO = 1;    // shorter for the public demo account
const RESERVE_MAX_OPEN   = 3;    // unpaid reservations one person can hold at a time
const RESERVE_MAX_DEMO   = 50;   // unpaid shares the whole demo account can hold, across all hotels

function reservations_can_expire(): bool {
    static $ok = null;
    return $ok ??= (bool)db()->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'investments' AND COLUMN_NAME = 'expires_at'")->fetchColumn();
}

/** Marks one pending reservation as failed and returns its shares. Must run inside a transaction. */
function release_reservation(int $id, bool $onlyIfExpired = false): ?array {
    $s = db()->prepare("SELECT * FROM investments WHERE id = ? AND payment_status = 'pending'" . ($onlyIfExpired ? ' AND expires_at < NOW()' : '') . ' FOR UPDATE');
    $s->execute([$id]);
    $inv = $s->fetch();
    if (!$inv) return null;
    db()->prepare("UPDATE investments SET payment_status = 'failed' WHERE id = ?")->execute([$id]);
    db()->prepare('UPDATE hotels SET sold_shares = GREATEST(0, CAST(sold_shares AS SIGNED) - ?) WHERE id = ?')->execute([$inv['shares'], $inv['hotel_id']]);
    return $inv;
}

/** Releases every reservation past its deadline. Runs when a page that shows shares is opened, so no cron job is needed. */
function release_expired_reservations(): void {
    if (!reservations_can_expire()) return;
    $pdo = db();
    $ids = $pdo->query("SELECT id FROM investments WHERE payment_status = 'pending' AND expires_at < NOW() LIMIT 50")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $id) {
        try {
            $pdo->beginTransaction();
            $inv = release_reservation((int)$id, true);
            $pdo->commit();
            if ($inv) notify((int)$inv['user_id'], 'investment', 'Reservation ' . $inv['reference'] . ' expired',
                'We didn\'t receive a payment in time, so the ' . (int)$inv['shares'] . ' shares were released. You can reserve again if shares are left.', 'profile.php#investments');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Releasing reservation ' . $id . ' failed: ' . $e->getMessage());
        }
    }
}
