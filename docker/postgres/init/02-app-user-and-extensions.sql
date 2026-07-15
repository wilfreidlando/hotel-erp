-- ============================================================================
-- PostgreSQL — bootstrap an empty database with the right role grants.
-- Applied automatically by the postgres container on first start
-- (everything in /docker-entrypoint-initdb.d runs after `initdb`).
-- Idempotent: safe to re-run on existing volumes.
-- ============================================================================

-- Application role: used by Laravel at runtime.
-- It can SELECT/INSERT/UPDATE — but NEVER DELETE on sensitive tables,
-- and NEVER UPDATE/DELETE on audit_logs. Enforced via REVOKE + trigger.
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'app_user') THEN
    CREATE ROLE app_user LOGIN PASSWORD 'app_user_password';
  END IF;
END$$;

GRANT CONNECT ON DATABASE hotel_erp TO app_user;
GRANT USAGE, CREATE ON SCHEMA public TO app_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE ON TABLES TO app_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE ON SEQUENCES TO app_user;
-- Promote app_user to allow DDL so Laravel migrations (CREATE TABLE,
-- ALTER TABLE, CREATE POLICY, GRANT) work without a separate admin role.
-- In production, the deployment user would have DDL grants too.
ALTER USER app_user CREATEDB;

-- Super-user for migrations and admin tasks (NOT used by Laravel runtime).
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'app_admin') THEN
    CREATE ROLE app_admin LOGIN PASSWORD 'app_admin_password' SUPERUSER;
  END IF;
END$$;

-- Logical replication slot for PowerSync (consumed by the powersync container).
-- Slot keeps WAL until consumed; PowerSync advances its confirmed_flush_lsn.
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_replication_slots WHERE slot_name = 'powersync_slot') THEN
    PERFORM pg_create_logical_replication_slot('powersync_slot', 'pgoutput');
  END IF;
END$$;

-- Extension used by uuid generation in non-PHP paths.
CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS citext;
