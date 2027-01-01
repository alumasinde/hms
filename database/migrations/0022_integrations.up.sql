-- 0022: Integration layer.
-- message_log: audit trail for outbound SMS/email.
-- mpesa_transactions: Daraja STK push lifecycle.
-- lis_messages: inbound lab-analyzer feed audit.
-- New permissions: manage_integrations (message channels + M-Pesa
-- config), lis_interface (analyzer API scope).

CREATE TABLE IF NOT EXISTS `message_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `organization_id` int(11) DEFAULT NULL,
  `channel` enum('sms','email') NOT NULL,
  `recipient` varchar(150) NOT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `body` varchar(1600) NOT NULL,
  `status` enum('queued','sent','logged','failed') NOT NULL DEFAULT 'queued',
  `provider` varchar(40) DEFAULT NULL,
  `provider_ref` varchar(120) DEFAULT NULL,
  `error` varchar(500) DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_msg_status` (`channel`, `status`),
  KEY `idx_msg_recipient` (`recipient`),
  KEY `idx_msg_org` (`organization_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mpesa_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `organization_id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `merchant_request_id` varchar(60) DEFAULT NULL,
  `checkout_request_id` varchar(60) NOT NULL,
  `status` enum('pending','success','failed','timeout') NOT NULL DEFAULT 'pending',
  `mpesa_receipt` varchar(40) DEFAULT NULL,
  `result_code` int(11) DEFAULT NULL,
  `result_desc` varchar(255) DEFAULT NULL,
  `payment_id` int(11) DEFAULT NULL,
  `initiated_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_checkout` (`checkout_request_id`),
  KEY `idx_mpesa_invoice` (`invoice_id`),
  KEY `idx_mpesa_status` (`status`),
  CONSTRAINT `mpesa_transactions_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`),
  CONSTRAINT `mpesa_transactions_ibfk_2` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lis_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `organization_id` int(11) DEFAULT NULL,
  `direction` enum('in','out') NOT NULL DEFAULT 'in',
  `message_type` varchar(40) NOT NULL DEFAULT 'results',
  `request_no` varchar(40) DEFAULT NULL,
  `analyzer` varchar(80) DEFAULT NULL,
  `payload` text DEFAULT NULL,
  `status` enum('accepted','rejected','error') NOT NULL DEFAULT 'accepted',
  `error` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_lis_request` (`request_no`),
  KEY `idx_lis_org` (`organization_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `permissions` (`id`, `key_name`, `description`) VALUES
  (38, 'manage_integrations', 'Configure SMS/email/M-Pesa channels and view the message log'),
  (39, 'lis_interface', 'Lab analyzer interface: pull worklists and submit results')
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, 38 FROM `roles` r WHERE r.name = 'Admin';

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, 39 FROM `roles` r WHERE r.name IN ('Admin', 'Lab Technician');
