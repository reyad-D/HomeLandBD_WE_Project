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

$pdo = db();
try {
    $pdo->beginTransaction();
    // Lock the hotel row so two buyers can't take the same shares at once
    $h = $pdo->prepare("SELECT * FROM hotels WHERE id = ? AND status = 'available' FOR UPDATE");
    $h->execute([$hotelId]);
    $hotel = $h->fetch();
    if (!$hotel) { $pdo->rollBack(); json_out(['success' => false, 'message' => 'This hotel is not open for investment.'], 404); }

    $available = (int)$hotel['total_shares'] - (int)$hotel['sold_shares'];
    if ($shares > $available) { $pdo->rollBack(); json_out(['success' => false, 'message' => "Only " . number_format($available) . " shares are left."], 409); }

    $price = (float)$hotel['price_per_share'];
    $total = round($shares * $price, 2);
    $ref   = strtoupper(bin2hex(random_bytes(8)));

    $pdo->prepare('INSERT INTO investments (user_id, hotel_id, shares, price_per_share, total_amount, payment_method, payment_status, reference) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$_SESSION['user_id'], $hotelId, $shares, $price, $total, $method, 'pending', $ref]);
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
]);
