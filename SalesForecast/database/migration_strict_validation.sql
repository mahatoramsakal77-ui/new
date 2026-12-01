-- Strict validation / compatibility migration for Sales Forecasting System
-- Run once in phpMyAdmin after importing the existing database.

-- Preserve old "Online" values before changing the enum used by the current UI.
UPDATE sales SET payment_method='UPI' WHERE payment_method='Online';
UPDATE sales SET payment_method='Cash' WHERE payment_method IS NULL OR payment_method='';
UPDATE sales SET payment_status='Paid' WHERE payment_status IS NULL OR payment_status='';

ALTER TABLE sales
  MODIFY payment_method ENUM('Cash','UPI','Card') NOT NULL DEFAULT 'Cash',
  MODIFY payment_status ENUM('Paid','Pending','Partial') NOT NULL DEFAULT 'Paid';
