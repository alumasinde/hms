-- ============================================================
-- 0012_insurance_module.down.sql
-- ============================================================

ALTER TABLE `invoices`
  DROP FOREIGN KEY `invoices_ibfk_4`;

DROP TABLE IF EXISTS `insurance_claims`;
DROP TABLE IF EXISTS `patient_insurance`;
DROP TABLE IF EXISTS `insurers`;
