-- Tracks which migrations from db/migrations/ have been applied (written by run-migrations.sh).
CREATE TABLE IF NOT EXISTS migrations (
    name        VARCHAR(64) PRIMARY KEY, -- migration file name, e.g. 1796164012.sql
    applied_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);
