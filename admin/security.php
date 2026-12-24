<?php
// admin/security.php – Security Center: health checks, database updates, least-privilege SQL
require '../config.php'; require 'admin_config.php';
require_once '../includes/payments.php'; requireSuperadmin(); requireSudo();

// ---------- Apply pending database updates ----------
if (admin_action('migrate') !== null) {
    [$applied, $err] = migrations_run();
    if ($applied) audit('migrations_applied', implode(', ', $applied));
    $err ? flash('error', 'Update stopped: ' . $err) : flash('success', $applied ? 'Applied: ' . implode(', ', $applied) . (env('DB_MIGRATE_USER') ? '. New tables were added – if the check "App user can reach every table" is red, run the least-privilege SQL below again in phpMyAdmin.' : '') : 'Database is already up to date.');
    header('Location: security.php'); exit;
}

// ---------- Send a test email to the signed-in admin ----------
if (admin_action('testmail') !== null) {
    $me = currentAdmin();
    $ok = send_mail($me['email'], 'HomeLandBD test email', "This is a test from the Security Center.\n\nIf you can read this, email sending works.\n\nSent " . date('j M Y, g:i a') . '.');
    if (!mail_configured()) flash('success', 'Email isn\'t configured, so the test was written to storage/mail.log instead of being sent.');
    else $ok ? flash('success', 'Test email sent to ' . $me['email'] . '. Check the inbox (and Spam).') : flash('error', 'Sending failed. Check SMTP_* in .env – the PHP error log has the exact SMTP reply.');
    header('Location: security.php'); exit;
}

// ---------- Gather facts ----------
$pdo     = db();
$dbUser  = (string)$pdo->query('SELECT CURRENT_USER()')->fetchColumn();
$grants  = [];
try { $grants = $pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable $e) {}
$g = strtoupper(implode("\n", $grants));
$globalAll   = preg_match('/GRANT ALL PRIVILEGES ON \*\.\*/', $g) || preg_match('/GRANT .*ON \*\.\* TO/', $g) && str_contains($g, 'SUPER');
$canDrop     = str_contains($g, 'ALL PRIVILEGES') || preg_match('/\bDROP\b/', $g);
$isRoot      = str_starts_with(strtolower($dbUser), 'root@');
$pending     = array_map('basename', migrations_pending());
// information_schema.TRIGGERS only shows triggers to users with the TRIGGER right, so ask the update user when there is one
$trigCount = function (PDO $c): int { return (int)$c->query("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg\\_%'")->fetchColumn(); };
$nTrig = $trigCount($pdo);
if ($nTrig === 0 && env('DB_MIGRATE_USER')) { try { $nTrig = $trigCount(migration_pdo()); } catch (Throwable) {} }
$hasChange   = table_exists('db_change_log') && $nTrig > 0;
$admins      = $pdo->query('SELECT id, name, email, role' . (admin_has_2fa_columns() ? ', totp_enabled' : ', 0 AS totp_enabled') . ', last_login_at FROM admin_users ORDER BY role DESC, name')->fetchAll();
$no2fa       = array_filter($admins, fn($a) => empty($a['totp_enabled']));
[$chainOk, $chainRows, $chainBad] = column_exists('audit_log', 'row_hash') ? audit_verify() : [null, 0, null];
$fail24      = (int)$pdo->query("SELECT COUNT(*) FROM login_attempts WHERE attempted_at > NOW() - INTERVAL 1 DAY")->fetchColumn();
$https       = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$root        = dirname(__DIR__);
$isLocalHost = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);

$checks = [];
$add = function (string $group, string $label, string $state, string $note) use (&$checks) { $checks[] = compact('group', 'label', 'state', 'note'); };

// Database
$add('Database', 'App connects with its own MySQL user (not root)', $isRoot ? 'fail' : 'pass',
     $isRoot ? "Connected as $dbUser. Root can drop every database on the server. Create the limited user below and put it in .env." : "Connected as $dbUser.");
$add('Database', 'Database password is set', DB_PASS === '' ? 'fail' : 'pass', DB_PASS === '' ? 'Empty password: anyone who reaches MySQL can log in. Set one for the app user (and for root in XAMPP).' : 'Password in use.');
$add('Database', 'App user cannot drop or alter tables', $canDrop || $globalAll ? 'warn' : 'pass',
     $canDrop || $globalAll ? 'This user can DROP/ALTER. Use the least-privilege script below so a bug or stolen session can\'t destroy tables.' : 'Only data rights (SELECT / INSERT / UPDATE / DELETE).');
$add('Database', 'Database updates applied', $pending ? 'warn' : 'pass', $pending ? 'Pending: ' . implode(', ', $pending) : 'Schema is current.');
$noTrig = !$hasChange && triggers_unsupported();
$add('Database', 'Change-log triggers installed', $hasChange ? 'pass' : ($noTrig ? 'warn' : 'fail'), $hasChange ? 'Changes to admins, users, money and listings are recorded at database level – even edits made in phpMyAdmin.' : ($noTrig ? 'This host does not allow database triggers (common on free shared hosting). The app audit log still records every admin action. Works on a full MySQL server or VPS.' : 'Apply update 003 to install them.'));
$add('Database', 'Audit log is tamper-evident', $chainOk === null ? 'warn' : ($chainOk ? 'pass' : 'fail'),
     $chainOk === null ? 'Apply update 003.' : ($chainOk ? "Hash chain verified across $chainRows entries." : "Chain broken at entry #$chainBad – someone changed or removed log rows outside the app."));

// Admin access
$add('Admin access', 'Two-factor authentication for every admin', $no2fa ? 'fail' : 'pass', $no2fa ? count($no2fa) . ' admin(s) without 2FA: ' . implode(', ', array_column($no2fa, 'email')) : 'All admins use an authenticator app.');
$add('Admin access', '2FA is mandatory (ADMIN_REQUIRE_2FA=1)', env('ADMIN_REQUIRE_2FA', '0') === '1' ? 'pass' : 'warn', env('ADMIN_REQUIRE_2FA', '0') === '1' ? 'Admins without 2FA are forced to set it up.' : 'Set ADMIN_REQUIRE_2FA=1 in .env once every admin has 2FA.');
$add('Admin access', 'Admin panel restricted to known IPs', env('ADMIN_ALLOWED_IPS') ? 'pass' : 'info', env('ADMIN_ALLOWED_IPS') ? 'Allowed: ' . e(env('ADMIN_ALLOWED_IPS')) : 'Optional: ADMIN_ALLOWED_IPS=your.ip.address hides the panel (404) from everyone else.');
$add('Admin access', 'Brute-force protection', 'pass', "5 tries per email+IP / 15 min, 20 per email / hour. Failed attempts in the last 24h: $fail24.");
$add('Admin access', 'Session protection', 'pass', 'Session locked to your browser, 30-min idle timeout, 8-hour maximum, password re-check for security pages.');

// Server & app
$add('Server', 'HTTPS', $https ? 'pass' : ($isLocalHost ? 'info' : 'fail'), $https ? 'Secure cookies and HSTS are on.' : ($isLocalHost ? 'Not needed on localhost. Turn on free SSL on your host.' : 'Turn on SSL in your hosting panel – passwords travel in plain text without it.'));
$add('Server', 'Production mode (errors hidden)', APP_ENV === 'production' ? 'pass' : 'warn', APP_ENV === 'production' ? 'Visitors never see error details.' : 'APP_ENV=local shows errors. Use APP_ENV=production on the live site.');
$add('Server', 'Encryption key (APP_KEY) set in .env', env('APP_KEY') ? 'pass' : 'warn', env('APP_KEY') ? 'Used to encrypt 2FA secrets.' : 'Using includes/app.key (auto-generated). Copy its value into .env as APP_KEY= so backups of the code don\'t contain it.');
$add('Server', 'Installer locked', is_file($root . '/install.lock') ? (is_file($root . '/setup.php') ? 'warn' : 'pass') : 'fail', is_file($root . '/install.lock') ? (is_file($root . '/setup.php') ? 'Locked. For extra safety delete setup.php from the live server.' : 'setup.php removed.') : 'install.lock missing – setup.php could be run again!');
$add('Server', 'Secrets and SQL files blocked from the web', is_file($root . '/.htaccess') ? 'pass' : 'fail', '.htaccess denies .env, *.sql, includes/ and migrations/.');
$add('Server', 'Uploads cannot run code', is_file($root . '/uploads/.htaccess') && is_file($root . '/uploads/docs/.htaccess') ? 'pass' : 'fail', 'Images are re-encoded; uploads/ blocks scripts; documents are private.');
$add('Server', 'Content-Security-Policy', 'pass', 'Only scripts from this site (with a per-request nonce) and two trusted CDNs can run.');
$add('Server', 'PHP version', version_compare(PHP_VERSION, '8.1', '>=') ? 'pass' : 'fail', 'PHP ' . PHP_VERSION . (version_compare(PHP_VERSION, '8.1', '>=') ? '' : ' is out of support – upgrade.'));
$add('Server', 'Private storage folder blocked from the web', is_file($root . '/storage/.htaccess') ? 'pass' : 'fail', is_file($root . '/storage/.htaccess') ? 'storage/ (mail log) denies all web access.' : 'storage/.htaccess is missing – upload it.');
// ---- Email & payments ----
$add('Email & payments', 'Email sending (OTP codes, password reset)', mail_configured() ? 'pass' : (env('APP_ENV') === 'local' ? 'info' : 'warn'),
     mail_configured() ? 'Driver: ' . e(mail_driver()) . (mail_driver() === 'smtp' ? ' via ' . e((string)env('SMTP_HOST')) : '') . '. Use "Send test email" below to confirm it really arrives.'
                       : (env('APP_ENV') === 'local' ? 'Not configured. Locally, codes are shown on screen and written to storage/mail.log.' : 'Not configured, so email verification is switched off and "Forgot password" cannot send codes. Add SMTP_* settings to .env.'));
$add('Email & payments', 'Email verification for new accounts', email_verification_required() ? 'pass' : 'warn', email_verification_required() ? 'New accounts must enter a 6-digit code sent to their email.' : 'Off – turns on automatically once email is configured.');
$add('Email & payments', 'Payment gateway', sslcz_configured() ? (sslcz_sandbox() ? 'info' : 'pass') : 'info',
     sslcz_configured() ? 'SSLCommerz ' . (sslcz_sandbox() ? 'sandbox (test payments only).' : 'LIVE – real money.') . ' Every payment is checked with the SSLCommerz validation API before it counts.'
                        : (payment_demo_allowed() ? 'No SSLCommerz keys, so the clearly-labelled demo checkout is used. No real money moves.' : 'Online booking is off (PAYMENT_DEMO=0 and no SSLCommerz keys).'));
$add('Server', 'Password hashing', defined('PASSWORD_ARGON2ID') ? 'pass' : 'info', defined('PASSWORD_ARGON2ID') ? 'Argon2id (memory-hard). Older hashes upgrade on next login.' : 'bcrypt (Argon2id not available on this PHP).');

// Can the app's database user actually use every table? (New tables from an update need new GRANTs.)
$noAccess = []; $existing = [];
// (SHOW TABLES only lists tables the user can already see, so check against the full list the app needs.)
$appTables = ['admin_recovery_codes','admin_users','app_settings','appointments','audit_log','db_change_log','dev_documents','dev_interests',
              'development_requests','email_codes','hotels','inquiries','investments','login_attempts','notifications','properties','users','wishlist'];
foreach ($appTables as $t) {
    try { $pdo->query('SELECT 1 FROM `' . $t . '` LIMIT 0'); $existing[] = $t; }
    catch (PDOException $e) {
        if ((int)($e->errorInfo[1] ?? 0) === 1146) continue;      // table doesn't exist (update not applied yet)
        $noAccess[] = $t; $existing[] = $t;                          // exists, but this user may not touch it
    }
}
$add('Database', 'App user can reach every table', $noAccess ? 'fail' : 'pass', $noAccess
    ? 'No access to: ' . implode(', ', $noAccess) . '. Copy the least-privilege SQL below and run it again in phpMyAdmin as root (existing users and passwords are kept), or those features will fail.'
    : 'Every table is readable by ' . e($dbUser) . '.');

$score = 0; $max = 0;
foreach ($checks as $c) { if ($c['state'] === 'info') continue; $max += 2; $score += $c['state'] === 'pass' ? 2 : ($c['state'] === 'warn' ? 1 : 0); }
$pct = $max ? (int)round($score / $max * 100) : 0;

// ---------- Least-privilege SQL ----------
$tables = array_values(array_unique(array_merge($existing, ['schema_migrations'])));
$appOnlyInsert = ['audit_log', 'db_change_log'];
$readOnly      = ['schema_migrations'];
$noUpdate      = ['login_attempts'];
$dbName = DB_NAME;
$sql  = "-- 1) Everyday app user: data rights only, logs are insert-only\n";
$sql .= "CREATE USER IF NOT EXISTS 'homeland_app'@'localhost' IDENTIFIED BY 'CHANGE-ME-strong-password';\n";
foreach ($tables as $t) {
    $rights = in_array($t, $appOnlyInsert, true) ? 'SELECT, INSERT'
            : (in_array($t, $readOnly, true) ? 'SELECT'
            : (in_array($t, $noUpdate, true) ? 'SELECT, INSERT, DELETE' : 'SELECT, INSERT, UPDATE, DELETE'));
    $sql .= "GRANT $rights ON `$dbName`.`$t` TO 'homeland_app'@'localhost';\n";
}
$sql .= "\n-- 2) Migration user: only for Security Center → Database updates\n";
$sql .= "CREATE USER IF NOT EXISTS 'homeland_migrate'@'localhost' IDENTIFIED BY 'CHANGE-ME-another-password';\n";
$sql .= "GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES, TRIGGER, DROP ON `$dbName`.* TO 'homeland_migrate'@'localhost';\n";
$sql .= "FLUSH PRIVILEGES;\n\n-- 3) Then in .env:\n-- DB_USER=homeland_app\n-- DB_PASS=CHANGE-ME-strong-password\n-- DB_MIGRATE_USER=homeland_migrate\n-- DB_MIGRATE_PASS=CHANGE-ME-another-password\n";

$pageTitle = 'Security Center'; $activeMenu = 'security';
require 'includes/header.php';
$tone = $pct >= 85 ? 'green' : ($pct >= 60 ? 'yellow' : 'red');
?>
<div class="sec-hero">
  <div class="score-ring score-<?= $tone ?>" style="--p:<?= $pct ?>"><span><?= $pct ?></span><small>/ 100</small></div>
  <div>
    <h2 class="sec-title">Security score</h2>
    <p class="td-sub"><?= $pct >= 85 ? 'Strong. Keep 2FA on and review the audit log weekly.' : ($pct >= 60 ? 'Good start. Fix the amber and red items below.' : 'Needs work. Start with the red items – they are real risks.') ?></p>
    <div class="sec-chips">
      <span class="badge badge-green"><?= count(array_filter($checks, fn($c) => $c['state'] === 'pass')) ?> passed</span>
      <span class="badge badge-yellow"><?= count(array_filter($checks, fn($c) => $c['state'] === 'warn')) ?> to improve</span>
      <span class="badge badge-red"><?= count(array_filter($checks, fn($c) => $c['state'] === 'fail')) ?> at risk</span>
    </div>
  </div>
  <div class="sec-actions">
    <?php if ($pending): ?><button class="btn-admin btn-primary-admin" onclick="adminPost('security.php','migrate',0)">Apply <?= count($pending) ?> database update<?= count($pending) > 1 ? 's' : '' ?></button><?php endif; ?>
    <a class="btn-admin btn-outline-admin" href="audit.php">Open audit log</a>
    <a class="btn-admin btn-outline-admin" href="twofa.php">My 2FA</a>
    <button class="btn-admin btn-outline-admin" onclick="adminPost('security.php','testmail',0)">Send test email</button>
  </div>
</div>

<?php foreach (['Database', 'Admin access', 'Email & payments', 'Server'] as $grp): ?>
  <div class="table-card">
    <div class="table-header"><div class="table-title"><?= $grp ?></div></div>
    <div class="check-rows">
      <?php foreach ($checks as $c) if ($c['group'] === $grp): ?>
        <div class="check-row state-<?= $c['state'] ?>">
          <span class="dot"></span>
          <div><div class="td-name"><?= e($c['label']) ?></div><div class="td-sub"><?= $c['note'] ?></div></div>
          <span class="badge badge-<?= ['pass' => 'green', 'warn' => 'yellow', 'fail' => 'red', 'info' => 'blue'][$c['state']] ?>"><?= ['pass' => 'OK', 'warn' => 'Improve', 'fail' => 'Risk', 'info' => 'Optional'][$c['state']] ?></span>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<div class="grid-2">
  <div class="table-card">
    <div class="table-header"><div class="table-title">Admin accounts</div><a class="btn-admin btn-outline-admin btn-sm-admin" href="admins.php">Manage</a></div>
    <table><thead><tr><th>Admin</th><th>Role</th><th>2FA</th><th>Last sign-in</th></tr></thead><tbody>
      <?php foreach ($admins as $ad): ?>
        <tr><td><div class="td-name"><?= e($ad['name']) ?></div><div class="td-sub"><?= e($ad['email']) ?></div></td>
          <td><span class="badge badge-<?= $ad['role'] === 'superadmin' ? 'yellow' : 'blue' ?>"><?= e($ad['role']) ?></span></td>
          <td><?= !empty($ad['totp_enabled']) ? '<span class="badge badge-green">On</span>' : '<span class="badge badge-red">Off</span>' ?></td>
          <td class="td-sub"><?= $ad['last_login_at'] ? date('j M, g:i a', strtotime($ad['last_login_at'])) : 'Never' ?></td></tr>
      <?php endforeach; ?>
    </tbody></table>
  </div>
  <div class="form-card">
    <div class="form-card-title">Least-privilege database users</div>
    <p class="td-sub" style="margin-bottom:12px">Run this once in phpMyAdmin (SQL tab) as root, then update <code>.env</code>. Even if someone found a bug in the site, the app user could not drop tables, create users or rewrite the logs.</p>
    <pre class="sql-box" id="sqlBox"><?= e($sql) ?></pre>
    <div class="form-actions"><button class="btn-admin btn-outline-admin btn-sm-admin" onclick="navigator.clipboard.writeText(document.getElementById('sqlBox').textContent).then(()=>adminToast('SQL copied'))">Copy SQL</button></div>
    <p class="td-sub" style="margin-top:14px"><strong>XAMPP:</strong> MySQL's root account has no password by default. Set one in phpMyAdmin → User accounts → root → Edit privileges → Change password, then put the same password in <code>xampp/phpMyAdmin/config.inc.php</code>.</p>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
