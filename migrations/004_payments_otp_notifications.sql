-- ============================================================
--  004 – features brought over from the v16 build, rebuilt for v2
--  * Email verification + password reset codes (OTP)
--  * NID (stored encrypted) and profile photo on users
--  * Property visit appointments paid through SSLCommerz
--  * In-app notifications
--  Statements are separated by "-- @@" lines (see includes/migrator.php).
-- ============================================================

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS nid_enc           VARCHAR(255) NULL AFTER phone,
  ADD COLUMN IF NOT EXISTS nid_hash          CHAR(64)     NULL AFTER nid_enc,
  ADD COLUMN IF NOT EXISTS avatar            VARCHAR(255) NULL AFTER nid_hash,
  ADD COLUMN IF NOT EXISTS email_verified_at DATETIME     NULL AFTER avatar
-- @@
ALTER TABLE users ADD UNIQUE INDEX IF NOT EXISTS uq_users_nid (nid_hash)
-- @@
-- password-reset requests are rate-limited through the same table as logins
ALTER TABLE login_attempts MODIFY scope ENUM('user','admin','reset') NOT NULL
-- @@
-- Everyone who registered before this update keeps working without a code
UPDATE users SET email_verified_at = created_at WHERE email_verified_at IS NULL
-- @@
CREATE TABLE IF NOT EXISTS email_codes (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  purpose     ENUM('verify','reset') NOT NULL,
  code_hash   CHAR(64)  NOT NULL,             -- HMAC of the 6-digit code; the code itself is never stored
  attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expires_at  DATETIME  NOT NULL,
  used_at     DATETIME  NULL,
  ip          VARCHAR(45) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_codes_user (user_id, purpose, created_at),
  CONSTRAINT fk_codes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
-- @@
CREATE TABLE IF NOT EXISTS appointments (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  property_id    INT UNSIGNED NOT NULL,
  invoice_no     VARCHAR(30)  NULL,
  tran_id        VARCHAR(40)  NOT NULL,
  amount         DECIMAL(12,2) NOT NULL,
  currency       CHAR(3)      NOT NULL DEFAULT 'BDT',
  gateway        ENUM('sslcommerz','demo') NOT NULL DEFAULT 'sslcommerz',
  payment_status ENUM('pending','paid','failed','cancelled') NOT NULL DEFAULT 'pending',
  visit_status   ENUM('requested','confirmed','visited','cancelled') NOT NULL DEFAULT 'requested',
  visitor_name   VARCHAR(120) NOT NULL,
  visitor_phone  VARCHAR(20)  NOT NULL,
  visit_date     DATE         NOT NULL,
  notes          VARCHAR(1000) NULL,
  val_id         VARCHAR(80)  NULL,
  bank_tran_id   VARCHAR(80)  NULL,
  card_type      VARCHAR(60)  NULL,
  paid_at        DATETIME     NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_appt_tran (tran_id),
  UNIQUE KEY uq_appt_invoice (invoice_no),
  KEY idx_appt_user (user_id, created_at),
  KEY idx_appt_status (payment_status),
  CONSTRAINT chk_appt_amount CHECK (amount > 0),
  CONSTRAINT fk_appt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_appt_prop FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
-- @@
CREATE TABLE IF NOT EXISTS notifications (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  type        VARCHAR(40)  NOT NULL,
  title       VARCHAR(160) NOT NULL,
  message     VARCHAR(500) NOT NULL,
  link        VARCHAR(255) NULL,
  read_at     DATETIME     NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_user (user_id, read_at, created_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
-- @@
-- Money changes on appointments are recorded at database level too (skipped on hosts without triggers)
DROP TRIGGER IF EXISTS trg_appt_log_upd
-- @@
CREATE TRIGGER trg_appt_log_upd AFTER UPDATE ON appointments FOR EACH ROW
  INSERT INTO db_change_log (table_name, op, row_id, summary, db_user)
  SELECT 'appointments', 'UPDATE', NEW.id,
         LEFT(CONCAT_WS('; ', CONCAT('invoice ', COALESCE(NEW.invoice_no, NEW.tran_id)),
           IF(NEW.payment_status <> OLD.payment_status, CONCAT('payment ', OLD.payment_status, ' -> ', NEW.payment_status), NULL),
           IF(NEW.amount <> OLD.amount, CONCAT('amount ', OLD.amount, ' -> ', NEW.amount), NULL)), 255),
         USER()
  FROM DUAL WHERE NEW.payment_status <> OLD.payment_status OR NEW.amount <> OLD.amount
-- @@
DROP TRIGGER IF EXISTS trg_appt_log_del
-- @@
CREATE TRIGGER trg_appt_log_del AFTER DELETE ON appointments FOR EACH ROW
  INSERT INTO db_change_log (table_name, op, row_id, summary, db_user)
  VALUES ('appointments', 'DELETE', OLD.id, LEFT(CONCAT('invoice ', COALESCE(OLD.invoice_no, OLD.tran_id), ' (', OLD.payment_status, ', ', OLD.amount, ')'), 255), USER())
