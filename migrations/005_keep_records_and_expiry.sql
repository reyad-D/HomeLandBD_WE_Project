-- ============================================================
--  005 – keep payment records, let unpaid reservations expire
--  * Listings with paid visits are archived instead of deleted
--  * The database refuses to delete a user or listing that still has bookings
--  * Unpaid hotel-share reservations get a deadline
--  Statements are separated by "-- @@" lines (see includes/migrator.php).
-- ============================================================

ALTER TABLE properties MODIFY status ENUM('available','pending','sold','archived') NOT NULL DEFAULT 'available'
-- @@
-- 1 = archived by an admin, so the owner can't put it back on sale
ALTER TABLE properties ADD COLUMN IF NOT EXISTS removed_by_admin TINYINT(1) NOT NULL DEFAULT 0 AFTER status
-- @@
ALTER TABLE appointments
  DROP FOREIGN KEY IF EXISTS fk_appt_user,
  DROP FOREIGN KEY IF EXISTS fk_appt_prop,
  DROP FOREIGN KEY IF EXISTS fk_appt_user_keep,
  DROP FOREIGN KEY IF EXISTS fk_appt_prop_keep
-- @@
ALTER TABLE appointments
  ADD CONSTRAINT fk_appt_user_keep FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE RESTRICT,
  ADD CONSTRAINT fk_appt_prop_keep FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE RESTRICT
-- @@
-- NULL = no deadline (an admin set the reservation back to pending by hand)
ALTER TABLE investments ADD COLUMN IF NOT EXISTS expires_at DATETIME NULL AFTER reference
-- @@
-- Existing reservations get a full 48 hours from this update, so there is time to confirm payments already sent
UPDATE investments SET expires_at = NOW() + INTERVAL 48 HOUR WHERE payment_status = 'pending' AND expires_at IS NULL
-- @@
ALTER TABLE investments ADD INDEX IF NOT EXISTS idx_inv_expiry (payment_status, expires_at)
