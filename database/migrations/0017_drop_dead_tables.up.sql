-- 0017: Drop dead tables carried over from an unrelated application and
-- unused schema objects. Verified: no model, controller, view or JS
-- references these tables. Original definitions are in the down migration.

DROP TABLE IF EXISTS `productions`;
DROP TABLE IF EXISTS `achievements`;
DROP TABLE IF EXISTS `actions`;
DROP TABLE IF EXISTS `editors`;
DROP TABLE IF EXISTS `evaluations`;
DROP TABLE IF EXISTS `diagnoses`;
DROP TABLE IF EXISTS `pharmacy_dispenses`;
