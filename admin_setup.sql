-- ============================================================
--  admin_setup.sql  –  Run this AFTER database.sql
--  Adds admin_users table + default admin account
-- ============================================================

USE HomeLandBD;

-- -------------------------------------------------------
-- ADMIN USERS TABLE
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_users (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(120) NOT NULL,
  email      VARCHAR(180) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('superadmin','admin') DEFAULT 'admin',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Add is_admin column to users (for flagging)
-- -------------------------------------------------------
ALTER TABLE properties
  ADD COLUMN IF NOT EXISTS featured TINYINT(1) DEFAULT 0;

-- -------------------------------------------------------
-- Default admin account
-- Email:    admin@realestate.com
-- Password: admin123
-- -------------------------------------------------------
INSERT INTO admin_users (name, email, password, role) VALUES
('Super Admin', 'admin@realestate.com',
 '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhu',
 'superadmin');
-- Note: password hash above = "admin123" via bcrypt
-- If it doesn't match, register via admin/index.php first run

-- -------------------------------------------------------
-- HOTEL BOOKINGS TABLE  (v8 addition)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS hotel_bookings (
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
) ENGINE=InnoDB;
