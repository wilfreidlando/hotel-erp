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
--
-- Complété le 18 août 2026 — trois manques trouvés en câblant réellement
-- le service PowerSync pour la première fois (jamais démarré jusqu'ici) :
--   1. BYPASSRLS : sans ça, la réplication ne verrait aucune ligne (RLS
--      filtre par app.current_establishment_id, jamais positionné pour
--      ce rôle). L'isolation par établissement reste de la responsabilité
--      des sync rules PowerSync, PAS de Postgres RLS pour ce flux.
--   2. GRANT SELECT : la réplication logique exige un privilège SELECT
--      explicite sur chaque table publiée, REPLICATION seul ne suffit pas.
--   3. CREATE PUBLICATION powersync : sans elle, aucun slot logique ne
--      peut streamer quoi que ce soit — le service PowerSync ne la crée
--      jamais lui-même, c'est un prérequis côté Postgres.
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'powersync') THEN
    CREATE ROLE powersync WITH REPLICATION BYPASSRLS LOGIN PASSWORD 'powersync';
  END IF;
END$$;

GRANT SELECT ON ALL TABLES IN SCHEMA public TO powersync;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT ON TABLES TO powersync;

DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_publication WHERE pubname = 'powersync') THEN
    CREATE PUBLICATION powersync FOR ALL TABLES;
  END IF;
END$$;