-- 0015_granular_queue_permissions.down.sql
-- Restore the coarse manage_queue permission and remove the granular set.

INSERT INTO `permissions` (`id`, `key_name`, `description`) VALUES
(14, 'manage_queue', 'Manage the patient flow queue');

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 14), (2, 14), (3, 14), (4, 14), (5, 14), (7, 14), (8, 14);

DELETE FROM `role_permissions` WHERE `permission_id` BETWEEN 21 AND 31;
DELETE FROM `permissions` WHERE `id` BETWEEN 21 AND 31;
