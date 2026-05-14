-- Metrics snapshots table — append-only time series for company KPIs and infra health
CREATE TABLE IF NOT EXISTS metrics_snapshots (
  id BIGSERIAL PRIMARY KEY,
  captured_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  source VARCHAR(50) NOT NULL,           -- 'redis' | 'postgres' | 'qdrant' | 'docker'
  metric VARCHAR(100) NOT NULL,          -- 'tasks_completed_today', 'bugs_open', 'qdrant_points', etc.
  value NUMERIC,
  value_text TEXT,                       -- for non-numeric snapshots
  payload JSONB
);

CREATE INDEX IF NOT EXISTS idx_metrics_snapshots_captured ON metrics_snapshots (captured_at DESC);
CREATE INDEX IF NOT EXISTS idx_metrics_snapshots_metric   ON metrics_snapshots (metric, captured_at DESC);

-- Alerts log — append-only record of every alert raised
CREATE TABLE IF NOT EXISTS alerts_log (
  id BIGSERIAL PRIMARY KEY,
  raised_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  severity VARCHAR(20) NOT NULL,         -- 'info' | 'warn' | 'error' | 'critical'
  source VARCHAR(50) NOT NULL,           -- which check raised it
  message TEXT NOT NULL,
  payload JSONB,
  resolved_at TIMESTAMPTZ
);

CREATE INDEX IF NOT EXISTS idx_alerts_log_raised ON alerts_log (raised_at DESC);
CREATE INDEX IF NOT EXISTS idx_alerts_log_unresolved ON alerts_log (raised_at DESC) WHERE resolved_at IS NULL;
