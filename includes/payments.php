<?php
// includes/payments.php – SSLCommerz (sandbox or live) for property-visit booking fees.
//
// .env:
//   SSLCZ_STORE_ID=...        SSLCZ_STORE_PASS=...      (from developer.sslcommerz.com → sandbox store)
//   SSLCZ_SANDBOX=1           1 = sandbox (test cards, no real money), 0 = live
//   BOOKING_FEE=500           visit booking fee in BDT
//   PAYMENT_DEMO=1            when no SSLCommerz keys are set: use the built-in demo checkout (default 1)
//
// A payment is marked paid ONLY after the server has asked SSLCommerz's validation API about the val_id
// and the answer matches our transaction id, amount and currency. What the browser posts back is never trusted.

function booking_fee(): float {
    $fee = (float)env('BOOKING_FEE', '500');
    return $fee > 0 ? round($fee, 2) : 500.0;
}

function sslcz_configured(): bool { return (string)env('SSLCZ_STORE_ID') !== '' && (string)env('SSLCZ_STORE_PASS') !== ''; }
function sslcz_sandbox(): bool    { return env('SSLCZ_SANDBOX', '1') !== '0'; }
function payment_demo_allowed(): bool { return !sslcz_configured() && env('PAYMENT_DEMO', '1') !== '0'; }
function payments_available(): bool { return sslcz_configured() || payment_demo_allowed(); }

function sslcz_base(): string {
    // SSLCZ_BASE_URL exists only so automated tests can point at a mock server
    $override = rtrim((string)env('SSLCZ_BASE_URL', ''), '/');
    if ($override !== '' && env('APP_ENV', 'production') === 'local') return $override;
    return sslcz_sandbox() ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';
}

/** HTTPS request with certificate checks ON (the old build turned them off). */
function sslcz_http(string $url, ?array $post = null): array {
    if (!function_exists('curl_init')) throw new RuntimeException('The PHP cURL extension is not enabled.');
    $ch = curl_init($url);
    $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10,
             CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_FOLLOWLOCATION => false];
    if ($ca = ca_bundle()) $opts[CURLOPT_CAINFO] = $ca;                    // XAMPP's own bundle when PHP has none configured
    if ($post !== null) { $opts[CURLOPT_POST] = true; $opts[CURLOPT_POSTFIELDS] = http_build_query($post); }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $err  = curl_error($ch);
    $errno = curl_errno($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false) {
        $hint = in_array($errno, [60, 77], true) ? ' – PHP cannot check SSL certificates. Set CURL_CA_BUNDLE in .env (see README).' : '';
        throw new RuntimeException("cURL error $errno: $err$hint");
    }
    $json = json_decode($body, true);
    if (!is_array($json)) throw new RuntimeException("Unexpected reply from SSLCommerz (HTTP $code).");
    return $json;
}

/** Starts a payment session. Returns the gateway URL to send the visitor to. */
function sslcz_start(array $appt, array $user, array $prop): string {
    $ret = abs_url('payment_return.php');
    $res = sslcz_http(sslcz_base() . '/gwprocess/v4/api.php', [
        'store_id'         => env('SSLCZ_STORE_ID'),
        'store_passwd'     => env('SSLCZ_STORE_PASS'),
        'total_amount'     => number_format((float)$appt['amount'], 2, '.', ''),
        'currency'         => 'BDT',
        'tran_id'          => $appt['tran_id'],
        'success_url'      => $ret . '?r=success',
        'fail_url'         => $ret . '?r=fail',
        'cancel_url'       => $ret . '?r=cancel',
        'ipn_url'          => abs_url('payment_ipn.php'),
        'cus_name'         => $appt['visitor_name'],
        'cus_email'        => $user['email'],
        'cus_phone'        => $appt['visitor_phone'],
        'cus_add1'         => $prop['city'] ?: 'Dhaka',
        'cus_city'         => $prop['city'] ?: 'Dhaka',
        'cus_postcode'     => '1000',
        'cus_country'      => 'Bangladesh',
        'shipping_method'  => 'NO',
        'num_of_item'      => 1,
        'product_name'     => 'Property visit booking',
        'product_category' => 'Real estate',
        'product_profile'  => 'non-physical-goods',
        'value_a'          => (string)$appt['id'],
    ]);
    $url = (string)($res['GatewayPageURL'] ?? '');
    $host = parse_url($url, PHP_URL_HOST) ?: '';
    $allowed = parse_url(sslcz_base(), PHP_URL_HOST);
    if (($res['status'] ?? '') !== 'SUCCESS' || $url === '' || ($host !== $allowed && !str_ends_with($host, '.sslcommerz.com'))) {
        throw new RuntimeException('SSLCommerz did not start the payment: ' . ($res['failedreason'] ?? 'no reason given'));
    }
    return $url;
}

/** Asks SSLCommerz whether a val_id is a real, completed payment. */
function sslcz_validate(string $valId): array {
    $q = http_build_query(['val_id' => $valId, 'store_id' => env('SSLCZ_STORE_ID'), 'store_passwd' => env('SSLCZ_STORE_PASS'), 'v' => 1, 'format' => 'json']);
    return sslcz_http(sslcz_base() . '/validator/api/validationserverAPI.php?' . $q);
}

function new_tran_id(): string { return 'HLBD' . date('ymd') . strtoupper(bin2hex(random_bytes(8))); }

/**
 * Marks an appointment paid after validating it. Safe to call twice (success page + IPN).
 * Returns the appointment row (fresh) or null if it doesn't exist.
 */
function payment_confirm(string $tranId, string $valId, string $gateway = 'sslcommerz'): ?array {
    $pdo = db();
    $s = $pdo->prepare('SELECT * FROM appointments WHERE tran_id = ?');
    $s->execute([$tranId]);
    $appt = $s->fetch();
    if (!$appt) return null;
    if ($appt['payment_status'] === 'paid') return $appt;            // already done (IPN came first, or a refresh)

    $bankTran = null; $card = null;
    if ($gateway === 'sslcommerz') {
        if ($valId === '' || !sslcz_configured()) return $appt;
        $v = sslcz_validate($valId);
        $ok = in_array($v['status'] ?? '', ['VALID', 'VALIDATED'], true)
           && hash_equals($tranId, (string)($v['tran_id'] ?? ''))
           && strtoupper((string)($v['currency'] ?? $v['currency_type'] ?? '')) === 'BDT'
           && abs((float)($v['amount'] ?? $v['currency_amount'] ?? 0) - (float)$appt['amount']) < 0.01
           && (sslcz_sandbox() || (string)($v['risk_level'] ?? '0') === '0');
        if (!$ok) {
            error_log("Payment $tranId failed validation: " . json_encode(array_intersect_key($v, array_flip(['status','tran_id','amount','currency','risk_level']))));
            return $appt;
        }
        $bankTran = substr((string)($v['bank_tran_id'] ?? ''), 0, 80) ?: null;
        $card     = substr((string)($v['card_type'] ?? ''), 0, 60) ?: null;
    }

    $pdo->beginTransaction();
    try {
        $l = $pdo->prepare('SELECT * FROM appointments WHERE id = ? FOR UPDATE');
        $l->execute([$appt['id']]);
        $cur = $l->fetch();
        if ($cur['payment_status'] !== 'paid') {
            $invoice = 'INV-' . date('Y') . '-' . str_pad((string)$cur['id'], 6, '0', STR_PAD_LEFT);
            $pdo->prepare("UPDATE appointments SET payment_status = 'paid', gateway = ?, val_id = ?, bank_tran_id = ?, card_type = ?,
                           invoice_no = ?, paid_at = NOW() WHERE id = ?")
                ->execute([$gateway, $valId !== '' ? substr($valId, 0, 80) : null, $bankTran, $card, $invoice, $cur['id']]);
            $pdo->commit();
            $p = $pdo->prepare('SELECT title, user_id FROM properties WHERE id = ?');
            $p->execute([$cur['property_id']]);
            $prop  = $p->fetch();
            $title = mb_strimwidth((string)$prop['title'], 0, 60, '…');
            notify((int)$cur['user_id'], 'payment', 'Visit booked – payment received',
                'Your ' . formatPrice((float)$cur['amount']) . ' booking fee for "' . $title . '" is paid. Invoice ' . $invoice . '.',
                'invoice.php?id=' . (int)$cur['id']);
            // The owner has to know too: they confirm the visit and call the visitor
            $visitor = is_demo_user((int)$prop['user_id']) ? first_name_only($cur['visitor_name']) : $cur['visitor_name'];
            notify((int)$prop['user_id'], 'visit', 'New visit request from ' . $visitor,
                'For "' . $title . '" on ' . date('j M Y', strtotime($cur['visit_date'])) . '. The booking fee is paid. Confirm the visit and agree a time.',
                'payments.php#requests');
        } else {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    $s->execute([$tranId]);
    return $s->fetch() ?: null;
}

/** Changes the visit status of a paid booking and tells the visitor. $a = appointment row with the property title. */
function visit_set_status(array $a, string $new): bool {
    if ($a['payment_status'] !== 'paid' || $a['visit_status'] === $new) return false;
    // Only move on from the status the caller saw, so two people can't overwrite each other
    $u = db()->prepare('UPDATE appointments SET visit_status = ? WHERE id = ? AND visit_status = ?');
    $u->execute([$new, $a['id'], $a['visit_status']]);
    if (!$u->rowCount()) return false;
    $msg = ['confirmed' => 'is confirmed for ' . date('j M Y', strtotime($a['visit_date'])) . '. The owner will call you about the time.',
            'visited' => 'is marked as done. We hope it went well.',
            'cancelled' => 'was cancelled. Contact us about a refund of the booking fee.',
            'requested' => 'is back to waiting for confirmation.'][$new];
    notify((int)$a['user_id'], 'visit', 'Visit ' . $new, 'Your visit to "' . mb_strimwidth($a['title'], 0, 50, '…') . '" ' . $msg, 'payments.php');
    return true;
}

/** Statuses an owner may choose next. */
function visit_owner_steps(string $current): array {
    return ['requested' => ['confirmed' => 'Confirm', 'cancelled' => 'Decline'],
            'confirmed' => ['visited' => 'Mark visited', 'cancelled' => 'Cancel']][$current] ?? [];
}

/** Marks a still-pending payment as failed or cancelled. */
function payment_close(string $tranId, string $status): void {
    if (!in_array($status, ['failed', 'cancelled'], true)) return;
    db()->prepare("UPDATE appointments SET payment_status = ? WHERE tran_id = ? AND payment_status = 'pending'")->execute([$status, $tranId]);
}
