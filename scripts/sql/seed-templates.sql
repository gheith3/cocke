-- Seed templates_index with the 10 core Fahim templates
-- Run on a clean templates_index. For path updates only, see update-template-paths.sql.
INSERT INTO templates_index (name, type, file_path, description, tags) VALUES
('PRD Template', 'prd', 'Templates/documents/product/prd-template.md',
 'Product Requirements Document. Use for every new feature or new client project before design/code work begins.',
 '["product","requirements","prd","scope"]'::jsonb),

('Tech Spec Template', 'tech_spec', 'Templates/documents/engineering/tech-spec-template.md',
 'Technical Specification. Use for every approved PRD that requires non-trivial engineering (new service, schema change, integration, >3 days work).',
 '["engineering","architecture","spec","api","schema"]'::jsonb),

('Design Brief Template', 'design_brief', 'Templates/documents/design/design-brief-template.md',
 'Design Brief. Use for every new client project + every major feature requiring new screens.',
 '["design","ux","ui","brand","wireframes"]'::jsonb),

('Client Intake Template', 'client_intake', 'Templates/documents/sales/client-intake-template.md',
 'Client Intake Form. Fill during first conversation with a prospect, before any commitment or proposal.',
 '["sales","client","intake","prospect","fit-score"]'::jsonb),

('Bug Report Template', 'bug_report', 'Templates/documents/qa/bug-report-template.md',
 'Bug Report. Use for every bug - client-reported or internally discovered.',
 '["bug","qa","support","incident"]'::jsonb),

('Retrospective Template', 'retrospective', 'Templates/documents/management/retrospective-template.md',
 'Project Retrospective. Use at every project launch, major milestone, and after S0/S1 incidents.',
 '["retro","lessons","postmortem","process"]'::jsonb),

('Code Review Checklist', 'code_review', 'Templates/documents/engineering/code-review-template.md',
 'Code Review Checklist. Reviewer pastes into every PR before approval.',
 '["engineering","code-review","quality","security"]'::jsonb),

('QA Test Plan Template', 'qa_test_plan', 'Templates/documents/qa/qa-test-plan-template.md',
 'QA Test Plan. Use for every feature with a tech spec + every major release.',
 '["qa","testing","release","acceptance"]'::jsonb),

('Deployment Runbook Template', 'deployment_runbook', 'Templates/sop/workflows/deployment-runbook-template.md',
 'Deployment Runbook. One per service. Required for every production deployment.',
 '["devops","deploy","runbook","incident","rollback"]'::jsonb),

('Weekly Status Report Template', 'weekly_status', 'Templates/documents/management/weekly-status-template.md',
 'Weekly Client Status Report. Sent every Friday to client primary contact.',
 '["client","status","report","communication"]'::jsonb);
