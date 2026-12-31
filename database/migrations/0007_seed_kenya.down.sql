-- ============================================================
-- 0007_seed_kenya.down.sql
-- Removes only the rows inserted by the Kenya seed migration.
-- Deletes run in foreign-key safe order.
-- ============================================================

DELETE FROM `activity_logs` WHERE `id` BETWEEN 1 AND 3;
DELETE FROM `inventory_transactions` WHERE (`id` BETWEEN 1 AND 14) OR (`reference_type` = 'prescription' AND `reference_id` BETWEEN 1 AND 3);
DELETE FROM `pharmacy_dispenses` WHERE `id` BETWEEN 1 AND 3;
DELETE FROM `prescription_items` WHERE `id` BETWEEN 1 AND 9;
DELETE FROM `prescriptions` WHERE `id` BETWEEN 1 AND 6;
DELETE FROM `diagnoses` WHERE `id` BETWEEN 1 AND 8;
DELETE FROM `visits` WHERE `id` BETWEEN 1 AND 8;
DELETE FROM `patients` WHERE `id` BETWEEN 1 AND 12;
DELETE FROM `medicines` WHERE `id` BETWEEN 1 AND 14;
DELETE FROM `user_roles` WHERE `user_id` BETWEEN 1 AND 6;
DELETE FROM `users` WHERE `id` BETWEEN 1 AND 6;
DELETE FROM `role_permissions` WHERE `role_id` BETWEEN 1 AND 6;
DELETE FROM `permissions` WHERE `id` BETWEEN 1 AND 12;
DELETE FROM `roles` WHERE `id` BETWEEN 1 AND 6;
DELETE FROM `departments` WHERE `id` BETWEEN 1 AND 11;
DELETE FROM `settings` WHERE `id` BETWEEN 1 AND 9;
DELETE FROM `organizations` WHERE `id` = 1;
