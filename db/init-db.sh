#!/usr/bin/env bash
set -euo pipefail

DB_CONTAINER="skill-vault-mcp-db"
DB_USER="${POSTGRES_USER:-skill_vault}"
DB_NAME="${POSTGRES_DB:-skill_vault}"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SCHEMA_FILE="$SCRIPT_DIR/schema.sql"

db_exists="$(docker exec -i "$DB_CONTAINER" psql -v ON_ERROR_STOP=1 -U "$DB_USER" -d postgres -tA -c "SELECT 1 FROM pg_database WHERE datname = '$DB_NAME';")"
if [[ "$db_exists" == "1" ]]; then
    users_exists="$(docker exec -i "$DB_CONTAINER" psql -v ON_ERROR_STOP=1 -U "$DB_USER" -d "$DB_NAME" -tA -c "SELECT to_regclass('public.users') IS NOT NULL;")"
    if [[ "$users_exists" == "t" ]]; then
        user_count="$(docker exec -i "$DB_CONTAINER" psql -v ON_ERROR_STOP=1 -U "$DB_USER" -d "$DB_NAME" -tA -c "SELECT COUNT(*) FROM users;")"
        if [[ "$user_count" != "0" ]]; then
            echo "WARNING: database '$DB_NAME' already exists and its 'users' table is not empty ($user_count rows)." >&2
            echo "To update the schema of an existing database, run db/run-migrations.sh instead." >&2
            echo "Continuing will DROP the database and permanently destroy all its data." >&2
            read -r -p "Are you sure you still want to continue with this destructive action? [y/N] " answer
            if [[ ! "$answer" =~ ^[Yy]$ ]]; then
                echo "Aborted."
                exit 1
            fi
        fi
    fi
fi

docker exec -i "$DB_CONTAINER" psql -v ON_ERROR_STOP=1 -U "$DB_USER" -d postgres -c "DROP DATABASE IF EXISTS \"$DB_NAME\";"
docker exec -i "$DB_CONTAINER" psql -v ON_ERROR_STOP=1 -U "$DB_USER" -d postgres -c "CREATE DATABASE \"$DB_NAME\";"
docker exec -i "$DB_CONTAINER" psql -v ON_ERROR_STOP=1 -U "$DB_USER" -d "$DB_NAME" < "$SCHEMA_FILE"

echo "Database '$DB_NAME' (re)initialized from schema.sql"

echo "Running migrations now..."
"$SCRIPT_DIR/run-migrations.sh"
