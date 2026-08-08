CAHIER DES CHARGES TECHNIQUE
VOLUME 3
Architecture, stack, modèle de données, offline-first & plan de mise en œuvre
ERP SaaS de Gestion Hôtelière — Laravel · Next.js · PostgreSQL · PowerSync
Version 1.0 — Document de travail
12 juillet 2026
Document confidentiel — Diffusion restreinte à l'équipe technique

## Sommaire

## 1. Introduction
Ce document constitue le Volume 3 du cahier des charges de l'ERP SaaS de gestion hôtelière : le cahier des charges technique. Il traduit en décisions d'architecture et en spécifications d'implémentation la vision produit (Volume 1) et le détail fonctionnel — écrans, parcours, modèle de données conceptuel (Volume 2).
Contrairement aux deux premiers volumes, ce document s'adresse en priorité à l'équipe technique : développeurs, DevOps, futurs contributeurs. Il suppose une bonne maîtrise de Laravel et des principes généraux d'architecture logicielle, et introduit en détail les briques moins familières du périmètre (PowerSync, architecture offline-first).

### 1.1 Périmètre couvert
- Architecture globale et principes directeurs
- Stack technologique justifiée
- Architecture multi-tenant et modèle de données physique
- Stratégie offline-first et intégration PowerSync
- Conventions API backend (Laravel)
- Architecture frontend (Next.js)
- Architecture événementielle et traitements asynchrones
- Sécurité et conformité technique
- Infrastructure, déploiement et scalabilité
- Qualité, tests et observabilité
- Organisation du code et conventions
- Plan de mise en œuvre technique (roadmap et livrables)
Conformément aux arbitrages actés lors de la phase produit, restent explicitement hors périmètre de cette première version : l'intégration aux GDS (Amadeus, Sabre, Galileo, Travelport), le SDK public pour intégrateurs tiers et la marketplace d'extensions. L'architecture est conçue pour ne pas fermer la porte à ces évolutions (API versionnée, événements documentés), sans en construire l'outillage dès maintenant.

## 2. Principes d'architecture
Chaque pilier produit défini dans le Volume 1 se traduit ici par une décision d'architecture concrète. Ce tableau sert de fil conducteur à l'ensemble du document.

| Pilier produit | Traduction technique |
|---|---|
| Offline-First | PowerSync (sync SQLite ↔ PostgreSQL), écritures idempotentes côté API, buckets de synchronisation scopés par établissement/terminal. |
| Cloud Native | Applications stateless, conteneurisation Docker, infrastructure managée, déploiement continu sans interruption de service. |
| API First | Laravel exposé exclusivement en API REST versionnée, contrat OpenAPI généré, aucune logique métier dans les vues. |
| Multi-tenant | Isolation par Row-Level Security PostgreSQL, colonne establishment_id systématique, sync rules PowerSync alignées sur la même règle d'isolation. |
| Temps réel | Laravel Reverb (websockets) pour les modules en ligne, PowerSync pour la cohérence quasi temps réel des données offline. |
| Event-Driven | Catalogue d'événements métier Laravel (events/listeners), traitement asynchrone via Horizon/Redis ; base pour automatisations et futures intégrations. |
| Forte personnalisation | Paramétrage piloté par la donnée (workflows, taxes, modèles de documents en base) plutôt que par du code spécifique par client. |
| IA intégrée | Couche de service dédiée, consommant les événements métier ; recommandations toujours soumises à validation humaine en V1. |

## 3. Vue d'ensemble du système
Le système repose sur une séparation claire entre une source de vérité serveur (PostgreSQL, exploitée via Laravel) et une couche de synchronisation offline (PowerSync) qui projette un sous-ensemble pertinent des données sur chaque terminal, sous forme de base SQLite embarquée.

### 3.1 Composants principaux

| Composant | Rôle | Disponibilité requise |
|---|---|---|
| PostgreSQL | Source unique de vérité, toutes les écritures validées | En ligne (serveur) |
| Laravel API | Règles métier, validation, écriture idempotente, émission d'événements | En ligne (serveur) |
| PowerSync Service | Réplication logique depuis Postgres, application des sync rules, distribution aux terminaux | En ligne (serveur) |
| Next.js — Back-office | Interfaces PMS, revenue management, compta, BI — consomme l'API directement | En ligne requis |
| Next.js — Terminal (PWA) | Réception, Restaurant/Bar, Housekeeping, Maintenance, Caisse — lecture/écriture SQLite locale | Fonctionne hors-ligne |
| Redis | Files d'attente (Horizon), cache, backend de broadcasting | En ligne (serveur) |
| Laravel Reverb | Websockets pour les mises à jour temps réel des interfaces en ligne | En ligne (serveur) |
| Stockage objet (S3-compatible) | Documents, images, factures PDF générées | En ligne (serveur) |

### 3.2 Flux principal (boucle de synchronisation offline-first)
- PostgreSQL reçoit toutes les écritures validées via Laravel (Eloquent).
- PowerSync Service se connecte à Postgres en réplication logique (WAL) et détecte les changements pertinents.
- Les sync rules filtrent ces changements par établissement et par terminal, puis les poussent vers le SQLite local du terminal concerné (synchronisation descendante, quasi temps réel si connecté).
- Sur le terminal, les écritures locales (nouvelle commande, check-in, paiement) sont effectuées immédiatement dans SQLite, sans attendre le réseau.
- Dès que la connexion est disponible, le SDK PowerSync transmet les écritures en attente à l'API Laravel via une fonction d'upload définie côté application.
- Laravel valide chaque écriture de façon idempotente (basée sur un UUID généré côté client) et la persiste dans PostgreSQL, ce qui reboucle sur l'étape 1.
En parallèle de cette boucle, deux mécanismes complémentaires interviennent : Laravel Reverb pousse des notifications temps réel aux interfaces en ligne (ex. "nouvelle commande" affichée en cuisine sans attendre un cycle de synchronisation), et Horizon traite en tâche de fond les effets asynchrones des événements métier (emails, recalculs, mises à jour du profil comportemental client).

## 4. Stack technologique

| Couche | Technologie | Version cible | Justification |
|---|---|---|---|
| Langage backend | PHP | 8.3+ | Requis par Laravel 12, typage renforcé, performances JIT |
| Framework backend | Laravel | 12.x | Maîtrisé par l'équipe, écosystème complet (Sanctum, Horizon, Reverb) |
| Base de données | PostgreSQL | 16+ | Row-Level Security native, réplication logique requise par PowerSync |
| Sync engine offline | PowerSync | Cloud managé, self-host envisageable ensuite | Sync SQLite ↔ Postgres prête à l'emploi, sync rules multi-tenant natives |
| Cache / files d'attente | Redis | 7+ | Standard Laravel : queues, cache, broadcasting |
| Websockets temps réel | Laravel Reverb | 1.x | Natif Laravel, évite une dépendance tierce payante à l'échelle |
| Frontend | Next.js (App Router) | 15.x | SSR pour le back-office, écosystème React, base PWA pour les modules offline |
| Langage frontend | TypeScript | 5.x | Sûreté de typage, cohérence avec les contrats API générés |
| UI Kit | Tailwind CSS + shadcn/ui | — | Rapidité de développement, accessibilité de base, cohérence visuelle |
| Stockage fichiers | S3-compatible (MinIO en dev, S3/Scaleway en prod) | — | Documents, images, factures PDF |
| Recherche | Meilisearch | 1.x (phase 2) | Recherche client/réservation rapide, auto-hébergeable, léger |
| Génération PDF | Laravel + Browsershot | — | Factures, contrats, fiches de police |
| Observabilité | Sentry + Laravel Telescope (dev) | — | Suivi d'erreurs production, profilage requêtes en développement |
| Conteneurisation | Docker / Docker Compose | — | Parité dev/prod, portabilité entre hébergeurs |

Choix volontairement non retenus pour cette V1 : moteur d'event sourcing complet et orchestrateur de workflows type Temporal (complexité opérationnelle non justifiée tant que le volume et la complexité des processus asynchrones restent dans ce que Laravel Queues/Horizon couvrent nativement), GraphQL (REST suffit et reste plus simple à documenter/versionner pour ce périmètre), architecture microservices (un monolithe modulaire Laravel bien structuré, détaillé en section 9, est plus adapté à la taille d'équipe visée).

## 5. Architecture multi-tenant
La hiérarchie définie dans le Volume 1 (Super Admin SaaS > Groupe > Marque > Établissement > Département > Utilisateur > Terminal) se traduit directement dans le modèle de données.

| Niveau | Table / mécanisme | Portée |
|---|---|---|
| Super Admin SaaS | Permission transverse platform.admin sur un utilisateur, sans rattachement à un groupe | Tous les groupes clients de la plateforme |
| Groupe | groups | Un ou plusieurs établissements et marques |
| Marque | brands (rattachée à groups) | Un ou plusieurs établissements |
| Établissement | establishments — unité d'isolation principale | Toutes les données opérationnelles du tenant |
| Département | departments (rattaché à establishments) | Regroupement interne d'utilisateurs (réception, F&B...) |
| Utilisateur | users + pivot user_establishment (rôle par établissement) | Un ou plusieurs établissements |
| Terminal | terminals (rattaché à establishments) | Un appareil physique, porteur d'un token dédié |

### 5.1 Stratégie d'isolation
Chaque table dont les données appartiennent à un établissement porte une colonne establishment_id (uuid, indexée). L'isolation est appliquée à deux niveaux cohérents entre eux, dérivés de la même règle :
- Applicatif : un trait Eloquent BelongsToTenant applique un global scope filtrant automatiquement par establishment_id courant.
- Base de données : une politique PostgreSQL Row-Level Security applique la même règle au niveau du moteur, en filet de sécurité indépendant du code applicatif.
ALTER TABLE reservations ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON reservations
USING (establishment_id = current_setting('app.current_establishment_id')::uuid);
Un middleware Laravel exécute SET LOCAL app.current_establishment_id au début de chaque requête authentifiée, à partir de l'établissement courant de l'utilisateur ou du terminal. Les sync rules PowerSync reprennent exactement le même identifiant comme paramètre de bucket (voir section 8) : une seule règle d'isolation, exprimée une fois, respectée par les deux couches.

### 5.2 Gestion des terminaux
Chaque terminal (tablette de bar, poste de caisse, borne) est enregistré individuellement : table terminals(id, establishment_id, name, type, status, last_seen_at, sanctum_token_id). Un terminal révoqué perd immédiatement son droit de synchronisation PowerSync et son token Sanctum est invalidé, conformément à la règle de gestion définie dans le Module 4 du Volume 1.

## 6. Modèle de données technique
Cette section présente le schéma physique des domaines fondamentaux et des domaines les plus sensibles à la stratégie offline-first. Les modules non détaillés ici suivent rigoureusement les mêmes conventions (voir 6.0) et seront documentés au fil de l'implémentation, migration par migration.

### 6.0 Conventions
- Tables au pluriel, colonnes en snake_case.
- Clés primaires en UUID (pas d'auto-increment) — indispensable pour permettre la génération d'identifiants côté client en mode hors-ligne, sans collision possible à la synchronisation.
- Colonne establishment_id présente sur toute table dont les données appartiennent à un établissement.
- Colonnes created_offline (booléen), terminal_id et synced_at sur toute table pouvant être alimentée hors-ligne.
- Suppression logique (deleted_at) systématique sur les données client et financières — jamais de suppression physique.
- Horodatage created_at / updated_at systématique (timestamps Laravel standard).

### 6.1 Tenancy & accès

| Table | Colonnes clés | Notes |
|---|---|---|
| groups | id, name, status | Niveau groupe |
| brands | id, group_id, name | Rattachée à un groupe |
| establishments | id, brand_id (nullable), name, timezone, currency, star_rating, status | Unité d'isolation principale |
| departments | id, establishment_id, name | Regroupement interne |
| terminals | id, establishment_id, name, type, status, last_seen_at, sanctum_token_id | Un appareil = une ligne |
| users / roles / permissions | standard + pivot user_establishment(role_id) | RBAC par établissement |

### 6.2 Chambres

| Table | Colonnes clés | Notes |
|---|---|---|
| room_types | id, establishment_id, name, base_rate, capacity | Référentiel, lecture quasi exclusive |
| rooms | id, establishment_id, room_type_id, number, floor, status | Statut mis à jour en continu, y compris hors-ligne |
| room_status_history | id, room_id, status, changed_at, source, terminal_id | Traçabilité complète, y compris origine offline |

### 6.3 Réservations & distribution

| Table | Colonnes clés | Notes |
|---|---|---|
| reservations | id (uuid client possible), establishment_id, guest_id, status, source_channel, check_in_date, check_out_date, rate_applied, created_offline, synced_at | Création possible à la réception en mode dégradé |
| reservation_rooms | reservation_id, room_id / room_type_id | Table de liaison |
| allotments | id, establishment_id, partner_id, quota, release_date | Quotas groupes/agences |
| distribution_channels | id, establishment_id, type, status, last_sync_at | OTA, widget, réseaux sociaux... |

### 6.4 Client & CDP

| Table | Colonnes clés | Notes |
|---|---|---|
| guests | id, establishment_id (ou groupe), name, email, phone, nationality | Fiche unique, dédoublonnée |
| guest_preferences | guest_id, category, value, source | Clé-valeur typée |
| guest_behavior_profiles | guest_id, avg_spend, visit_frequency, last_stay_at, churn_score, upsell_score | Recalculé de façon asynchrone (job planifié) |

### 6.5 Folio, facturation & paiements (domaine critique offline)

| Table | Colonnes clés | Notes |
|---|---|---|
| folios | id, reservation_id, establishment_id, status, balance | Un folio par séjour |
| folio_lines | id (uuid client), folio_id, source_module, description, amount, created_offline, terminal_id | Chaque consommation, quelle que soit son origine |
| payments | id (uuid client), folio_id, method, amount, gateway_reference, idempotency_key | Idempotency_key obligatoire, jamais de doublon possible |

### 6.6 POS Restaurant / Bar (domaine offline prioritaire)

| Table | Colonnes clés | Notes |
|---|---|---|
| menu_items | id, establishment_id, name, price, category | Référentiel, synchronisé en lecture vers tous les terminaux POS |
| pos_orders | id (uuid client), establishment_id, outlet, table_number, status, terminal_id, created_offline, synced_at | Créée localement, synchronisée dès reconnexion |
| pos_order_lines | id (uuid client), order_id, item_id, quantity, unit_price | Lignes de commande |

### 6.7 Housekeeping, maintenance & stocks

| Table | Colonnes clés | Notes |
|---|---|---|
| housekeeping_tasks | id (uuid), room_id, assigned_user_id, status, started_at, completed_at, terminal_id | Cycle de vie complet offline |
| maintenance_tickets | id (uuid), room_id, priority, status, assigned_user_id | Création possible hors-ligne |
| stock_items | id, establishment_id, warehouse_id, name, quantity_theoretical | Solde recalculé côté serveur uniquement |
| stock_consumption_events | id (uuid), item_id, quantity, source_module, terminal_id, created_offline, recorded_at | Journal append-only — jamais de décrément direct hors-ligne |

### 6.8 Configuration

| Table | Colonnes clés | Notes |
|---|---|---|
| workflows | id, establishment_id, process, conditions (jsonb), steps (jsonb) | Circuits de validation paramétrables |
| document_templates | id, establishment_id, type, locale, content | Factures, contrats, communications |
| policies | id, establishment_id, type (annulation/garantie/no_show/modification/overbooking/enfants/animaux/caution/horaires...), rules (jsonb), label | Objet central référencé par les tarifs (Module 8, Tarification) — jamais dupliqué, voir Volume 1 Module 6 |
| rate_periods | id, establishment_id, label, start_date, end_date | Plages tarifaires / saisons |
| brand_themes | id, establishment_id ou brand_id, logo_url, colors (jsonb) | Charte graphique du portail client |

## 7. Modules socles : ordre de mise en œuvre
Avant tout module de gestion opérationnelle (chambres, réservations, restauration...), un socle de modules transverses doit être stable : ce sont eux que tous les autres consomment, jamais l'inverse. Développer un module de gestion avant son socle conduit systématiquement à coder en dur ce qui devrait être configurable, puis à tout recâbler une fois le socle disponible — un coût évitable en respectant l'ordre ci-dessous.

### 7.1 Identification des modules socles
Sur les 42 modules du Volume 1, sept sont transverses par nature : ils ne rendent pas un service métier hôtelier en tant que tel, mais conditionnent le fonctionnement de tous les autres.

| Module socle | Nature | Pourquoi il doit venir en premier |
|---|---|---|
| Module 1 — Établissements & hiérarchie multi-tenant | Fondation de données | Toute table métier porte un establishment_id ; sans ce module, aucune autre donnée n'a de propriétaire |
| Module 4 — Administration & Sécurité | Fondation transverse | Authentification, permissions (RBAC) et audit sont requis par chaque endpoint, dès le premier module métier codé |
| Module 6 — Configuration & Paramétrage avancé | Fondation de règles | Politiques, taxes, plages tarifaires, workflows : consommés par Réservations, Tarification, Facturation, Marketing... dès leur premier écran |
| Module 7 — Abonnements & Facturation SaaS | Fondation d'accès | Détermine si un établissement a seulement le droit d'utiliser la plateforme ; sans lui, impossible de commercialiser un accès de test ou payant |
| Module 41 — Notifications & Workflow | Service transverse | Cité en exemple à raison : au moins la moitié des modules métier déclenchent une notification (confirmation, alerte, relance) — le construire tardivement oblige à revenir sur tous les modules déjà livrés |
| Module 39 — Gestion documentaire | Service transverse | Sert de socle de stockage à la fiche de police (Module 14), aux factures (Module 30) et aux contrats (Module 13) : ces modules ne peuvent pas être finalisés sans lui |
| Module 5 — Intégrations & Écosystème API | Service transverse | Registre des connecteurs tiers (paiement, serrures) ; nécessaire dès qu'un premier module métier a besoin d'un paiement réel, donc socle mais pas strictement le tout premier livré |

### 7.2 Cartographie des dépendances
Chaque module socle est consommé par un sous-ensemble large de modules métier. Cette cartographie sert de test de validation : un module socle n'est considéré stable que lorsque tous les modules qui en dépendent peuvent effectivement l'utiliser sans contournement.

| Module socle | Modules métier qui en dépendent directement |
|---|---|
| Module 1 (Établissements) | Tous les modules sans exception (establishment_id systématique) |
| Module 4 (Sécurité) | Tous les modules sans exception (authentification, permissions, audit) |
| Module 6 (Configuration) | 8 Tarification, 9 Réservations, 30 Facturation, 38 Marketing Automation, 11 Booking Engine, 33 Achats (workflows de validation) |
| Module 7 (Abonnements SaaS) | Tous les modules, via le middleware d'accès (un établissement suspendu perd l'usage de la plateforme, pas seulement d'un module) |
| Module 41 (Notifications) | 9 Réservations, 14 Check-in/out, 24 CRM/CDP, 27 Réputation, 28 Réclamations, 30 Facturation, 33 Achats, 38 Marketing Automation, 7 Abonnements SaaS — la quasi-totalité des modules émettant un événement métier |
| Module 39 (Documentaire) | 14 Check-in/out (fiche de police), 30 Facturation (PDF), 13 Sales CRM (contrats), 6 Configuration (modèles de documents) |
| Module 5 (Intégrations) | 30 Facturation (paiement), 10 Distribution (connecteurs OTA), 2 Chambres (serrures connectées, en évolution) |

### 7.3 Spécification technique de chaque module socle
Module 1 — Établissements & hiérarchie multi-tenant
- Tables : groups, brands, establishments, departments, terminals, users, user_establishment, roles, permissions (détail en section 6.1)
- Endpoints principaux : POST/GET/PATCH /api/v1/establishments, POST /api/v1/terminals, DELETE /api/v1/terminals/{id} (révocation)
- Événements émis : EstablishmentCreated, EstablishmentActivated, TerminalRegistered, TerminalRevoked
- Dépendances : aucune — premier module à coder, littéralement avant toute autre ligne de code métier
Module 4 — Administration & Sécurité
- Tables : roles, permissions, role_permission, audit_logs, personal_access_tokens (Sanctum)
- Endpoints principaux : POST /api/v1/auth/login, POST /api/v1/sync/token (JWT PowerSync, voir section 8.2), GET /api/v1/users/me, GET /api/v1/audit-logs
- Événements émis : UserAuthenticated, PermissionDenied (à des fins d'audit), TerminalAccessRevoked
- Dépendances : Module 1 (un utilisateur ou un terminal appartient toujours à un établissement)
Module 6 — Configuration & Paramétrage avancé
- Tables : policies, rate_periods, brand_themes, workflows, document_templates (détail en section 6.8)
- Endpoints principaux : CRUD /api/v1/config/policies, /api/v1/config/taxes, /api/v1/config/rate-periods, /api/v1/config/templates
- Événements émis : PolicyUpdated, ConfigurationChanged (déclenchent une notification interne si un tarif ou une réservation active est concernée)
- Dépendances : Module 1 ; consommé par tout module ayant besoin d'une politique, d'une taxe ou d'un modèle de document
Module 7 — Abonnements & Facturation SaaS
- Tables : plans, subscriptions, quota_usages, saas_invoices
- Endpoints principaux : POST /api/v1/platform/subscriptions, GET /api/v1/platform/subscriptions/{establishment_id}/usage
- Événements émis : SubscriptionActivated, QuotaExceeded, SubscriptionSuspended — ce dernier déclenche le middleware d'accès qui bloque l'établissement
- Dépendances : Module 1
Module 41 — Notifications & Workflow
- Tables : notification_templates (référence les document_templates du Module 6), notifications (journal d'envoi), notification_preferences
- Pas d'endpoint métier exposé : ce module est consommé en interne via un service NotificationDispatcher, appelé depuis n'importe quel listener d'événement Laravel (voir catalogue d'événements, section 11.1)
- Événements consommés : potentiellement tous les événements du catalogue — chaque module métier peut déclencher une notification sans que le Module 41 ait besoin d'être modifié pour l'accueillir
- Dépendances : Module 1, Module 4 (préférences par utilisateur), Module 6 (modèles de communication), Module 7 (quotas d'envoi)
- Particularité à retenir : ce module doit être opérationnel avant même que les autres modules socles soient terminés, car le Module 7 (alerte de quota) et le Module 4 (alerte de sécurité) en dépendent déjà.
Module 39 — Gestion documentaire (socle de stockage)
- Table : documents (polymorphe : documentable_type, documentable_id, category, storage_path, retention_until)
- Endpoints principaux : POST /api/v1/documents (upload), GET /api/v1/documents/{id}
- Événements émis : DocumentArchived, DocumentRetentionDue
- Dépendances : Module 1, Module 4 (droits d'accès aux documents)
Module 5 — Intégrations & Écosystème API
- Table : integrations (establishment_id, type, status, credentials chiffrées, last_sync_at)
- Endpoints principaux : CRUD /api/v1/integrations, POST /api/v1/integrations/{id}/test-connection
- Événements émis : IntegrationConnected, IntegrationFailed
- Dépendances : Module 1, Module 4 ; peut être développé en parallèle des autres socles et complété au fil des besoins des modules métier

### 7.4 Ordre de développement recommandé
- Module 1 (hiérarchie multi-tenant) et mise en place de la Row-Level Security (section 5.1) — rien d'autre ne peut être codé avant.
- Module 4 (authentification, RBAC, audit) — dès ce stade, chaque endpoint développé ensuite peut être protégé correctement.
- Module 41 (Notifications), en version minimale (email uniquement) — pour permettre aux modules 6 et 7 de déclencher leurs propres alertes sans dépendance circulaire.
- Module 6 (Configuration, y compris les Politiques) — nécessaire avant qu'un seul tarif ou une seule réservation ne puisse être créé de façon réaliste.
- Module 39 (Gestion documentaire) — nécessaire avant que le Module 14 (Check-in) ou le Module 30 (Facturation) ne puissent produire un document réel.
- Module 7 (Abonnements SaaS) — peut être mené en parallèle des points 3 à 5, requis avant toute mise en production commerciale.
- Module 5 (Intégrations) — complété au fil de l'eau, au rythme des besoins des premiers modules métier (paiement pour la Facturation, connecteurs pour la Distribution).
Ce n'est qu'une fois ces sept modules stables que le développement des modules de gestion proprement dits commence, en suivant le séquencement détaillé en section 16 (Plan de mise en œuvre technique) — qui reprend d'ailleurs cette même logique dans sa Phase 0.

## 8. Architecture offline-first & PowerSync
Cette section détaille la mécanique déjà présentée en vue d'ensemble (section 3.2) : la définition des sync rules, la stratégie de résolution de conflit par domaine, et le cycle de vie précis d'un enregistrement créé hors-ligne.

### 8.1 Sync rules : principe des buckets
PowerSync distribue les données par « buckets » : des ensembles de lignes définis par une requête SQL paramétrée, calculés côté service à partir des changements répliqués depuis Postgres. Chaque terminal ne reçoit que les buckets pertinents pour son établissement — jamais l'intégralité de la base.
bucket_definitions:
establishment_pos:
parameters: SELECT establishment_id FROM terminals WHERE id = token_parameters.terminal_id
data:
- SELECT * FROM pos_orders
WHERE establishment_id = bucket.establishment_id
AND created_at > now() - interval '2 days'
- SELECT * FROM pos_order_lines
WHERE order_id IN (
SELECT id FROM pos_orders
WHERE establishment_id = bucket.establishment_id
)
- SELECT * FROM menu_items
WHERE establishment_id = bucket.establishment_id
establishment_housekeeping:
parameters: SELECT establishment_id FROM terminals WHERE id = token_parameters.terminal_id
data:
- SELECT * FROM rooms WHERE establishment_id = bucket.establishment_id
- SELECT * FROM housekeeping_tasks
WHERE establishment_id = bucket.establishment_id AND status != 'done'
Principe de conception : garder chaque bucket volontairement étroit (ex. commandes des deux derniers jours plutôt que l'historique complet) pour limiter le volume synchronisé sur des tablettes parfois modestes, et accélérer la synchronisation initiale d'un nouveau terminal.

### 8.2 Authentification PowerSync
PowerSync s'authentifie indépendamment de l'API métier, via un JWT signé par Laravel (endpoint dédié /api/v1/sync/token), portant les claims establishment_id et terminal_id. Ces claims alimentent directement les paramètres des bucket_definitions ci-dessus — la même règle d'isolation que la Row-Level Security (section 5.1), exprimée une seule fois côté émission du token.

### 8.3 Stratégie de résolution de conflit par domaine

| Domaine | Stratégie retenue | Justification |
|---|---|---|
| Commandes POS (bar/restaurant) | Dernier écrit gagne | Chaque commande est créée par un seul terminal, risque de conflit quasi nul |
| Statuts de chambre | Dernier écrit gagne + horodatage serveur autoritaire | Enjeu faible, conflit rare, entièrement tracé dans room_status_history |
| Stocks | Aucun conflit possible par construction : événements de consommation en écriture seule (append-only), solde recalculé côté serveur | Évite tout solde négatif issu d'écritures concurrentes sur deux terminaux |
| Paiements | Idempotency key obligatoire, jamais de résolution par écrasement | Argent réel : sémantique exactement-une-fois non négociable |
| Réservations créées hors-ligne | Revalidation de la disponibilité au moment de l'upload ; rejet possible avec proposition de relogement | La disponibilité a pu changer pendant la déconnexion du terminal |

### 8.4 Cycle de vie d'un enregistrement créé hors-ligne
- Le terminal génère un UUID côté client pour le nouvel enregistrement (ex. une commande).
- L'écriture est effectuée immédiatement dans le SQLite local, l'interface se met à jour sans latence.
- Le SDK PowerSync ajoute automatiquement l'opération à sa file d'attente locale (crud queue).
- Dès que la connexion est disponible, la fonction uploadData() de l'application transmet les opérations en attente à l'API Laravel, dans l'ordre.
- Laravel vérifie l'UUID (upsert idempotent, jamais de création dupliquée en cas de nouvelle tentative réseau), applique les règles métier et persiste dans PostgreSQL.
- Une fois la confirmation reçue, PowerSync marque l'opération comme synchronisée et la retire de la file d'attente locale.
// Fonction d'upload (SDK Web PowerSync, appelée automatiquement dès reconnexion)
async function uploadData(database) {
const transaction = await database.getNextCrudTransaction();
if (!transaction) return;
for (const op of transaction.crud) {
const payload = { id: op.id, ...op.opData };
if (op.op === UpdateType.PUT) {
await api.post(`/sync/${op.table}`, payload); // upsert idempotent (basé sur id)
} else if (op.op === UpdateType.PATCH) {
await api.patch(`/sync/${op.table}/${op.id}`, payload);
} else if (op.op === UpdateType.DELETE) {
await api.delete(`/sync/${op.table}/${op.id}`);
}
}
await transaction.complete(); // ne retire de la file qu'après confirmation serveur
}

## 9. API Backend (Laravel)

### 9.1 Conventions générales
- API exclusivement REST, versionnée dans l'URL (/api/v1/...), aucune vue Blade côté métier.
- Pagination par curseur (cursor pagination) sur les listes volumineuses (réservations, clients) plutôt que par offset, pour rester performant à grande échelle.
- Authentification via Laravel Sanctum, tokens scopés par utilisateur ou par terminal (voir section 5.2).
- Limitation de débit (throttle) différenciée : plus permissive pour les endpoints de synchronisation offline (rafales normales après reconnexion), plus stricte pour les endpoints sensibles (paiement, authentification).
- Documentation générée automatiquement (OpenAPI) à partir des Form Requests et API Resources, publiée en interne pour l'équipe frontend.

### 9.2 Organisation du code (structure orientée domaine)
Plutôt qu'une structure MVC plate, le code est organisé par domaine métier, afin de conserver une correspondance directe avec les 41 modules fonctionnels du Volume 1 — un repère essentiel pour naviguer dans un projet de cette taille.
app/
Domain/
Reservations/
Models/           (Reservation, Allotment...)
Actions/           (CreateReservationAction, CancelReservationAction...)
Events/            (ReservationCreated, ReservationCancelled...)
Policies/
Pos/
Models/            (PosOrder, PosOrderLine, MenuItem...)
Actions/
Events/
Folio/
Housekeeping/
...  (un dossier par domaine, aligné sur les 9 parties du Volume 1)
Http/
Controllers/Api/V1/  (fins, délèguent aux Actions)
Resources/            (transformation JSON)
Requests/             (validation d'entrée)
Middleware/           (dont ScopeToCurrentEstablishment)
Support/
Sync/                 (endpoints dédiés à l'upload PowerSync, idempotence)
Le contrôleur reste volontairement fin : il valide via une Form Request, délègue toute la logique à une Action (classe à responsabilité unique, testable isolément), et retourne une Resource. Cette convention facilite le test unitaire de la logique métier indépendamment du framework HTTP.

### 9.3 Format de réponse standard
// Succès
{
"data": { "id": "...", "...": "..." },
"meta": { "request_id": "..." }
}
// Erreur
{
"data": null,
"errors": [
{ "code": "RESERVATION_UNAVAILABLE", "message": "Plus de disponibilité pour ces dates." }
]
}

### 9.4 Endpoints de synchronisation
Un ensemble d'endpoints dédiés (/api/v1/sync/{table}) reçoit les écritures en provenance de la fonction uploadData() de chaque terminal. Ces endpoints partagent un comportement commun : validation d'idempotence sur l'UUID fourni par le client, application des règles métier du domaine concerné (ex. revalidation de disponibilité pour une réservation), émission de l'événement métier correspondant, et réponse rapide pour ne pas bloquer la file d'attente du terminal.

## 10. Frontend (Next.js)

### 10.1 Organisation des routes
Une seule application Next.js (App Router), organisée en deux groupes de routes correspondant aux deux modes de données définis dans le Volume 1 (matrice offline, section 2.3) — pas deux applications séparées à maintenir.
app/
(backoffice)/            // en ligne uniquement
reservations/
revenue-management/
comptabilite/
bi/
(terminal)/              // offline-first, PowerSync
reception/
restaurant/
bar/
housekeeping/
maintenance/
caisse/
layout.tsx
providers/
PowerSyncProvider.tsx
QueryProvider.tsx

### 10.2 Couche d'accès aux données : pattern repository
Chaque domaine expose une interface XxxRepository unique côté composant, avec deux implémentations possibles selon le mode du module (défini une fois pour toutes par la matrice offline du Volume 1) :
- OnlineRepository — fetch vers l'API Laravel, mis en cache et revalidé via TanStack Query (retries, invalidation, pagination).
- OfflineRepository — requêtes réactives sur la base SQLite locale via le hook useQuery du SDK React PowerSync ; les écritures passent par des mutations locales immédiates.
Les composants d'interface consomment toujours la même interface de repository ; le choix de l'implémentation est déterminé une seule fois, au niveau du provider de la route, jamais dispersé dans les composants métier.

### 10.3 PWA et mise en cache applicative
Deux préoccupations offline distinctes, à ne pas confondre : PowerSync gère la donnée (lecture/écriture métier), tandis qu'un service worker classique (Workbox) gère les ressources applicatives (JS, CSS, app shell) pour que l'interface elle-même se charge sans réseau. Manifest PWA fourni pour permettre l'installation sur tablette en mode application autonome.

### 10.4 UI et composants
Tailwind CSS et shadcn/ui comme base de composants, complétés par une bibliothèque de composants métier partagée (ex. sélecteur de chambre, badge de statut) versionnée dans un package interne du monorepo, réutilisée entre back-office et terminal.

## 11. Architecture événementielle
Le pilier Event-Driven du Volume 1 s'appuie sur le système d'événements natif de Laravel (events/listeners), avec traitement asynchrone via Horizon/Redis pour tout ce qui n'a pas besoin d'être exécuté de façon synchrone dans la requête HTTP.

### 11.1 Catalogue des événements métier principaux

| Événement | Déclencheur | Écouteurs typiques |
|---|---|---|
| ReservationCreated | Nouvelle réservation confirmée | Mise à jour disponibilité, notification, BI |
| CheckInCompleted | Check-in validé | Notification housekeeping, mise à jour statut chambre |
| CheckOutCompleted | Check-out validé | Facturation finale, enquête de satisfaction, mise à jour du profil comportemental (CDP) |
| PaymentReceived | Paiement encaissé | Comptabilité, notification, mise à jour du folio |
| InvoiceIssued | Facture émise | Comptabilité, city ledger |
| RoomStatusChanged | Changement de statut chambre | Housekeeping, réception, room rack temps réel |
| MaintenanceTicketCreated | Panne signalée | Notification technique, blocage chambre si critique |
| StockLevelLow | Seuil de stock atteint | Alerte achats |
| GuestPreferenceUpdated | Préférence mise à jour | CDP, personnalisation à la prochaine réservation |
| PricingRecommendationGenerated | Recommandation IA calculée | Notification au Revenue Manager (validation requise) |

### 11.2 Traitement asynchrone
Chaque listener lourd (envoi d'email, recalcul de score comportemental, appel à un service tiers) est mis en file via Horizon plutôt qu'exécuté en synchrone, afin de ne jamais ralentir la réponse à l'utilisateur — critère particulièrement important pour les endpoints de synchronisation offline, qui doivent répondre vite pour ne pas bloquer la file d'attente PowerSync du terminal.
Évolution possible : si le volume d'événements ou le besoin d'intégrations externes croît significativement, une migration vers un bus de messages dédié (Redis Streams, puis éventuellement Kafka) reste possible sans remettre en cause le catalogue d'événements ci-dessus — c'est le catalogue qui constitue l'actif durable, pas son mécanisme de transport actuel.

## 12. Sécurité

### 12.1 Authentification & autorisation
- Sanctum pour l'émission de tokens API, scopés par utilisateur (back-office) ou par terminal (offline).
- Policies Laravel pour chaque modèle sensible, alignées sur les rôles/permissions du Module 4 (Volume 1).
- JWT séparé pour l'authentification PowerSync, à durée de vie courte, renouvelé automatiquement par le SDK client.

### 12.2 Protection des données
- TLS systématique sur tous les flux (API, PowerSync, websockets Reverb).
- Chiffrement au repos assuré par l'hébergeur de la base de données (chiffrement disque managé).
- Champs particulièrement sensibles (numéro de pièce d'identité) chiffrés au niveau applicatif via les casts chiffrés natifs de Laravel, en complément du chiffrement disque.

### 12.3 RGPD — implémentation technique
- Droit à l'oubli : job dédié qui anonymise les champs identifiants d'une fiche client (nom, email, téléphone, pièce d'identité) tout en conservant les agrégats financiers non identifiants nécessaires à la comptabilité.
- Droit d'accès : job générant un export structuré (JSON et/ou PDF) de l'ensemble des données détenues sur un client, sur demande.
- Durée de conservation : purge automatisée planifiée, alignée sur les durées légales définies dans le Module 6 (Configuration) du Volume 1.

### 12.4 Audit
Une table audit_logs en écriture seule (append-only) enregistre chaque action sensible via un Observer Eloquent générique appliqué aux modèles concernés — capturant l'utilisateur, le terminal d'origine le cas échéant, l'action et l'horodatage, y compris pour les actions réalisées hors-ligne puis synchronisées.

### 12.5 Gestion des secrets
Aucun secret committé dans le dépôt. Variables d'environnement injectées par la plateforme d'hébergement, secrets sensibles (clés API tierces, clés de signature JWT) gérés via le coffre-fort du fournisseur cloud retenu.

## 13. Infrastructure & déploiement

### 13.1 Environnements

| Environnement | Usage | Particularités |
|---|---|---|
| Local | Développement individuel | Docker Compose : Postgres, Redis, PowerSync (mode dev), Laravel, Next.js |
| Staging | Validation avant mise en production, recette client | Données anonymisées, parité maximale avec la production |
| Production | Exploitation réelle | Haute disponibilité, sauvegardes automatisées, monitoring actif |

### 13.2 Hébergement recommandé
- Laravel : conteneurs (ECS, ou VPS via Laravel Forge en phase initiale pour limiter la complexité opérationnelle).
- Next.js : Vercel pour démarrer (déploiement continu natif), ou Node self-hosté si besoin de maîtriser finement le comportement du service worker/cache.
- PostgreSQL : service managé (réplication, sauvegardes automatiques, montée en charge simplifiée).
- PowerSync : offre Cloud managée pour démarrer ; self-hébergement (Docker, projet open source) envisageable ultérieurement si le volume le justifie.
- Redis : service managé, dimensionné pour Horizon et le broadcasting Reverb.

### 13.3 CI/CD
Pipeline GitHub Actions, distinct pour l'API et pour le frontend : lint (Pint pour PHP, ESLint/Prettier pour TypeScript), exécution de la suite de tests, build, migration de base de données (avec vérification de compatibilité avant application), puis déploiement automatisé sur staging ; déploiement en production déclenché manuellement après validation.

### 13.4 Sauvegarde & continuité
- Sauvegardes PostgreSQL quotidiennes avec Point-In-Time Recovery, rétention minimale de 30 jours.
- Procédure de restauration testée périodiquement (pas seulement documentée).
- Le mode offline-first des terminaux constitue lui-même une forme de résilience opérationnelle : une panne serveur de courte durée n'interrompt pas la prise de commande au bar ni le check-in en réception.

### 13.5 Scalabilité
L'application Laravel est conçue stateless (aucune session en mémoire locale), permettant une montée en charge horizontale directe. Les workers Horizon sont scalables indépendamment du serveur web. PostgreSQL peut être complété par des répliques de lecture dédiées aux charges de reporting/BI, afin de ne jamais faire concurrencer les requêtes analytiques avec les écritures opérationnelles critiques (check-in, paiement).

## 14. Qualité, tests & observabilité

### 14.1 Stratégie de tests

| Niveau | Outillage | Périmètre prioritaire |
|---|---|---|
| Unitaire (backend) | Pest | Actions métier, calculs (taxes, commissions, scoring) |
| Feature / API (backend) | Pest + factories par domaine | Endpoints critiques : réservation, paiement, synchronisation |
| Unitaire (frontend) | Vitest | Logique de repository, transformation de données |
| End-to-end | Playwright | Parcours complets : check-in, prise de commande POS, check-out |
| Offline spécifique | Playwright + simulation réseau (mode offline navigateur) | Double-soumission, synchronisation après reconnexion prolongée, conflits |

Les scénarios offline méritent une attention particulière et ne doivent pas être traités comme des cas secondaires : test systématique de non-duplication après re-tentative réseau, test de synchronisation après une déconnexion volontairement longue (plusieurs heures), test de résolution des conflits définis en section 8.3.

### 14.2 Observabilité
- Sentry pour la remontée d'erreurs front et back en production.
- Laravel Telescope en développement pour le profilage des requêtes et des jobs.
- Tableau de bord Horizon pour la supervision des files d'attente (jobs en échec, temps de traitement).
- Logs structurés (JSON) centralisés, incluant systématiquement l'establishment_id et le terminal_id le cas échéant, pour faciliter le diagnostic multi-tenant.

## 15. Organisation du code & conventions

### 15.1 Structure des dépôts
Dépôt Laravel séparé (toolchain PHP distincte), et monorepo pnpm/Turborepo pour l'ensemble des applications Next.js et packages partagés — la frontière technique la plus naturelle plutôt qu'une séparation artificielle par équipe ou par fonctionnalité.
hotel-erp-api/            (Laravel, dépôt séparé)
app/Domain/...
hotel-erp-web/             (monorepo pnpm + Turborepo)
apps/
app/                  (Next.js unique : back-office + terminal)
packages/
ui/                   (composants partagés)
api-client/           (client TypeScript généré depuis l'OpenAPI Laravel)
powersync-schema/     (schéma de synchronisation partagé)

### 15.2 Conventions
- PHP : PSR-12, formaté automatiquement via Laravel Pint.
- TypeScript : ESLint + Prettier, configuration partagée dans le monorepo.
- Commits conventionnels (feat/fix/chore...) pour générer un changelog exploitable.
- Revue de code obligatoire avant fusion, avec CI verte comme prérequis (lint + tests).
- Toute nouvelle table respecte les conventions de la section 6.0 sans exception, y compris pour les modules ajoutés après le MVP.

## 16. Plan de mise en œuvre technique
Le séquencement ci-dessous priorise la mise en place de l'architecture offline-first sur un périmètre restreint mais représentatif (POS Restaurant/Bar) avant de l'étendre, plutôt que de développer tous les modules en ligne d'abord et d'ajouter l'offline en fin de projet — un ordre qui limiterait fortement les risques architecturaux découverts tardivement.

| Phase | Durée indicative | Contenu |
|---|---|---|
| Phase 0 — Socle | 2-3 semaines | Dépôts, CI/CD, mise en œuvre complète des modules socles décrits en section 7 (Modules 1, 4, 6, 41, 39, en priorité), Module 2 (Chambres) |
| Phase 1 — Preuve de concept offline | 3-4 semaines | Intégration PowerSync sur un périmètre unique et représentatif : POS Restaurant/Bar complet (Module 19), y compris tests de synchronisation et de conflit — valide l'architecture avant extension |
| Phase 2 — Cœur métier en ligne | 4-6 semaines | Réservations, Tarification, Distribution de base, Facturation, CRM/CDP de premier niveau |
| Phase 3 — Extension offline | 3-4 semaines | Check-in/Check-out, Caisse, Housekeeping, Maintenance — application du pattern validé en Phase 1 |
| Phase 4 — Stocks & Achats | 2-3 semaines | Stocks en mode dégradé (événements de consommation), Achats, Comptabilité |
| Phase 5 — Distribution & Commercial avancés | 3-4 semaines | Distribution multicanale complète, Booking Engine, Sales CRM |
| Phase 6 — Intelligence & pilotage | 3-4 semaines | BI, Marketing Automation, CDP avancé, IA V1 (tarification assistée, chatbot) |
| Phase 7 — Durcissement | 2-3 semaines | Tests de charge, audit de sécurité, tests offline approfondis, documentation, formation des équipes pilotes |

Chaque phase se conclut par un livrable démontrable en environnement de staging, incluant sa suite de tests automatisés — pas seulement du code fonctionnel en local.

## 17. Glossaire technique

| Terme | Définition |
|---|---|
| RLS (Row-Level Security) | Mécanisme PostgreSQL restreignant l'accès aux lignes d'une table selon une politique définie au niveau base de données, indépendamment du code applicatif. |
| Sync rules | Règles PowerSync définissant quelles données (buckets) sont synchronisées vers quel client, selon des paramètres tirés du token d'authentification. |
| Bucket (PowerSync) | Ensemble de lignes de données regroupées et distribuées ensemble aux clients concernés par une sync rule. |
| Idempotency key | Identifiant unique attaché à une opération d'écriture, permettant de garantir qu'une répétition de la requête (retry réseau) ne produit pas de doublon. |
| Webhook | Notification HTTP sortante déclenchée automatiquement par un événement métier, destinée à un service tiers. |
| JWT (JSON Web Token) | Jeton d'authentification signé, portant des informations (claims) vérifiables sans appel supplémentaire au serveur émetteur. |
| PWA (Progressive Web App) | Application web installable et capable de fonctionner hors-ligne grâce à un service worker et un manifeste. |
| SSR (Server-Side Rendering) | Génération du HTML d'une page côté serveur avant envoi au navigateur, utilisée par Next.js pour le back-office. |
| Horizon | Tableau de bord et gestionnaire de files d'attente pour Laravel, basé sur Redis. |
| Reverb | Serveur de websockets natif à Laravel, utilisé pour les mises à jour temps réel des interfaces en ligne. |
| Sanctum | Système d'authentification par token léger fourni par Laravel, adapté aux SPA et aux applications mobiles/terminaux. |
| Append-only | Mode d'écriture où les données ne sont jamais modifiées ni supprimées, uniquement ajoutées — utilisé ici pour les événements de consommation de stock et le journal d'audit. |

