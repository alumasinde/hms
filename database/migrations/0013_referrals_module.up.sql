-- ============================================================
-- 0013_referrals_module.up.sql
-- Referrals in and out of the facility, aligned to Kenya's
-- facility-level referral chain (community -> dispensary ->
-- health centre -> sub-county -> county -> national).
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `referrals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `organization_id` int(11) NOT NULL,
  `referral_no` varchar(30) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `visit_id` int(11) DEFAULT NULL,
  `direction` enum('out','in') NOT NULL DEFAULT 'out',
  `from_facility` varchar(255) NOT NULL,
  `to_facility` varchar(255) NOT NULL,
  `from_level` enum('community','dispensary','health-centre','sub-county','county','national','private') DEFAULT NULL,
  `to_level` enum('community','dispensary','health-centre','sub-county','county','national','private') DEFAULT NULL,
  `reason` text NOT NULL,
  `clinical_summary` text DEFAULT NULL,
  `referring_officer` varchar(255) DEFAULT NULL,
  `referral_date` date NOT NULL,
  `status` enum('issued','accepted','completed','cancelled') NOT NULL DEFAULT 'issued',
  `accepted_by` int(11) DEFAULT NULL,
  `accepted_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `referral_no` (`referral_no`),
  KEY `organization_id` (`organization_id`),
  KEY `idx_patient_id` (`patient_id`),
  KEY `idx_visit_id` (`visit_id`),
  KEY `idx_direction` (`direction`),
  KEY `idx_status` (`status`),
  KEY `idx_referral_date` (`referral_date`),
  KEY `accepted_by` (`accepted_by`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `referrals_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`),
  CONSTRAINT `referrals_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `referrals_ibfk_3` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE SET NULL,
  CONSTRAINT `referrals_ibfk_4` FOREIGN KEY (`accepted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `referrals_ibfk_5` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
