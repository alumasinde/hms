-- 0015_granular_queue_permissions.up.sql
-- Split the all-or-nothing manage_queue into a board-view permission plus
-- one manage permission per queue stage, and add two more granular
-- permissions for destructive billing/insurance actions.

-- ---------- New permissions ----------
INSERT INTO `permissions` (`id`, `key_name`, `description`) VALUES
(21, 'view_queue', 'View the patient flow queue board'),
(22, 'manage_queue_registration', 'Manage patients at the registration queue stage'),
(23, 'manage_queue_triage', 'Manage patients at the triage queue stage'),
(24, 'manage_queue_consultation', 'Manage patients at the consultation queue stage'),
(25, 'manage_queue_laboratory', 'Manage patients at the laboratory queue stage'),
(26, 'manage_queue_radiology', 'Manage patients at the radiology queue stage'),
(27, 'manage_queue_pharmacy', 'Manage patients at the pharmacy queue stage'),
(28, 'manage_queue_billing', 'Manage patients at the billing queue stage'),
(29, 'manage_queue_checkout', 'Manage patients at the checkout queue stage'),
(30, 'cancel_invoice', 'Cancel an invoice (destructive, admin/manager only)'),
(31, 'approve_claim', 'Approve, reject or mark insurance claims paid');

-- ---------- Role -> permission map ----------
-- view_queue lets staff watch the board; manage_queue_<stage> is required
-- to call, start, complete, skip, recall or transfer at that stage.
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
-- Admin (oversees everything)
(1, 21), (1, 22), (1, 23), (1, 24), (1, 25), (1, 26), (1, 27), (1, 28), (1, 29),
(1, 30), (1, 31),
-- Doctor: consultation desk
(2, 21), (2, 24),
-- Secretary: registration + checkout desks
(3, 21), (3, 22), (3, 29),
-- Pharmacist: dispensing desk
(4, 21), (4, 27),
-- Nurse: triage desk
(5, 21), (5, 23),
-- Cashier: billing desk
(7, 21), (7, 28),
-- Lab Technician: laboratory + radiology desks
(8, 21), (8, 25), (8, 26);

-- ---------- Retire the coarse permission ----------
DELETE FROM `role_permissions` WHERE `permission_id` = 14;
DELETE FROM `permissions` WHERE `id` = 14;
