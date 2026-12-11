#!/bin/sh
set -eu

PROJECT_ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
cd "$PROJECT_ROOT"

if ! command -v sqlite3 >/dev/null 2>&1; then
    echo "sqlite3 is required to reset the database." >&2
    exit 1
fi

DATABASE_DIR="database"
DATABASE="$DATABASE_DIR/database.sqlite"
mkdir -p "$DATABASE_DIR"

# Build and seed a fresh database first; replace the current file only on success.
TEMP_DATABASE=$(mktemp "$DATABASE_DIR/.database.sqlite.XXXXXX")
cleanup() {
    rm -f "$TEMP_DATABASE" "$TEMP_DATABASE-wal" "$TEMP_DATABASE-shm"
}
trap cleanup EXIT HUP INT TERM

sqlite3 -bail "$TEMP_DATABASE" < sql/schema.sql
sqlite3 -bail "$TEMP_DATABASE" < sql/seed.sql
sqlite3 -bail "$TEMP_DATABASE" < sql/seed_test.sql
mv -f "$TEMP_DATABASE" "$DATABASE"

echo "Database reset and populated from sql/schema.sql and sql/seed.sql: $DATABASE"
