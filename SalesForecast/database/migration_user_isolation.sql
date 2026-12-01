-- User account + data isolation migration
-- No new entity/table is created. Only the existing sales entity gets an owner column.

ALTER TABLE sales
  ADD COLUMN IF NOT EXISTS user_id INT(11) NULL AFTER sale_id;

ALTER TABLE sales
  ADD INDEX IF NOT EXISTS idx_sales_user_id (user_id);

-- Keep existing transactions in the Admin account so the Admin Panel keeps
-- showing the complete historical dataset.
UPDATE sales
SET user_id = (SELECT MIN(user_id) FROM users WHERE role = 'Admin')
WHERE user_id IS NULL
  AND EXISTS (SELECT 1 FROM users WHERE role = 'Admin');
