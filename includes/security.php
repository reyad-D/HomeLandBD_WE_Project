<?php
// ============================================================
//  includes/security.php – CSRF, rate limiting, safe uploads
// ============================================================

// ---------- CSRF ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/** Validates the token from a form field or the X-CSRF-Token header (for fetch()). */
function csrf_valid(): bool {
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

/** Call at the top of every POST handler. */
function require_csrf(bool $json = false): void {
    if (csrf_valid()) return;
    http_response_code(419);
    if ($json) {
        header('Content-Type: application/json');
        exit(json_encode(['success' => false, 'message' => 'Your session expired. Refresh the page and try again.']));
    }
    flash('error', 'Your session expired. Please try again.');
    $back = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    redirect($back && parse_url($back, PHP_URL_HOST) === $host ? $back : 'index.php');
}

// ---------- Login rate limiting ----------
// 5 failed attempts per email+IP within 15 minutes locks that pair for 15 minutes.
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_WINDOW_MIN   = 15;

function client_ip(): string {
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

function login_locked(string $email, string $scope = 'user'): bool {
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE scope = ? AND email = ? AND ip = ? AND attempted_at > (NOW() - INTERVAL ' . LOGIN_WINDOW_MIN . ' MINUTE)'
    );
    $stmt->execute([$scope, strtolower($email), client_ip()]);
    return (int)$stmt->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
}

function login_failed(string $email, string $scope = 'user'): void {
    db()->prepare('INSERT INTO login_attempts (scope, email, ip) VALUES (?,?,?)')
        ->execute([$scope, strtolower($email), client_ip()]);
}

function login_succeeded(string $email, string $scope = 'user'): void {
    db()->prepare('DELETE FROM login_attempts WHERE scope = ? AND email = ? AND ip = ?')
        ->execute([$scope, strtolower($email), client_ip()]);
    // housekeeping
    db()->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
}

// ---------- Password policy ----------
function password_problem(string $pw): ?string {
    if (strlen($pw) < 8)                 return 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Za-z]/', $pw))  return 'Password must contain at least one letter.';
    if (!preg_match('/\d/', $pw))        return 'Password must contain at least one number.';
    return null;
}

// ---------- Safe image upload ----------
/**
 * Validates an uploaded image by its real content (not the browser-sent type or
 * the file name), re-encodes it with GD to strip anything hidden inside, and
 * saves it under a random name. Returns [publicUrl|null, error|null].
 */
function save_uploaded_image(string $field, string $prefix = 'img', int $maxMb = 8): array {
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK)            return [null, 'Upload failed. Please try another image.'];
    if ($f['size'] > $maxMb * 1024 * 1024)       return [null, "Image must be under {$maxMb}MB."];
    if (!is_uploaded_file($f['tmp_name']))         return [null, 'Invalid upload.'];

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $map  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($map[$mime]))                       return [null, 'Image must be JPG, PNG or WebP.'];

    $info = @getimagesize($f['tmp_name']);
    if (!$info || $info[0] < 200 || $info[1] < 150) return [null, 'Image is too small or not a valid picture.'];
    if ($info[0] * $info[1] > 40_000_000)            return [null, 'Image resolution is too large.'];

    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    $name = $prefix . '_' . bin2hex(random_bytes(10)) . '.' . $map[$mime];
    $dest = UPLOAD_DIR . $name;

    if (function_exists('imagecreatefromstring')) {
        $img = @imagecreatefromstring(file_get_contents($f['tmp_name']));
        if (!$img) return [null, 'Could not read that image.'];
        // Downscale very large photos to 2000px wide
        if (imagesx($img) > 2000) {
            $scaled = imagescale($img, 2000);
            imagedestroy($img);
            $img = $scaled;
        }
        $ok = match ($mime) {
            'image/png'  => imagepng($img, $dest, 7),
            'image/webp' => imagewebp($img, $dest, 82),
            default      => imagejpeg($img, $dest, 84),
        };
        imagedestroy($img);
        if (!$ok) return [null, 'Could not save the image.'];
    } elseif (!move_uploaded_file($f['tmp_name'], $dest)) {
        return [null, 'Could not save the image.'];
    }
    return ['uploads/' . $name, null];
}

/** Removes a previously uploaded file (only inside uploads/). */
function delete_uploaded_image(?string $path): void {
    if (!$path || !str_starts_with($path, 'uploads/')) return;
    $file = realpath(__DIR__ . '/../' . $path);
    $dir  = realpath(UPLOAD_DIR);
    if ($file && $dir && str_starts_with($file, $dir)) @unlink($file);
}

// ---------- Private document uploads (PDF / images) ----------
/**
 * Saves up to $max files from a multiple file input into uploads/docs/ (web access denied).
 * Returns [list of saved files, list of errors]. Each saved file: [original, stored, mime, size].
 */
function save_uploaded_docs(string $field, int $max = 5, int $maxMb = 10): array {
    $saved = []; $errors = [];
    if (empty($_FILES[$field]['name']) || !is_array($_FILES[$field]['name'])) return [$saved, $errors];
    $f = $_FILES[$field];
    $count = 0;
    $map = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $dir = UPLOAD_DIR . 'docs/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    foreach ($f['name'] as $i => $name) {
        if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        if (++$count > $max) { $errors[] = "You can attach up to $max documents."; break; }
        $label = mb_strimwidth(basename((string)$name), 0, 60, '…');
        if ($f['error'][$i] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'][$i])) { $errors[] = "“{$label}” could not be uploaded."; continue; }
        if ($f['size'][$i] > $maxMb * 1024 * 1024) { $errors[] = "“{$label}” is larger than {$maxMb}MB."; continue; }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'][$i]);
        if (!isset($map[$mime])) { $errors[] = "“{$label}” must be a PDF, JPG, PNG or WebP."; continue; }
        if ($mime === 'application/pdf' && file_get_contents($f['tmp_name'][$i], false, null, 0, 5) !== '%PDF-') { $errors[] = "“{$label}” is not a valid PDF."; continue; }
        if ($mime !== 'application/pdf' && !@getimagesize($f['tmp_name'][$i])) { $errors[] = "“{$label}” is not a valid image."; continue; }
        $stored = 'doc_' . bin2hex(random_bytes(12)) . '.' . $map[$mime];
        if (move_uploaded_file($f['tmp_name'][$i], $dir . $stored)) {
            $saved[] = [preg_replace('/[^\pL\pN ._()-]/u', '_', basename((string)$name)), $stored, $mime, (int)$f['size'][$i]];
        } else {
            $errors[] = "“{$label}” could not be saved.";
        }
    }
    return [$saved, $errors];
}

function delete_doc_files(array $storedNames): void {
    foreach ($storedNames as $n) {
        if (preg_match('/^doc_[a-f0-9]{24}\.(pdf|jpg|png|webp)$/', $n)) @unlink(UPLOAD_DIR . 'docs/' . $n);
    }
}

// ---------- Password hashing (Argon2id when the server supports it) ----------
function hash_algo(): string|int {
    return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
}
function hash_password(string $pw): string {
    return password_hash($pw, hash_algo());
}
function password_upgrade_needed(string $hash): bool {
    return password_needs_rehash($hash, hash_algo());
}

// ---------- Encryption at rest (used for 2FA secrets) ----------
/** 32-byte key from APP_KEY in .env, or an auto-generated key file inside includes/ (blocked from the web). */
function app_key(): string {
    static $key = null;
    if ($key !== null) return $key;
    $k = env('APP_KEY');
    if (!$k) {
        $file = __DIR__ . '/app.key';
        if (!is_file($file)) @file_put_contents($file, bin2hex(random_bytes(32)), LOCK_EX);
        $k = is_file($file) ? trim((string)file_get_contents($file)) : '';
        if ($k === '') throw new RuntimeException('No APP_KEY set and includes/app.key could not be created.');
    }
    return $key = hash('sha256', 'hlbd|' . $k, true);
}
function encrypt_secret(string $plain): string {
    $iv  = random_bytes(12);
    $ct  = openssl_encrypt($plain, 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return 'v1:' . base64_encode($iv . $tag . $ct);
}
function decrypt_secret(?string $stored): string {
    if (!$stored || !str_starts_with($stored, 'v1:')) return '';
    $raw = base64_decode(substr($stored, 3), true);
    if ($raw === false || strlen($raw) < 29) return '';
    $pt = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $pt === false ? '' : $pt;
}

// ---------- Distributed brute-force guard ----------
/** Locks an email for an hour after 20 failures from any mix of IPs. */
function login_locked_globally(string $email, string $scope = 'user'): bool {
    $s = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE scope = ? AND email = ? AND attempted_at > (NOW() - INTERVAL 1 HOUR)');
    $s->execute([$scope, strtolower($email)]);
    return (int)$s->fetchColumn() >= 20;
}

// ---------- Tamper-evident audit log ----------
/** Each row's hash covers its content plus the previous row's hash, so editing or removing any row breaks the chain. */
function audit_row_hash(?string $prev, array $r): string {
    return hash('sha256', implode('|', [$prev ?? 'GENESIS', $r['admin_id'] ?? '', $r['action'], $r['target'] ?? '', $r['details'] ?? '', $r['ip'] ?? '', $r['created_at']]));
}

function audit_write(?int $adminId, string $action, ?string $target = null, ?string $details = null): void {
    try {
        $pdo = db();
        $hasChain = (bool)$pdo->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit_log' AND COLUMN_NAME = 'row_hash'")->fetchColumn();
        if (!$hasChain) {
            $pdo->prepare('INSERT INTO audit_log (admin_id, action, target, ip) VALUES (?,?,?,?)')
                ->execute([$adminId, substr($action, 0, 60), $target ? substr($target, 0, 120) : null, client_ip()]);
            return;
        }
        // GET_LOCK serialises writers so two requests can't fork the chain (needs no extra privileges)
        $pdo->query("SELECT GET_LOCK('hlbd_audit_chain', 5)")->fetchColumn();
        try {
            $prev = $pdo->query('SELECT row_hash FROM audit_log ORDER BY id DESC LIMIT 1')->fetchColumn() ?: null;
            $row  = ['admin_id' => $adminId, 'action' => substr($action, 0, 60), 'target' => $target ? substr($target, 0, 120) : null,
                     'details' => $details ? substr($details, 0, 255) : null, 'ip' => client_ip(), 'created_at' => date('Y-m-d H:i:s')];
            $pdo->prepare('INSERT INTO audit_log (admin_id, action, target, details, ip, created_at, prev_hash, row_hash) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$row['admin_id'], $row['action'], $row['target'], $row['details'], $row['ip'], $row['created_at'], $prev, audit_row_hash($prev, $row)]);
        } finally {
            $pdo->query("SELECT RELEASE_LOCK('hlbd_audit_chain')")->fetchColumn();
        }
    } catch (Throwable $e) {
        error_log('audit failed: ' . $e->getMessage());
    }
}

/** Walks the chain. Returns [ok, rows checked, id of first broken row or null]. */
function audit_verify(): array {
    $prev = null; $n = 0;
    $rows = db()->query('SELECT id, admin_id, action, target, details, ip, created_at, prev_hash, row_hash FROM audit_log WHERE row_hash IS NOT NULL ORDER BY id');
    foreach ($rows as $r) {
        $n++;
        if ($r['prev_hash'] !== $prev || !hash_equals(audit_row_hash($prev, $r), (string)$r['row_hash'])) return [false, $n, (int)$r['id']];
        $prev = $r['row_hash'];
    }
    return [true, $n, null];
}
