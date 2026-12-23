<?php
/**
 * setup.php – one-time installer.
 * Creates tables, demo content, a demo user and the first admin.
 * After it runs once it writes install.lock and refuses to run again.
 */
require 'config.php';

$lock = __DIR__ . '/install.lock';
if (is_file($lock)) {
    http_response_code(403);
    exit('Setup has already been completed. Delete install.lock only if you really want to reinstall.');
}

$done = []; $errors = []; $adminPassShown = null;

try {
    // 1. Schema
    $sql = file_get_contents(__DIR__ . '/database.sql');
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        db()->exec($stmt);
    }
    $done[] = 'Database tables created.';

    // 2. Demo user (password is public on purpose – it is a demo account)
    $demoEmail = 'demo@homelandbd.com';
    $demoPass  = env('DEMO_PASSWORD', 'Demo@2026');
    $chk = db()->prepare('SELECT id FROM users WHERE email = ?');
    $chk->execute([$demoEmail]);
    $demoId = $chk->fetchColumn();
    if (!$demoId) {
        db()->prepare('INSERT INTO users (first_name,last_name,email,phone,password) VALUES (?,?,?,?,?)')
            ->execute(['Demo', 'User', $demoEmail, '01700000000', hash_password($demoPass)]);
        $demoId = (int)db()->lastInsertId();
        $done[] = 'Demo user created.';
    }

    // 3. Admin (from .env, otherwise a random password shown once below)
    if ((int)db()->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() === 0) {
        $adminEmail = env('ADMIN_EMAIL', 'admin@homelandbd.com');
        $adminPass  = env('ADMIN_PASSWORD') ?: rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'Ab'), '=');
        if (!env('ADMIN_PASSWORD')) $adminPassShown = $adminPass;
        db()->prepare('INSERT INTO admin_users (name,email,password,role) VALUES (?,?,?,?)')
            ->execute(['Super Admin', $adminEmail, hash_password($adminPass), 'superadmin']);
        $done[] = "Super admin created: $adminEmail";
    }

    // 4. Demo content
    if ((int)db()->query('SELECT COUNT(*) FROM properties')->fetchColumn() === 0) {
        $seed = require __DIR__ . '/includes/seed.php';
        $ins = db()->prepare('INSERT INTO properties (user_id,title,description,type,price,address,city,state,zip,bedrooms,bathrooms,area,year_built,parking,furnished,featured,image) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        foreach ($seed['properties'] as $p) $ins->execute(array_merge([$demoId], $p));
        $ins = db()->prepare('INSERT INTO hotels (name,location,description,price_per_share,expected_roi,total_shares,sold_shares,image,amenities) VALUES (?,?,?,?,?,?,?,?,?)');
        foreach ($seed['hotels'] as $h) { $h[8] = json_encode($h[8]); $ins->execute($h); }
        $ins = db()->prepare('INSERT INTO development_requests (user_id,title,description,dev_type,budget,timeline,address,city,state,land_area,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        foreach ($seed['dev_requests'] as $d) $ins->execute(array_merge([$demoId], $d));
        $done[] = 'Demo properties, hotels and projects added.';
    }

    // 5. Security updates (2FA columns, triggers, tamper-evident log)
    require_once __DIR__ . '/includes/migrator.php';
    [$applied, $migErr] = migrations_run();
    if ($applied) $done[] = 'Database updates applied: ' . implode(', ', $applied) . '.';
    if ($migErr)  $errors[] = 'Some security updates could not be applied (' . (APP_DEBUG ? $migErr : 'see PHP error log') . '). Open Admin → Security Center to retry.';

    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    file_put_contents($lock, date('c'));
    $done[] = 'Installer locked (install.lock).';
} catch (Throwable $e) {
    error_log('Setup failed: ' . $e->getMessage());
    $errors[] = APP_DEBUG ? $e->getMessage() : 'Setup failed. Check your .env database settings and the PHP error log.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Setup – HomeLandBD</title>
<link rel="stylesheet" href="<?= asset('styles.css') ?>">
</head>
<body class="setup-page">
<main class="setup-card">
  <p class="eyebrow">HomeLandBD</p>
  <h1 class="display-sm"><?= $errors ? 'Setup needs attention' : 'Setup complete' ?></h1>
  <ul class="setup-list">
    <?php foreach ($done as $m): ?><li class="ok"><?= icon('check', 16) ?> <?= e($m) ?></li><?php endforeach; ?>
    <?php foreach ($errors as $m): ?><li class="err"><?= icon('x', 16) ?> <?= e($m) ?></li><?php endforeach; ?>
  </ul>
  <?php if ($adminPassShown): ?>
    <div class="notice notice-warn">
      <strong>Save this admin password now – it will not be shown again:</strong>
      <code class="code-big"><?= e($adminPassShown) ?></code>
      Change it after your first login (Admin → Admin accounts).
    </div>
  <?php endif; ?>
  <?php if (!$errors): ?>
    <div class="btn-row">
      <a class="btn btn-primary" href="<?= url('index.php') ?>">Open the website</a>
      <a class="btn btn-ghost" href="<?= url('admin/login.php') ?>">Admin panel</a>
    </div>
  <?php endif; ?>
</main>
</body>
</html>
