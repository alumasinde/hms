-- Migration 0024: seed MOH 706/717 indicators, classify seeded lab
-- tests into MOH disciplines and tiers, and wire default mappings.
-- IDs are not assumed: mappings join on test code + indicator code.

-- ---------- Classify seeded lab tests ----------
UPDATE lab_tests SET department_category = 'PARASITOLOGY', service_tier = 'ROUTINE' WHERE code IN ('MAL-RDT','MAL-BS','STOOL');
UPDATE lab_tests SET department_category = 'HAEMATOLOGY',  service_tier = 'ROUTINE' WHERE code IN ('FBC');
UPDATE lab_tests SET department_category = 'BIOCHEMISTRY', service_tier = 'ROUTINE' WHERE code IN ('RBS','FBS','HBA1C','LFT','RFT','LIPID');
UPDATE lab_tests SET department_category = 'SEROLOGY',     service_tier = 'ROUTINE' WHERE code IN ('HIV-R','WIDAL');
UPDATE lab_tests SET department_category = 'URINALYSIS',   service_tier = 'ROUTINE' WHERE code IN ('URIN','HCG');
UPDATE lab_tests SET department_category = 'MICROBIOLOGY', service_tier = 'ROUTINE' WHERE code IN ('AFB');

-- ---------- MOH 706 indicators (form version 2020_REV) ----------
INSERT INTO moh_report_indicators
    (form_code, form_version, section_code, section_name, indicator_code, indicator_name, sort_order) VALUES
-- Section 1: Urine analysis
('MOH_706','2020_REV','SEC_1_URINE','Urine analysis','706_1.1_EXAMINED','Urinalysis - examined',10),
('MOH_706','2020_REV','SEC_1_URINE','Urine analysis','706_1.1_ABNORMAL','Urinalysis - abnormal',11),
('MOH_706','2020_REV','SEC_1_URINE','Urine analysis','706_1.2_EXAMINED','Urine microscopy - examined',12),
('MOH_706','2020_REV','SEC_1_URINE','Urine analysis','706_1.2_ABNORMAL','Urine microscopy - abnormal',13),
('MOH_706','2020_REV','SEC_1_URINE','Urine analysis','706_1.3_EXAMINED','Pregnancy test - examined',14),
('MOH_706','2020_REV','SEC_1_URINE','Urine analysis','706_1.3_POSITIVE','Pregnancy test - positive',15),
-- Section 2: Parasitology
('MOH_706','2020_REV','SEC_2_PARASIT','Parasitology','706_2.1_EXAMINED','Malaria blood slide - examined',20),
('MOH_706','2020_REV','SEC_2_PARASIT','Parasitology','706_2.1_POSITIVE','Malaria blood slide - positive',21),
('MOH_706','2020_REV','SEC_2_PARASIT','Parasitology','706_2.2_EXAMINED','Malaria RDT - examined',22),
('MOH_706','2020_REV','SEC_2_PARASIT','Parasitology','706_2.2_POSITIVE','Malaria RDT - positive',23),
('MOH_706','2020_REV','SEC_2_PARASIT','Parasitology','706_2.3_EXAMINED','Stool microscopy - examined',24),
('MOH_706','2020_REV','SEC_2_PARASIT','Parasitology','706_2.3_POSITIVE','Stool microscopy - positive',25),
-- Section 3: Haematology
('MOH_706','2020_REV','SEC_3_HAEM','Haematology','706_3.1_EXAMINED','Full blood count - examined',30),
('MOH_706','2020_REV','SEC_3_HAEM','Haematology','706_3.1_ABNORMAL','Full blood count - abnormal',31),
-- Section 4: Serology and immunology
('MOH_706','2020_REV','SEC_4_SERO','Serology and immunology','706_4.1_EXAMINED','HIV rapid test - tested',40),
('MOH_706','2020_REV','SEC_4_SERO','Serology and immunology','706_4.1_POSITIVE','HIV rapid test - positive',41),
('MOH_706','2020_REV','SEC_4_SERO','Serology and immunology','706_4.2_EXAMINED','Widal test - examined',42),
('MOH_706','2020_REV','SEC_4_SERO','Serology and immunology','706_4.2_POSITIVE','Widal test - positive',43),
-- Section 5: Microbiology
('MOH_706','2020_REV','SEC_5_MICRO','Microbiology','706_5.1_EXAMINED','Sputum AFB - examined',50),
('MOH_706','2020_REV','SEC_5_MICRO','Microbiology','706_5.1_POSITIVE','Sputum AFB - positive',51),
-- Section 6: Biochemistry
('MOH_706','2020_REV','SEC_6_BIOCHEM','Biochemistry','706_6.1_EXAMINED','Random blood sugar - examined',60),
('MOH_706','2020_REV','SEC_6_BIOCHEM','Biochemistry','706_6.1_ABNORMAL','Random blood sugar - abnormal',61),
('MOH_706','2020_REV','SEC_6_BIOCHEM','Biochemistry','706_6.2_EXAMINED','Fasting blood sugar - examined',62),
('MOH_706','2020_REV','SEC_6_BIOCHEM','Biochemistry','706_6.2_ABNORMAL','Fasting blood sugar - abnormal',63),
('MOH_706','2020_REV','SEC_6_BIOCHEM','Biochemistry','706_6.3_EXAMINED','HbA1c - examined',64),
('MOH_706','2020_REV','SEC_6_BIOCHEM','Biochemistry','706_6.3_ABNORMAL','HbA1c - abnormal',65),
('MOH_706','2020_REV','SEC_6_BIOCHEM','Biochemistry','706_6.4_EXAMINED','Liver function tests - examined',66),
('MOH_706','2020_REV','SEC_6_BIOCHEM','Biochemistry','706_6.4_ABNORMAL','Liver function tests - abnormal',67),
('MOH_706','2020_REV','SEC_6_BIOCHEM','Biochemistry','706_6.5_EXAMINED','Renal function tests - examined',68),
('MOH_706','2020_REV','SEC_6_BIOCHEM','Biochemistry','706_6.5_ABNORMAL','Renal function tests - abnormal',69),
('MOH_706','2020_REV','SEC_6_BIOCHEM','Biochemistry','706_6.6_EXAMINED','Lipid profile - examined',70),
('MOH_706','2020_REV','SEC_6_BIOCHEM','Biochemistry','706_6.6_ABNORMAL','Lipid profile - abnormal',71),
-- Section 8: Referrals to external laboratories
('MOH_706','2020_REV','SEC_8_REFER','Referrals','706_8.1_REFERRED','Tests referred to external labs',80),
-- MOH 717 Section C.1: laboratory workload
('MOH_717','2020_REV','C1_LAB','Laboratory workload','717_C1_ROUTINE_OP','Routine lab tests - outpatient',10),
('MOH_717','2020_REV','C1_LAB','Laboratory workload','717_C1_ROUTINE_IP','Routine lab tests - inpatient',11),
('MOH_717','2020_REV','C1_LAB','Laboratory workload','717_C1_SPECIAL_OP','Special lab tests - outpatient',12),
('MOH_717','2020_REV','C1_LAB','Laboratory workload','717_C1_SPECIAL_IP','Special lab tests - inpatient',13);

-- ---------- Default mappings for the seeded test catalogue ----------
-- Urinalysis panel (URIN) also feeds urine microscopy is out of scope:
-- one test maps to one examined/abnormal pair for now.
INSERT INTO lab_moh_mappings (organization_id, moh_indicator_id, lab_test_id, lab_test_parameter_id, aggregation_rule, encounter_filter)
SELECT t.organization_id, i.id, t.id, NULL, m.rule, 'ALL'
FROM lab_tests t
JOIN (
    SELECT 'URIN' AS code, '706_1.1_EXAMINED' AS ind, 'COUNT_ALL_VERIFIED' AS rule UNION ALL
    SELECT 'URIN',  '706_1.1_ABNORMAL', 'COUNT_ABNORMAL' UNION ALL
    SELECT 'HCG',   '706_1.3_EXAMINED', 'COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'HCG',   '706_1.3_POSITIVE', 'COUNT_POSITIVE' UNION ALL
    SELECT 'MAL-BS','706_2.1_EXAMINED', 'COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'MAL-BS','706_2.1_POSITIVE', 'COUNT_POSITIVE' UNION ALL
    SELECT 'MAL-RDT','706_2.2_EXAMINED','COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'MAL-RDT','706_2.2_POSITIVE','COUNT_POSITIVE' UNION ALL
    SELECT 'STOOL', '706_2.3_EXAMINED', 'COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'STOOL', '706_2.3_POSITIVE', 'COUNT_POSITIVE' UNION ALL
    SELECT 'FBC',   '706_3.1_EXAMINED', 'COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'FBC',   '706_3.1_ABNORMAL', 'COUNT_ABNORMAL' UNION ALL
    SELECT 'HIV-R', '706_4.1_EXAMINED', 'COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'HIV-R', '706_4.1_POSITIVE', 'COUNT_POSITIVE' UNION ALL
    SELECT 'WIDAL', '706_4.2_EXAMINED', 'COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'WIDAL', '706_4.2_POSITIVE', 'COUNT_POSITIVE' UNION ALL
    SELECT 'AFB',   '706_5.1_EXAMINED', 'COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'AFB',   '706_5.1_POSITIVE', 'COUNT_POSITIVE' UNION ALL
    SELECT 'RBS',   '706_6.1_EXAMINED', 'COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'RBS',   '706_6.1_ABNORMAL', 'COUNT_ABNORMAL' UNION ALL
    SELECT 'FBS',   '706_6.2_EXAMINED', 'COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'FBS',   '706_6.2_ABNORMAL', 'COUNT_ABNORMAL' UNION ALL
    SELECT 'HBA1C', '706_6.3_EXAMINED', 'COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'HBA1C', '706_6.3_ABNORMAL', 'COUNT_ABNORMAL' UNION ALL
    SELECT 'LFT',   '706_6.4_EXAMINED', 'COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'LFT',   '706_6.4_ABNORMAL', 'COUNT_ABNORMAL' UNION ALL
    SELECT 'RFT',   '706_6.5_EXAMINED', 'COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'RFT',   '706_6.5_ABNORMAL', 'COUNT_ABNORMAL' UNION ALL
    SELECT 'LIPID', '706_6.6_EXAMINED', 'COUNT_ALL_VERIFIED' UNION ALL
    SELECT 'LIPID', '706_6.6_ABNORMAL', 'COUNT_ABNORMAL'
) m ON m.code = t.code
JOIN moh_report_indicators i
  ON i.form_code = 'MOH_706' AND i.form_version = '2020_REV' AND i.indicator_code = m.ind;

-- Section 8 referral line: NULL lab_test_id counts any referred-out item.
INSERT INTO lab_moh_mappings (organization_id, moh_indicator_id, lab_test_id, lab_test_parameter_id, aggregation_rule, encounter_filter)
SELECT o.id, i.id, NULL, NULL, 'COUNT_REFERRED', 'ALL'
FROM organizations o
JOIN moh_report_indicators i
  ON i.form_code = 'MOH_706' AND i.form_version = '2020_REV' AND i.indicator_code = '706_8.1_REFERRED';
