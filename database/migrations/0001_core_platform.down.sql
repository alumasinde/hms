-- ============================================================
-- 0001_core_platform.down.sql
-- Drops the core platform module tables (reverse dependency order).
-- ============================================================

DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `user_roles`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `roles`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `departments`;
DROP TABLE IF EXISTS `organizations`;
