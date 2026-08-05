-- ============================================================================
-- PostgreSQL init — extensions
-- ============================================================================
-- Slot de réplication créé ici seulement quand `wal_level=logical` est
-- actif (ce qui sera le cas une fois postgresql.conf chargé par le
-- serveur au boot). En dev on le skip — PowerSync n'est pas démarré.
-- ============================================================================

CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS citext;