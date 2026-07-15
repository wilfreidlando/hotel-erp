# Architecture Decision Record 0004 — Horloge de Lamport par établissement pour la résolution des conflits offline

- **Status**: Accepted
- **Date**: 2026-07-12
- **Deciders**: Tech Lead, database-architect, backend-laravel

## Context

Volume 3 §8.3 fixe la stratégie de résolution de conflit par domaine. Pour le domaine le plus exposé (`rooms.status`, `housekeeping_tasks`, `pos_orders`), nous avons retenu **Last-Write-Wins avec horodatage serveur autoritaire**. Or, sur une tablette de réception non synchronisée depuis 3 jours, l'horloge murale est fausse à coup sûr (pile CMOS, NTP bloqué, fuseau mal configuré). Comparer deux `updated_at` de tablettes différentes revient à comparer deux montres enrayées.

Nous avons besoin d'un **ordonnancement logique, indépendant de l'horloge murale**, qui :
1. Soit monotone par établissement.
2. Puisse être avancé par un terminal pendant qu'il est hors-ligne.
3. Soit **causalement cohérent** : une mutation qui dépend d'une lecture précédente reçoit un numéro supérieur à celui de la lecture.

## Decision

Adoption d'une **horloge de Lamport scalaire, scopée par établissement**, gérée par le serveur (Redis 7 + Redis Streams) avec cache local par terminal.

- Colonne `lamport_seq BIGINT NOT NULL DEFAULT 0` sur **toute table métier offline-writable** (cf. §6.4 du Volume 3).
- Côté serveur : un compteur `lamport:counter:<establishment_id>` en Redis, incrémenté de manière atomique (`INCR`) à chaque écriture validée par une Action. Le résultat devient la valeur de `lamport_seq` sur la ligne.
- Côté terminal : un compteur local `lamport:local:<terminal_id>` dans SQLite, démarré à la valeur du dernier `lamport_seq` reçu. Toute écriture locale incrémente ce compteur et stocke la valeur.
- À la synchronisation descendante, le `lamport_seq` du bucket sert d'arbitre : on garde la ligne avec le **plus grand** `lamport_seq` ; à égalité, on tranche par horodatage serveur.

```
terminal:   lamport:local:term-A =  42  -- local increment
terminal:   lamport:local:term-A =  43
(server later)
INCR lamport:counter:est-1 -> 100
INSERT INTO rooms ... lamport_seq=100;
-- terminal uploads, conflict on existing room.status
-- server sees lamport_seq=99 from terminal, 100 from current row
-- server keeps 100, terminal receives its own row back as "stale"
```

## Consequences

Positive:
- **Pas de dépendance à NTP**, ni côté tablette, ni côté serveur (le serveur peut tourner sans `chrony` sans dégradation).
- Ordre total par établissement → audit + replay déterministes.
- Compatible avec la résolution LWW + idempotency keys déjà définies (Volume 3 §8.4).
- Compatible CQRS : la table de `lamport_seq` peut être publiée comme un événement `LamportAdvanced` consommé par un read model pour des projections.

Negative:
- Redis devient un **composant critique** (perte de Redis = impossibilité d'écrire tant que les compteurs ne sont pas reconstruits). Atténué par :
  - Snapshot Postgres des compteurs toutes les 5 min dans `lamport_counters(establishment_id, current_seq, updated_at)`.
  - Cold-start Redis : relire depuis Postgres.
- Le compteur par établissement est un goulot d'étranglement potentiel à très haut débit (~10k writes/s par établissement). Mitigé par batch (`INCRBY n` à la fin d'une transaction DB). Acceptable V1.
- Le terminal doit maintenir une jauge de Lamport locale cohérente avec le serveur ; si on l'oublie, on a des trous de causalité → test obligatoire dans la CI.

## Alternatives considered

- **Horloge vectorielle par terminal** : capture la causalité multi-sources mais lourde à transporter dans chaque ligne. Rejetée pour le surcoût.
- **`updated_at` mural serveur uniquement, terminal jamais authoritative** : empêche l'édition offline. Rejetée, contraire à l'ADN offline-first.
- **CRDT (e.g., état JSON mergé)** : élégant mais remet en cause tout le modèle relationnel et la compatibilité PowerSync. Réservé à un V2 si un domaine le justifie.

## Re-evaluation trigger

- Redis devient non viable (latence > 50ms ou downtime récurrent). On bascule sur Postgres sequence-as-counter.
- Un domaine se révèle incompatible avec un ordre total (par exemple, des mutations concurrentes non-ordonnables). On envisage une CRDT ciblée pour ce domaine.
