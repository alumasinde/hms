-- ============================================================
-- 0016_security_hardening.down.sql
-- Restore original *_ibfk_* constraint names with CASCADE rules.
-- ============================================================

SET NAMES utf8mb4;

ALTER TABLE `patients` DROP KEY `idx_name`;
ALTER TABLE `inventory_transactions` DROP KEY `idx_med_type`, DROP KEY `idx_created`;
ALTER TABLE `activity_logs` DROP KEY `idx_created`, DROP KEY `idx_action`;
ALTER TABLE `payments` DROP KEY `idx_org_paid`;

ALTER TABLE `achievements`
  DROP FOREIGN KEY `fk_achievements_user`,
  ADD CONSTRAINT `achievements_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `referrals`
  DROP FOREIGN KEY `fk_referrals_patient`,
  ADD CONSTRAINT `referrals_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

ALTER TABLE `lab_requests`
  DROP FOREIGN KEY `fk_lab_requests_patient`,
  ADD CONSTRAINT `lab_requests_ibfk_3` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

ALTER TABLE `appointments`
  DROP FOREIGN KEY `fk_appointments_patient`,
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

ALTER TABLE `queue_entries`
  DROP FOREIGN KEY `fk_queue_entries_patient`,
  ADD CONSTRAINT `queue_entries_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

ALTER TABLE `prescriptions`
  DROP FOREIGN KEY `fk_prescriptions_patient`,
  DROP FOREIGN KEY `fk_prescriptions_doctor`,
  ADD CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `prescriptions_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `evaluations`
  DROP FOREIGN KEY `fk_evaluations_user`,
  ADD CONSTRAINT `evaluations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `visits`
  DROP FOREIGN KEY `fk_visits_patient`,
  DROP FOREIGN KEY `fk_visits_doctor`,
  ADD CONSTRAINT `visits_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `visits_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

DROP TABLE IF EXISTS `login_attempts`;
