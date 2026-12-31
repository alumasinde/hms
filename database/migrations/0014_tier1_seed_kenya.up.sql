-- ============================================================
-- 0014_tier1_seed_kenya.up.sql
-- Seed data for the Tier-1 modules: roles and permissions,
-- service catalogue (KES), lab test panel, insurers (SHA +
-- Kenyan private payers), document counters and demo rows.
-- Staff demo accounts share the Staff@123 bcrypt hash.
-- ============================================================

SET NAMES utf8mb4;

-- ---------- Roles ----------
INSERT INTO `roles` (`id`, `name`) VALUES
(7, 'Cashier'),
(8, 'Lab Technician');

-- ---------- Permissions ----------
INSERT INTO `permissions` (`id`, `key_name`, `description`) VALUES
(13, 'manage_appointments', 'Book and manage appointments'),
(14, 'manage_queue', 'Manage the patient flow queue'),
(15, 'manage_lab', 'Manage laboratory orders and results'),
(16, 'manage_billing', 'Manage invoices and payments'),
(17, 'manage_insurance', 'Manage insurers and claims'),
(18, 'manage_referrals', 'Create and manage referrals'),
(19, 'record_vitals', 'Record triage vital signs'),
(20, 'verify_lab_results', 'Verify laboratory results (must differ from the result entry user)');

-- ---------- Role -> permission map ----------
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 13), (1, 14), (1, 15), (1, 16), (1, 17), (1, 18), (1, 19), (1, 20),
(2, 13), (2, 14), (2, 15), (2, 18),
(3, 13), (3, 14), (3, 16), (3, 17),
(4, 14),
(5, 13), (5, 14), (5, 19),
(7, 14), (7, 16), (7, 17),
(8, 14), (8, 15), (8, 20);

-- ---------- Users ----------
INSERT INTO `users` (`id`, `organization_id`, `name`, `phone`, `email`, `password`, `is_active`) VALUES
(7, 1, 'Grace Wambui', '+254756789045', 'grace.wambui@hospital.co.ke', '$2y$12$HEFr67Cvi1KbXOUcqJduXuA8DybtBvToOmxqc1ftolKCS.Jc576uq', 1),
(8, 1, 'Peter Njoroge', '+254767890156', 'peter.njoroge@hospital.co.ke', '$2y$12$HEFr67Cvi1KbXOUcqJduXuA8DybtBvToOmxqc1ftolKCS.Jc576uq', 1);

INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES
(7, 7),
(8, 8);

-- ---------- Service catalogue (KES) ----------
INSERT INTO `service_catalogue` (`id`, `organization_id`, `code`, `name`, `category`, `price`, `department_id`, `is_active`) VALUES
(1, 1, 'CONS-GP', 'General consultation', 'consultation', 500.00, 1, 1),
(2, 1, 'CONS-SP', 'Specialist consultation', 'consultation', 1500.00, 1, 1),
(3, 1, 'CONS-EMR', 'Emergency consultation', 'consultation', 2500.00, 2, 1),
(4, 1, 'CONS-RVW', 'Review visit', 'consultation', 300.00, 1, 1),
(5, 1, 'REG-NEW', 'New patient registration', 'registration', 100.00, NULL, 1),
(6, 1, 'BED-GEN', 'General ward bed, per day', 'bed', 2000.00, 7, 1),
(7, 1, 'BED-PVT', 'Private room, per day', 'bed', 5000.00, 7, 1),
(8, 1, 'PROC-DRS', 'Wound dressing', 'procedure', 800.00, 2, 1),
(9, 1, 'PROC-INJ', 'Injection administration', 'procedure', 200.00, 1, 1);

-- ---------- Lab test catalogue ----------
INSERT INTO `lab_tests` (`id`, `organization_id`, `code`, `name`, `specimen_type`, `unit`, `reference_range`, `turnaround_minutes`, `price`, `department_id`, `is_active`) VALUES
(1, 1, 'MAL-RDT', 'Malaria rapid test', 'Blood', NULL, 'Negative', 15, 300.00, 5, 1),
(2, 1, 'MAL-BS', 'Malaria blood slide', 'Blood', NULL, 'Negative', 30, 500.00, 5, 1),
(3, 1, 'FBC', 'Full blood count', 'Blood', NULL, NULL, 60, 1200.00, 5, 1),
(4, 1, 'URIN', 'Urinalysis', 'Urine', NULL, NULL, 30, 500.00, 5, 1),
(5, 1, 'RBS', 'Random blood sugar', 'Blood', 'mmol/L', '3.9-7.8', 15, 300.00, 5, 1),
(6, 1, 'FBS', 'Fasting blood sugar', 'Blood', 'mmol/L', '3.9-5.5', 30, 300.00, 5, 1),
(7, 1, 'HBA1C', 'HbA1c', 'Blood', '%', '4.0-5.6', 240, 2500.00, 5, 1),
(8, 1, 'LFT', 'Liver function tests', 'Blood', NULL, NULL, 240, 2500.00, 5, 1),
(9, 1, 'RFT', 'Renal function tests', 'Blood', NULL, NULL, 240, 2500.00, 5, 1),
(10, 1, 'LIPID', 'Lipid profile', 'Blood', NULL, NULL, 240, 2000.00, 5, 1),
(11, 1, 'HIV-R', 'HIV rapid test', 'Blood', NULL, 'Non-reactive', 15, 200.00, 5, 1),
(12, 1, 'HCG', 'Pregnancy test (HCG)', 'Urine', NULL, 'Negative', 15, 500.00, 5, 1),
(13, 1, 'STOOL', 'Stool microscopy', 'Stool', NULL, NULL, 45, 600.00, 5, 1),
(14, 1, 'WIDAL', 'Widal test', 'Blood', NULL, '<1:80', 120, 800.00, 5, 1),
(15, 1, 'AFB', 'Sputum AFB (TB)', 'Sputum', NULL, 'Negative', 120, 800.00, 5, 1);

-- ---------- Insurers ----------
INSERT INTO `insurers` (`id`, `organization_id`, `name`, `payer_type`, `contact_phone`, `contact_email`, `address`, `is_active`) VALUES
(1, 1, 'Social Health Authority (SHA)', 'sha', '0800720601', 'info@sha.go.ke', 'Nairobi', 1),
(2, 1, 'Jubilee Insurance', 'private', '0203281000', 'info@jubileekenya.com', 'Nairobi', 1),
(3, 1, 'AAR Insurance', 'private', '0709649000', 'customerservice@aar-insurance.com', 'Nairobi', 1),
(4, 1, 'Britam', 'private', '0705304000', 'info@britam.com', 'Nairobi', 1),
(5, 1, 'Madison Insurance', 'private', '0202772000', 'info@madison.co.ke', 'Nairobi', 1),
(6, 1, 'CIC Insurance', 'private', '0703099000', 'callc@cic.co.ke', 'Nairobi', 1),
(7, 1, 'APA Insurance', 'private', '0202862000', 'info@apainsurance.org', 'Nairobi', 1);

-- ---------- Document counters ----------
INSERT INTO `document_counters` (`id`, `organization_id`, `doc_type`, `prefix`, `last_number`) VALUES
(1, 1, 'patient', 'P', 12),
(2, 1, 'invoice', 'INV-2026', 1),
(3, 1, 'receipt', 'RCP-2026', 1),
(4, 1, 'claim', 'CLM-2026', 1),
(5, 1, 'lab_request', 'LRQ-2026', 1),
(6, 1, 'referral', 'REF-2026', 1),
(7, 1, 'appointment', 'APT-2026', 2);

-- ---------- Patient numbers for seeded patients ----------
UPDATE `patients` SET `patient_no` = CONCAT('P-', LPAD(`id`, 4, '0')) WHERE `patient_no` IS NULL;

-- ---------- Demo: next of kin + allergy ----------
INSERT INTO `patient_next_of_kin` (`id`, `patient_id`, `name`, `relationship`, `phone`, `is_primary`) VALUES
(1, 1, 'James Mwangi', 'Spouse', '+254711223344', 1),
(2, 1, 'Rose Njeri', 'Sister', '+254722334455', 0);

INSERT INTO `patient_allergies` (`id`, `patient_id`, `allergen`, `reaction`, `severity`, `noted_by`) VALUES
(1, 1, 'Penicillin', 'Skin rash', 'severe', 2),
(2, 2, 'Sulphonamides', 'Nausea', 'mild', 2);

INSERT INTO `patient_conditions` (`id`, `patient_id`, `condition_name`, `status`, `diagnosed_at`) VALUES
(1, 1, 'Hypertension', 'active', '2023-06-15'),
(2, 3, 'Type 2 diabetes mellitus', 'active', '2024-01-20');

-- ---------- Demo: appointments ----------
INSERT INTO `appointments` (`id`, `organization_id`, `appointment_no`, `patient_id`, `doctor_id`, `department_id`, `scheduled_at`, `reason`, `status`, `created_by`) VALUES
(1, 1, 'APT-2026-0001', 1, 2, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 9 HOUR, 'Hypertension review', 'confirmed', 3),
(2, 1, 'APT-2026-0002', 4, 2, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 10 HOUR + INTERVAL 30 MINUTE, 'Diabetes follow-up', 'scheduled', 3);

-- ---------- Demo: OPD queue for today ----------
INSERT INTO `queue_entries` (`id`, `organization_id`, `patient_id`, `visit_id`, `department_id`, `queue_no`, `queue_date`, `stage`, `priority`, `status`) VALUES
(1, 1, 1, NULL, 1, 1, CURDATE(), 'triage', 'normal', 'waiting'),
(2, 1, 4, NULL, 1, 2, CURDATE(), 'registration', 'urgent', 'waiting');

-- ---------- Demo: lab request with verified results ----------
INSERT INTO `lab_requests` (`id`, `organization_id`, `request_no`, `visit_id`, `patient_id`, `doctor_id`, `priority`, `status`, `clinical_notes`) VALUES
(1, 1, 'LRQ-2026-0001', 1, 1, 2, 'routine', 'verified', 'Routine workup for hypertensive patient');

INSERT INTO `lab_request_items` (`id`, `request_id`, `lab_test_id`, `status`, `collected_by`, `collected_at`, `result_value`, `result_flag`, `resulted_by`, `resulted_at`, `verified_by`, `verified_at`) VALUES
(1, 1, 3, 'verified', 8, DATE_SUB(NOW(), INTERVAL 2 HOUR), 'Hb 13.2, WBC 6.1, Plt 250', 'normal', 8, DATE_SUB(NOW(), INTERVAL 90 MINUTE), 2, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(2, 1, 1, 'verified', 8, DATE_SUB(NOW(), INTERVAL 2 HOUR), 'Negative', 'normal', 8, DATE_SUB(NOW(), INTERVAL 90 MINUTE), 2, DATE_SUB(NOW(), INTERVAL 1 HOUR));

-- ---------- Demo: invoice + payment ----------
INSERT INTO `invoices` (`id`, `organization_id`, `invoice_no`, `patient_id`, `visit_id`, `status`, `subtotal`, `discount`, `tax`, `total`, `paid_amount`, `balance`, `created_by`) VALUES
(1, 1, 'INV-2026-0001', 1, 1, 'partially-paid', 3000.00, 0.00, 0.00, 3000.00, 1000.00, 2000.00, 7);

INSERT INTO `invoice_items` (`id`, `invoice_id`, `service_id`, `description`, `quantity`, `unit_price`, `total`, `source_type`, `source_id`) VALUES
(1, 1, 1, 'General consultation', 1, 500.00, 500.00, 'visit', 1),
(2, 1, NULL, 'Full blood count', 1, 1200.00, 1200.00, 'lab_request', 1),
(3, 1, NULL, 'Malaria rapid test', 1, 300.00, 300.00, 'lab_request', 1),
(4, 1, NULL, 'Medication (prescription items)', 1, 1000.00, 1000.00, 'prescription', 1);

INSERT INTO `payments` (`id`, `organization_id`, `receipt_no`, `payer_type`, `patient_id`, `method`, `amount`, `transaction_code`, `paid_at`, `received_by`) VALUES
(1, 1, 'RCP-2026-0001', 'patient', 1, 'mpesa', 1000.00, 'QHK7PL2ZXC', DATE_SUB(NOW(), INTERVAL 3 HOUR), 7);

INSERT INTO `payment_allocations` (`id`, `payment_id`, `invoice_id`, `amount`) VALUES
(1, 1, 1, 1000.00);

-- ---------- Demo: insurance cover + claim ----------
INSERT INTO `patient_insurance` (`id`, `patient_id`, `insurer_id`, `member_no`, `policy_name`, `relationship`, `is_active`) VALUES
(1, 2, 1, 'SHA-0041-2231', 'Social Health Insurance Fund', 'self', 1),
(2, 5, 2, 'JUB-9876543', 'Jubilee J-Care', 'self', 1);

INSERT INTO `insurance_claims` (`id`, `organization_id`, `claim_no`, `insurer_id`, `patient_insurance_id`, `patient_id`, `invoice_id`, `amount_claimed`, `status`, `preauth_code`, `submitted_at`, `created_by`) VALUES
(1, 1, 'CLM-2026-0001', 1, 1, 2, 1, 2000.00, 'submitted', 'SHA-PA-778899', DATE_SUB(NOW(), INTERVAL 2 HOUR), 7);

-- ---------- Demo: inbound referral ----------
INSERT INTO `referrals` (`id`, `organization_id`, `referral_no`, `patient_id`, `visit_id`, `direction`, `from_facility`, `to_facility`, `from_level`, `to_level`, `reason`, `clinical_summary`, `referring_officer`, `referral_date`, `status`, `created_by`) VALUES
(1, 1, 'REF-2026-0001', 3, NULL, 'in', 'Kilimani Health Centre', '{{SEED_FACILITY_NAME}}', 'health-centre', 'county', 'Suspected appendicitis for surgical review', 'RLQ pain 2 days, rebound tenderness, WBC elevated', 'Dr. Otieno', CURDATE(), 'accepted', 2);

-- ---------- Audit ----------
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `description`, `ip_address`) VALUES
(4, 1, 'system_setup', 'Tier-1 modules seeded: clinical extension, appointments, queue, laboratory, billing, insurance, referrals', '127.0.0.1');
