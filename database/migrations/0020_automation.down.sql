-- 0020 down

DROP TABLE IF EXISTS `webhook_deliveries`;
DROP TABLE IF EXISTS `webhook_endpoints`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `jobs`;

DELETE FROM `role_permissions` WHERE `permission_id` = 37;
DELETE FROM `permissions` WHERE `id` = 37;
