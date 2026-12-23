-- ============================================================
--  003 – Security hardening (run from Admin → Security Center → Database updates,
--  or it runs automatically during setup.php on a fresh install).
--  Statements are separated by lines that contain only  -- @@
-- ============================================================

-- Two-factor login + lockout fields for admins
ALTER TABLE admin_users
  ADD COLUMN IF NOT EXISTS totp_secret     VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS totp_enabled    TINYINT(1)  NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS totp_last_step  BIGINT      NULL,
  ADD COLUMN IF NOT EXISTS password_changed_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS locked_until    DATETIME    NULL
-- @@
CREATE TABLE IF NOT EXISTS admin_recovery_codes (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id   INT UNSIGNED NOT NULL,
  code_hash  VARCHAR(255) NOT NULL,
  used_at    DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rec_admin FOREIGN KEY (admin_id) REFERENCES admin_users(id) ON DELETE CASCADE,
  KEY idx_rec_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
-- @@
-- Tamper-evident audit log: every row stores the hash of the previous row
ALTER TABLE audit_log
  ADD COLUMN IF NOT EXISTS details   VARCHAR(255) NULL AFTER target,
  ADD COLUMN IF NOT EXISTS prev_hash CHAR(64) NULL,
  ADD COLUMN IF NOT EXISTS row_hash  CHAR(64) NULL
-- @@
-- Database-level change log, written by triggers (also catches edits made in phpMyAdmin)
CREATE TABLE IF NOT EXISTS db_change_log (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  table_name VARCHAR(40)  NOT NULL,
  op         ENUM('INSERT','UPDATE','DELETE') NOT NULL,
  row_id     BIGINT UNSIGNED NULL,
  summary    VARCHAR(255) NULL,
  db_user    VARCHAR(120) NULL,
  changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_dcl_time (changed_at),
  KEY idx_dcl_table (table_name, changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
-- @@
-- Settings the app can change at runtime (e.g. maintenance lock)
CREATE TABLE IF NOT EXISTS app_settings (
  name       VARCHAR(60) PRIMARY KEY,
  value      VARCHAR(255) NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci

-- ---------- Logs are append-only: no one can edit or delete them ----------
-- @@
DROP TRIGGER IF EXISTS trg_audit_no_update
-- @@
CREATE TRIGGER trg_audit_no_update BEFORE UPDATE ON audit_log FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_log is append-only'
-- @@
DROP TRIGGER IF EXISTS trg_audit_no_delete
-- @@
CREATE TRIGGER trg_audit_no_delete BEFORE DELETE ON audit_log FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_log is append-only'
-- @@
DROP TRIGGER IF EXISTS trg_dcl_no_update
-- @@
CREATE TRIGGER trg_dcl_no_update BEFORE UPDATE ON db_change_log FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'db_change_log is append-only'
-- @@
DROP TRIGGER IF EXISTS trg_dcl_no_delete
-- @@
CREATE TRIGGER trg_dcl_no_delete BEFORE DELETE ON db_change_log FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'db_change_log is append-only'

-- ---------- Admin accounts: the last super admin can never be removed ----------
-- @@
DROP TRIGGER IF EXISTS trg_admin_keep_super_del
-- @@
CREATE TRIGGER trg_admin_keep_super_del BEFORE DELETE ON admin_users FOR EACH ROW
BEGIN
  IF OLD.role = 'superadmin' AND (SELECT COUNT(*) FROM admin_users WHERE role = 'superadmin') <= 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot delete the last super admin';
  END IF;
END
-- @@
DROP TRIGGER IF EXISTS trg_admin_keep_super_upd
-- @@
CREATE TRIGGER trg_admin_keep_super_upd BEFORE UPDATE ON admin_users FOR EACH ROW
BEGIN
  IF OLD.role = 'superadmin' AND NEW.role <> 'superadmin'
     AND (SELECT COUNT(*) FROM admin_users WHERE role = 'superadmin') <= 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot demote the last super admin';
  END IF;
  IF NEW.password <> OLD.password THEN SET NEW.password_changed_at = NOW(); END IF;
END
-- @@
DROP TRIGGER IF EXISTS trg_admin_log_ins
-- @@
CREATE TRIGGER trg_admin_log_ins AFTER INSERT ON admin_users FOR EACH ROW
  INSERT INTO db_change_log (table_name, op, row_id, summary, db_user)
  VALUES ('admin_users', 'INSERT', NEW.id, CONCAT('created ', NEW.email, ' as ', NEW.role), USER())
-- @@
DROP TRIGGER IF EXISTS trg_admin_log_upd
-- @@
CREATE TRIGGER trg_admin_log_upd AFTER UPDATE ON admin_users FOR EACH ROW
  INSERT INTO db_change_log (table_name, op, row_id, summary, db_user)
  SELECT 'admin_users', 'UPDATE', NEW.id,
         LEFT(CONCAT_WS('; ',
           IF(NEW.email <> OLD.email, CONCAT('email ', OLD.email, ' -> ', NEW.email), NULL),
           IF(NEW.role <> OLD.role, CONCAT('role ', OLD.role, ' -> ', NEW.role), NULL),
           IF(NEW.password <> OLD.password, 'password changed', NULL),
           IF(NEW.totp_enabled <> OLD.totp_enabled, IF(NEW.totp_enabled = 1, '2FA enabled', '2FA disabled'), NULL)), 255),
         USER()
  FROM DUAL
  WHERE NEW.email <> OLD.email OR NEW.role <> OLD.role OR NEW.password <> OLD.password OR NEW.totp_enabled <> OLD.totp_enabled
-- @@
DROP TRIGGER IF EXISTS trg_admin_log_del
-- @@
CREATE TRIGGER trg_admin_log_del AFTER DELETE ON admin_users FOR EACH ROW
  INSERT INTO db_change_log (table_name, op, row_id, summary, db_user)
  VALUES ('admin_users', 'DELETE', OLD.id, CONCAT('deleted ', OLD.email), USER())

-- ---------- Money and accounts: every sensitive change is recorded ----------
-- @@
DROP TRIGGER IF EXISTS trg_inv_log_upd
-- @@
CREATE TRIGGER trg_inv_log_upd AFTER UPDATE ON investments FOR EACH ROW
  INSERT INTO db_change_log (table_name, op, row_id, summary, db_user)
  SELECT 'investments', 'UPDATE', NEW.id,
         LEFT(CONCAT_WS('; ', CONCAT('ref ', NEW.reference),
           IF(NEW.payment_status <> OLD.payment_status, CONCAT('status ', OLD.payment_status, ' -> ', NEW.payment_status), NULL),
           IF(NEW.total_amount <> OLD.total_amount, CONCAT('amount ', OLD.total_amount, ' -> ', NEW.total_amount), NULL),
           IF(NEW.shares <> OLD.shares, CONCAT('shares ', OLD.shares, ' -> ', NEW.shares), NULL)), 255),
         USER()
  FROM DUAL
  WHERE NEW.payment_status <> OLD.payment_status OR NEW.total_amount <> OLD.total_amount OR NEW.shares <> OLD.shares
-- @@
DROP TRIGGER IF EXISTS trg_inv_log_del
-- @@
CREATE TRIGGER trg_inv_log_del AFTER DELETE ON investments FOR EACH ROW
  INSERT INTO db_change_log (table_name, op, row_id, summary, db_user)
  VALUES ('investments', 'DELETE', OLD.id, CONCAT('ref ', OLD.reference, ', ', OLD.shares, ' shares, ', OLD.payment_status), USER())
-- @@
DROP TRIGGER IF EXISTS trg_hotel_log_upd
-- @@
CREATE TRIGGER trg_hotel_log_upd AFTER UPDATE ON hotels FOR EACH ROW
  INSERT INTO db_change_log (table_name, op, row_id, summary, db_user)
  SELECT 'hotels', 'UPDATE', NEW.id,
         LEFT(CONCAT_WS('; ', NEW.name,
           IF(NEW.price_per_share <> OLD.price_per_share, CONCAT('price ', OLD.price_per_share, ' -> ', NEW.price_per_share), NULL),
           IF(NEW.expected_roi <> OLD.expected_roi, CONCAT('roi ', OLD.expected_roi, ' -> ', NEW.expected_roi), NULL),
           IF(NEW.total_shares <> OLD.total_shares, CONCAT('total ', OLD.total_shares, ' -> ', NEW.total_shares), NULL)), 255),
         USER()
  FROM DUAL
  WHERE NEW.price_per_share <> OLD.price_per_share OR NEW.expected_roi <> OLD.expected_roi OR NEW.total_shares <> OLD.total_shares
-- @@
DROP TRIGGER IF EXISTS trg_user_log_upd
-- @@
CREATE TRIGGER trg_user_log_upd AFTER UPDATE ON users FOR EACH ROW
  INSERT INTO db_change_log (table_name, op, row_id, summary, db_user)
  SELECT 'users', 'UPDATE', NEW.id,
         LEFT(CONCAT_WS('; ',
           IF(NEW.email <> OLD.email, CONCAT('email ', OLD.email, ' -> ', NEW.email), NULL),
           IF(NEW.password <> OLD.password, 'password changed', NULL),
           IF(NEW.status <> OLD.status, CONCAT('status ', OLD.status, ' -> ', NEW.status), NULL)), 255),
         USER()
  FROM DUAL
  WHERE NEW.email <> OLD.email OR NEW.password <> OLD.password OR NEW.status <> OLD.status
-- @@
DROP TRIGGER IF EXISTS trg_user_log_del
-- @@
CREATE TRIGGER trg_user_log_del AFTER DELETE ON users FOR EACH ROW
  INSERT INTO db_change_log (table_name, op, row_id, summary, db_user)
  VALUES ('users', 'DELETE', OLD.id, CONCAT('deleted ', OLD.email), USER())
-- @@
DROP TRIGGER IF EXISTS trg_prop_log_upd
-- @@
CREATE TRIGGER trg_prop_log_upd AFTER UPDATE ON properties FOR EACH ROW
  INSERT INTO db_change_log (table_name, op, row_id, summary, db_user)
  SELECT 'properties', 'UPDATE', NEW.id,
         LEFT(CONCAT_WS('; ', LEFT(NEW.title, 60),
           IF(NEW.price <> OLD.price, CONCAT('price ', OLD.price, ' -> ', NEW.price), NULL),
           IF(NEW.user_id <> OLD.user_id, CONCAT('owner ', OLD.user_id, ' -> ', NEW.user_id), NULL)), 255),
         USER()
  FROM DUAL
  WHERE NEW.price <> OLD.price OR NEW.user_id <> OLD.user_id
-- @@
DROP TRIGGER IF EXISTS trg_prop_log_del
-- @@
CREATE TRIGGER trg_prop_log_del AFTER DELETE ON properties FOR EACH ROW
  INSERT INTO db_change_log (table_name, op, row_id, summary, db_user)
  VALUES ('properties', 'DELETE', OLD.id, LEFT(CONCAT('deleted ', OLD.title), 255), USER())
