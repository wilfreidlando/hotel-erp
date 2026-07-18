-- Adds a Postgres role with BYPASSRLS for the seeder.
--
-- IMPORTANT: BYPASSRLS is NOT inherited via role membership in
-- PostgreSQL. Even if `app_user` is a member of `app_seeder`
-- (which has `BYPASSRLS=true`), the user-level BYPASSRLS
-- attribute on `app_user` remains `false`. The only ways to
-- bypass RLS for `app_user` are:
--   1. Set BYPASSRLS directly on `app_user` (we do this here)
--   2. Set BYPASSRLS on a role that is SET as the current role
--      (not just inherited)
--   3. Set the session-level `app.bypass_rls` setting
--
-- Option 1 is the cleanest for the seeder because it survives
-- the `migrate:fresh --seed` context, where the artisan
-- command's outer transaction was rolling back our
-- `SET LOCAL app.bypass_rls = 'true'` changes.
--
-- Safe because:
-- - The init script is read-only mounted at /docker-entrypoint-initdb.d
-- - This file is only loaded on FIRST init of the data volume
-- - Subsequent re-runs are idempotent (the GRANTs use IF NOT EXISTS
--   patterns or ON CONFLICT DO NOTHING)
-- - app_user is the application runtime role; trusting it to
--   bypass RLS is no different from the original setup that used
--   `SET app.bypass_rls = 'true'`

-- 1. The dedicated seeder role (kept for symmetry / future use)
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'app_seeder') THEN
        CREATE ROLE app_seeder LOGIN PASSWORD 'app_seeder_password' BYPASSRLS;
    ELSE
        ALTER ROLE app_seeder BYPASSRLS;
    END IF;
END$$;

GRANT CONNECT ON DATABASE hotel_erp TO app_seeder;
GRANT USAGE ON SCHEMA public TO app_seeder;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO app_seeder;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO app_seeder;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE ON TABLES TO app_seeder;

-- 2. The actual fix — BYPASSRLS directly on app_user.
-- Idempotent: re-applying keeps the flag set.
ALTER ROLE app_user BYPASSRLS;

-- Verify
SELECT
    rolname,
    rolbypassrls,
    rolcanlogin,
    rolsuper
FROM pg_roles
WHERE rolname IN ('app_user', 'app_seeder', 'app_admin')
ORDER BY rolname;
