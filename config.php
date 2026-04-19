<?php
// ============================================================
//  config.php  –  Database connection & global settings
//  Edit DB_USER / DB_PASS to match your MySQL setup
// ============================================================

define('DB_HOST',    'localhost');
define('DB_NAME',    'HomeLandBD');
define('DB_USER',    'root');          // change to your MySQL user
define('DB_PASS',    '');              // change to your MySQL password
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME',   'HomeLandBD');
define('UPLOAD_DIR',  __DIR__ . '/uploads/');
define('UPLOAD_URL',  '/realestate/uploads/');

// ---- PDO Connection (singleton) ----
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {

        // Step 1: Connect WITHOUT a database name so we can auto-create it
        $dsnNoDB = sprintf('mysql:host=%s;charset=%s', DB_HOST, DB_CHARSET);
        try {
            $tmp = new PDO($dsnNoDB, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Auto-create the database if it does not exist yet
            $tmp->exec(
                "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "`
                 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
            );
        } catch (PDOException $e) {
            http_response_code(500);
            echo '<div style="font-family:sans-serif;padding:30px;max-width:600px;margin:40px auto;
                            background:#fef2f2;border:1px solid #fca5a5;border-radius:12px;">';
            echo '<h2 style="color:#dc2626;margin:0 0 12px">&#10060; Cannot Connect to MySQL</h2>';
            echo '<p><b>Host:</b> ' . DB_HOST . '</p>';
            echo '<p><b>User:</b> ' . DB_USER . '</p>';
            echo '<p><b>Error:</b> ' . htmlspecialchars($e->getMessage()) . '</p>';
            echo '<hr style="margin:16px 0">';
            echo '<p>&#128073; Make sure <b>Apache</b> and <b>MySQL</b> are both <b>running</b> in XAMPP.</p>';
            echo '<p>&#128073; Check that <b>DB_USER</b> and <b>DB_PASS</b> in <code>config.php</code> match your MySQL settings.</p>';
            echo '</div>';
            exit;
        }

        // Step 2: Connect with the target database
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('&#10060; Database error: ' . htmlspecialchars($e->getMessage()));
        }
    }
    return $pdo;
}

// ---- Session start (safe) ----
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- Helpers ----
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        $currentPage = basename($_SERVER['PHP_SELF'] ?? 'home.php');
        $queryStr    = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
        $redirect    = urlencode($currentPage . $queryStr);
        header('Location: auth.php?redirect=' . $redirect);
        exit;
    }
}

function currentUser(): array|null {
    if (!isLoggedIn()) return null;
    static $user = null;
    if ($user === null) {
        $stmt = db()->prepare('SELECT id, first_name, last_name, email, nid_number, email_verified, profile_picture FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function flash(string $key, string $msg = ''): string {
    if ($msg !== '') {
        $_SESSION['flash'][$key] = $msg;
        return '';
    }
    $val = $_SESSION['flash'][$key] ?? '';
    unset($_SESSION['flash'][$key]);
    return $val;
}

function formatPrice(float $price): string {
    return '৳' . number_format($price, 0);
}

// ---- Notification helper ----
function notify(int $userId, string $type, string $title, string $message, string $link = ''): void {
    try {
        db()->prepare(
            "INSERT INTO notifications (user_id, type, title, message, link) VALUES (?,?,?,?,?)"
        )->execute([$userId, $type, $title, $message, $link]);
    } catch (Exception $e) { /* non-critical */ }
}

function unreadNotifCount(int $userId): int {
    try {
        $stmt = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) { return 0; }
}

// ---- Create upload directory if missing ----
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}
