-- ============================================================
--  006 – listings archived by an admin stay off sale
--  Statements are separated by "-- @@" lines (see includes/migrator.php).
-- ============================================================

-- 1 = archived by an admin, so the owner can't put it back on sale
ALTER TABLE properties ADD COLUMN IF NOT EXISTS removed_by_admin TINYINT(1) NOT NULL DEFAULT 0 AFTER status
-- @@
-- Listings an admin already removed (the audit log knows which)
UPDATE properties p SET p.removed_by_admin = 1
WHERE p.status = 'archived'
  AND EXISTS (SELECT 1 FROM audit_log l WHERE l.action = 'delete' AND l.target = CONCAT('properties#', p.id))
