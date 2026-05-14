# Fahim Scheduled Monitor + Alerting
# Captures metrics from Redis/Postgres/Qdrant, persists snapshot to Postgres,
# runs health-check, and logs alerts on failure.
#
# Designed to run every 5-15 minutes via Windows Task Scheduler or cron.
#
# Usage:
#   pwsh -File scripts\monitor.ps1
#   pwsh -File scripts\monitor.ps1 -Quiet         # only output on failure
#
# Exit codes:
#   0 = all healthy
#   1 = one or more checks failed (alerts logged)

param(
    [switch]$Quiet
)

$ErrorActionPreference = "Continue"
$logDir = Join-Path $PSScriptRoot "..\logs"
if (-not (Test-Path $logDir)) { New-Item -ItemType Directory -Path $logDir | Out-Null }

$alertLog   = Join-Path $logDir "alerts.log"
$monitorLog = Join-Path $logDir "monitor.log"
$ts         = (Get-Date).ToString("yyyy-MM-ddTHH:mm:ssK")

function Write-Mon {
    param([string]$Level, [string]$Msg)
    $line = "[$ts] [$Level] $Msg"
    Add-Content -Path $monitorLog -Value $line
    if (-not $Quiet) { Write-Host $line }
}

function Raise-Alert {
    param([string]$Severity, [string]$Source, [string]$Message, [string]$Payload = "{}")
    $line = "[$ts] [$Severity] [$Source] $Message"
    Add-Content -Path $alertLog -Value $line
    if (-not $Quiet) { Write-Host $line -ForegroundColor Red }
    # also write to Postgres alerts_log
    $sql = "INSERT INTO alerts_log (severity, source, message, payload) VALUES ('$Severity','$Source',`$`$$Message`$`$,'$Payload'::jsonb);"
    docker exec software-house-db psql -U software_house_user -d software_house -c $sql 2>&1 | Out-Null
}

function Snapshot-Metric {
    param([string]$Source, [string]$Metric, $Value)
    if ($null -eq $Value) { return }
    $val = "$Value"
    # numeric?
    $numeric = "NULL"
    $text    = "NULL"
    if ($val -match '^\-?\d+(\.\d+)?$') { $numeric = $val } else { $text = "`$`$$val`$`$" }
    $sql = "INSERT INTO metrics_snapshots (source, metric, value, value_text) VALUES ('$Source','$Metric',$numeric,$text);"
    docker exec software-house-db psql -U software_house_user -d software_house -c $sql 2>&1 | Out-Null
}

Write-Mon "INFO" "=== Monitor run start ==="
$failures = 0

# --- 1. Docker container health ---
foreach ($c in @("software-house-db", "software-house-redis", "software-house-qdrant")) {
    $status = docker inspect -f '{{.State.Status}}' $c 2>$null
    if ($status -ne "running") {
        Raise-Alert "critical" "docker:$c" "container not running (status=$status)"
        $failures++
    } else {
        Snapshot-Metric "docker" "$c.status" 1
    }
}

# --- 2. Postgres ---
$pgOk = $false
try {
    $out = docker exec software-house-db psql -U software_house_user -d software_house -tAc "SELECT 1" 2>&1
    if ($LASTEXITCODE -eq 0 -and $out.Trim() -eq "1") { $pgOk = $true }
} catch { }

if (-not $pgOk) {
    Raise-Alert "critical" "postgres:connect" "cannot connect to Postgres"
    $failures++
} else {
    $tableCount = (docker exec software-house-db psql -U software_house_user -d software_house -tAc "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='public'").Trim()
    Snapshot-Metric "postgres" "table_count" $tableCount
    if ([int]$tableCount -lt 12) {
        Raise-Alert "error" "postgres:schema" "expected >=12 tables, found $tableCount"
        $failures++
    }

    # business metrics
    $openTasks    = (docker exec software-house-db psql -U software_house_user -d software_house -tAc "SELECT COUNT(*) FROM tasks WHERE status IN ('pending','in_progress')").Trim()
    $blockedTasks = (docker exec software-house-db psql -U software_house_user -d software_house -tAc "SELECT COUNT(*) FROM tasks WHERE status='blocked'").Trim()
    $openBugs     = (docker exec software-house-db psql -U software_house_user -d software_house -tAc "SELECT COUNT(*) FROM tasks WHERE type='bug' AND status NOT IN ('completed','archived')").Trim()
    $activeProj   = (docker exec software-house-db psql -U software_house_user -d software_house -tAc "SELECT COUNT(*) FROM projects WHERE status NOT IN ('archived','launched','maintenance')").Trim()
    $unresolved   = (docker exec software-house-db psql -U software_house_user -d software_house -tAc "SELECT COUNT(*) FROM alerts_log WHERE resolved_at IS NULL").Trim()

    Snapshot-Metric "postgres" "tasks_open"     $openTasks
    Snapshot-Metric "postgres" "tasks_blocked"  $blockedTasks
    Snapshot-Metric "postgres" "bugs_open"      $openBugs
    Snapshot-Metric "postgres" "projects_active" $activeProj
    Snapshot-Metric "postgres" "alerts_unresolved" $unresolved

    Write-Mon "INFO" "postgres OK (tables=$tableCount, tasks_open=$openTasks, bugs_open=$openBugs, projects_active=$activeProj)"

    if ([int]$blockedTasks -gt 0) {
        Raise-Alert "warn" "postgres:tasks" "$blockedTasks task(s) currently blocked"
    }
}

# --- 3. Redis ---
$redisOk = $false
try {
    $pong = (docker exec software-house-redis redis-cli PING).Trim()
    if ($pong -eq "PONG") { $redisOk = $true }
} catch { }

if (-not $redisOk) {
    Raise-Alert "critical" "redis:ping" "Redis not responding to PING"
    $failures++
} else {
    $tasksCompleted = (docker exec software-house-redis redis-cli GET fahim:metric:tasks:completed:today).Trim()
    $tasksCreated   = (docker exec software-house-redis redis-cli GET fahim:metric:tasks:created:today).Trim()
    $bugsMetric     = (docker exec software-house-redis redis-cli GET fahim:metric:bugs:open).Trim()
    $projectsMetric = (docker exec software-house-redis redis-cli GET fahim:metric:projects:active).Trim()

    if ($tasksCompleted) { Snapshot-Metric "redis" "tasks_completed_today" $tasksCompleted }
    if ($tasksCreated)   { Snapshot-Metric "redis" "tasks_created_today"   $tasksCreated }
    if ($bugsMetric)     { Snapshot-Metric "redis" "bugs_open_metric"      $bugsMetric }
    if ($projectsMetric) { Snapshot-Metric "redis" "projects_active_metric" $projectsMetric }

    # blocked roles
    $statusKeys = docker exec software-house-redis redis-cli --no-raw KEYS "fahim:role:status:*"
    $blocked = 0
    foreach ($k in ($statusKeys -split "`n")) {
        $k = $k.Trim() -replace '^"' -replace '"$'
        if (-not $k) { continue }
        $v = (docker exec software-house-redis redis-cli GET $k).Trim()
        if ($v -eq "blocked") { $blocked++ }
    }
    Snapshot-Metric "redis" "roles_blocked" $blocked
    Write-Mon "INFO" "redis OK (completed_today=$tasksCompleted, bugs=$bugsMetric, blocked_roles=$blocked)"
    if ($blocked -gt 2) {
        Raise-Alert "warn" "redis:roles" "$blocked roles currently blocked"
    }
}

# --- 4. Qdrant ---
try {
    $r = Invoke-WebRequest -Uri "http://127.0.0.1:5812/collections/software-house-memory" -UseBasicParsing -TimeoutSec 5
    if ($r.StatusCode -eq 200) {
        $body = $r.Content | ConvertFrom-Json
        $points = $body.result.points_count
        Snapshot-Metric "qdrant" "points_count" $points
        Write-Mon "INFO" "qdrant OK ($points memories)"
    } else {
        Raise-Alert "error" "qdrant:http" "HTTP $($r.StatusCode) from collection endpoint"
        $failures++
    }
} catch {
    Raise-Alert "critical" "qdrant:connect" "cannot reach Qdrant: $($_.Exception.Message)"
    $failures++
}

Write-Mon "INFO" "=== Monitor run end (failures=$failures) ==="

if ($failures -gt 0) {
    if (-not $Quiet) { Write-Host "MONITOR: $failures issue(s) — see logs/alerts.log" -ForegroundColor Red }
    exit 1
} else {
    if (-not $Quiet) { Write-Host "MONITOR: all systems healthy" -ForegroundColor Green }
    exit 0
}
