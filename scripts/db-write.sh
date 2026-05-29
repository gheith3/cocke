#!/usr/bin/env bash
# Fahim Postgres Write Helper (bash)
# Usage:
#   ./scripts/db-write.sh -s "INSERT INTO projects (...) VALUES (...);"
#   ./scripts/db-write.sh -f scripts/sql/seed-templates.sql
#
# The Postgres MCP server runs in READ-ONLY mode. Use this helper (or db-write.ps1)
# whenever you need to INSERT / UPDATE / DELETE / DDL.

set -euo pipefail

CONTAINER="${FAHIM_DB_CONTAINER:-software-house-db}"
USER="${FAHIM_DB_USER:-software_house_user}"
DATABASE="${FAHIM_DB_NAME:-software_house}"
SQL=""
FILE=""

while getopts ":s:f:c:u:d:" opt; do
  case ${opt} in
    s) SQL="$OPTARG" ;;
    f) FILE="$OPTARG" ;;
    c) CONTAINER="$OPTARG" ;;
    u) USER="$OPTARG" ;;
    d) DATABASE="$OPTARG" ;;
    *) echo "Usage: $0 [-s SQL | -f FILE] [-c CONTAINER] [-u USER] [-d DATABASE]"; exit 1 ;;
  esac
done

if [[ -z "$SQL" && -z "$FILE" ]]; then
  echo "ERROR: provide -s '<statement>' OR -f '<path>'" >&2
  exit 1
fi

if [[ -n "$FILE" ]]; then
  [[ -f "$FILE" ]] || { echo "ERROR: file not found: $FILE" >&2; exit 1; }
  docker cp "$FILE" "${CONTAINER}:/tmp/exec.sql" >/dev/null
  docker exec "$CONTAINER" psql -U "$USER" -d "$DATABASE" -v ON_ERROR_STOP=1 -f /tmp/exec.sql
  rc=$?
  docker exec "$CONTAINER" rm /tmp/exec.sql >/dev/null
  exit $rc
else
  docker exec "$CONTAINER" psql -U "$USER" -d "$DATABASE" -v ON_ERROR_STOP=1 -c "$SQL"
fi
