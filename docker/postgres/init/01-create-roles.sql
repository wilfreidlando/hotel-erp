-- ============================================================================
-- PostgreSQL initialization — runs once on first container start
-- ============================================================================
-- 1. Creates the `powersync` Postgres role used by PowerSync for logical
--    replication (it needs REPLICATION privilege to consume the WAL).
-- 2. Creates the `app_user` role used by the Laravel application. RLS is
--    enforced for this role; the `postgres` superuser always bypasses RLS,
--    which is useful for migrations and admin queries.
-- ============================================================================

-- PowerSync replication role
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'powersync') THEN
    CREATE ROLE powersync WITH REPLICATION LOGIN PASSWORD 'powersync';
  END IF;
END$$;

-- Application role (RLS is enforced)
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'app_user') THEN
    CREATE ROLE app_user WITH LOGIN PASSWORD 'app_user_password';
  END IF;
END$$;

GRANT CONNECT ON DATABASE hotel_erp TO app_user;
GRANT USAGE ON SCHEMA public TO app_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO app_user;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO app_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO app_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO app_user;
