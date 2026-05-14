# Fahim Monitoring & Alerting

This folder contains operational tooling for keeping Fahim's data layer healthy.

## What's monitored

| Source | Metrics |
|---|---|
| **Docker** | container status for `software-house-db`, `software-house-redis`, `software-house-qdrant` |
| **Postgres** | table count, `tasks` open/blocked, `tasks` of type=bug open, `projects` active, unresolved alerts |
| **Redis** | `tasks_completed_today`, `tasks_created_today`, `bugs_open`, `projects_active`, count of blocked roles |
| **Qdrant** | `points_count` in `software-house-memory` collection |

## Outputs

| Where | What |
|---|---|
| `logs/monitor.log` | per-run info messages (append-only) |
| `logs/alerts.log` | per-alert lines (append-only) — only when checks fail or thresholds tripped |
| Postgres `metrics_snapshots` | time-series of every captured metric (append-only) |
| Postgres `alerts_log` | every alert raised, with severity and source (resolved_at NULL until acknowledged) |

## Alert thresholds (current)

| Trigger | Severity |
|---|---|
| Any docker container not `running` | `critical` |
| Postgres unreachable | `critical` |
| Postgres `<12` tables | `error` |
| Any task in `blocked` state | `warn` (one alert per run) |
| `>2` roles in `blocked` state | `warn` |
| Qdrant HTTP not 200 | `error` |
| Qdrant unreachable | `critical` |

Adjust by editing `scripts/monitor.ps1`.

## Running once (manual)

```powershell
pwsh -File scripts\monitor.ps1            # verbose output
pwsh -File scripts\monitor.ps1 -Quiet     # only print on failure (best for scheduled use)
```

Exit code: `0` healthy, `1` one or more alerts raised.

## Scheduling — Windows Task Scheduler

```powershell
# Run as Administrator
$action  = New-ScheduledTaskAction -Execute "pwsh.exe" `
           -Argument '-NoProfile -File "D:\AI-Work-Framwork\Software House\scripts\monitor.ps1" -Quiet' `
           -WorkingDirectory "D:\AI-Work-Framwork\Software House"
$trigger = New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Minutes 10)
$principal = New-ScheduledTaskPrincipal -UserId "$env:USERDOMAIN\$env:USERNAME" -LogonType S4U -RunLevel Limited
$settings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable
Register-ScheduledTask -TaskName "Fahim-Monitor" -Action $action -Trigger $trigger -Principal $principal -Settings $settings -Description "Captures MCP metrics + raises alerts"
```

Verify:
```powershell
Get-ScheduledTask -TaskName "Fahim-Monitor"
Get-ScheduledTaskInfo -TaskName "Fahim-Monitor"
```

Remove:
```powershell
Unregister-ScheduledTask -TaskName "Fahim-Monitor" -Confirm:$false
```

## Scheduling — cron (Linux / WSL / Mac)

Equivalent shell script lives at `scripts/db-write.sh`. A bash port of `monitor.ps1` is not yet written; for now run via `pwsh` (PowerShell Core is cross-platform):

```cron
# every 10 minutes
*/10 * * * * cd "/path/to/Software House" && pwsh -File scripts/monitor.ps1 -Quiet >> logs/cron.log 2>&1
```

## Reading the data

### Recent alerts
```sql
SELECT raised_at, severity, source, message
FROM alerts_log
WHERE resolved_at IS NULL
ORDER BY raised_at DESC
LIMIT 50;
```

### Acknowledge an alert
```sql
UPDATE alerts_log SET resolved_at = NOW() WHERE id = <id>;
```

### Latest metrics snapshot per metric
```sql
SELECT DISTINCT ON (source, metric)
       source, metric, value, captured_at
FROM metrics_snapshots
ORDER BY source, metric, captured_at DESC;
```

### Time-series for one metric (last 24h)
```sql
SELECT captured_at, value
FROM metrics_snapshots
WHERE source='postgres' AND metric='bugs_open'
  AND captured_at > NOW() - INTERVAL '24 hours'
ORDER BY captured_at;
```

## Retention

The two append-only tables grow forever. Trim periodically (run weekly):

```sql
-- keep 90 days of snapshots
DELETE FROM metrics_snapshots WHERE captured_at < NOW() - INTERVAL '90 days';

-- keep 1 year of alerts
DELETE FROM alerts_log WHERE raised_at < NOW() - INTERVAL '1 year';
```

A pre-built trim script: `scripts/sql/trim-monitoring.sql`.
