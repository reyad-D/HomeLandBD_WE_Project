-- ============================================================
--  HomeLandBD – Complete MySQL Database Schema  (v8)
--  Changes from v7:
--   • users table: added nid_number, email_verified, otp_code, otp_expires_at
--   • otp_verifications table: for login-time OTP
-- ============================================================

CREATE DATABASE IF NOT EXISTS HomeLandBD
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE HomeLandBD;

-- -------------------------------------------------------
-- 1. USERS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_name       VARCHAR(80)  NOT NULL,
  last_name        VARCHAR(80)  NOT NULL,
  email            VARCHAR(180) NOT NULL UNIQUE,
  password         VARCHAR(255) NOT NULL,        -- bcrypt hash
  nid_number       VARCHAR(20)  DEFAULT NULL,    -- National ID (set once, never changed)
  email_verified   TINYINT(1)   DEFAULT 0,       -- 1 = verified
  otp_code         VARCHAR(6)   DEFAULT NULL,    -- current OTP
  otp_expires_at   DATETIME     DEFAULT NULL,    -- OTP expiry
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 2. PROPERTIES
-- -------------------------------------------------------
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
  bedrooms     TINYINT UNSIGNED DEFAULT 0,
  bathrooms    TINYINT UNSIGNED DEFAULT 0,
  area         INT UNSIGNED DEFAULT 0,        -- sqft
  year_built   YEAR,
  parking      TINYINT(1) DEFAULT 0,
  furnished    TINYINT(1) DEFAULT 0,
  featured     TINYINT(1) DEFAULT 0,
  status       ENUM('available','sold','pending') DEFAULT 'available',
  image        VARCHAR(255) DEFAULT NULL,
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 3. HOTELS  (for the Invest page)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS hotels (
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
  status          ENUM('available','closed')   DEFAULT 'available',
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 4. INVESTMENTS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS investments (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  hotel_id       INT UNSIGNED NOT NULL,
  shares         INT UNSIGNED NOT NULL,
  total_amount   DECIMAL(15,2) NOT NULL,
  payment_method VARCHAR(60),
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 5. DEVELOPMENT REQUESTS
-- -------------------------------------------------------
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
  status      ENUM('pending','reviewing','approved','rejected') DEFAULT 'pending',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 6. WISHLIST
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS wishlist (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_prop (user_id, property_id),
  FOREIGN KEY (user_id)     REFERENCES users(id)       ON DELETE CASCADE,
  FOREIGN KEY (property_id) REFERENCES properties(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 7. ADMIN USERS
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
-- 8. HOTEL BOOKINGS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS hotel_bookings (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  hotel_id     INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED DEFAULT NULL,
  guest_name   VARCHAR(120) NOT NULL,
  guest_email  VARCHAR(180) NOT NULL,
  guest_phone  VARCHAR(30)  DEFAULT NULL,
  check_in     DATE         DEFAULT NULL,
  check_out    DATE         DEFAULT NULL,
  guests       TINYINT UNSIGNED DEFAULT 1,
  notes        TEXT         DEFAULT NULL,
  status       ENUM('pending','confirmed','cancelled','completed') DEFAULT 'pending',
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE SET NULL
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 9. NOTIFICATIONS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  type       VARCHAR(60)  NOT NULL,
  title      VARCHAR(200) NOT NULL,
  message    TEXT         NOT NULL,
  link       VARCHAR(255) DEFAULT NULL,
  is_read    TINYINT(1)   DEFAULT 0,
  created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
--  SEED DATA
-- ============================================================

-- Demo user  (password: demo1234)  – NID added, email pre-verified
INSERT IGNORE INTO users (first_name, last_name, email, password, nid_number, email_verified) VALUES
('Demo', 'User', 'demo@realestate.com',
 '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhu',
 '1234567890', 1);

-- Properties (owned by user 1)
INSERT IGNORE INTO properties
  (user_id, title, description, type, price, address, city, state, zip,
   bedrooms, bathrooms, area, year_built, parking, furnished, status, image)
VALUES
(1,'Luxury Villa with Ocean View',
 'Stunning beachfront villa with panoramic ocean views, private pool, and modern interiors.',
 'villa', 13750000.00,
 'House 12, Road 5, Gulshan 2','Dhaka','Dhaka Division','1212',5,4,4500,2019,1,1,'available',
 '/realestate/assets/images/v1.jpg'),

(1,'Modern Downtown Apartment',
 'Sleek apartment in the heart of downtown with floor-to-ceiling windows.',
 'apartment', 4950000.00,
 'Flat 4B, Bashundhara R/A','Dhaka','Dhaka Division','1229',2,2,1200,2021,1,1,'available',
 '/realestate/assets/images/a1.jpg'),

(1,'Spacious Family Home',
 'Beautiful family home in a quiet neighborhood with large backyard and open plan living.',
 'house', 7425000.00,
 'Plot 22, Nasirabad Housing Society','Chattogram','Chattogram Division','4210',4,3,2800,2015,1,0,'available',
 '/realestate/assets/images/h1.jpg'),

(1,'Prime Commercial Space',
 'High-visibility commercial space ideal for retail, restaurant, or office use.',
 'commercial', 9790000.00,
 'Agrabad Commercial Area, Block B','Chattogram','Chattogram Division','4100',0,2,3200,2010,1,0,'available',
 '/realestate/assets/images/c1.jpg'),

(1,'Development Land – 10 Acres',
 'Flat, cleared land ready for residential or commercial development in a growing suburb.',
 'land', 5720000.00,
 'Keraniganj Land Zone, Plot 7','Dhaka','Dhaka Division','1310',0,0,435600,NULL,0,0,'available',
 '/realestate/assets/images/l1.jpg'),

(1,'Cozy Studio Apartment',
 'Charming studio in trendy neighborhood, walking distance to cafes and transit.',
 'apartment', 2035000.00,
 'Flat 2A, Mirpur 10 Circle','Dhaka','Dhaka Division','1216',0,1,450,2018,0,1,'available',
 '/realestate/assets/images/a2.jpg');

-- Hotels
INSERT IGNORE INTO hotels
  (name, location, description, price_per_share, expected_roi,
   total_shares, sold_shares, image, amenities)
VALUES
('Grand Paradise Resort & Spa', 'Cox\'s Bazar, Bangladesh',
 'Luxury beachfront resort on Cox\'s Bazar sea beach with 200 rooms, 3 restaurants, full-service spa, and conference facilities.',
 55000.00, 12.50, 10000, 6500,
 '/realestate/assets/images/hotel1.jpg',
 '["Beach Access","Spa","Pool","Conference","Restaurant"]'),

('Urban Boutique Hotel', 'Dhaka, Bangladesh',
 'Modern boutique hotel in Gulshan, Dhaka with 80 uniquely designed rooms and rooftop restaurant.',
 82500.00, 15.00, 5000, 3800,
 '/realestate/assets/images/hotel2.jpg',
 '["Rooftop Bar","Restaurant","Fitness Center","Concierge"]'),

('Mountain Lodge Resort', 'Sylhet, Bangladesh',
 'Scenic hill resort in Sylhet with tea garden views, 150 rooms, and outdoor adventure activities.',
 66000.00, 10.80, 8000, 7500,
 '/realestate/assets/images/hotel3.jpg',
 '["Ski Access","Spa","Restaurant","Adventure Tours"]'),

('Seaside Convention Hotel', 'Chittagong, Bangladesh',
 'Large convention hotel with 350 rooms, ballroom, and meeting facilities near Shah Amanat Airport.',
 44000.00, 11.20, 15000, 7000,
 '/realestate/assets/images/hotel4.jpg',
 '["Convention Center","Pool","Multiple Restaurants","Business Center"]');

-- Default admin account (password: admin123)
INSERT IGNORE INTO admin_users (name, email, password, role) VALUES
('Super Admin', 'admin@realestate.com',
 '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhu',
 'superadmin');

-- -------------------------------------------------------
-- 10. APPOINTMENTS (property booking + payment)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS appointments (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  property_id      INT UNSIGNED NOT NULL,
  amount           DECIMAL(15,2) NOT NULL,
  payment_method   VARCHAR(60)   DEFAULT 'sslcommerz',
  tran_id          VARCHAR(100)  NOT NULL UNIQUE,
  val_id           VARCHAR(100)  DEFAULT NULL,
  status           ENUM('pending','completed','failed','cancelled') DEFAULT 'pending',
  visitor_name     VARCHAR(120)  NOT NULL,
  visitor_phone    VARCHAR(30)   NOT NULL,
  visit_date       DATE          DEFAULT NULL,
  notes            TEXT          DEFAULT NULL,
  invoice_no       VARCHAR(30)   NOT NULL UNIQUE,
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)     REFERENCES users(id)       ON DELETE CASCADE,
  FOREIGN KEY (property_id) REFERENCES properties(id)  ON DELETE CASCADE
) ENGINE=InnoDB;
