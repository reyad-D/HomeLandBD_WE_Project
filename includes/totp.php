<?php
// includes/totp.php – time-based one-time passwords (RFC 6238), compatible with
// Google Authenticator, Microsoft Authenticator, Authy, 1Password, etc. No libraries.

const TOTP_DIGITS = 6;
const TOTP_PERIOD = 30;

function totp_new_secret(int $bytes = 20): string {
    return base32_encode(random_bytes($bytes));
}

function base32_encode(string $data): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($data) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    $out = '';
    foreach (str_split($bits, 5) as $chunk) $out .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
    return $out;
}

function base32_decode(string $b32): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $b32 = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32));
    $bits = '';
    foreach (str_split($b32) as $c) {
        $v = strpos($alphabet, $c);
        if ($v === false) return '';
        $bits .= str_pad(decbin($v), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) if (strlen($byte) === 8) $out .= chr(bindec($byte));
    return $out;
}

function totp_code(string $secret, int $step): string {
    $key  = base32_decode($secret);
    $hash = hash_hmac('sha1', pack('N*', 0, $step), $key, true);
    $off  = ord($hash[19]) & 0x0f;
    $num  = ((ord($hash[$off]) & 0x7f) << 24) | (ord($hash[$off + 1]) << 16) | (ord($hash[$off + 2]) << 8) | ord($hash[$off + 3]);
    return str_pad((string)($num % (10 ** TOTP_DIGITS)), TOTP_DIGITS, '0', STR_PAD_LEFT);
}

/**
 * Verifies a code, allowing one step of clock drift either way.
 * Returns the matched time step (store it to block replay), or null.
 */
function totp_verify(string $secret, string $code, ?int $lastUsedStep = null): ?int {
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== TOTP_DIGITS || $secret === '') return null;
    $now = intdiv(time(), TOTP_PERIOD);
    for ($i = -1; $i <= 1; $i++) {
        $step = $now + $i;
        if ($lastUsedStep !== null && $step <= $lastUsedStep) continue;   // a code can only be used once
        if (hash_equals(totp_code($secret, $step), $code)) return $step;
    }
    return null;
}

function totp_uri(string $secret, string $account, string $issuer = 'HomeLandBD Admin'): string {
    return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account)
         . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer) . '&digits=' . TOTP_DIGITS . '&period=' . TOTP_PERIOD;
}

/** One-time recovery codes: shown once, stored only as hashes. */
function totp_recovery_codes(int $n = 8): array {
    $codes = [];
    for ($i = 0; $i < $n; $i++) {
        $raw = strtoupper(bin2hex(random_bytes(5)));
        $codes[] = substr($raw, 0, 5) . '-' . substr($raw, 5);
    }
    return $codes;
}
