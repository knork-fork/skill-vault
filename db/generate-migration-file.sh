#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
MIGRATIONS_DIR="$SCRIPT_DIR/migrations"

mkdir -p "$MIGRATIONS_DIR"

FILE="$MIGRATIONS_DIR/$(date +%s).sql"
if [[ -e "$FILE" ]]; then
    echo "Migration file already exists: $FILE" >&2
    exit 1
fi

echo "-- Fill in with what migration does" > "$FILE"
echo "Created $FILE"
