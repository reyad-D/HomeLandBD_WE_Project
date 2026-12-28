<?php
// api/invest.php – reserve hotel shares (transaction-safe, no overselling)
require '../config.php';
require '../includes/api.php';

$b       = api_input();
$hotelId = (int)($b['hotel_id'] ?? 0);
$shares  = (int)($b['shares'] ?? 0);
$methods = ['bKash', 'Nagad', 'Bank Transfer'];
$method  = in_array($b['payment'] ?? '', $methods, true) ? $b['payment'] : null;

if ($shares < 1 || $shares > 1000) json_out(['success' => false, 'message' => 'Choose between 1 and 1,000 shares.'], 422);
if (!$method)                       json_out(['success' => false, 'message' => 'Choose a payment method.'], 422);

release_expired_reservations();

$pdo  = db();
$demo = is_demo_user();
try {
    $pdo->beginTransaction();
    // Lock the hotel row so two buyers can't take the same shares at once
    $h = $pdo->prepare("SELECT * FROM hotels WHERE id = ? AND status = 'available' FOR UPDATE");
    $h->execute([$hotelId]);
    $hotel = $h->fetch();
    if (!$hotel) { $pdo->rollBack(); json_out(['success' => false, 'message' => 'This hotel is not open for investment.'], 404); }

    // Lock the user too, so parallel requests for different hotels can't slip past the limits
    $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE')->execute([$_SESSION['user_id']]);
    if ($demo) {   // shared by everyone: a small total instead of a number of reservations
        $o = $pdo->prepare("SELECT COALESCE(SUM(shares),0) FROM investments WHERE user_id = ? AND payment_status = 'pending'");
        $o->execute([$_SESSION['user_id']]);
        if ((int)$o->fetchColumn() + $shares > RESERVE_MAX_DEMO) { $pdo->rollBack(); json_out(['success' => false, 'message' => 'The demo account can hold ' . RESERVE_MAX_DEMO . ' shares in total. Try fewer, or create a free account.'], 429); }
    } else {
        $o = $pdo->prepare("SELECT COUNT(*) FROM investments WHERE user_id = ? AND payment_status = 'pending'");
        $o->execute([$_SESSION['user_id']]);
        if ((int)$o->fetchColumn() >= RESERVE_MAX_OPEN) { $pdo->rollBack(); json_out(['success' => false, 'message' => 'You already have ' . RESERVE_MAX_OPEN . ' unpaid reservations. Pay for one or wait for it to expire.'], 429); }
    }

    $available = (int)$hotel['total_shares'] - (int)$hotel['sold_shares'];
    if ($shares > $available) { $pdo->rollBack(); json_out(['success' => false, 'message' => "Only " . number_format($available) . " shares are left."], 409); }

    $price = (float)$hotel['price_per_share'];
    $total = round($shares * $price, 2);
    $ref   = strtoupper(bin2hex(random_bytes(8)));

    $pdo->prepare('INSERT INTO investments (user_id, hotel_id, shares, price_per_share, total_amount, payment_method, payment_status, reference) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$_SESSION['user_id'], $hotelId, $shares, $price, $total, $method, 'pending', $ref]);
    $hours = $demo ? RESERVE_HOURS_DEMO : RESERVE_HOURS;
    if (reservations_can_expire()) {
        $pdo->prepare("UPDATE investments SET expires_at = NOW() + INTERVAL $hours HOUR WHERE id = ?")->execute([(int)$pdo->lastInsertId()]);
    }
    $pdo->prepare('UPDATE hotels SET sold_shares = sold_shares + ? WHERE id = ?')->execute([$shares, $hotelId]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Investment failed: ' . $e->getMessage());
    json_out(['success' => false, 'message' => 'Could not complete the reservation. Please try again.'], 500);
}

json_out([
    'success'   => true,
    'reference' => $ref,
    'shares'    => $shares,
    'total'     => formatPrice($total),
    'hotel'     => $hotel['name'],
    'method'    => $method,
    'hours'     => $hours,
]);
