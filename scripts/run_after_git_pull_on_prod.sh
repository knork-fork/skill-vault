#!/usr/bin/env bash
# PRODUCTION ONLY: run after `git pull` to bring skill-vault-ui up to date
# (installs dependencies, applies DB migrations, rebuilds the prod cache, which holds compiled Twig templates).
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"

CONTAINER="skill-vault-ui-php-fpm"
# php-fpm workers run as www-data, so the cache must be owned by it. Running console as
# root would leave root-owned files in var/ that the workers can't overwrite.
RUN_AS="www-data"

if ! docker ps --format '{{.Names}}' | grep -qx "$CONTAINER"; then
    echo "Container $CONTAINER is not running. Start it with: docker compose up -d" >&2
    exit 1
fi

echo "Installing dependencies..."
# Run as root like skill-vault-ui/docker/composer: vendor/ is root-owned and www-data has no home dir for composer's cache.
docker exec -u root "$CONTAINER" composer install --no-dev --optimize-autoloader --no-interaction

echo "Running migrations..."
"$REPO_ROOT/db/run-migrations.sh"

# Repair ownership first in case var/ was previously touched by another user (e.g. root).
docker exec -u root "$CONTAINER" chown -R "$RUN_AS:$RUN_AS" var

echo "Clearing cache..."
docker exec -u "$RUN_AS" "$CONTAINER" php bin/console cache:clear

echo "Warming up cache..."
docker exec -u "$RUN_AS" "$CONTAINER" php bin/console cache:warmup

echo "skill-vault-ui is up to date."
