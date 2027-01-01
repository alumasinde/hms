-- 0019 down

DROP TABLE IF EXISTS `purchase_order_items`;
DROP TABLE IF EXISTS `purchase_orders`;
DROP TABLE IF EXISTS `suppliers`;
DROP TABLE IF EXISTS `imaging_orders`;
DROP TABLE IF EXISTS `admissions`;
DROP TABLE IF EXISTS `beds`;
DROP TABLE IF EXISTS `wards`;

DELETE FROM `role_permissions` WHERE `permission_id` IN (33, 34, 35, 36);
DELETE FROM `permissions` WHERE `id` IN (33, 34, 35, 36);
