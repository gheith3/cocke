-- Retention trim for monitoring tables
-- Run weekly or monthly
DELETE FROM metrics_snapshots WHERE captured_at < NOW() - INTERVAL '90 days';
DELETE FROM alerts_log WHERE raised_at < NOW() - INTERVAL '1 year';
