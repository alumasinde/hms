DROP TABLE IF EXISTS lab_moh_mappings;
DROP TABLE IF EXISTS moh_report_indicators;
DROP TABLE IF EXISTS lab_test_parameters;

ALTER TABLE lab_request_items
    DROP INDEX idx_reporting_window,
    DROP COLUMN referral_lab_name,
    DROP COLUMN is_referred_out,
    DROP COLUMN daily_lab_serial,
    MODIFY COLUMN result_flag ENUM('normal','abnormal','critical') NULL;

ALTER TABLE lab_requests DROP COLUMN encounter_type;

ALTER TABLE lab_tests
    DROP INDEX idx_org_dept_tier,
    DROP COLUMN department_category,
    DROP COLUMN service_tier;
