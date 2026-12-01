-- =====================================================
-- Migration: Run this ONCE after importing
-- sales_forecasting_system.sql
--
-- Adds the extra columns/tables needed for the
-- Profile, Settings and Reports pages.
-- =====================================================


-- Existing business entities: per-user ownership columns.
-- These are columns on existing tables, not new entities/tables.
ALTER TABLE `categories`
  ADD COLUMN IF NOT EXISTS `user_id` INT(11) DEFAULT NULL AFTER `category_id`;
ALTER TABLE `products`
  ADD COLUMN IF NOT EXISTS `user_id` INT(11) DEFAULT NULL AFTER `product_id`;
ALTER TABLE `customers`
  ADD COLUMN IF NOT EXISTS `user_id` INT(11) DEFAULT NULL AFTER `customer_id`;
ALTER TABLE `sales`
  ADD COLUMN IF NOT EXISTS `user_id` INT(11) DEFAULT NULL AFTER `sale_id`;
ALTER TABLE `forecasts`
  ADD COLUMN IF NOT EXISTS `user_id` INT(11) DEFAULT NULL AFTER `forecast_id`;

-- Profile: phone & address for users
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `phone` VARCHAR(20) DEFAULT NULL AFTER `email`,
  ADD COLUMN IF NOT EXISTS `address` TEXT DEFAULT NULL AFTER `phone`;

-- Settings: extra system preferences
ALTER TABLE `settings`
  ADD COLUMN IF NOT EXISTS `items_per_page` INT(11) DEFAULT 10 AFTER `date_format`,
  ADD COLUMN IF NOT EXISTS `enable_notifications` TINYINT(1) DEFAULT 1 AFTER `items_per_page`,
  ADD COLUMN IF NOT EXISTS `maintenance_mode` TINYINT(1) DEFAULT 0 AFTER `enable_notifications`;

-- Make sure a default settings row (id = 1) exists
INSERT INTO `settings` (`setting_id`, `company_name`, `currency`, `tax`, `timezone`, `date_format`, `items_per_page`, `enable_notifications`, `maintenance_mode`)
SELECT 1, 'Sales Forecasting & Management System', 'INR (₹)', 0, 'Asia/Kolkata', 'd/m/Y', 10, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `setting_id` = 1);

-- Reports: store a history of generated reports
CREATE TABLE IF NOT EXISTS `reports` (
  `report_id` INT(11) NOT NULL AUTO_INCREMENT,
  `report_name` VARCHAR(150) NOT NULL,
  `report_type` VARCHAR(30) NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `generated_by` INT(11) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`report_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
