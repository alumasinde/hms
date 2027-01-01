-- Migration 0023: MOH reporting layer (706 / 717 / 240)
-- Decouples clinical lab data from KHIS/DHIS2 form lines: reporting
-- indicators live in their own versioned table and map to lab tests
-- through lab_moh_mappings, so form revisions never rewrite history.

-- ---------- Operational layer extensions ----------
ALTER TABLE lab_tests
    ADD COLUMN service_tier VARCHAR(20) NOT NULL DEFAULT 'ROUTINE' AFTER department_id,
    ADD COLUMN department_category VARCHAR(50) NOT NULL DEFAULT 'GENERAL' AFTER service_tier,
    ADD INDEX idx_org_dept_tier (organization_id, department_category, service_tier);

ALTER TABLE lab_requests
    ADD COLUMN encounter_type VARCHAR(20) NOT NULL DEFAULT 'OUTPATIENT' AFTER status;

ALTER TABLE lab_request_items
    MODIFY COLUMN result_flag VARCHAR(20) NULL,
    ADD COLUMN daily_lab_serial VARCHAR(30) NULL AFTER status,
    ADD COLUMN is_referred_out TINYINT(1) NOT NULL DEFAULT 0 AFTER daily_lab_serial,
    ADD COLUMN referral_lab_name VARCHAR(150) NULL AFTER is_referred_out,
    ADD INDEX idx_reporting_window (status, verified_at);

-- Analyte-level seam for panel tests (urinalysis -> glucose/protein/...).
-- Empty until per-parameter result capture lands; mappings may reference it.
CREATE TABLE lab_test_parameters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    lab_test_id INT NOT NULL,
    parameter_code VARCHAR(50) NOT NULL,
    parameter_name VARCHAR(150) NOT NULL,
    unit VARCHAR(30) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_test_param_code (lab_test_id, parameter_code),
    FOREIGN KEY (lab_test_id) REFERENCES lab_tests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Reporting layer ----------
CREATE TABLE moh_report_indicators (
    id INT AUTO_INCREMENT PRIMARY KEY,
    form_code VARCHAR(20) NOT NULL,
    form_version VARCHAR(20) NOT NULL,
    section_code VARCHAR(30) NOT NULL,
    section_name VARCHAR(150) NOT NULL,
    indicator_code VARCHAR(40) NOT NULL,
    indicator_name VARCHAR(200) NOT NULL,
    dhis2_data_element_uid VARCHAR(50) NULL,
    dhis2_category_combo_uid VARCHAR(50) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_form_ver_ind (form_code, form_version, indicator_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lab_moh_mappings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    moh_indicator_id INT NOT NULL,
    lab_test_id INT NULL,                  -- NULL = rule applies to any test
    lab_test_parameter_id INT NULL,
    aggregation_rule VARCHAR(30) NOT NULL,
    encounter_filter VARCHAR(20) NOT NULL DEFAULT 'ALL',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (moh_indicator_id) REFERENCES moh_report_indicators(id) ON DELETE CASCADE,
    FOREIGN KEY (lab_test_id) REFERENCES lab_tests(id) ON DELETE CASCADE,
    FOREIGN KEY (lab_test_parameter_id) REFERENCES lab_test_parameters(id) ON DELETE CASCADE,
    INDEX idx_org_moh_ind (organization_id, moh_indicator_id),
    INDEX idx_org_test (organization_id, lab_test_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
