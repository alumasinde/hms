-- ============================================================
-- 0014_tier1_seed_kenya.down.sql
-- Removes only the rows inserted by the Tier-1 Kenya seed.
-- ============================================================

DELETE FROM `activity_logs` WHERE `id` = 4;
DELETE FROM `referrals` WHERE `id` = 1;
DELETE FROM `insurance_claims` WHERE `id` = 1;
DELETE FROM `patient_insurance` WHERE `id` BETWEEN 1 AND 2;
DELETE FROM `payment_allocations` WHERE `id` = 1;
DELETE FROM `payments` WHERE `id` = 1;
DELETE FROM `invoice_items` WHERE `id` BETWEEN 1 AND 4;
DELETE FROM `invoices` WHERE `id` = 1;
DELETE FROM `lab_request_items` WHERE `id` BETWEEN 1 AND 2;
DELETE FROM `lab_requests` WHERE `id` = 1;
DELETE FROM `queue_entries` WHERE `id` BETWEEN 1 AND 2;
DELETE FROM `appointments` WHERE `id` BETWEEN 1 AND 2;
DELETE FROM `patient_conditions` WHERE `id` BETWEEN 1 AND 2;
DELETE FROM `patient_allergies` WHERE `id` BETWEEN 1 AND 2;
DELETE FROM `patient_next_of_kin` WHERE `id` BETWEEN 1 AND 2;
UPDATE `patients` SET `patient_no` = NULL WHERE `id` BETWEEN 1 AND 12;
DELETE FROM `document_counters` WHERE `id` BETWEEN 1 AND 7;
DELETE FROM `insurers` WHERE `id` BETWEEN 1 AND 7;
DELETE FROM `lab_tests` WHERE `id` BETWEEN 1 AND 15;
DELETE FROM `service_catalogue` WHERE `id` BETWEEN 1 AND 9;
DELETE FROM `user_roles` WHERE `user_id` BETWEEN 7 AND 8;
DELETE FROM `users` WHERE `id` BETWEEN 7 AND 8;
DELETE FROM `role_permissions` WHERE `role_id` BETWEEN 7 AND 8 OR `permission_id` BETWEEN 13 AND 20;
DELETE FROM `permissions` WHERE `id` BETWEEN 13 AND 20;
DELETE FROM `roles` WHERE `id` BETWEEN 7 AND 8;
