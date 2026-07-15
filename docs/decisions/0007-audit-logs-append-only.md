# Architecture Decision Record 0007 — Soft-delete + audit_logs append-only (partitionné mensuel)

- **Status**: Accepted
- **Date**: 2026-07-12
- **Deciders**: Tech Lead, database-architect, backend-laravel

## Context

Volume 3 §6.0 impose la suppression logique (`deleted_at`) systématique sur les données client et financières. Volume 3 §12.4 demande un journal d'audit en écriture seule.

Le défaut classique est de mettre en œuvre les deux comme deux Laravel Eloquent traits standard :

1. `SoftDeletes` qui pose un `DELETE` SQL filtré par la global scope → **réversible mais pas immuable**, un admin peut `FORCE DELETE`.
2. Observer générique sur les modèles sensibles → pratique mais **modifiable** : un `UPDATE audit_logs` reste possible tant que le rôle DB le permet, et le journal gonfle sans politique de rétention.

Sur un ERP qui conserve des données 10+ ans (obligation légale comptable, RGPD), on a besoin de **trois propriétés** :

- **A) Jamais de `DELETE` physique** sur les tables sensibles (clients, réservations, paiements, folios).
- **B) Jamais de `UPDATE` ni `DELETE` sur `audit_logs`**.
- **C) Coût de rétention maîtrisé** à grande échelle (des millions de lignes par mois dans un grand groupe).

## Decision

### A) Soft-delete au niveau Postgres

Pour toute table portant `deleted_at`, on **révoque** le privilège `DELETE` au rôle applicatif `app_user` au niveau Postgres et on crée un trigger `BEFORE DELETE` qui lève une exception :

```sql
REVOKE DELETE ON guests FROM app_user;
CREATE OR REPLACE FUNCTION refuse_hard_delete() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  RAISE EXCEPTION 'Hard delete is forbidden on %. Use soft delete (deleted_at).', TG_TABLE_NAME;
END;
$$;

CREATE TRIGGER guests_no_hard_delete BEFORE DELETE ON guests
FOR EACH STATEMENT EXECUTE FUNCTION refuse_hard_delete();
```

Les rares cas qui ont besoin d'un hard delete (obligation RGPD d'oubli réel sur des champs chiffrés) passent par une **procédure stockée dédiée `gdpr_purge_guest(uuid)`** signée par un rôle `gdpr_officer`, jamais par l'application.

### B) `audit_logs` append-only

- Table `audit_logs(id, occurred_at, establishment_id, actor_id, terminal_id, action, resource_type, resource_id, diff jsonb, ip, user_agent)` :
  - Clé primaire UUID v7 (cf. ADR-0003) → ordre temporel gratuit.
  - **Index composite unique** `(resource_type, resource_id, occurred_at DESC)` pour les lectures par ressource.
  - **REVOKE UPDATE, DELETE** au rôle `app_user`.
  - Trigger `BEFORE UPDATE OR DELETE` qui lève.
- Toutes les écritures passent par un Observer Eloquent générique `AuditLogObserver` qui s'attache au boot du modèle (cf. Volume 3 §12.4).
- Le rôle `app_user` est le seul rôle utilisé par Laravel ; les migrations et opérations d'admin utilisent un rôle `app_admin` qui a le droit `DELETE` sur les tables non-sensibles uniquement. **Le rôle `app_admin` n'a pas le droit d'`UPDATE` ni `DELETE` sur `audit_logs`**, même pas pour "corriger".

### C) Partitionnement mensuel de `audit_logs`

- `audit_logs` est **partitionnée par range** sur `occurred_at` (une partition par mois, naming `audit_logs_YYYY_MM`).
- Partition par défaut ouverte pour le mois courant (`pg_partman` ou équivalent ; sinon procédure custom dans le Module 41).
- Politique de rétention gérée par le Module 41 et la Configuration : `audit.retention_months` par défaut 84 mois (7 ans, conformité comptable FR), purgés via procédure stockée dédiée, jamais par Laravel.
- L'ORM ne sait pas qu'il y a des partitions (Laravel/Eloquent fonctionne avec la table parente). Les requêtes sont toujours routées vers la bonne partition par Postgres.

## Consequences

Positive:
- Aucune fuite de données par hard delete accidentel.
- `audit_logs` véritablement immuable, donc recevable comme preuve en cas de litige ou d'audit RGPD.
- Partitionnement = coût de stockage linéaire, pas exponentiel.
- Lecture rapide par `(resource_type, resource_id)` → UI audit qui charge l'historique d'une réservation en O(log n).

Negative:
- Les migrations doivent être conscientes de l'existence des partitions (sinon la création initiale ne couvre que la partition du mois). Atténué par une procédure stockée `ensure_audit_partitions()` exécutée au début de chaque migration de production.
- Le trigger `refuse_hard_delete` doit être désactivable pour les opérations RGPD encadrées. Uniquement par super_admin DB en session, jamais par l'app.
- `pg_partman` introduit une dépendance opérationnelle. Alternative : scheduler Laravel qui appelle une commande `audit:ensure-partitions` tous les 1ers du mois. **Décision : scheduler Laravel** pour ne pas multiplier les extensions Postgres en Phase 0.

## Alternatives considered

- **Audit log via un service externe (Datadog, Sentry, Loggly)** : suffisant pour la surveillance applicative mais **inutilisable comme preuve juridique** (logs modifiables, pas de garantie d'intégrité). On garde ces outils pour l'observabilité, et `audit_logs` pour la conformité.
- **Event sourcing complet** : rejette toute la stack CRUD simple pour 90% des cas. Réservé à un domaine précis si le besoin émerge.
- **Append-only via contrainte `WITH OIDS`** : trop subtil, dépendance Postgres. Rejeté.
- **Partitionnement par hash** : meilleur pour la distribution mais inutile pour notre pattern (les requêtes sont toujours temporelles). Rejeté.

## Re-evaluation trigger

- Volume d'`audit_logs` > 100M lignes par mois → on bascule `pg_partman` (automatisation native, moins de code custom).
- Demande de conformité renforcée (HDS, ISO 27001) → on intègre un mécanisme de signature chaînée (Merkle) au-dessus d'`audit_logs`.
