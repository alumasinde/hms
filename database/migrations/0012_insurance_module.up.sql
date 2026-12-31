-- ============================================================
-- 0012_insurance_module.up.sql
-- Insurance & SHA: payer registry, patient cover, and claims
-- lifecycle (pre-auth -> submit -> approve/reject -> pay).
-- Payer rules stay data-driven: SHA is a seeded insurer row,
-- not a hardcoded scheme.
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `insurers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `organization_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `payer_type` enum('sha','private','corporate','county') NOT NULL DEFAULT 'private',
  `contact_phone` varchar(20) DEFAULT NULL,
  `contact_email` varchar(150) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_insurer_name` (`organization_id`, `name`),
  CONSTRAINT `insurers_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `patient_insurance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `insurer_id` int(11) NOT NULL,
  `member_no` varchar(60) NOT NULL,
  `policy_name` varchar(150) DEFAULT NULL,
  `principal_member` varchar(255) DEFAULT NULL,
  `relationship` enum('self','spouse','child','parent','other') NOT NULL DEFAULT 'self',
  `benefit_limit` decimal(12,2) DEFAULT NULL,
  `valid_from` date DEFAULT NULL,
  `valid_to` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_patient_id` (`patient_id`),
  KEY `insurer_id` (`insurer_id`),
  KEY `idx_member_no` (`member_no`),
  CONSTRAINT `patient_insurance_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patient_insurance_ibfk_2` FOREIGN KEY (`insurer_id`) REFERENCES `insurers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `insurance_claims` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `organization_id` int(11) NOT NULL,
  `claim_no` varchar(30) NOT NULL,
  `insurer_id` int(11) NOT NULL,
  `patient_insurance_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `amount_claimed` decimal(12,2) NOT NULL DEFAULT 0.00,
  `amount_approved` decimal(12,2) DEFAULT NULL,
  `status` enum('draft','preauthorized','submitted','approved','partially-paid','paid','rejected','resubmitted') NOT NULL DEFAULT 'draft',
  `preauth_code` varchar(60) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `response_notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `claim_no` (`claim_no`),
  KEY `organization_id` (`organization_id`),
  KEY `insurer_id` (`insurer_id`),
  KEY `patient_insurance_id` (`patient_insurance_id`),
  KEY `idx_patient_id` (`patient_id`),
  KEY `invoice_id` (`invoice_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `insurance_claims_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`),
  CONSTRAINT `insurance_claims_ibfk_2` FOREIGN KEY (`insurer_id`) REFERENCES `insurers` (`id`),
  CONSTRAINT `insurance_claims_ibfk_3` FOREIGN KEY (`patient_insurance_id`) REFERENCES `patient_insurance` (`id`),
  CONSTRAINT `insurance_claims_ibfk_4` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `insurance_claims_ibfk_5` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
  CONSTRAINT `insurance_claims_ibfk_6` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The invoice column was added in 0011 without a target table yet.
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_4` FOREIGN KEY (`payer_insurance_id`) REFERENCES `patient_insurance` (`id`) ON DELETE SET NULL;
