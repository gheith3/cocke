-- Update file_path for all templates after subfolder reorganization
UPDATE templates_index SET file_path = 'Templates/documents/product/prd-template.md'                    WHERE type = 'prd';
UPDATE templates_index SET file_path = 'Templates/documents/engineering/tech-spec-template.md'         WHERE type = 'tech_spec';
UPDATE templates_index SET file_path = 'Templates/documents/design/design-brief-template.md'           WHERE type = 'design_brief';
UPDATE templates_index SET file_path = 'Templates/documents/sales/client-intake-template.md'           WHERE type = 'client_intake';
UPDATE templates_index SET file_path = 'Templates/documents/qa/bug-report-template.md'                 WHERE type = 'bug_report';
UPDATE templates_index SET file_path = 'Templates/documents/management/retrospective-template.md'      WHERE type = 'retrospective';
UPDATE templates_index SET file_path = 'Templates/documents/engineering/code-review-template.md'       WHERE type = 'code_review';
UPDATE templates_index SET file_path = 'Templates/documents/qa/qa-test-plan-template.md'               WHERE type = 'qa_test_plan';
UPDATE templates_index SET file_path = 'Templates/sop/workflows/deployment-runbook-template.md'        WHERE type = 'deployment_runbook';
UPDATE templates_index SET file_path = 'Templates/documents/management/weekly-status-template.md'      WHERE type = 'weekly_status';
