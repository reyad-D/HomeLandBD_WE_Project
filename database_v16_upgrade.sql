-- ============================================================
--  v16 upgrade — run this in phpMyAdmin > HomeLandBD > SQL tab
-- ============================================================

-- 1. Appointment / Payment table
CREATE TABLE IF NOT EXISTS appointments (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  property_id      INT UNSIGNED NOT NULL,
  amount           DECIMAL(15,2) NOT NULL,         -- booking fee paid
  payment_method   VARCHAR(60)  DEFAULT 'sslcommerz',
  tran_id          VARCHAR(100) NOT NULL UNIQUE,    -- SSLCommerz transaction id
  val_id           VARCHAR(100) DEFAULT NULL,       -- SSLCommerz validation id
  status           ENUM('pending','completed','failed','cancelled') DEFAULT 'pending',
  visitor_name     VARCHAR(120) NOT NULL,
  visitor_phone    VARCHAR(30)  NOT NULL,
  visit_date       DATE         DEFAULT NULL,
  notes            TEXT         DEFAULT NULL,
  invoice_no       VARCHAR(30)  NOT NULL UNIQUE,    -- e.g. INV-2026-000001
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)     REFERENCES users(id)       ON DELETE CASCADE,
  FOREIGN KEY (property_id) REFERENCES properties(id)  ON DELETE CASCADE
) ENGINE=InnoDB;
