-- 0022 down: drop integration tables and permissions.

DELETE FROM `role_permissions` WHERE `permission_id` IN (38, 39);
DELETE FROM `permissions` WHERE `id` IN (38, 39);

DROP TABLE IF EXISTS `lis_messages`;
DROP TABLE IF EXISTS `mpesa_transactions`;
DROP TABLE IF EXISTS `message_log`;
