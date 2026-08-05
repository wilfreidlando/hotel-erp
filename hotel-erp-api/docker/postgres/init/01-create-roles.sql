-- ============================================================================
-- PostgreSQL init — runs ONCE on first container start
-- ============================================================================
-- Crée le rôle `app_user` (RLS-enforced, utilisé par Laravel) et le rôle
-- `powersync` (REPLICATION, consommé par le service PowerSync pour
-- streamer le WAL vers MongoDB). Idempotent : safe to re-run.
-- ============================================================================

DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'app_user') THEN
    CREATE ROLE app_user LOGIN PASSWORD 'dev_app_user';
  END IF;
END$$;

GRANT CONNECT ON DATABASE hotel_erp TO app_user;
GRANT USAGE, CREATE ON SCHEMA public TO app_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE ON TABLES TO app_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE ON SEQUENCES TO app_user;
ALTER USER app_user CREATEDB;

-- PowerSync replication role
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'powersync') THEN
    CREATE ROLE powersync WITH REPLICATION LOGIN PASSWORD 'powersync';
  END IF;
END$$;