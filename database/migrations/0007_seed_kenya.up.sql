-- ============================================================
-- 0007_seed_kenya.up.sql
-- Seed data for a Kenyan hospital installation.
-- {{PLACEHOLDER}} tokens are substituted from the .env file by
-- database/migrate.php so each facility gets its own identity.
-- ============================================================

SET NAMES utf8mb4;

-- ---------- Facility (organization) ----------
INSERT INTO `organizations` (`id`, `name`, `code`, `type`, `phone`, `email`, `address`, `county`, `country`, `is_active`) VALUES
(1, '{{SEED_FACILITY_NAME}}', '{{SEED_FACILITY_CODE}}', '{{SEED_FACILITY_TYPE}}', '{{SEED_FACILITY_PHONE}}', '{{SEED_FACILITY_EMAIL}}', '{{SEED_FACILITY_ADDRESS}}', '{{SEED_FACILITY_COUNTY}}', 'Kenya', 1);

-- ---------- Facility settings ----------
INSERT INTO `settings` (`id`, `key_name`, `value`) VALUES
(1, 'facility_name', '{{SEED_FACILITY_NAME}}'),
(2, 'facility_code', '{{SEED_FACILITY_CODE}}'),
(3, 'facility_type', '{{SEED_FACILITY_TYPE}}'),
(4, 'county', '{{SEED_FACILITY_COUNTY}}'),
(5, 'country', 'Kenya'),
(6, 'currency', 'KES'),
(7, 'timezone', 'Africa/Nairobi'),
(8, 'nhif_enabled', '1'),
(9, 'receipt_footer', 'Thank you for choosing {{SEED_FACILITY_NAME}}');

-- ---------- Departments (activate per facility) ----------
INSERT INTO `departments` (`id`, `organization_id`, `name`, `code`, `is_active`) VALUES
(1, 1, 'Outpatient Department', 'OPD', 1),
(2, 1, 'Emergency & Casualty', 'ER', 1),
(3, 1, 'Maternity', 'MAT', 1),
(4, 1, 'Pharmacy', 'PHARM', 1),
(5, 1, 'Laboratory', 'LAB', 1),
(6, 1, 'Radiology', 'RAD', 1),
(7, 1, 'Inpatient Ward', 'IPD', 1),
(8, 1, 'Theatre', 'THE', 1),
(9, 1, 'Intensive Care Unit', 'ICU', 1),
(10, 1, 'Dental Clinic', 'DEN', 1),
(11, 1, 'Child Welfare & Immunization', 'CWC', 1);

-- ---------- Roles ----------
INSERT INTO `roles` (`id`, `name`) VALUES
(1, 'Admin'),
(2, 'Doctor'),
(3, 'Secretary'),
(4, 'Pharmacist'),
(5, 'Nurse'),
(6, 'Purchasing');

-- ---------- Permissions ----------
INSERT INTO `permissions` (`id`, `key_name`, `description`) VALUES
(1, 'manage_users', 'Manage system users'),
(2, 'create_patient', 'Register a new patient'),
(3, 'create_visit', 'Create a patient visit'),
(4, 'add_diagnosis', 'Add a diagnosis'),
(5, 'create_prescription', 'Create a prescription'),
(6, 'view_prescription', 'View prescriptions'),
(7, 'dispense_medication', 'Dispense medication'),
(8, 'manage_medicines', 'Manage the medicines catalogue'),
(9, 'view_patient_history', 'View patient history'),
(10, 'manage_inventory', 'Manage stock and inventory transactions'),
(11, 'view_reports', 'View reports and analytics'),
(12, 'manage_settings', 'Manage facility settings');

-- ---------- Role -> permission map ----------
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9), (1, 10), (1, 11), (1, 12),
(2, 3), (2, 4), (2, 5), (2, 6), (2, 9), (2, 11),
(3, 2), (3, 3), (3, 9),
(4, 6), (4, 7), (4, 8), (4, 10),
(5, 3), (5, 9),
(6, 8), (6, 10), (6, 11);

-- ---------- Users ----------
-- Staff accounts share the demo password Staff@123 (change on install).
-- The admin password is taken from SEED_ADMIN_PASSWORD in .env.
INSERT INTO `users` (`id`, `organization_id`, `name`, `phone`, `email`, `password`, `is_active`) VALUES
(1, 1, '{{SEED_ADMIN_NAME}}', '+254700000001', '{{SEED_ADMIN_EMAIL}}', '{{ADMIN_PASSWORD_HASH}}', 1),
(2, 1, 'Dr. Wanjiru Kamau', '+254722345612', 'wanjiru.kamau@hospital.co.ke', '$2y$12$HEFr67Cvi1KbXOUcqJduXuA8DybtBvToOmxqc1ftolKCS.Jc576uq', 1),
(3, 1, 'Amina Otieno', '+254733456723', 'amina.otieno@hospital.co.ke', '$2y$12$HEFr67Cvi1KbXOUcqJduXuA8DybtBvToOmxqc1ftolKCS.Jc576uq', 1),
(4, 1, 'Brian Kiprop', '+254745678934', 'brian.kiprop@hospital.co.ke', '$2y$12$HEFr67Cvi1KbXOUcqJduXuA8DybtBvToOmxqc1ftolKCS.Jc576uq', 1),
(5, 1, 'Faith Njeri', '+254756789045', 'faith.njeri@hospital.co.ke', '$2y$12$HEFr67Cvi1KbXOUcqJduXuA8DybtBvToOmxqc1ftolKCS.Jc576uq', 1),
(6, 1, 'Daniel Mutua', '+254767890156', 'daniel.mutua@hospital.co.ke', '$2y$12$HEFr67Cvi1KbXOUcqJduXuA8DybtBvToOmxqc1ftolKCS.Jc576uq', 1);

INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6),
(2, 2),
(3, 4),
(4, 3),
(5, 5),
(6, 6);

-- ---------- Patients (Kenyan records) ----------
INSERT INTO `patients` (`id`, `national_id`, `name`, `birth_date`, `phone`, `gender`, `blood_type`, `address`, `created_by`) VALUES
(1, '28456312', 'Wanjiku Njeri Mwangi', '1988-04-15', '+254712345601', 'female', 'O+', 'Pipeline Estate, Embakasi, Nairobi', 4),
(2, '30123456', 'Otieno Ochieng Odhiambo', '1975-11-02', '+254723456712', 'male', 'A+', 'Nyalenda, Kisumu', 4),
(3, '33456789', 'Muthoni Kariuki', '1995-07-21', '+254734567823', 'female', 'B+', 'Section 9, Thika, Kiambu', 4),
(4, '29654321', 'Kiprop Bett', '1982-01-30', '+254745678934', 'male', 'O-', 'Kapsoya, Eldoret, Uasin Gishu', 4),
(5, '34561278', 'Aisha Mohamed Ali', '2001-03-12', '+254756789045', 'female', 'AB+', 'Bondeni, Mombasa', 4),
(6, '27345612', 'Kamau Njoroge', '1968-09-05', '+254767890156', 'male', 'A-', 'Karatina, Nyeri', 4),
(7, '35678901', 'Akinyi Owino', '1999-12-18', '+254778901267', 'female', 'O+', 'Manyatta, Kisumu', 4),
(8, '31890123', 'Mutiso Kioko', '1990-06-25', '+254789012378', 'male', 'B-', 'Syokimau, Machakos', 4),
(9, '36123450', 'Chebet Rotich', '2004-02-14', '+254790123489', 'female', 'O+', 'Kapsabet, Nandi', 4),
(10, '26123789', 'Hassan Abdullahi', '1979-08-08', '+254701234590', 'male', 'A+', 'Bula Iftin, Garissa', 4),
(11, '37450982', 'Nyambura Maina', '1993-10-27', '+254711345602', 'female', 'AB-', 'Nakuru West, Nakuru', 4),
(12, '32789014', 'Baraka Juma Mwakio', '1986-05-19', '+254722456713', 'male', 'O-', 'Mwatate, Taita Taveta', 4);

-- ---------- Medicines (Kenya Essential Medicines List style) ----------
INSERT INTO `medicines` (`id`, `organization_id`, `name`, `description`, `min_quantity`, `critical_quantity`) VALUES
(1, 1, 'Paracetamol 500mg Tablets', 'Analgesic and antipyretic, pack of 100 tablets', 50, 20),
(2, 1, 'Amoxicillin 500mg Capsules', 'Broad spectrum penicillin antibiotic, pack of 100 capsules', 40, 15),
(3, 1, 'Artemether/Lumefantrine 20/120mg (ALu)', 'First line antimalarial per Kenya MOH guidelines, 6x4 tablets', 30, 10),
(4, 1, 'Oral Rehydration Salts (ORS) Sachets', 'WHO low osmolarity formula for dehydration', 100, 30),
(5, 1, 'Zinc Sulphate 20mg Tablets', 'Adjunct for childhood diarrhoea, pack of 10', 50, 20),
(6, 1, 'Metformin 500mg Tablets', 'Oral hypoglycaemic for type 2 diabetes, pack of 60', 60, 20),
(7, 1, 'Amlodipine 5mg Tablets', 'Calcium channel blocker for hypertension, pack of 30', 60, 20),
(8, 1, 'Salbutamol Inhaler 100mcg', 'Short acting bronchodilator, 200 doses', 20, 8),
(9, 1, 'Omeprazole 20mg Capsules', 'Proton pump inhibitor, pack of 30', 40, 15),
(10, 1, 'Ferrous Sulphate + Folic Acid Tablets', 'Haematinic for anaemia in pregnancy, pack of 90', 50, 15),
(11, 1, 'Cetirizine 10mg Tablets', 'Second generation antihistamine, pack of 30', 30, 10),
(12, 1, 'Ibuprofen 400mg Tablets', 'NSAID analgesic, pack of 100', 50, 20),
(13, 1, 'Azithromycin 500mg Tablets', 'Macrolide antibiotic, pack of 3', 20, 8),
(14, 1, 'Insulin Mixtard 30/70 100IU/ml', 'Biphasic human insulin, 10ml vial, cold chain', 15, 5);

-- ---------- Opening stock ----------
INSERT INTO `inventory_transactions` (`id`, `medicine_id`, `user_id`, `type`, `quantity`, `expiry_date`, `reference_id`, `reference_type`) VALUES
(1, 1, 6, 'add', 500, '2028-03-31', 1, 'opening_stock'),
(2, 2, 6, 'add', 400, '2027-09-30', 1, 'opening_stock'),
(3, 3, 6, 'add', 240, '2027-06-30', 1, 'opening_stock'),
(4, 4, 6, 'add', 600, '2028-12-31', 1, 'opening_stock'),
(5, 5, 6, 'add', 300, '2028-05-31', 1, 'opening_stock'),
(6, 6, 6, 'add', 360, '2027-11-30', 1, 'opening_stock'),
(7, 7, 6, 'add', 300, '2027-08-31', 1, 'opening_stock'),
(8, 8, 6, 'add', 60, '2027-04-30', 1, 'opening_stock'),
(9, 9, 6, 'add', 240, '2028-01-31', 1, 'opening_stock'),
(10, 10, 6, 'add', 270, '2027-10-31', 1, 'opening_stock'),
(11, 11, 6, 'add', 150, '2028-02-28', 1, 'opening_stock'),
(12, 12, 6, 'add', 400, '2028-07-31', 1, 'opening_stock'),
(13, 13, 6, 'add', 90, '2027-12-31', 1, 'opening_stock'),
(14, 14, 6, 'add', 45, '2026-09-30', 1, 'opening_stock');

-- ---------- Visits ----------
INSERT INTO `visits` (`id`, `patient_id`, `doctor_id`, `department_id`, `visit_date`, `complaint`, `diagnosis`, `notes`, `status`) VALUES
(1, 1, 2, 1, '2026-12-20 09:15:00', 'Fever, chills and headache for three days', 'Uncomplicated malaria', 'RDT positive for P. falciparum', 'completed'),
(2, 2, 2, 1, '2026-12-21 10:40:00', 'Persistent cough and chest congestion', 'Upper respiratory tract infection', 'Advised on hydration and rest', 'completed'),
(3, 3, 2, 5, '2026-12-22 11:05:00', 'Routine antenatal clinic visit', 'Normal pregnancy, 28 weeks', 'ANC profile done, next visit in 4 weeks', 'completed'),
(4, 6, 2, 1, '2026-12-23 14:30:00', 'Elevated blood pressure on review', 'Essential hypertension', 'BP 158/96, adherence counselling given', 'completed'),
(5, 4, 2, 2, '2026-12-26 18:45:00', 'Asthma attack, difficulty breathing', 'Acute asthma exacerbation', 'Nebulised with salbutamol, stable on discharge', 'completed'),
(6, 8, 2, 1, '2026-12-28 08:20:00', 'Burning sensation on urination', 'Urinary tract infection', 'Urinalysis shows pyuria', 'completed'),
(7, 10, 2, 1, '2026-12-29 13:10:00', 'Follow up for type 2 diabetes', 'Type 2 diabetes mellitus, controlled', 'HbA1c 7.2%, continue current regimen', 'completed'),
(8, 12, 2, 2, '2026-12-30 21:35:00', 'Epigastric pain worsening at night', 'Gastritis', 'H. pylori test ordered', 'in-progress');

-- ---------- Diagnoses ----------
INSERT INTO `diagnoses` (`id`, `visit_id`, `diagnosis_text`) VALUES
(1, 1, 'B54 - Unspecified malaria (confirmed, P. falciparum)'),
(2, 2, 'J06.9 - Acute upper respiratory infection'),
(3, 3, 'Z34.9 - Supervision of normal pregnancy'),
(4, 4, 'I10 - Essential (primary) hypertension'),
(5, 5, 'J45.9 - Asthma, unspecified'),
(6, 6, 'N39.0 - Urinary tract infection, site not specified'),
(7, 7, 'E11.9 - Type 2 diabetes mellitus without complications'),
(8, 8, 'K29.7 - Gastritis, unspecified');

-- ---------- Prescriptions ----------
INSERT INTO `prescriptions` (`id`, `patient_id`, `visit_id`, `doctor_id`, `status`, `notes`, `dispensed_by`, `dispensed_at`) VALUES
(1, 1, 1, 2, 'dispensed', 'Complete the full antimalarial course', 3, '2026-12-20 09:50:00'),
(2, 2, 2, 2, 'dispensed', 'Return if symptoms persist beyond 5 days', 3, '2026-12-21 11:15:00'),
(3, 4, 5, 2, 'dispensed', 'Reliever inhaler, review technique', 3, '2026-12-26 19:10:00'),
(4, 6, 4, 2, 'pending', 'Antihypertensive, monthly review', NULL, NULL),
(5, 8, 6, 2, 'pending', 'Course depends on culture results', NULL, NULL),
(6, 12, 8, 2, 'pending', 'Take after meals', NULL, NULL);

INSERT INTO `prescription_items` (`id`, `prescription_id`, `medicine_id`, `dosage`, `quantity`, `duration`, `instructions`) VALUES
(1, 1, 3, '20/120mg', 24, '3 days', 'Take 4 tablets twice daily after food'),
(2, 1, 1, '500mg', 20, '3 days', 'Take 2 tablets every 8 hours as needed'),
(3, 2, 2, '500mg', 21, '7 days', 'Take 1 capsule three times daily'),
(4, 2, 12, '400mg', 15, '5 days', 'Take 1 tablet twice daily after food'),
(5, 3, 8, '100mcg', 1, 'as needed', 'Two puffs when wheezy, maximum 4 times daily'),
(6, 4, 7, '5mg', 30, '30 days', 'Take 1 tablet every morning'),
(7, 5, 13, '500mg', 3, '3 days', 'Take 1 tablet daily'),
(8, 5, 4, '1 sachet', 10, 'as needed', 'Dissolve in 1 litre of clean water'),
(9, 6, 9, '20mg', 30, '30 days', 'Take 1 capsule before breakfast');

-- ---------- Dispensing records and stock deductions ----------
INSERT INTO `pharmacy_dispenses` (`id`, `prescription_id`, `pharmacist_id`, `dispensed_at`, `notes`) VALUES
(1, 1, 3, '2026-12-20 09:50:00', 'Full course issued'),
(2, 2, 3, '2026-12-21 11:15:00', 'Counselled on completing antibiotics'),
(3, 3, 3, '2026-12-26 19:10:00', 'Inhaler technique demonstrated');

INSERT INTO `inventory_transactions` (`medicine_id`, `user_id`, `type`, `quantity`, `expiry_date`, `reference_id`, `reference_type`) VALUES
(3, 3, 'remove', 24, NULL, 1, 'prescription'),
(1, 3, 'remove', 20, NULL, 1, 'prescription'),
(2, 3, 'remove', 21, NULL, 2, 'prescription'),
(12, 3, 'remove', 15, NULL, 2, 'prescription'),
(8, 3, 'remove', 1, NULL, 3, 'prescription');

-- ---------- Audit trail ----------
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `description`, `ip_address`) VALUES
(1, 1, 'system_setup', 'Facility profile created for {{SEED_FACILITY_NAME}}', '127.0.0.1'),
(2, 6, 'stock_received', 'Opening stock received from KEMSA order 1', '127.0.0.1'),
(3, 4, 'patient_registered', '12 patients registered at reception', '127.0.0.1');
