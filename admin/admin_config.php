<?php
// admin/admin_config.php – admin session, guards and helpers
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/totp.php';
require_once __DIR__ . '/../includes/migrator.php';

define('BASE_ADMIN', BASE_URL . '/admin/');
const ADMIN_IDLE_SECONDS   = 1800;   // 30 min without activity → signed out
const ADMIN_MAX_SESSION    = 28800;  // 8 hours absolute
const ADMIN_SUDO_SECONDS   = 600;    // password re-check lasts 10 min

header('Cache-Control: no-store, max-age=0');
header('X-Robots-Tag: noindex, nofollow');

// ---- 1. Optional IP allow-list (ADMIN_ALLOWED_IPS=1.2.3.4,10.0.0.0/8 in .env) ----
(function () {
    $list = array_filter(array_map('trim', explode(',', (string)env('ADMIN_ALLOWED_IPS', ''))));
    if (!$list) return;
    $ip = client_ip();
    foreach ($list as $rule) if (ip_in_rule($ip, $rule)) return;
    http_response_code(404);
    exit('Not found');
})();

function ip_in_rule(string $ip, string $rule): bool {
    if (!str_contains($rule, '/')) return $ip === $rule;
    [$net, $bits] = explode('/', $rule, 2);
    $ipBin = @inet_pton($ip); $netBin = @inet_pton($net);
    if ($ipBin === false || $netBin === false || strlen($ipBin) !== strlen($netBin)) return false;
    $bits = (int)$bits; $bytes = intdiv($bits, 8); $rem = $bits % 8;
    if (strncmp($ipBin, $netBin, $bytes) !== 0) return false;
    if ($rem === 0) return true;
    $mask = chr(0xff << (8 - $rem) & 0xff);
    return (($ipBin[$bytes] & $mask) === ($netBin[$bytes] & $mask));
}

// ---- 2. Every POST inside /admin must carry a valid CSRF token ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') require_csrf();

/** Ties the admin session to this browser so a stolen cookie can't be replayed elsewhere. */
function admin_fingerprint(): string {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ip = client_ip();
    $net = str_contains($ip, ':') ? implode(':', array_slice(explode(':', $ip), 0, 4)) : implode('.', array_slice(explode('.', $ip), 0, 3));
    return hash('sha256', $ua . '|' . $net . '|' . (session_id() ? 'hlbd' : ''));
}

function admin_end_session(string $reason = ''): void {
    if (!empty($_SESSION['admin_id'])) audit_write((int)$_SESSION['admin_id'], 'session_end', $reason ?: null);
    unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role'], $_SESSION['admin_fp'],
          $_SESSION['admin_since'], $_SESSION['admin_last'], $_SESSION['admin_sudo'], $_SESSION['admin_pending']);
    session_regenerate_id(true);
}

function isAdminLoggedIn(): bool {
    if (empty($_SESSION['admin_id'])) return false;
    $now = time();
    if (!hash_equals($_SESSION['admin_fp'] ?? '', admin_fingerprint())) { admin_end_session('fingerprint mismatch'); flash('error', 'Your admin session was ended for security. Please sign in again.'); return false; }
    if ($now - ($_SESSION['admin_last'] ?? 0) > ADMIN_IDLE_SECONDS)     { admin_end_session('idle timeout'); flash('error', 'Signed out after 30 minutes of inactivity.'); return false; }
    if ($now - ($_SESSION['admin_since'] ?? 0) > ADMIN_MAX_SESSION)     { admin_end_session('max session'); flash('error', 'Please sign in again (8-hour limit).'); return false; }
    $_SESSION['admin_last'] = $now;
    return true;
}

function admin_start_session(array $row): void {
    session_regenerate_id(true);
    $_SESSION['admin_id']    = (int)$row['id'];
    $_SESSION['admin_name']  = $row['name'];
    $_SESSION['admin_role']  = $row['role'];
    $_SESSION['admin_fp']    = admin_fingerprint();
    $_SESSION['admin_since'] = $_SESSION['admin_last'] = time();
    $_SESSION['admin_sudo']  = time();      // just typed the password
    unset($_SESSION['admin_pending']);
    db()->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = ?')->execute([$row['id']]);
    audit_write((int)$row['id'], 'login', $row['email'], substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 200));
}

function requireAdmin(): void {
    if (!isAdminLoggedIn() || !currentAdmin()) {
        unset($_SESSION['admin_id']);
        header('Location: ' . BASE_ADMIN . 'login.php');
        exit;
    }
    // When 2FA is mandatory, admins without it can only reach the 2FA setup page
    if (env('ADMIN_REQUIRE_2FA', '0') === '1' && admin_has_2fa_columns() && empty(currentAdmin()['totp_enabled'])
        && basename($_SERVER['PHP_SELF']) !== 'twofa.php' && basename($_SERVER['PHP_SELF']) !== 'logout.php') {
        flash('error', 'Two-factor authentication is required for every admin. Set it up to continue.');
        header('Location: ' . BASE_ADMIN . 'twofa.php');
        exit;
    }
}

function requireSuperadmin(): void {
    requireAdmin();
    if ((currentAdmin()['role'] ?? '') !== 'superadmin') {
        audit_write((int)$_SESSION['admin_id'], 'denied', basename($_SERVER['PHP_SELF']));
        flash('error', 'Only a super admin can do that.');
        header('Location: ' . BASE_ADMIN . 'index.php');
        exit;
    }
}

/** Sensitive pages and actions need the password (and 2FA code) re-entered within the last 10 minutes. */
function requireSudo(): void {
    requireAdmin();
    if (time() - ($_SESSION['admin_sudo'] ?? 0) <= ADMIN_SUDO_SECONDS) return;
    $next = basename($_SERVER['PHP_SELF']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') flash('error', 'Confirm your password, then repeat the action.');
    header('Location: ' . BASE_ADMIN . 'confirm.php?next=' . urlencode($next));
    exit;
}

function admin_has_2fa_columns(): bool {
    static $has = null;
    return $has ??= column_exists('admin_users', 'totp_enabled');
}

function currentAdmin(): ?array {
    if (empty($_SESSION['admin_id'])) return null;
    static $admin = false;
    if ($admin === false) {
        $cols = 'id, name, email, role, last_login_at' . (admin_has_2fa_columns() ? ', totp_enabled, totp_secret, totp_last_step' : '');
        $stmt = db()->prepare("SELECT $cols FROM admin_users WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch() ?: null;
    }
    return $admin;
}

/**
 * Destructive actions arrive as POST _do=<name>&_id=<id> (sent by adminPost() in the footer).
 * Returns the record id when this request is that action, otherwise null.
 */
function admin_action(string $name): ?int {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['_do'] ?? '') !== $name) return null;
    $id = (int)($_POST['_id'] ?? 0);
    audit($name, basename($_SERVER['PHP_SELF'], '.php') . '#' . $id, isset($_POST['_val']) && $_POST['_val'] !== '' ? 'value: ' . substr((string)$_POST['_val'], 0, 60) : null);
    return $id;
}

function audit(string $action, ?string $target = null, ?string $details = null): void {
    audit_write(isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null, $action, $target, $details);
}

/** Shared image handling for admin forms: keep the stored image unless a new valid one is uploaded. */
function admin_image(string $field, string $prefix, ?string $current, array &$errors): ?string {
    [$path, $err] = save_uploaded_image($field, $prefix);
    if ($err) { $errors[] = $err; return $current; }
    if ($path) { delete_uploaded_image($current); return $path; }
    return $current;
}

function paginate(int $total, int $perPage, int $current): array {
    $pages = max(1, (int)ceil($total / $perPage));
    $current = min(max(1, $current), $pages);
    return ['total' => $total, 'pages' => $pages, 'current' => $current, 'offset' => ($current - 1) * $perPage, 'perPage' => $perPage];
}

/** Checks a password (+ 2FA code when enabled) for the signed-in admin. Used by sudo mode. */
function admin_reverify(string $password, string $code = ''): ?string {
    $a = currentAdmin();
    $s = db()->prepare('SELECT password FROM admin_users WHERE id = ?');
    $s->execute([$a['id']]);
    if (!password_verify($password, (string)$s->fetchColumn())) return 'Password is incorrect.';
    if (!empty($a['totp_enabled'])) {
        $step = totp_verify(decrypt_secret($a['totp_secret']), $code, $a['totp_last_step'] !== null ? (int)$a['totp_last_step'] : null);
        if ($step === null) return 'Authenticator code is incorrect.';
        db()->prepare('UPDATE admin_users SET totp_last_step = ? WHERE id = ?')->execute([$step, $a['id']]);
    }
    return null;
}
