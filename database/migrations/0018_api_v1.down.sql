-- 0018 down

DELETE FROM `role_permissions` WHERE `permission_id` = 32;
DELETE FROM `permissions` WHERE `id` = 32;
DROP TABLE IF EXISTS `api_rate_limits`;
DROP TABLE IF EXISTS `api_tokens`;
