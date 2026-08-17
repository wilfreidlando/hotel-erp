# ADR-0035 — Canal de notification propre au groupe, distinct de `notifications`

> **Statut** : Acté · **Date** : 11 août 2026
> **Décideurs** : porteur produit (arbitrage implicite via SA-É2 « Construire maintenant »), formalisé par l'agent conformément à la règle 4 (AGENTS.md)
> **Fonde** : SA-11, D-007, ADR-0031 (séparation structurelle), ADR-0033 (double barrière d'isolation)
> **Constat déclencheur** : construction de SA-É2 (validation/refus d'établissement), 11 août 2026

---

## 1. Contexte

SA-11 exige qu'un refus d'établissement soit **motivé et notifié au groupe**
(« un refus silencieux est un défaut », processus P2). SA-É2 ajoute
symétriquement une notification à la validation.

Le mécanisme de notification existant (`Notification`, M41) est **scopé
établissement** : le modèle utilise `BelongsToTenant`, sa policy RLS filtre
sur `establishment_id = current_setting('app.current_establishment_id')`, et
`NotificationController::index()` ne s'exécute que dans un contexte où cette
variable de session est posée (middleware `ScopeToCurrentEstablishment`).

Le destinataire de la notification SA-11 est un utilisateur du **périmètre
groupe** (`UserEstablishmentGroup` / table `user_groups`, rôle
`group_admin` — celui qui, selon `GroupRole::GROUP_ADMIN::description()`,
a la charge de la « création d'établissements dans le quota »). Ce
destinataire navigue en **contexte groupe** (`app.current_group_id` posé
par `EnsureGroupContext`), jamais en contexte établissement. Il n'a par
ailleurs, par construction, **aucun rattachement `user_establishments`** à
l'établissement `pending_validation`/`rejected` concerné — c'est
précisément l'établissement qui ne lui est pas encore ouvert.

Une notification écrite via le pipeline existant (`establishment_id` =
l'établissement en attente) serait donc **invisible** au destinataire réel :
mauvais contexte de session, RLS établissement qui ne matche jamais un
`app.current_group_id`.

## 2. Options considérées

### Option A — Étendre la policy RLS de `notifications` avec une clause `group_id`

Même schéma que le correctif appliqué à `establishments` dans cette session
(`OR group_id = current_setting('app.current_group_id')::uuid`).

**Écarté.** `notifications` porte aujourd'hui des faits d'exploitation par
établissement (paiement reçu, réservation créée, ticket maintenance…) —
strictement du ressort du tenant. Ouvrir la table entière au contexte
groupe ferait remonter **toute** l'activité opérationnelle de chaque
établissement du groupe à quiconque tient un rôle groupe, en violation
directe du principe « le groupe fédère, il ne possède pas » (AGENTS.md) et
de l'interdit exprès « créer un mécanisme transversal qui neutralise le
cloisonnement ». La table n'a d'ailleurs pas de colonne `group_id` — il
faudrait la dénormaliser sur des lignes qui n'ont aucune raison métier de
la porter.

### Option B — Rattacher la notification à un établissement arbitraire du groupe (ex. le premier)

Écrire la ligne avec `establishment_id` = un établissement quelconque du
groupe pour rester dans le schéma existant.

**Écarté.** Le fait notifié (« tel établissement a été validé/refusé »)
n'appartient à aucun établissement particulier — c'est un fait du
**groupe**, sur son propre processus d'expansion (SA-10, SA-11). Le
rattacher à un établissement tiers est un mensonge de modélisation : il
casse la traçabilité (« notification appartenant à un autre tenant que
celui qu'elle concerne ») et un futur filtre établissement-scopé
l'exclurait ou l'inclurait au hasard.

### Option C — Nouvelle table `group_notifications`, scopée `group_id`, RLS dédiée

Même structure que `Notification` (title, body, payload, severity, route,
read_at) mais portée par `BelongsToGroup` (déjà existant, symétrique de
`BelongsToTenant` — ADR-0033 §2.3) et une policy RLS `group_id =
current_setting('app.current_group_id')::uuid`, suivant exactement le
schéma déjà posé pour `subscriptions` (migration
`2026_08_11_000002_rls_subscription_tables_by_group.php`).

**Retenu.** N'élargit le rayon d'aucune policy existante, n'emprunte aucun
`establishment_id` fictif, reste lisible : une notification groupe est une
ligne de `group_notifications`, point. Le contrôleur/l'endpoint
`GET /group/notifications` suit le même contrat que son équivalent
établissement (`index`, `unread-count`, `read`, `read-all`), donc aucune
divergence d'UX à documenter côté frontend.

## 3. Décision

**Option C.** Table `group_notifications` + modèle `GroupNotification`
(`BelongsToGroup`) + `GroupNotificationDispatcher` (mécanique identique à
`NotificationDispatcher`, recipients résolus par rôle `group_admin` actif
sur le groupe via `UserEstablishmentGroup`) + endpoints `/group/notifications*`
répliquant le contrat de `/notifications*`.

Les listeners `NotifyGroupOnEstablishmentValidated` /
`NotifyGroupOnEstablishmentRejected` sont les deux premiers (et seuls, pour
l'instant) émetteurs sur ce canal.

## 4. Conséquences

**Positives**
- Isolation intacte : un rôle groupe ne voit jamais les notifications
  d'exploitation d'un établissement, et un utilisateur établissement ne
  voit jamais les notifications de processus groupe.
- Le canal est réutilisable pour toute future notification réellement
  groupe (alerte quota souscription, etc. — cf. D-016) sans nouvel arbitrage.

**Négatives / dette assumée**
- Deux tables de notification à maintenir en parallèle (établissement,
  groupe) — pas de vue unifiée pour l'instant. Acceptable : les deux
  périmètres ne se mélangent jamais dans l'UI (portails structurellement
  séparés, ADR-0031).
- Le badge « non lu » du portail groupe doit interroger un endpoint
  distinct de celui du backoffice établissement — déjà le cas de facto
  puisque ce sont deux shells React différents (`GroupShell` /
  `BackofficeLayout`).
