# How to Set Up Skill Vault

This covers deploying and configuring a Skill Vault instance. If you just want to connect Claude to an already-running Skill Vault, see [How to Use](How_to_Use) instead.

## Running the services

```
docker-compose up -d --build
skill-vault-ui/docker/composer install
skill-vault-mcp-server/docker/composer install
./scripts/setup.sh
./db/init-db.sh
```

`scripts/setup.sh` generates the shared secret that `skill-vault-ui` and `skill-vault-mcp-server` use to validate each other's OAuth tokens. It's safe to re-run.

`db/init-db.sh` drops and recreates the whole database, so only run it deliberately (e.g. on first setup, or to reset local data). If the database already contains users, it warns and asks for confirmation first.

### Running migrations

To update an existing database to the latest schema without losing data, run:

```
./db/run-migrations.sh
```

It requires the database to be initialized already (`db/init-db.sh`). It checks the `migrations` table for the last applied migration, then runs every newer file in `db/migrations/` in order (files are named by unix timestamp, e.g. `1796163812.sql`), recording each one in `migrations`. Each migration runs in a single transaction. To write a new migration, run `./db/generate-migration-file.sh` and fill in the generated file.

## Invite-only signup

By default, `/signup` on `skill-vault-ui` is open to anyone. To restrict it:

```
./scripts/enable_invite_only.sh
```

This writes a secret to `skill-vault-ui/.env.local` and prints an invite link (`/signup?invite=<secret>`).
Signup requires that link; re-running the script rotates the secret and invalidates the old one.

To disable signup entirely, set `INVITE_SECRET=disabled` in `.env.local`.
