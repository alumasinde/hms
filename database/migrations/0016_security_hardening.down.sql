-- ============================================================
-- 0016_security_hardening.down.sql
-- ============================================================

SET NAMES utf8mb4;

ALTER TABLE `patients` DROP KEY `idx_name`;
ALTER TABLE `inventory_transactions` DROP KEY `idx_med_type`, DROP KEY `idx_created`;
ALTER TABLE `activity_logs` DROP KEY `idx_created`, DROP KEY `idx_action`;
ALTER TABLE `payments` DROP KEY `idx_org_paid`;

ALTER TABLE `achievements`
  DROP FOREIGN KEY `achievements_ibfk_1`,
  ADD CONSTRAINT `achievements_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `referrals`
  DROP FOREIGN KEY `referrals_ibfk_2`,
  ADD CONSTRAINT `referrals_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

ALTER TABLE `lab_requests`
  DROP FOREIGN KEY `lab_requests_ibfk_3`,
  ADD CONSTRAINT `lab_requests_ibfk_3` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

ALTER TABLE `appointments`
  DROP FOREIGN KEY `appointments_ibfk_2`,
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

ALTER TABLE `queue_entries`
  DROP FOREIGN KEY `queue_entries_ibfk_2`,
  ADD CONSTRAINT `queue_entries_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

ALTER TABLE `prescriptions`
  DROP FOREIGN KEY `prescriptions_ibfk_1`,
  DROP FOREIGN KEY `prescriptions_ibfk_2`,
  ADD CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `prescriptions_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `evaluations`
  DROP FOREIGN KEY `evaluations_ibfk_1`,
  ADD CONSTRAINT `evaluations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `visits`
  DROP FOREIGN KEY `visits_ibfk_1`,
  DROP FOREIGN KEY `visits_ibfk_2`,
  ADD CONSTRAINT `visits_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `visits_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

DROP TABLE IF EXISTS `login_attempts`;
