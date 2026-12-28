<?php
// ============================================================
//  config.php – bootstrap: env, database, session, helpers
//  Real credentials live in .env (never commit .env to GitHub)
// ============================================================

declare(strict_types=1);

// ---- Load .env (simple KEY=VALUE parser; works even where putenv() is disabled) ----
$GLOBALS['__env'] = [];
(function () {
    $file = __DIR__ . '/.env';
    if (!is_file($file)) return;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $v = trim(preg_replace('/(^|\s+)#.*$/', '', $v));  // strip inline comments (also when the value is empty)
        $GLOBALS['__env'][$k] = trim($v, "\"'");
    }
})();

function env(string $key, ?string $default = null): ?string {
    $v = $GLOBALS['__env'][$key] ?? getenv($key);
    return ($v === false || $v === null || $v === '') ? $default : (string)$v;
}

define('APP_ENV',    env('APP_ENV', 'production'));
define('APP_DEBUG',  APP_ENV === 'local');
define('DB_HOST',    env('DB_HOST', 'localhost'));
define('DB_PORT',    env('DB_PORT', '3306'));
define('DB_NAME',    env('DB_NAME', 'homelandbd_v2'));
define('DB_USER',    env('DB_USER', 'root'));
define('DB_PASS',    env('DB_PASS', ''));
define('SITE_NAME',  'HomeLandBD');
define('UPLOAD_DIR', __DIR__ . '/uploads/');

// One clock for PHP and MySQL (hosts often run in UTC). Change with APP_TIMEZONE in .env.
date_default_timezone_set((string)(env('APP_TIMEZONE') ?: 'Asia/Dhaka'));

// Base URL path: auto-detected, so the site works in /realestate/ on XAMPP
// and at the domain root on a host. Override with APP_BASE in .env if needed.
(function () {
    $base = env('APP_BASE');
    if ($base === null) {
        $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
        $here    = realpath(__DIR__) ?: __DIR__;
        $base    = ($docRoot && str_starts_with($here, $docRoot))
                 ? str_replace('\\', '/', substr($here, strlen($docRoot))) : '';
    }
    define('BASE_URL', rtrim($base, '/'));
})();

/** Full address (https://host/path) for links that leave the site, e.g. payment return URLs.
 *  Set APP_URL=https://your-site.example in .env on a live server; otherwise it is worked out from the request. */
function abs_url(string $path = ''): string {
    $app = rtrim((string)env('APP_URL', ''), '/');
    if ($app === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
              || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        $host  = preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));   // no header injection
        $app   = ($https ? 'https' : 'http') . '://' . $host . BASE_URL;
    }
    return $app . '/' . ltrim($path, '/');
}
define('UPLOAD_URL', BASE_URL . '/uploads/');

function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}
function asset(string $path): string {
    $file = __DIR__ . '/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return url($path) . '?v=' . $v;
}

// ---- Errors: never show internals to visitors ----
ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);

// ---- Security headers ----
// A fresh random nonce per request: only <script> tags carrying it may run (blocks injected scripts / XSS)
define('CSP_NONCE', rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '='));

/** Content-Security-Policy. Admin pages also allow inline event handlers (onclick=) but still no foreign scripts. */
function send_csp(bool $admin = false): void {
    if (headers_sent()) return;
    $n = CSP_NONCE;
    $formTargets = "'self' https://sandbox.sslcommerz.com https://securepay.sslcommerz.com";
    $mock = (string)env('SSLCZ_BASE_URL', '');      // test-only mock gateway, honoured only when APP_ENV=local
    if ($mock !== '' && env('APP_ENV') === 'local' && preg_match('#^https?://[\w.-]+(:\d+)?#', $mock, $m)) $formTargets .= ' ' . $m[0];
    $policy = [
        "default-src 'self'",
        "script-src 'self' 'nonce-$n' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
        $admin ? "script-src-attr 'unsafe-inline'" : "script-src-attr 'none'",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
        "font-src 'self' https://fonts.gstatic.com",
        "img-src 'self' data: blob: https://images.unsplash.com",
        "frame-src https://maps.google.com https://www.google.com",
        "connect-src 'self'",
        "form-action $formTargets",   // the booking form redirects to the payment gateway
        "frame-ancestors 'self'",
        "base-uri 'self'",
        "object-src 'none'",
    ];
    header('Content-Security-Policy: ' . implode('; ', $policy));
}

if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    if ($isHttps) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    send_csp(str_contains(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/admin/'));
}

// ---- PDO connection (singleton) ----
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            $pdo->exec("SET time_zone = '" . date('P') . "'");   // NOW() matches PHP's date()
        } catch (PDOException $e) {
            error_log('DB connection failed: ' . $e->getMessage());
            http_response_code(503);
            exit(APP_DEBUG ? 'Database connection failed: ' . htmlspecialchars($e->getMessage())
                           : 'The site is temporarily unavailable. Please try again shortly.');
        }
    }
    return $pdo;
}

// ---- Secure session ----
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
          || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('hlbd_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL ?: '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
    // Expire idle sessions after 2 hours
    if (isset($_SESSION['_last']) && time() - $_SESSION['_last'] > 7200) {
        session_unset();
        session_regenerate_id(true);
    }
    $_SESSION['_last'] = time();
}

require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/components.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/otp.php';
require_once __DIR__ . '/includes/notify.php';
require_once __DIR__ . '/includes/records.php';

// ---- Auth helpers ----
/** True only for a signed-in user whose account still exists and is active (blocked users lose access at once). */
function isLoggedIn(): bool {
    return currentUser() !== null;
}

function loginUser(int $id, string $name): void {
    session_regenerate_id(true);           // prevents session fixation
    $_SESSION['user_id']   = $id;
    $_SESSION['user_name'] = $name;
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        $page  = basename($_SERVER['PHP_SELF'] ?? 'home.php');
        $query = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
        redirect('auth.php?redirect=' . urlencode($page . $query));
    }
}

function currentUser(): ?array {
    static $user = null, $loadedFor = 0;
    $uid = (int)($_SESSION['user_id'] ?? 0);
    if (!$uid) return null;
    if ($loadedFor !== $uid) {
        $loadedFor = $uid;
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$uid]);
        $user = $stmt->fetch() ?: null;
        if ($user) unset($user['password'], $user['nid_enc'], $user['nid_hash']);   // never carry secrets around
        if (!$user || $user['status'] !== 'active') {   // deleted or blocked mid-session
            unset($_SESSION['user_id'], $_SESSION['user_name']);
            $user = null;
        }
    }
    return $user;
}

/** Only allow redirects to our own pages (prevents open redirects). */
function safeRedirectTarget(?string $target): string {
    $allowed = ['home.php','buy.php','sell.php','development.php','invest.php','wishlist.php',
                'profile.php','about.php','developers.php','property-detail.php','hotel-detail.php',
                'book.php','payments.php','payment_result.php','invoice.php','notifications.php'];
    $target = (string)$target;
    $page   = strtok($target, '?') ?: '';
    return in_array($page, $allowed, true) ? $target : 'index.php';
}

// ---- Output helpers ----
function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never {
    // Relative paths resolve against the current script's folder (so admin/ pages stay in admin/)
    if (!preg_match('#^(https?:)?/#', $path)) {
        $dir  = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $path = $dir . '/' . $path;
    }
    $loc = $path;
    header('Location: ' . $loc);
    exit;
}

function flash(string $key, string $msg = ''): string {
    if ($msg !== '') { $_SESSION['flash'][$key] = $msg; return ''; }
    $val = $_SESSION['flash'][$key] ?? '';
    unset($_SESSION['flash'][$key]);
    return $val;
}

function formatPrice(float $price): string {
    // Bangladeshi grouping: 1,85,00,000 (last three digits, then pairs)
    $n = number_format(abs($price), 0, '', '');
    if (strlen($n) > 3) $n = preg_replace('/\B(?=(\d{2})+$)/', ',', substr($n, 0, -3)) . ',' . substr($n, -3);
    return ($price < 0 ? '-' : '') . '৳' . $n;
}

/** Short Bangladeshi format: 1.37 Cr / 49.5 Lakh */
function shortPrice(float $price): string {
    if ($price >= 10000000) return '৳' . rtrim(rtrim(number_format($price / 10000000, 2), '0'), '.') . ' Cr';
    if ($price >= 100000)   return '৳' . rtrim(rtrim(number_format($price / 100000, 1), '0'), '.') . ' Lakh';
    return formatPrice($price);
}

/** Image for a property/hotel row, with a type-based fallback. */
function imageFor(array $row, string $kind = 'property'): string {
    $img = $row['image'] ?? '';
    if ($img) return preg_match('#^https?://#', $img) ? $img : url(ltrim(preg_replace('#^/realestate#', '', $img), '/'));
    $fallback = [
        'villa'      => 'photo-1613490493576-7fde63acd811',
        'apartment'  => 'photo-1502672260266-1c1ef2d93688',
        'house'      => 'photo-1564013799919-ab600027ffc6',
        'commercial' => 'photo-1486406146926-c627a92ad1ab',
        'land'       => 'photo-1500382017468-9049fed747ef',
        'hotel'      => 'photo-1566073771259-6a8506099945',
    ];
    $key = $kind === 'hotel' ? 'hotel' : ($row['type'] ?? 'house');
    return 'https://images.unsplash.com/' . ($fallback[$key] ?? $fallback['house']) . '?w=1200&q=75&auto=format&fit=crop';
}

function initials(array $u): string {
    return strtoupper(mb_substr($u['first_name'] ?? '', 0, 1) . mb_substr($u['last_name'] ?? '', 0, 1));
}

/** HomeLandBD logo mark: a sun rising between two towers. Towers use currentColor, the sun uses --mark-roof. */
function brand_svg(int $size = 27): string {
    return '<svg class="mark-svg" width="' . $size . '" height="' . $size . '" viewBox="7 5.5 34 34" aria-hidden="true" focusable="false">'
         . '<path d="M17.5 33a6.5 6.5 0 0 1 13 0z" fill="var(--mark-roof,#c9a464)"/>'
         . '<rect x="10.5" y="19" width="6" height="14" rx=".6" fill="currentColor"/>'
         . '<rect x="31.5" y="11" width="6" height="22" rx=".6" fill="currentColor"/>'
         . '<path d="M8.5 34h31" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>';
}
