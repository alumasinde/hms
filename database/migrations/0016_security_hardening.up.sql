-- ============================================================
-- 0016_security_hardening.up.sql
-- Login throttling, referential-integrity hardening and
-- supporting indexes.
--
-- FK policy change: clinical and financial records may not be
-- destroyed when a patient or staff user is deleted. RESTRICT
-- forces explicit handling instead of silent cascade loss of
-- medical and financial history.
-- ============================================================

SET NAMES utf8mb4;

-- ---------- Login throttling ----------
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_email_ip` (`email`, `ip_address`),
  KEY `idx_attempted` (`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Staff deletion must not wipe clinical history ----------
ALTER TABLE `visits`
  DROP FOREIGN KEY `visits_ibfk_1`,
  DROP FOREIGN KEY `visits_ibfk_2`,
  ADD CONSTRAINT `fk_visits_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_visits_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

ALTER TABLE `evaluations`
  DROP FOREIGN KEY `evaluations_ibfk_1`,
  ADD CONSTRAINT `fk_evaluations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

ALTER TABLE `prescriptions`
  DROP FOREIGN KEY `prescriptions_ibfk_1`,
  DROP FOREIGN KEY `prescriptions_ibfk_2`,
  ADD CONSTRAINT `fk_prescriptions_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_prescriptions_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

-- ---------- Patient rows cannot vanish with their records ----------
ALTER TABLE `queue_entries`
  DROP FOREIGN KEY `queue_entries_ibfk_2`,
  ADD CONSTRAINT `fk_queue_entries_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT;

ALTER TABLE `appointments`
  DROP FOREIGN KEY `appointments_ibfk_2`,
  ADD CONSTRAINT `fk_appointments_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT;

ALTER TABLE `lab_requests`
  DROP FOREIGN KEY `lab_requests_ibfk_3`,
  ADD CONSTRAINT `fk_lab_requests_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT;

ALTER TABLE `referrals`
  DROP FOREIGN KEY `referrals_ibfk_2`,
  ADD CONSTRAINT `fk_referrals_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT;

ALTER TABLE `achievements`
  DROP FOREIGN KEY `achievements_ibfk_1`,
  ADD CONSTRAINT `fk_achievements_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

-- ---------- Performance indexes ----------
ALTER TABLE `payments`
  ADD KEY `idx_org_paid` (`organization_id`, `paid_at`);

ALTER TABLE `activity_logs`
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_action` (`action`);

ALTER TABLE `inventory_transactions`
  ADD KEY `idx_med_type` (`medicine_id`, `type`),
  ADD KEY `idx_created` (`created_at`);

ALTER TABLE `patients`
  ADD KEY `idx_name` (`name`);
