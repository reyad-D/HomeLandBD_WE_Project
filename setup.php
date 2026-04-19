<?php
/**
 * setup.php  –  First-time setup helper
 * Run this ONCE at: http://localhost/realestate/setup.php
 * DELETE this file after setup is complete!
 */

define('DB_HOST',    'localhost');
define('DB_NAME',    'HomeLandBD');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');
define('SITE_NAME',  'HomeLandBD');
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', '/realestate/uploads/');

$done   = [];
$errors = [];
$pdo    = null;

// ---- Step 1: Connect to MySQL (no DB yet) & create database ----
try {
    $tmp = new PDO(
        sprintf('mysql:host=%s;charset=%s', DB_HOST, DB_CHARSET),
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $tmp->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $done[] = '✅ MySQL connected and database <b>' . DB_NAME . '</b> is ready.';
} catch (PDOException $e) {
    $errors[] = '❌ Cannot connect to MySQL: ' . $e->getMessage()
              . '<br>👉 Make sure MySQL is running in XAMPP and DB_USER/DB_PASS in config.php are correct.';
}

// ---- Step 2: Connect WITH the database ----
if (empty($errors)) {
    try {
        $pdo = new PDO(
            sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET),
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        $done[] = '✅ Connected to database <b>' . DB_NAME . '</b>.';
    } catch (PDOException $e) {
        $errors[] = '❌ Could not select database: ' . $e->getMessage();
    }
}

// ---- Step 3: Create all tables ----
if ($pdo && empty($errors)) {
    $tables = [
        'users' => "CREATE TABLE IF NOT EXISTS users (
            id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            first_name   VARCHAR(80)  NOT NULL,
            last_name    VARCHAR(80)  NOT NULL,
            email        VARCHAR(180) NOT NULL UNIQUE,
            password         VARCHAR(255) NOT NULL,
            nid_number       VARCHAR(20)  DEFAULT NULL,
            email_verified   TINYINT(1)   DEFAULT 0,
            otp_code         VARCHAR(6)   DEFAULT NULL,
            otp_expires_at   DATETIME     DEFAULT NULL,
            created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        'properties' => "CREATE TABLE IF NOT EXISTS properties (
            id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id      INT UNSIGNED NOT NULL,
            title        VARCHAR(200) NOT NULL,
            description  TEXT,
            type         ENUM('villa','apartment','house','commercial','land') NOT NULL,
            price        DECIMAL(15,2) NOT NULL,
            address      VARCHAR(255),
            city         VARCHAR(100),
            state        VARCHAR(100),
            zip          VARCHAR(20),
            bedrooms     TINYINT UNSIGNED DEFAULT 0,
            bathrooms    TINYINT UNSIGNED DEFAULT 0,
            area         INT UNSIGNED DEFAULT 0,
            year_built   YEAR,
            parking      TINYINT(1) DEFAULT 0,
            furnished    TINYINT(1) DEFAULT 0,
            featured     TINYINT(1) DEFAULT 0,
            status       ENUM('available','sold','pending') DEFAULT 'available',
            image        VARCHAR(255) DEFAULT NULL,
            created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        'hotels' => "CREATE TABLE IF NOT EXISTS hotels (
            id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name            VARCHAR(200) NOT NULL,
            location        VARCHAR(200),
            description     TEXT,
            price_per_share DECIMAL(10,2) NOT NULL,
            expected_roi    DECIMAL(5,2)  NOT NULL,
            total_shares    INT UNSIGNED  NOT NULL,
            sold_shares     INT UNSIGNED  DEFAULT 0,
            image           VARCHAR(255)  DEFAULT NULL,
            amenities       TEXT,
            status          ENUM('available','closed') DEFAULT 'available',
            created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        'investments' => "CREATE TABLE IF NOT EXISTS investments (
            id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id        INT UNSIGNED NOT NULL,
            hotel_id       INT UNSIGNED NOT NULL,
            shares         INT UNSIGNED NOT NULL,
            total_amount   DECIMAL(15,2) NOT NULL,
            payment_method VARCHAR(60),
            created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
            FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        'development_requests' => "CREATE TABLE IF NOT EXISTS development_requests (
            id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id     INT UNSIGNED NOT NULL,
            title       VARCHAR(200) NOT NULL,
            description TEXT,
            dev_type    VARCHAR(100),
            budget      DECIMAL(15,2),
            timeline    VARCHAR(100),
            address     VARCHAR(255),
            city        VARCHAR(100),
            state       VARCHAR(100),
            land_area   INT UNSIGNED,
            status      ENUM('pending','reviewing','approved','rejected') DEFAULT 'pending',
            created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        'wishlist' => "CREATE TABLE IF NOT EXISTS wishlist (
            id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id     INT UNSIGNED NOT NULL,
            property_id INT UNSIGNED NOT NULL,
            created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_user_prop (user_id, property_id),
            FOREIGN KEY (user_id)     REFERENCES users(id)       ON DELETE CASCADE,
            FOREIGN KEY (property_id) REFERENCES properties(id)  ON DELETE CASCADE
        ) ENGINE=InnoDB",

        'hotel_bookings' => "CREATE TABLE IF NOT EXISTS hotel_bookings (
            id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            hotel_id     INT UNSIGNED NOT NULL,
            user_id      INT UNSIGNED DEFAULT NULL,
            guest_name   VARCHAR(120) NOT NULL,
            guest_email  VARCHAR(180) NOT NULL,
            guest_phone  VARCHAR(30)  DEFAULT NULL,
            check_in     DATE DEFAULT NULL,
            check_out    DATE DEFAULT NULL,
            guests       TINYINT UNSIGNED DEFAULT 1,
            notes        TEXT DEFAULT NULL,
            status       ENUM('pending','confirmed','cancelled','completed') DEFAULT 'pending',
            created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE SET NULL
        ) ENGINE=InnoDB",

        'notifications' => "CREATE TABLE IF NOT EXISTS notifications (
            id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id    INT UNSIGNED NOT NULL,
            type       VARCHAR(60)  NOT NULL,
            title      VARCHAR(200) NOT NULL,
            message    TEXT         NOT NULL,
            link       VARCHAR(255) DEFAULT NULL,
            is_read    TINYINT(1)   DEFAULT 0,
            created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        'admin_users' => "CREATE TABLE IF NOT EXISTS admin_users (
            id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name       VARCHAR(120) NOT NULL,
            email      VARCHAR(180) NOT NULL UNIQUE,
            password   VARCHAR(255) NOT NULL,
            role       ENUM('superadmin','admin') DEFAULT 'admin',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",
    ];

    foreach ($tables as $name => $sql) {
        try {
            $pdo->exec($sql);
            $done[] = "✅ Table <b>$name</b> is ready.";
        } catch (PDOException $e) {
            $errors[] = "❌ Table $name error: " . $e->getMessage();
        }
    }

    // Add featured column if upgrading from older version
    try {
        $pdo->exec("ALTER TABLE properties ADD COLUMN IF NOT EXISTS featured TINYINT(1) DEFAULT 0");
    } catch (PDOException $e) { /* ignore — column already exists */ }
}

// ---- Step 4: Seed demo user ----
if ($pdo && empty($errors)) {
    try {
        $exists = $pdo->query("SELECT COUNT(*) FROM users WHERE email='demo@realestate.com'")->fetchColumn();
        if (!$exists) {
            $hash = password_hash('demo1234', PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, nid_number, email_verified) VALUES (?,?,?,?,?,1)")
                ->execute(['Demo', 'User', 'demo@realestate.com', $hash, '1234567890']);
            $done[] = '✅ Demo user created: <b>demo@realestate.com</b> / <b>demo1234</b>';
        } else {
            $done[] = '✅ Demo user already exists.';
        }
    } catch (PDOException $e) {
        $errors[] = '❌ Demo user error: ' . $e->getMessage();
    }
}

// ---- Step 5: Seed demo properties ----
if ($pdo && empty($errors)) {
    try {
        $propCount = $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn();
        if ($propCount == 0) {
            $userId = $pdo->query("SELECT id FROM users WHERE email='demo@realestate.com'")->fetchColumn();
            $props = [
                [$userId,'Luxury Villa with Ocean View','Stunning beachfront villa with panoramic ocean views, private pool, and modern interiors.','villa',13750000.00,'House 12, Road 5, Gulshan 2','Dhaka','Dhaka Division','1212',5,4,4500,2019,1,1,'available','/realestate/assets/images/v1.jpg'],
                [$userId,'Modern Downtown Apartment','Sleek apartment in the heart of downtown with floor-to-ceiling windows.','apartment',4950000.00,'Flat 4B, Bashundhara R/A','Dhaka','Dhaka Division','1229',2,2,1200,2021,1,1,'available','/realestate/assets/images/a1.jpg'],
                [$userId,'Spacious Family Home','Beautiful family home in a quiet neighborhood with large backyard and open plan living.','house',7425000.00,'Plot 22, Nasirabad Housing Society','Chattogram','Chattogram Division','4210',4,3,2800,2015,1,0,'available','/realestate/assets/images/h1.jpg'],
                [$userId,'Prime Commercial Space','High-visibility commercial space ideal for retail, restaurant, or office use.','commercial',9790000.00,'Agrabad Commercial Area, Block B','Chattogram','Chattogram Division','4100',0,2,3200,2010,1,0,'available','/realestate/assets/images/c1.jpg'],
                [$userId,'Development Land – 10 Acres','Flat, cleared land ready for residential or commercial development in a growing suburb.','land',5720000.00,'Keraniganj Land Zone, Plot 7','Dhaka','Dhaka Division','1310',0,0,435600,null,0,0,'available','/realestate/assets/images/l1.jpg'],
                [$userId,'Cozy Studio Apartment','Charming studio in trendy neighborhood, walking distance to cafes and transit.','apartment',2035000.00,'Flat 2A, Mirpur 10 Circle','Dhaka','Dhaka Division','1216',0,1,450,2018,0,1,'available','/realestate/assets/images/a2.jpg'],
            ];
            $st = $pdo->prepare("INSERT INTO properties (user_id,title,description,type,price,address,city,state,zip,bedrooms,bathrooms,area,year_built,parking,furnished,status,image) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            foreach ($props as $p) $st->execute($p);
            $done[] = '✅ Demo properties seeded (' . count($props) . ' listings).';
        } else {
            $done[] = "✅ Properties already exist ($propCount rows) — skipped seeding.";
        }
    } catch (PDOException $e) {
        $errors[] = '❌ Properties seed error: ' . $e->getMessage();
    }
}

// ---- Step 6: Seed demo hotels ----
if ($pdo && empty($errors)) {
    try {
        $hotelCount = $pdo->query("SELECT COUNT(*) FROM hotels")->fetchColumn();
        if ($hotelCount == 0) {
            $hotels = [
                ['Grand Paradise Resort & Spa','Cox\'s Bazar, Bangladesh','Luxury beachfront resort on Cox\'s Bazar sea beach with 200 rooms, 3 restaurants, full-service spa, and conference facilities.',55000.00,12.50,10000,6500,'/realestate/assets/images/hotel1.jpg','["Beach Access","Spa","Pool","Conference","Restaurant"]'],
                ['Urban Boutique Hotel','Dhaka, Bangladesh','Modern boutique hotel in Gulshan, Dhaka with 80 uniquely designed rooms and rooftop restaurant.',82500.00,15.00,5000,3800,'/realestate/assets/images/hotel2.jpg','["Rooftop Bar","Restaurant","Fitness Center","Concierge"]'],
                ['Mountain Lodge Resort','Sylhet, Bangladesh','Scenic hill resort in Sylhet with tea garden views, 150 rooms, and outdoor adventure activities.',66000.00,10.80,8000,7500,'/realestate/assets/images/hotel3.jpg','["Ski Access","Spa","Restaurant","Adventure Tours"]'],
                ['Seaside Convention Hotel','Chittagong, Bangladesh','Large convention hotel with 350 rooms, ballroom, and meeting facilities near Shah Amanat Airport.',44000.00,11.20,15000,7000,'/realestate/assets/images/hotel4.jpg','["Convention Center","Pool","Multiple Restaurants","Business Center"]'],
            ];
            $st = $pdo->prepare("INSERT INTO hotels (name,location,description,price_per_share,expected_roi,total_shares,sold_shares,image,amenities) VALUES (?,?,?,?,?,?,?,?,?)");
            foreach ($hotels as $h) $st->execute($h);
            $done[] = '✅ Demo hotels seeded (' . count($hotels) . ' hotels).';
        } else {
            $done[] = "✅ Hotels already exist ($hotelCount rows) — skipped seeding.";
        }
    } catch (PDOException $e) {
        $errors[] = '❌ Hotels seed error: ' . $e->getMessage();
    }
}

// ---- Step 7: Create default admin account ----
if ($pdo && empty($errors)) {
    try {
        $adminCount = $pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
        if ($adminCount == 0) {
            $hash = password_hash('admin123', PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO admin_users (name, email, password, role) VALUES (?,?,?,?)")
                ->execute(['Super Admin', 'admin@realestate.com', $hash, 'superadmin']);
            $done[] = '✅ Admin account created: <b>admin@realestate.com</b> / <b>admin123</b>';
        } else {
            $done[] = '✅ Admin account already exists — skipped.';
        }
    } catch (PDOException $e) {
        $errors[] = '❌ Admin account error: ' . $e->getMessage();
    }
}

// ---- Step 8: Create uploads directory ----
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
    $done[] = '✅ Uploads directory created.';
} else {
    $done[] = '✅ Uploads directory exists.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>HomeLandBD – Setup</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Outfit',sans-serif;background:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px}
    .card{background:white;border-radius:16px;padding:36px;max-width:580px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,0.3)}
    .logo{display:flex;align-items:center;gap:10px;margin-bottom:24px}
    .logo span{font-weight:800;font-size:1.3rem}
    h2{margin-bottom:6px;font-size:1.4rem}
    p.sub{color:#64748b;font-size:0.85rem;margin-bottom:24px}
    .step{padding:9px 14px;border-radius:8px;font-size:0.86rem;margin-bottom:7px;line-height:1.5}
    .step.ok{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
    .step.err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
    .divider{height:1px;background:#e2e8f0;margin:20px 0}
    .info-box{background:#f8fafc;border-radius:10px;padding:16px;margin-bottom:20px;font-size:0.85rem}
    .info-box h4{margin-bottom:10px;font-size:0.9rem}
    .cred{display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #e2e8f0}
    .cred:last-child{border-bottom:none}
    .cred span:first-child{color:#64748b}
    .cred strong{font-family:monospace;background:#f1f5f9;padding:2px 8px;border-radius:4px}
    .btn{display:inline-flex;align-items:center;gap:6px;padding:10px 20px;border-radius:8px;font-weight:700;font-size:0.88rem;cursor:pointer;border:none;text-decoration:none;margin-top:4px}
    .btn-primary{background:#0d9f6e;color:white}
    .btn-admin{background:#0f172a;color:white}
    .btns{display:flex;gap:10px;flex-wrap:wrap;margin-top:16px}
    .warn{background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px 14px;font-size:0.82rem;color:#92400e;margin-top:16px}
  </style>
</head>
<body>
<div class="card">
  <div class="logo">
    <img src="/realestate/assets/logo/logo.jpg" alt="HomeLandBD" style="height:36px;object-fit:contain;" onerror="this.style.display='none'" />
    <span>HomeLandBD</span>
  </div>

  <?php if (empty($errors)): ?>
    <h2>✅ Setup Complete!</h2>
    <p class="sub">Database, tables, and seed data are all ready.</p>
  <?php else: ?>
    <h2>⚠ Setup Encountered Errors</h2>
    <p class="sub">Fix the errors below and refresh this page.</p>
  <?php endif; ?>

  <?php foreach ($done as $msg): ?>
    <div class="step ok"><?= $msg ?></div>
  <?php endforeach; ?>
  <?php foreach ($errors as $msg): ?>
    <div class="step err"><?= $msg ?></div>
  <?php endforeach; ?>

  <div class="divider"></div>

  <div class="info-box">
    <h4>🔐 Login Credentials</h4>
    <div class="cred"><span>User Email</span><strong>demo@realestate.com</strong></div>
    <div class="cred"><span>User Password</span><strong>demo1234</strong></div>
    <div class="cred"><span>Admin Email</span><strong>admin@realestate.com</strong></div>
    <div class="cred"><span>Admin Password</span><strong>admin123</strong></div>
  </div>

  <?php if (empty($errors)): ?>
  <div class="btns">
    <a href="index.php" class="btn btn-primary">🌐 Open Website</a>
    <a href="admin/login.php" class="btn btn-admin">🔑 Admin Panel</a>
  </div>
  <?php endif; ?>

  <div class="warn">
    ⚠ <strong>Security Warning:</strong> Delete <code>setup.php</code> after setup is complete!
    Do not leave this file on a production server.
  </div>
</div>
</body>
</html>
