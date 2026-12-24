<?php
// includes/otp.php – 6-digit email codes for account verification and password reset.
// Codes are stored only as an HMAC (keyed with APP_KEY), expire after 10 minutes,
// allow 5 tries, and only the newest code for a purpose is valid.

const OTP_TTL_MIN      = 10;
const OTP_MAX_TRIES    = 5;
const OTP_RESEND_SEC   = 60;     // wait between sends
const OTP_MAX_PER_HOUR = 5;

function otp_hash(int $userId, string $purpose, string $code): string {
    return hash_hmac('sha256', "$userId|$purpose|$code", app_key());
}

/** Email verification is required when real email works, or locally (codes then go to storage/mail.log). */
function email_verification_required(): bool {
    $v = env('REQUIRE_EMAIL_VERIFICATION');
    if ($v !== null && $v !== '') return $v === '1' || strtolower($v) === 'true';
    return mail_configured() || env('APP_ENV', 'production') === 'local';
}

/** Seconds the user must wait before another code can be sent (0 = can send now). */
function otp_wait_seconds(int $userId, string $purpose): int {
    $s = db()->prepare('SELECT COUNT(*) AS n, MAX(created_at) AS last FROM email_codes
                        WHERE user_id = ? AND purpose = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
    $s->execute([$userId, $purpose]);
    $r = $s->fetch();
    if ((int)$r['n'] >= OTP_MAX_PER_HOUR) {
        $o = db()->prepare('SELECT TIMESTAMPDIFF(SECOND, NOW(), MIN(created_at) + INTERVAL 1 HOUR) FROM email_codes
                            WHERE user_id = ? AND purpose = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
        $o->execute([$userId, $purpose]);
        return max(1, (int)$o->fetchColumn());
    }
    if ($r['last']) {
        $age = (int)db()->query('SELECT TIMESTAMPDIFF(SECOND, ' . db()->quote($r['last']) . ', NOW())')->fetchColumn();
        if ($age < OTP_RESEND_SEC) return OTP_RESEND_SEC - $age;
    }
    return 0;
}

/**
 * Creates and emails a new code. Returns [ok, message, devCode].
 * devCode is filled only in local mode without real email, so the flow can be tested on XAMPP.
 */
function otp_send(array $user, string $purpose): array {
    $uid = (int)$user['id'];
    if ($wait = otp_wait_seconds($uid, $purpose)) {
        return [false, 'Please wait ' . ($wait > 90 ? ceil($wait / 60) . ' minutes' : $wait . ' seconds') . ' before asking for another code.', null];
    }
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    db()->prepare('UPDATE email_codes SET used_at = NOW() WHERE user_id = ? AND purpose = ? AND used_at IS NULL')->execute([$uid, $purpose]);
    db()->prepare('INSERT INTO email_codes (user_id, purpose, code_hash, expires_at, ip) VALUES (?, ?, ?, NOW() + INTERVAL ' . OTP_TTL_MIN . ' MINUTE, ?)')
        ->execute([$uid, $purpose, otp_hash($uid, $purpose, $code), client_ip()]);

    $what = $purpose === 'reset' ? 'reset your password' : 'verify your email address';
    $text = "Hello {$user['first_name']},\n\n"
          . "Your HomeLandBD code to $what is:\n\n    $code\n\n"
          . "It expires in " . OTP_TTL_MIN . " minutes. If you didn't ask for this, you can ignore this email"
          . ($purpose === 'reset' ? " – your password stays the same." : '.') . "\n\n"
          . "— HomeLandBD\n" . (preg_match('#^https?://(localhost|127\.|\[::1\])#', abs_url()) ? '' : abs_url() . "\n") . "\n"
          . "You're getting this because " . ($purpose === 'reset' ? 'a password reset was requested' : 'an account was created')
          . " with this address on HomeLandBD. We only email you about your own account.";
    $sent = send_mail($user['email'], ($purpose === 'reset' ? 'Reset your HomeLandBD password' : 'Verify your HomeLandBD email') . ": code $code", $text);

    $dev = (!mail_configured() && env('APP_ENV', 'production') === 'local') ? $code : null;
    if (!$sent && !$dev) return [false, 'We could not send the email right now. Please try again in a few minutes.', null];
    return [true, 'We sent a 6-digit code to ' . mask_email($user['email']) . '.', $dev];
}

/** Checks a code. Returns null on success, or an error message. */
function otp_check(int $userId, string $purpose, string $code): ?string {
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== 6) return 'Enter the 6-digit code from the email.';
    $s = db()->prepare('SELECT * FROM email_codes WHERE user_id = ? AND purpose = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1');
    $s->execute([$userId, $purpose]);
    $row = $s->fetch();
    if (!$row) return 'That code is no longer valid. Ask for a new one.';
    if ((int)db()->query('SELECT NOW() > ' . db()->quote($row['expires_at']))->fetchColumn()) {   // DB clock, same as when it was created
        return 'That code has expired. Ask for a new one.';
    }
    if ((int)$row['attempts'] >= OTP_MAX_TRIES) return 'Too many wrong tries. Ask for a new code.';
    if (!hash_equals($row['code_hash'], otp_hash($userId, $purpose, $code))) {
        db()->prepare('UPDATE email_codes SET attempts = attempts + 1 WHERE id = ?')->execute([$row['id']]);
        $left = OTP_MAX_TRIES - (int)$row['attempts'] - 1;
        return $left > 0 ? "That code isn't right. $left " . ($left === 1 ? 'try' : 'tries') . ' left.' : 'Too many wrong tries. Ask for a new code.';
    }
    db()->prepare('UPDATE email_codes SET used_at = NOW() WHERE id = ?')->execute([$row['id']]);
    return null;
}

function mask_email(string $email): string {
    [$u, $d] = array_pad(explode('@', $email, 2), 2, '');
    return mb_substr($u, 0, 2) . str_repeat('•', max(1, mb_strlen($u) - 2)) . '@' . $d;
}

// ---------- NID (Bangladesh National ID: 10, 13 or 17 digits) ----------
function nid_normalise(string $nid): string { return preg_replace('/\D/', '', $nid); }
function nid_valid(string $nid): bool { return (bool)preg_match('/^(\d{10}|\d{13}|\d{17})$/', $nid); }
function nid_hash(string $nid): string { return hash_hmac('sha256', 'nid|' . $nid, app_key()); }
function nid_mask(?string $enc): string {
    $n = $enc ? decrypt_secret($enc) : null;
    return $n ? str_repeat('•', max(0, strlen($n) - 4)) . substr($n, -4) : '';
}
