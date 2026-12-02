This project is a Skill Vault for creating, organizing, versioning and managing access to shared and personal AI skills through a web UI. Users can choose which skills or domain groups are exposed to Claude through MCP, either directly or through a lightweight router, and optionally connect services such as Trello and Google Drive so skills can work with external data using each user’s own access.

## Internal docs

Topic-specific guidance lives in `docs/internal/` so unrelated sessions aren't cluttered.

**Before any planning, code reading or editing on a topic in the index below, read its doc first and follow it.** This applies to implementation tasks (UI, endpoints, templates, services), not only to discussion. Don't read docs for other topics.

### Topic index

- `docs/internal/workflows.md`: workflows, i.e. phase-based processes that chain reusable skills with programmatic branching, exposed through MCP
- `docs/internal/domain-groups.md`: domain groups, i.e. containers of skills and workflows with per-user enablement and (planned) access control; the `/domain-groups` page and the "My Domain Groups" dashboard card.

### Maintaining internal docs

`docs/internal/new-internal-doc.md` covers creating or restructuring internal docs and maintaining the index above. If the user wants to split a topic/feature into its own sub-doc or subproject CLAUDE.md (or move/rename/merge one), read and follow it first.

## Repository structure

This repo holds two **separate, independently deployed services** — not a frontend/backend split of one
app. Each is its own full-stack PHP/Symfony application (its own `src/`, `public/`, config, tests, containers)
with its own persistence concerns. They only share the same Postgres database (see `resources/`) and
`db/schema.sql`; they do not share code.

- `resources/` - gitignored files for storing user data, skills, tools and other resources. This is where the
  Skill Vault stores its data.
- `db/` - shared Postgres schema and tooling (`schema.sql`, `init-db.sh`, `run-migrations.sh`, `generate-migration-file.sh`, `psql`) used by both services'
  php-fpm containers via the common `skill-vault-mcp-db` database — even though today only `skill-vault-ui`'s
  php-fpm actually persists application data (`users`, `domain_groups`) there. The schema is hand-written, not
  managed by Doctrine migrations; `init-db.sh` drops and recreates the whole database, so only run it
  deliberately. Schema changes for existing databases go in `db/migrations/<unix timestamp>.sql`; create a new
  file with `db/generate-migration-file.sh`. After writing a migration, tell the user to review it and run
  `db/run-migrations.sh` themselves — never run `run-migrations.sh` (or `init-db.sh`) yourself.
- `skill-vault-mcp-server/` - the MCP server: serves and handles MCP requests, lists tools and skills, manages
  user auth, executes skills and tools. Has no UI of its own.
- `skill-vault-ui/` - the web UI application (Symfony, server-rendered Twig templates, no separate JS
  frontend) for managing skills, domain groups, and user access. See `skill-vault-ui/CLAUDE.md` for details on
  this service specifically.
- `docs/` - user-facing documentation (setup, usage). `docs/internal/` holds topic-specific guidance for Claude
  (not user documentation); see "Internal docs" above.

Critical: never explore unrelated directories/services when prompted to specifically work with a target
directory. In particular, do not assume `skill-vault-ui` is "the frontend" and `skill-vault-mcp-server` is
"the backend" for it — treat them as two separate targets and ask if it's unclear which one (or both) a task
concerns.

## Cross-service flows

- Skill placeholders (`{{NAME}}`): users store values in `skill-vault-ui` (`user_env_vars`); `skill-vault-mcp-server` fetches them from the UI's `/internal/env-vars` and substitutes them when serving a skill. Details in `skill-vault-ui/CLAUDE.md`.
