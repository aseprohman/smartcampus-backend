#!/usr/bin/env bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SQL_FILE="$ROOT_DIR/scripts/reset-schedule-krs-by-academic-year.sql"
DB_CONTAINER="${DB_CONTAINER:-pg-superapps-kampus}"
DB_NAME="${DB_DATABASE:-superapps_kampus}"
DB_USER="${DB_USERNAME:-superapps_kampus}"

usage() {
  cat <<'EOF'
Usage: ./reset-jadwal.sh {idTahunAkademik}

Resets transactional schedule and KRS data for one academic year.
The operation is destructive and commits only the selected academic year.

Optional environment overrides:
  DB_CONTAINER  PostgreSQL container name (default: pg-superapps-kampus)
  DB_DATABASE   Database name (default: superapps_kampus)
  DB_USER       PostgreSQL user (default: superapps_kampus)
  DB_PASSWORD   PostgreSQL password (default: rahasia)
EOF
}

if [ "$#" -ne 1 ] || ! [[ "$1" =~ ^[0-9]+$ ]]; then
  usage >&2
  exit 2
fi

if [ ! -f "$SQL_FILE" ]; then
  echo "SQL script not found: $SQL_FILE" >&2
  exit 1
fi

if ! podman container exists "$DB_CONTAINER"; then
  echo "PostgreSQL container not found: $DB_CONTAINER" >&2
  exit 1
fi

if [ "$(podman inspect -f '{{.State.Running}}' "$DB_CONTAINER")" != "true" ]; then
  echo "PostgreSQL container is not running: $DB_CONTAINER" >&2
  exit 1
fi

academic_year_id="$1"
db_password="${DB_PASSWORD:-rahasia}"

echo "Resetting schedule and KRS data for academic year ID: $academic_year_id"
cat "$SQL_FILE" | podman exec -i \
  -e "PGPASSWORD=$db_password" \
  "$DB_CONTAINER" \
  psql -v ON_ERROR_STOP=1 \
    -v "academic_year_id=$academic_year_id" \
    -v apply_reset=true \
    -U "$DB_USER" \
    -d "$DB_NAME"
