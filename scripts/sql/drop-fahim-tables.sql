-- Drop all Fahim tables (preserves Laravel skeleton tables)
DROP TABLE IF EXISTS alerts_log         CASCADE;
DROP TABLE IF EXISTS metrics_snapshots  CASCADE;
DROP TABLE IF EXISTS time_logs          CASCADE;
DROP TABLE IF EXISTS reviews            CASCADE;
DROP TABLE IF EXISTS handoffs           CASCADE;
DROP TABLE IF EXISTS task_events        CASCADE;
DROP TABLE IF EXISTS decisions          CASCADE;
DROP TABLE IF EXISTS project_milestones CASCADE;
DROP TABLE IF EXISTS tasks              CASCADE;
DROP TABLE IF EXISTS projects           CASCADE;
DROP TABLE IF EXISTS clients            CASCADE;
DROP TABLE IF EXISTS employees          CASCADE;
DROP TABLE IF EXISTS company_info       CASCADE;
DROP TABLE IF EXISTS templates_index    CASCADE;
