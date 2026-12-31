-- ============================================================
-- 0008_clinical_extension.down.sql
-- ============================================================

DROP TABLE IF EXISTS `patient_documents`;
DROP TABLE IF EXISTS `patient_conditions`;
DROP TABLE IF EXISTS `patient_allergies`;
DROP TABLE IF EXISTS `patient_next_of_kin`;

ALTER TABLE `patients`
  DROP KEY `patient_no`,
  DROP KEY `idx_county`,
  DROP COLUMN `patient_no`,
  DROP COLUMN `county`,
  DROP COLUMN `sub_county`;

ALTER TABLE `visits`
  DROP FOREIGN KEY `visits_ibfk_4`,
  DROP KEY `idx_visit_type`,
  DROP KEY `idx_triage_category`,
  DROP KEY `triage_by`,
  DROP COLUMN `visit_type`,
  DROP COLUMN `triage_category`,
  DROP COLUMN `triage_by`,
  DROP COLUMN `triage_at`,
  DROP COLUMN `temperature_c`,
  DROP COLUMN `bp_systolic`,
  DROP COLUMN `bp_diastolic`,
  DROP COLUMN `pulse_bpm`,
  DROP COLUMN `resp_rate`,
  DROP COLUMN `spo2`,
  DROP COLUMN `weight_kg`,
  DROP COLUMN `height_cm`;
