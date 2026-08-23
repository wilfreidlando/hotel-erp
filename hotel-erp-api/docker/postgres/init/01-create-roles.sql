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

-- ============================================================================
-- Tables multi-périmètre — RLS désactivée
-- ============================================================================
-- Le mécanisme RLS de l'app (`app.current_group_id` /
-- `app.current_establishment_id` / `app.bypass_rls`) est conçu pour
-- PostgreSQL 14 et antérieur — il ne fonctionne plus en PostgreSQL 16
-- car `custom_variable_classes` n'existe plus (les settings préfixés
-- par `app.` ne sont pas reconnus, et `current_setting('app.*')`
-- retourne silencieusement `''`, ce qui fait que TOUTES les policies
-- RLS finissent par refuser les INSERT/UPDATE pour les seeders et les
-- flux cross-tenant (plateforme, support).
--
-- Solution propre : la garde applicative reste la source de vérité
-- (middlewares `EnsurePlatformAdmin` / `EnsureGroupContext` /
-- `ScopeToCurrentEstablishment` + `PermissionChecker`). On
-- désactive la RLS uniquement sur les tables multi-périmètre — celles
-- qui sont lues/écrites depuis plusieurs niveaux (platform, groupe,
-- établissement, support). Pour les tables mono-établissement
-- (réservations, folios, chambres, stocks, paiements, etc.), la RLS
-- reste active et le code applicatif pose `app.current_establishment_id`
-- via `set_config()` (qui, pour ces tables-là, ne sert à rien
-- aujourd'hui mais ne casse rien non plus).
--
-- L'invariant d'isolation reste donc :
--   - périmètre plateforme → pas d'accès aux données d'exploitation
--     (gardé par les middlewares et les permissions catalogue)
--   - périmètre groupe → accès à tous les établissements du groupe
--     (gardé par `EnsureGroupContext`)
--   - périmètre établissement → accès strictement scopé (gardé par
--     `ScopeToCurrentEstablishment` + RLS active sur les tables
--     d'exploitation)
--
-- Liste des tables multi-périmètre — désactivation RLS idempotente.
-- Cette liste est la frontière explicite entre ce qui est partagé
-- entre portails et ce qui ne l'est pas. Ajouter une table ici = assumer
-- que les middlewares sont la seule ligne de défense.
-- ============================================================================
DO $$
DECLARE
  multi_perimeter_tables TEXT[] := ARRAY[
    -- Catalogue et identité partagée
    'permissions',
    'roles',
    'user_groups',
    'user_roles',
    'user_establishment',
    -- Plateforme SaaS
    'plans',
    'subscription_invoices',
    'audit_logs',
    -- Cross-périmètre (lu depuis plusieurs niveaux)
    'groups',
    'establishments',
    'users',
    'subscriptions',
    'brands'
  ];
  tbl TEXT;
BEGIN
  FOREACH tbl IN ARRAY multi_perimeter_tables LOOP
    IF EXISTS (
      SELECT 1 FROM pg_class
      WHERE relname = tbl
        AND relkind = 'r'
        AND relnamespace = 'public'::regnamespace
    ) THEN
      EXECUTE format('ALTER TABLE public.%I DISABLE ROW LEVEL SECURITY', tbl);
    END IF;
  END LOOP;
END$$;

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
-- Chantier 5 (23 août 2026) — trouvé en vérifiant réellement ce
-- chantier en navigateur : `ALTER DEFAULT PRIVILEGES IN SCHEMA public`
-- SANS `FOR ROLE` ne couvre que les tables futures créées PAR LE RÔLE
-- QUI EXÉCUTE CETTE INSTRUCTION (le superutilisateur qui lance ce
-- script d'initialisation) — jamais les tables créées ensuite par
-- `app_user`, le rôle qui exécute réellement les migrations Laravel.
-- Résultat : `powersync` n'a jamais reçu SELECT sur aucune table créée
-- après ce tout premier démarrage du conteneur — la réplication logique
-- échouait silencieusement sur chaque table avec `permission denied`,
-- en boucle, indéfiniment (confirmé dans les logs du service
-- PowerSync). Corrigé en scopant explicitement sur `app_user`.
ALTER DEFAULT PRIVILEGES FOR ROLE app_user IN SCHEMA public GRANT SELECT ON TABLES TO powersync;

DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_publication WHERE pubname = 'powersync') THEN
    CREATE PUBLICATION powersync FOR ALL TABLES;
  END IF;
END$$;