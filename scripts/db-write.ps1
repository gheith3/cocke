# Fahim Postgres Write Helper (PowerShell)
# Usage:
#   .\scripts\db-write.ps1 -Sql "INSERT INTO projects (...) VALUES (...);"
#   .\scripts\db-write.ps1 -File "scripts\sql\seed-templates.sql"
#
# The Postgres MCP server runs in READ-ONLY mode. Use this helper (or db-write.sh)
# whenever you need to INSERT / UPDATE / DELETE / DDL.

param(
    [Parameter(Mandatory=$false)][string]$Sql,
    [Parameter(Mandatory=$false)][string]$File,
    [Parameter(Mandatory=$false)][string]$Container = "software-house-db",
    [Parameter(Mandatory=$false)][string]$User = "software_house_user",
    [Parameter(Mandatory=$false)][string]$Database = "software_house"
)

if (-not $Sql -and -not $File) {
    Write-Host "ERROR: provide -Sql '<statement>' OR -File '<path>'" -ForegroundColor Red
    exit 1
}

if ($File) {
    if (-not (Test-Path $File)) {
        Write-Host "ERROR: file not found: $File" -ForegroundColor Red
        exit 1
    }
    # Copy file into container then execute
    docker cp $File "${Container}:/tmp/exec.sql" | Out-Null
    docker exec $Container psql -U $User -d $Database -v ON_ERROR_STOP=1 -f /tmp/exec.sql
    $exit = $LASTEXITCODE
    docker exec $Container rm /tmp/exec.sql | Out-Null
    exit $exit
} else {
    docker exec $Container psql -U $User -d $Database -v ON_ERROR_STOP=1 -c $Sql
    exit $LASTEXITCODE
}
