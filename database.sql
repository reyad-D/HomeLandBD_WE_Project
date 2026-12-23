-- ============================================================
--  HomeLandBD – database schema (v2)
--  Fresh install: run setup.php, or import this file into an
--  empty database and then run setup.php to create accounts.
--  Upgrading an old database: use migrations/001_upgrade_v1_to_v2.sql
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+06:00';

-- 1. USERS ---------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_name     VARCHAR(80)  NOT NULL,
  last_name      VARCHAR(80)  NOT NULL,
  email          VARCHAR(180) NOT NULL,
  phone          VARCHAR(20)  NULL,
  password       VARCHAR(255) NOT NULL,                 -- bcrypt / argon2 hash
  status         ENUM('active','blocked') NOT NULL DEFAULT 'active',
  last_login_at  DATETIME NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. PROPERTIES ----------------------------------------------
CREATE TABLE IF NOT EXISTS properties (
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
  bedrooms     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  bathrooms    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  area         INT UNSIGNED NOT NULL DEFAULT 0,          -- sqft
  year_built   SMALLINT UNSIGNED NULL,
  parking      TINYINT(1) NOT NULL DEFAULT 0,
  furnished    TINYINT(1) NOT NULL DEFAULT 0,
  featured     TINYINT(1) NOT NULL DEFAULT 0,
  status       ENUM('available','pending','sold') NOT NULL DEFAULT 'available',
  image        VARCHAR(255) NULL,
  views        INT UNSIGNED NOT NULL DEFAULT 0,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_prop_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT chk_prop_price CHECK (price > 0),
  CONSTRAINT chk_prop_year  CHECK (year_built IS NULL OR year_built BETWEEN 1800 AND 2100),
  KEY idx_prop_status_created (status, created_at),
  KEY idx_prop_type  (type),
  KEY idx_prop_city  (city),
  KEY idx_prop_price (price),
  FULLTEXT KEY ft_prop_search (title, city, address, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. HOTELS (fractional investment) --------------------------
CREATE TABLE IF NOT EXISTS hotels (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(200) NOT NULL,
  location        VARCHAR(200),
  description     TEXT,
  price_per_share DECIMAL(12,2) NOT NULL,
  expected_roi    DECIMAL(5,2)  NOT NULL,                -- % per year
  total_shares    INT UNSIGNED  NOT NULL,
  sold_shares     INT UNSIGNED  NOT NULL DEFAULT 0,
  image           VARCHAR(255)  NULL,
  amenities       JSON NULL,
  status          ENUM('available','closed') NOT NULL DEFAULT 'available',
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_hotel_price  CHECK (price_per_share > 0),
  CONSTRAINT chk_hotel_roi    CHECK (expected_roi BETWEEN 0 AND 100),
  CONSTRAINT chk_hotel_shares CHECK (sold_shares <= total_shares),
  KEY idx_hotel_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. INVESTMENTS ---------------------------------------------
CREATE TABLE IF NOT EXISTS investments (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id         INT UNSIGNED NOT NULL,
  hotel_id        INT UNSIGNED NOT NULL,
  shares          INT UNSIGNED NOT NULL,
  price_per_share DECIMAL(12,2) NOT NULL,                -- locked at purchase time
  total_amount    DECIMAL(15,2) NOT NULL,
  payment_method  VARCHAR(40) NOT NULL,
  payment_status  ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  reference       CHAR(16) NOT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_inv_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_inv_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE RESTRICT,
  CONSTRAINT chk_inv_shares CHECK (shares > 0),
  UNIQUE KEY uq_inv_reference (reference),
  KEY idx_inv_user (user_id, created_at),
  KEY idx_inv_hotel (hotel_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. DEVELOPMENT REQUESTS ------------------------------------
CREATE TABLE IF NOT EXISTS development_requests (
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
  status      ENUM('pending','reviewing','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_dev_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  KEY idx_dev_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. WISHLIST ------------------------------------------------
CREATE TABLE IF NOT EXISTS wishlist (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_prop (user_id, property_id),
  CONSTRAINT fk_wish_user FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
  CONSTRAINT fk_wish_prop FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. INQUIRIES (contact-the-seller form) ---------------------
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

-- 8. ADMIN USERS ---------------------------------------------
CREATE TABLE IF NOT EXISTS admin_users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(120) NOT NULL,
  email         VARCHAR(180) NOT NULL,
  password      VARCHAR(255) NOT NULL,
  role          ENUM('superadmin','admin') NOT NULL DEFAULT 'admin',
  last_login_at DATETIME NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. LOGIN ATTEMPTS (brute-force protection) -----------------
CREATE TABLE IF NOT EXISTS login_attempts (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scope        ENUM('user','admin') NOT NULL,
  email        VARCHAR(180) NOT NULL,
  ip           VARCHAR(45)  NOT NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_attempts_lookup (scope, email, ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. ADMIN AUDIT LOG ----------------------------------------
CREATE TABLE IF NOT EXISTS audit_log (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id   INT UNSIGNED NULL,
  action     VARCHAR(60)  NOT NULL,
  target     VARCHAR(120) NULL,
  ip         VARCHAR(45)  NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. DEVELOPMENT DOCUMENTS (land papers, surveys, plans) ----
CREATE TABLE IF NOT EXISTS dev_documents (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id    INT UNSIGNED NOT NULL,
  original_name VARCHAR(200) NOT NULL,
  stored_name   VARCHAR(80)  NOT NULL,
  mime          VARCHAR(60)  NOT NULL,
  size_bytes    INT UNSIGNED NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_doc_req FOREIGN KEY (request_id) REFERENCES development_requests(id) ON DELETE CASCADE,
  UNIQUE KEY uq_doc_stored (stored_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. DEVELOPMENT INTERESTS ("Express interest" on a project) --
CREATE TABLE IF NOT EXISTS dev_interests (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id  INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  message     VARCHAR(500) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_int_req  FOREIGN KEY (request_id) REFERENCES development_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_int_user FOREIGN KEY (user_id)    REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_int_user_req (request_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
