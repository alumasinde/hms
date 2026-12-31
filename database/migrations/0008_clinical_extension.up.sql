-- ============================================================
-- 0008_clinical_extension.up.sql
-- Clinical extension: triage vitals on visits, visit types,
-- Kenyan patient demographics (county, patient number),
-- next of kin, allergies, chronic conditions, patient documents.
-- ============================================================

SET NAMES utf8mb4;

-- ---------- Visits: visit type + triage vitals ----------
ALTER TABLE `visits`
  ADD COLUMN `visit_type` enum('opd','ipd','emergency','review') NOT NULL DEFAULT 'opd' AFTER `department_id`,
  ADD COLUMN `triage_category` enum('emergency','urgent','normal') DEFAULT NULL AFTER `visit_type`,
  ADD COLUMN `triage_by` int(11) DEFAULT NULL AFTER `triage_category`,
  ADD COLUMN `triage_at` datetime DEFAULT NULL AFTER `triage_by`,
  ADD COLUMN `temperature_c` decimal(4,1) DEFAULT NULL AFTER `triage_at`,
  ADD COLUMN `bp_systolic` smallint(5) UNSIGNED DEFAULT NULL AFTER `temperature_c`,
  ADD COLUMN `bp_diastolic` smallint(5) UNSIGNED DEFAULT NULL AFTER `bp_systolic`,
  ADD COLUMN `pulse_bpm` smallint(5) UNSIGNED DEFAULT NULL AFTER `bp_diastolic`,
  ADD COLUMN `resp_rate` smallint(5) UNSIGNED DEFAULT NULL AFTER `pulse_bpm`,
  ADD COLUMN `spo2` tinyint(3) UNSIGNED DEFAULT NULL AFTER `resp_rate`,
  ADD COLUMN `weight_kg` decimal(5,1) DEFAULT NULL AFTER `spo2`,
  ADD COLUMN `height_cm` decimal(5,1) DEFAULT NULL AFTER `weight_kg`,
  ADD KEY `idx_visit_type` (`visit_type`),
  ADD KEY `idx_triage_category` (`triage_category`),
  ADD KEY `triage_by` (`triage_by`),
  ADD CONSTRAINT `visits_ibfk_4` FOREIGN KEY (`triage_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- ---------- Patients: Kenyan demographics ----------
ALTER TABLE `patients`
  ADD COLUMN `patient_no` varchar(30) DEFAULT NULL AFTER `id`,
  ADD COLUMN `county` varchar(100) DEFAULT NULL AFTER `address`,
  ADD COLUMN `sub_county` varchar(100) DEFAULT NULL AFTER `county`,
  ADD UNIQUE KEY `patient_no` (`patient_no`),
  ADD KEY `idx_county` (`county`);

-- ---------- Next of kin ----------
CREATE TABLE IF NOT EXISTS `patient_next_of_kin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `relationship` varchar(60) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  CONSTRAINT `patient_next_of_kin_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Allergies ----------
CREATE TABLE IF NOT EXISTS `patient_allergies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `allergen` varchar(150) NOT NULL,
  `reaction` varchar(255) DEFAULT NULL,
  `severity` enum('mild','moderate','severe') NOT NULL DEFAULT 'moderate',
  `noted_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  KEY `noted_by` (`noted_by`),
  CONSTRAINT `patient_allergies_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patient_allergies_ibfk_2` FOREIGN KEY (`noted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Chronic conditions ----------
CREATE TABLE IF NOT EXISTS `patient_conditions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `condition_name` varchar(255) NOT NULL,
  `status` enum('active','resolved') NOT NULL DEFAULT 'active',
  `diagnosed_at` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  KEY `status` (`status`),
  CONSTRAINT `patient_conditions_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Patient documents (files stored outside webroot) ----------
CREATE TABLE IF NOT EXISTS `patient_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `doc_type` enum('national-id','referral-letter','insurance-card','consent','lab-form','other') NOT NULL DEFAULT 'other',
  `title` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  KEY `uploaded_by` (`uploaded_by`),
  CONSTRAINT `patient_documents_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patient_documents_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
