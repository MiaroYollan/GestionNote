#!/bin/sh
set -eu

PROJECT_ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
cd "$PROJECT_ROOT"

if ! command -v sqlite3 >/dev/null 2>&1; then
    echo "sqlite3 is required to create the database." >&2
    exit 1
fi

DATABASE="database/database.sqlite"
if [ -e "$DATABASE" ]; then
    echo "$DATABASE already exists. Move or remove it before creating a fresh database." >&2
    exit 1
fi

mkdir -p database
sqlite3 -bail "$DATABASE" < sql/schema.sql
sqlite3 -bail "$DATABASE" < sql/seed.sql
sqlite3 -bail "$DATABASE" < sql/seed_test.sql

echo "Database created and populated: $DATABASE"
