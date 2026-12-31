-- ============================================================
-- 0009_appointments_queue.up.sql
-- Front office: appointment booking and the patient flow queue
-- (registration -> triage -> consultation -> lab/radiology ->
-- pharmacy -> billing -> checkout).
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `appointments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `organization_id` int(11) NOT NULL,
  `appointment_no` varchar(30) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `doctor_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `scheduled_at` datetime NOT NULL,
  `reason` varchar(500) DEFAULT NULL,
  `status` enum('scheduled','confirmed','checked-in','completed','cancelled','no-show') NOT NULL DEFAULT 'scheduled',
  `reminder_sent` tinyint(1) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_no` (`appointment_no`),
  KEY `organization_id` (`organization_id`),
  KEY `idx_patient_id` (`patient_id`),
  KEY `idx_doctor_id` (`doctor_id`),
  KEY `idx_scheduled` (`scheduled_at`),
  KEY `idx_status` (`status`),
  KEY `idx_dept_date` (`department_id`, `scheduled_at`),
  CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`),
  CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointments_ibfk_3` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `appointments_ibfk_4` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `appointments_ibfk_5` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `queue_entries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `organization_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `visit_id` int(11) DEFAULT NULL,
  `department_id` int(11) NOT NULL,
  `queue_no` int(11) NOT NULL,
  `queue_date` date NOT NULL,
  `stage` enum('registration','triage','consultation','laboratory','radiology','pharmacy','billing','checkout') NOT NULL,
  `priority` enum('emergency','urgent','normal') NOT NULL DEFAULT 'normal',
  `status` enum('waiting','called','in-progress','done','skipped','cancelled') NOT NULL DEFAULT 'waiting',
  `called_by` int(11) DEFAULT NULL,
  `called_at` datetime DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_queue_no` (`department_id`, `queue_date`, `queue_no`),
  KEY `organization_id` (`organization_id`),
  KEY `idx_patient_id` (`patient_id`),
  KEY `idx_visit_id` (`visit_id`),
  KEY `idx_stage_status` (`stage`, `status`),
  KEY `idx_queue_date` (`queue_date`),
  KEY `called_by` (`called_by`),
  CONSTRAINT `queue_entries_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`),
  CONSTRAINT `queue_entries_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `queue_entries_ibfk_3` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE CASCADE,
  CONSTRAINT `queue_entries_ibfk_4` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  CONSTRAINT `queue_entries_ibfk_5` FOREIGN KEY (`called_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
