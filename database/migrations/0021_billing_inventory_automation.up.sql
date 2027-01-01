-- 0021: Selling price on medicines so dispensed items can be charged
-- automatically (charge capture), and a batch reference for FEFO.

ALTER TABLE `medicines`
  ADD COLUMN `price` decimal(12,2) DEFAULT NULL AFTER `critical_quantity`;

ALTER TABLE `inventory_transactions`
  ADD COLUMN `batch_expiry` date DEFAULT NULL AFTER `expiry_date`;
