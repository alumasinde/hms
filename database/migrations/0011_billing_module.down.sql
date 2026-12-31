-- ============================================================
-- 0011_billing_module.down.sql
-- ============================================================

DROP TABLE IF EXISTS `payment_allocations`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `invoice_items`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `service_catalogue`;
DROP TABLE IF EXISTS `document_counters`;
