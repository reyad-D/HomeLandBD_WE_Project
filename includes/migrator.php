<?php
// includes/migrator.php – applies migrations/NNN_*.sql once each, tracked in schema_migrations.
// 001 is the v1 → v2 upgrade for old databases and is never run automatically.

function migration_pdo(): PDO {
    // Optional separate, more privileged user just for schema changes (keeps the app user small)
    $u = env('DB_MIGRATE_USER');
    if (!$u) return db();
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $pdo = new PDO($dsn, $u, env('DB_MIGRATE_PASS', ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    return $pdo;
}

function migrations_all(): array {
    $files = glob(__DIR__ . '/../migrations/[0-9][0-9][0-9]_*.sql') ?: [];
    sort($files);
    return array_values(array_filter($files, fn($f) => (int)substr(basename($f), 0, 3) >= 2));
}

function migrations_applied(PDO $pdo): array {
    $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
        name VARCHAR(120) PRIMARY KEY, checksum CHAR(64) NOT NULL,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    return $pdo->query('SELECT name, checksum, applied_at FROM schema_migrations')->fetchAll(PDO::FETCH_UNIQUE);
}

function migrations_pending(?PDO $pdo = null): array {
    $pdo ??= migration_pdo();
    $done = migrations_applied($pdo);
    return array_values(array_filter(migrations_all(), fn($f) => !isset($done[basename($f)])));
}

/** Splits a file on lines containing only "-- @@" (or on ";" for older files) and drops comment-only chunks. */
function migration_statements(string $sql): array {
    $parts = preg_match('/^\s*--\s*@@\s*$/m', $sql)
        ? preg_split('/^\s*--\s*@@\s*$/m', $sql)
        : explode(';', $sql);
    $out = [];
    foreach ($parts as $p) {
        $clean = trim(preg_replace('/^\s*--.*$/m', '', $p));
        $clean = rtrim($clean, "; \n\r\t");
        if ($clean !== '') $out[] = $clean;
    }
    return $out;
}

/** Applies all pending migrations. Returns [applied names, error|null]. */
function migrations_run(): array {
    $pdo = migration_pdo();
    $applied = [];
    foreach (migrations_pending($pdo) as $file) {
        $name = basename($file);
        $sql  = file_get_contents($file);
        try {
            $skippedTriggers = 0;
            foreach (migration_statements($sql) as $stmt) {
                try {
                    $pdo->exec($stmt);
                } catch (PDOException $e) {
                    // Shared hosting (e.g. InfinityFree) often forbids triggers. Skip them instead of failing the
                    // whole update; the app-level protections and the hash-chained audit log still work.
                    if (preg_match('/^\s*(CREATE|DROP)\s+TRIGGER/i', $stmt) && trigger_permission_error($e)) { $skippedTriggers++; continue; }
                    throw $e;
                }
            }
            if ($skippedTriggers) {
                try {
                    $pdo->prepare("INSERT INTO app_settings (name, value) VALUES ('triggers_unsupported', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)")
                        ->execute([(string)$skippedTriggers]);
                } catch (Throwable) { /* app_settings may not exist on very old schemas */ }
            }
            $pdo->prepare('INSERT INTO schema_migrations (name, checksum) VALUES (?, ?)')->execute([$name, hash('sha256', $sql)]);
            $applied[] = $name . ($skippedTriggers ? " (database triggers not allowed by this host – skipped)" : '');
        } catch (Throwable $e) {
            error_log("Migration $name failed: " . $e->getMessage());
            $msg = $e->getMessage();
            if (stripos($msg, 'denied') !== false) $msg .= ' – the database user needs ALTER, CREATE, INDEX and TRIGGER rights for updates (set DB_MIGRATE_USER in .env).';
            return [$applied, "$name: $msg"];
        }
    }
    return [$applied, null];
}

/** True when an error means "this user/host may not create triggers" (shared hosting). */
function trigger_permission_error(Throwable $e): bool {
    $code = (int)($e->errorInfo[1] ?? 0);
    return in_array($code, [1044, 1142, 1227, 1370, 1419, 1465], true)
        || preg_match('/denied|SUPER privilege|TRIGGER command|binary logging|log_bin_trust/i', $e->getMessage());
}

function triggers_unsupported(): bool {
    try {
        $s = db()->query("SELECT value FROM app_settings WHERE name = 'triggers_unsupported'");
        return $s && $s->fetchColumn() !== false;
    } catch (Throwable) { return false; }
}

function table_exists(string $table): bool {
    $s = db()->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $s->execute([$table]);
    return (bool)$s->fetchColumn();
}

function column_exists(string $table, string $col): bool {
    $s = db()->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $s->execute([$table, $col]);
    return (bool)$s->fetchColumn();
}
