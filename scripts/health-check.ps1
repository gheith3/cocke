# Fahim MCP Health Check
# Verifies Postgres, Redis, Qdrant containers are up and reachable.
# Usage:  pwsh -File scripts\health-check.ps1

$ErrorActionPreference = "Continue"
$failures = 0

function Test-Component {
    param([string]$Name, [scriptblock]$Check)
    Write-Host -NoNewline "[$Name] "
    try {
        $result = & $Check
        if ($result) {
            Write-Host "OK  $result" -ForegroundColor Green
        } else {
            Write-Host "OK" -ForegroundColor Green
        }
    } catch {
        Write-Host "FAIL  $($_.Exception.Message)" -ForegroundColor Red
        $script:failures++
    }
}

Write-Host "=== Fahim MCP Health Check ===" -ForegroundColor Cyan
Write-Host ""

# --- Docker containers ---
Test-Component "docker:postgres" {
    $s = docker inspect -f '{{.State.Status}}' software-house-db 2>$null
    if ($s -ne "running") { throw "container not running ($s)" }
    "running"
}
Test-Component "docker:redis" {
    $s = docker inspect -f '{{.State.Status}}' software-house-redis 2>$null
    if ($s -ne "running") { throw "container not running ($s)" }
    "running"
}
Test-Component "docker:qdrant" {
    $s = docker inspect -f '{{.State.Status}}' software-house-qdrant 2>$null
    if ($s -ne "running") { throw "container not running ($s)" }
    "running"
}

# --- Postgres ---
Test-Component "postgres:connect" {
    $out = docker exec software-house-db psql -U software_house_user -d software_house -tAc "SELECT 1" 2>&1
    if ($LASTEXITCODE -ne 0) { throw $out }
    "connected"
}
Test-Component "postgres:schema" {
    $out = docker exec software-house-db psql -U software_house_user -d software_house -tAc "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='public'" 2>&1
    if ($LASTEXITCODE -ne 0) { throw $out }
    $count = [int]$out.Trim()
    if ($count -lt 12) { throw "expected >=12 tables, found $count" }
    "$count tables"
}
Test-Component "postgres:templates" {
    $out = docker exec software-house-db psql -U software_house_user -d software_house -tAc "SELECT COUNT(*) FROM templates_index" 2>&1
    if ($LASTEXITCODE -ne 0) { throw $out }
    "$($out.Trim()) templates indexed"
}

# --- Redis ---
Test-Component "redis:ping" {
    $out = docker exec software-house-redis redis-cli PING 2>&1
    if ($out.Trim() -ne "PONG") { throw $out }
    "PONG"
}
Test-Component "redis:role-status-keys" {
    $out = docker exec software-house-redis redis-cli --no-raw EVAL "return #redis.call('keys', 'fahim:role:status:*')" 0 2>&1
    $n = [int]($out -replace '[^0-9]', '')
    if ($n -lt 20) { throw "expected >=20 role status keys, found $n" }
    "$n role status keys"
}
Test-Component "redis:system-initialized" {
    $out = docker exec software-house-redis redis-cli GET fahim:system:initialized 2>&1
    if ([string]::IsNullOrWhiteSpace($out)) { throw "fahim:system:initialized not set" }
    $out.Trim()
}

# --- Qdrant ---
Test-Component "qdrant:health" {
    $r = Invoke-WebRequest -Uri "http://127.0.0.1:5812/" -UseBasicParsing -TimeoutSec 5
    if ($r.StatusCode -ne 200) { throw "HTTP $($r.StatusCode)" }
    "HTTP 200"
}
Test-Component "qdrant:collection" {
    $r = Invoke-WebRequest -Uri "http://127.0.0.1:5812/collections/software-house-memory" -UseBasicParsing -TimeoutSec 5
    if ($r.StatusCode -ne 200) { throw "HTTP $($r.StatusCode)" }
    $body = $r.Content | ConvertFrom-Json
    $count = $body.result.points_count
    "$count memories"
}

Write-Host ""
if ($failures -eq 0) {
    Write-Host "ALL CHECKS PASSED" -ForegroundColor Green
    exit 0
} else {
    Write-Host "$failures CHECK(S) FAILED" -ForegroundColor Red
    exit 1
}
