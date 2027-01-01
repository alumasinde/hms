DELETE FROM lab_moh_mappings WHERE aggregation_rule IN ('COUNT_ALL_VERIFIED','COUNT_POSITIVE','COUNT_ABNORMAL','COUNT_REFERRED');
DELETE FROM moh_report_indicators WHERE form_code IN ('MOH_706','MOH_717') AND form_version = '2020_REV';
UPDATE lab_tests SET department_category = 'GENERAL', service_tier = 'ROUTINE';
