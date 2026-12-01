# skill-vault-mcp

A Skill Vault for creating, organizing, versioning and permissioning shared or personal AI skills through a web UI. Users choose which skills and groups they want exposed to Claude through MCP, either directly or through a lightweight router, while optional per-user integrations such as Trello and Google Drive let those skills work with external data using each user’s own access.

## Setup

```
docker-compose up -d --build
skill-vault-ui/docker/composer install
skill-vault-mcp-server/docker/composer install
./scripts/setup.sh
./db/init-db.sh
```
### Migrations

To apply schema changes to an existing database without wiping it, run:

```
./db/run-migrations.sh
```

It runs any new files from `db/migrations/` (named `<unix timestamp>.sql`) in order and records them in the `migrations` table. New migration files are created with `./db/generate-migration-file.sh`.

For more information, see [How to Setup](docs/How_to_Setup.md).
