-- ============================================================
--  Upgrade an existing v1 HomeLandBD database to v2.
--  BACK UP FIRST:  phpMyAdmin → Export → Quick → Go
--  Written for MariaDB 10.5+ (XAMPP). Run once.
--  For a brand-new install, ignore this and run setup.php.
-- ============================================================

-- users
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL AFTER email,
  ADD COLUMN IF NOT EXISTS status ENUM('active','blocked') NOT NULL DEFAULT 'active' AFTER password,
  ADD COLUMN IF NOT EXISTS last_login_at DATETIME NULL AFTER status,
  ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- properties
ALTER TABLE properties
  ADD COLUMN IF NOT EXISTS featured TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS views INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  MODIFY year_built SMALLINT UNSIGNED NULL,
  ADD INDEX IF NOT EXISTS idx_prop_status_created (status, created_at),
  ADD INDEX IF NOT EXISTS idx_prop_type (type),
  ADD INDEX IF NOT EXISTS idx_prop_city (city),
  ADD INDEX IF NOT EXISTS idx_prop_price (price);
ALTER TABLE properties ADD FULLTEXT INDEX IF NOT EXISTS ft_prop_search (title, city, address, description);
ALTER TABLE properties ADD CONSTRAINT chk_prop_price CHECK (price > 0);

-- old image paths were stored as /realestate/uploads/... – make them relative
UPDATE properties SET image = SUBSTRING(image, 13) WHERE image LIKE '/realestate/uploads/%';
UPDATE hotels     SET image = SUBSTRING(image, 13) WHERE image LIKE '/realestate/uploads/%';

-- hotels
ALTER TABLE hotels
  MODIFY price_per_share DECIMAL(12,2) NOT NULL,
  ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ADD INDEX IF NOT EXISTS idx_hotel_status (status);
UPDATE hotels SET sold_shares = total_shares WHERE sold_shares > total_shares;
ALTER TABLE hotels ADD CONSTRAINT chk_hotel_shares CHECK (sold_shares <= total_shares);

-- investments
ALTER TABLE investments
  ADD COLUMN IF NOT EXISTS price_per_share DECIMAL(12,2) NULL AFTER shares,
  ADD COLUMN IF NOT EXISTS payment_status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending' AFTER payment_method,
  ADD COLUMN IF NOT EXISTS reference CHAR(16) NULL AFTER payment_status,
  ADD INDEX IF NOT EXISTS idx_inv_user (user_id, created_at);
UPDATE investments SET price_per_share = total_amount / shares WHERE price_per_share IS NULL;
UPDATE investments SET reference = UPPER(SUBSTRING(MD5(CONCAT(id, RAND())), 1, 16)) WHERE reference IS NULL;
UPDATE investments SET payment_method = 'Bank Transfer' WHERE payment_method IS NULL;
ALTER TABLE investments
  MODIFY price_per_share DECIMAL(12,2) NOT NULL,
  MODIFY reference CHAR(16) NOT NULL,
  MODIFY payment_method VARCHAR(40) NOT NULL,
  ADD UNIQUE INDEX IF NOT EXISTS uq_inv_reference (reference);

-- development requests
ALTER TABLE development_requests
  ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ADD INDEX IF NOT EXISTS idx_dev_status (status, created_at);

-- admin users
ALTER TABLE admin_users ADD COLUMN IF NOT EXISTS last_login_at DATETIME NULL;

-- new tables
CREATE TABLE IF NOT EXISTS inquiries (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NULL,
  name        VARCHAR(120) NOT NULL,
  email       VARCHAR(180) NOT NULL,
  phone       VARCHAR(20)  NULL,
  message     TEXT NOT NULL,
  status      ENUM('new','contacted','closed') NOT NULL DEFAULT 'new',
  ip          VARCHAR(45) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_inq_prop FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  CONSTRAINT fk_inq_user FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE SET NULL,
  KEY idx_inq_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scope        ENUM('user','admin') NOT NULL,
  email        VARCHAR(180) NOT NULL,
  ip           VARCHAR(45)  NOT NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_attempts_lookup (scope, email, ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id   INT UNSIGNED NULL,
  action     VARCHAR(60)  NOT NULL,
  target     VARCHAR(120) NULL,
  ip         VARCHAR(45)  NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- IMPORTANT: the old default admin password (admin123) is public.
-- After this migration, log in and change it immediately, or run:
--   UPDATE admin_users SET password = '<new bcrypt hash>' WHERE email = 'admin@realestate.com';
