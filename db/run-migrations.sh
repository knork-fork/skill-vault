#!/usr/bin/env bash
set -euo pipefail

DB_CONTAINER="skill-vault-mcp-db"
DB_USER="${POSTGRES_USER:-skill_vault}"
DB_NAME="${POSTGRES_DB:-skill_vault}"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
MIGRATIONS_DIR="$SCRIPT_DIR/migrations"

# Runs a query and prints the bare result (no headers/alignment).
query() {
    local db="$1" sql="$2"
    docker exec -i "$DB_CONTAINER" psql -v ON_ERROR_STOP=1 -U "$DB_USER" -d "$db" -tA -c "$sql"
}

# 1. The database and its "users" table must exist (i.e. init-db.sh ran).
db_exists="$(query postgres "SELECT 1 FROM pg_database WHERE datname = '$DB_NAME';")"
if [[ "$db_exists" != "1" ]]; then
    echo "Error: database '$DB_NAME' does not exist. Run db/init-db.sh first." >&2
    exit 1
fi

users_exists="$(query "$DB_NAME" "SELECT to_regclass('public.users') IS NOT NULL;")"
if [[ "$users_exists" != "t" ]]; then
    echo "Error: table 'users' does not exist in '$DB_NAME'. Run db/init-db.sh first." >&2
    exit 1
fi

# 2. Find the last applied migration (none if the migrations table doesn't exist yet).
last=""
migrations_exists="$(query "$DB_NAME" "SELECT to_regclass('public.migrations') IS NOT NULL;")"
if [[ "$migrations_exists" == "t" ]]; then
    last="$(query "$DB_NAME" "SELECT COALESCE(MAX(name), '') FROM migrations;")"
    echo "Last applied migration: $last"
else
    echo "No migrations table found; no migrations have been run yet."
fi

# 3. Run pending migrations in order.
shopt -s nullglob
applied=0
for file in $(printf '%s\n' "$MIGRATIONS_DIR"/*.sql | sort -V); do
    name="$(basename "$file")"
    if [[ ! "$name" =~ ^[0-9]+\.sql$ ]]; then
        echo "Error: migration file '$name' is not named <unix timestamp>.sql" >&2
        exit 1
    fi
    # Unix timestamps have equal length, so string comparison orders them correctly.
    if [[ ! "$name" > "$last" ]]; then
        continue
    fi

    echo "Running migration $name..."
    # Single transaction: the migration and its record in "migrations" succeed or fail together.
    # The migrations table is created by the first migration, so it's recorded after the file runs.
    {
        cat "$file"
        printf '\nINSERT INTO migrations (name) VALUES (%s);\n' "'$name'"
    } | docker exec -i "$DB_CONTAINER" psql -v ON_ERROR_STOP=1 --single-transaction -U "$DB_USER" -d "$DB_NAME" -q
    applied=$((applied + 1))
done

if (( applied == 0 )); then
    echo "Nothing to migrate."
else
    echo "Applied $applied migration(s)."
fi
