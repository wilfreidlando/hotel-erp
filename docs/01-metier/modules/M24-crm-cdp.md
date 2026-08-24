# M24 — CRM hôtelier & Customer Data Platform

> **Statut** : lot 13 — soumis à validation
> **Le cœur différenciant du produit** (`specs/01-fonctionnel-volume-1.md` §9)
> **Prérequis** : [multi-tenant](../../02-architecture/multi-tenant.md), [D-009](../../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance)

---

## Objectif

> Reconnaître un client, se souvenir de lui, et anticiper ce qu'il attend — **sans jamais qu'un établissement voie les clients d'un autre sans y être explicitement autorisé**.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Établissement** | **Possède** les fiches clients : identité, historique, préférences, comportement, statuts |
| **Groupe** | Tient l'**annuaire de correspondance** — quelles fiches désignent la même personne. **Aucune donnée client** |
| Super Admin | Rien. Une fiche client n'est jamais accessible depuis le portail éditeur, hors accès support encadré |

---

## Règles métier

### Propriété et périmètre

| # | Règle | Source |
|---|---|---|
| **M24-1** | **Chaque établissement possède sa propre fiche client.** Une même personne séjournant dans trois hôtels du groupe a trois fiches | Tranché — [D-009](../../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance) |
| **M24-2** | Le groupe tient un **annuaire de correspondance** déclarant que plusieurs fiches désignent la même personne. Il ne contient **aucune donnée client** | Tranché — D-009 |
| **M24-3** | Un appariement **n'accorde aucun droit** : savoir qu'une fiche existe ailleurs ne donne pas le droit de la lire | Tranché — D-009 |
| **M24-4** | Aucun appariement ne franchit la frontière d'un groupe | Tranché — D-009 |
| **M24-5** | La vue **Guest 360°** est construite **à la demande** par lecture des fiches appariées. Elle n'est jamais un enregistrement stocké | Tranché — D-009 |
| **M24-6** | Une même personne physique n'a qu'**une seule fiche active par établissement** — dédoublonnage local | Specs V1 M24, confirmé |

### Appariement

| # | Règle | Source |
|---|---|---|
| **M24-7** | Le système **propose** un appariement, un **humain le valide**. Aucun appariement silencieux | Tranché — [D-035](../../00-vision/journal-decisions.md#d-035--lappariement-de-fiches-client-est-proposé-automatiquement-validé-humainement) |
| **M24-8** | Critères par ordre de force : pièce d'identité · adresse électronique · téléphone · combinaison nom, prénom, date de naissance. Un critère fort suffit ; les faibles se combinent | Tranché — D-035 |
| **M24-9** | Toute validation d'appariement est **tracée** : auteur, date, critère retenu | Tranché — D-035 |
| **M24-10** | La **dé-fusion** est toujours possible et tracée | Tranché — D-035 |

### Contenu de la fiche

| # | Règle | Source |
|---|---|---|
| **M24-11** | La fiche porte identité, nationalité, langues parlées, profession, société et contacts | Specs V1 M24, confirmé |
| **M24-12** | Elle porte l'historique complet des séjours, dépenses, chambres occupées, incidents, avis et paiements | Specs V1 M24, confirmé |
| **M24-13** | Les données personnelles sensibles — pièce d'identité, coordonnées bancaires — sont **chiffrées** | Specs V3 §12.2, confirmé |
| **M24-14** | Toute consultation d'une donnée sensible est **journalisée** | Tranché — [M4-20](M04-administration-securite.md#traçabilité) |

### Comportement et segmentation

| # | Règle | Source |
|---|---|---|
| **M24-15** | Le profil comportemental — fréquence, saisonnalité, dépense moyenne, catégorie habituelle — est **recalculé périodiquement** | Specs V1 M24, confirmé |
| **M24-16** | La segmentation est **dynamique**, sur critères combinés de comportement, valeur et fidélité | Specs V1 M24, confirmé |
| **M24-17** | Un **score de propension** — revenir, dépenser davantage — est une **aide à la décision** | Specs V1 M24, confirmé |
| **M24-18** | Un score ou un segment **n'engage jamais automatiquement une dépense** — remise, surclassement — sans validation d'un utilisateur habilité | Specs V1 M24, confirmé |

### Liste noire

| # | Règle | Source |
|---|---|---|
| **M24-19** | Le statut liste noire porte un **motif obligatoire**, une date et un auteur | Specs V1 M24, confirmé |
| **M24-20** | Il est **bloquant dans l'établissement d'origine** : alerte à la réservation et au check-in, levée par validation managériale tracée | Tranché — [D-033](../../00-vision/journal-decisions.md#d-033--la-liste-noire-est-établissement--le-groupe-reçoit-une-alerte-informative) |
| **M24-21** | Dans les **autres établissements du groupe**, il produit une alerte **informative et non bloquante**, accompagnée du motif, de la date et de l'auteur | Tranché — D-033 |
| **M24-22** | Il ne franchit **jamais** la frontière d'un groupe | Tranché — D-033 |
| **M24-23** | Il ne peut être posé ou levé que par un profil disposant du droit correspondant, et reste tracé | Specs V1 M24, confirmé |

### Conformité

| # | Règle | Source |
|---|---|---|
| **M24-24** | Le consentement du client au traitement et à la communication marketing est enregistré et daté | Specs V1 M4, confirmé |
| **M24-25** | Une demande de droit à l'oubli est exécutée localement, puis **transmise comme demande à traiter** aux établissements appariés — jamais exécutée automatiquement chez eux | Tranché — [D-035](../../00-vision/journal-decisions.md#d-035--lappariement-de-fiches-client-est-proposé-automatiquement-validé-humainement) |
| **M24-26** | Chaque établissement vérifie ses propres obligations de conservation avant d'anonymiser | Tranché — D-035, [M4-26](M04-administration-securite.md#protection-des-données-personnelles) |
| **M24-27** | **Le client n'accède pas à ses données par une interface.** Il exerce ses droits auprès de l'établissement | Tranché — [D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système) |

---

## Données manipulées

| Entité | Rôle | Famille |
|---|---|---|
| **Fiche client** | Identité et contacts, **possédée par un établissement** | A |
| **Profil d'établissement** | Comportement et valeur du client dans cet établissement | A |
| **Préférence** | Élément mémorisé — voir [M25](M25-preferences-client.md) | A |
| **Statut liste noire** | Signalement avec motif, date, auteur | A |
| **Consentement** | Accord daté au traitement et au marketing | A |
| **Segment** | Regroupement dynamique de clients | A |
| **Score de propension** | Estimation, aide à la décision | A |
| **Correspondance** | Déclaration que deux fiches désignent la même personne | **B** |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M24 → M9 | Réservations | Vérification liste noire à la création |
| M24 → M14 | Check-in/out | Alerte liste noire · préférences restituées |
| M24 ↔ M25 | Préférences | Préférences rattachées à la fiche |
| M24 ↔ M26 | Fidélité | Niveau et solde de points |
| M24 ← M30 | Facturation | Historique de dépenses |
| M24 ← M27, M28 | Réputation, Réclamations | Avis et incidents historisés |
| M24 → M38 | Marketing | Segments et scores |
| M24 ↔ M4 | Sécurité | Anonymisation, export, journalisation des accès sensibles |
| M24 ↔ Groupe | — | Annuaire de correspondance |

---

## Comportement hors-ligne

**Lecture hors-ligne. Écriture strictement en ligne.**

| Fonction | Mode | Pourquoi |
|---|---|---|
| Reconnaître le client attendu, voir ses préférences et son niveau | **Hors-ligne** | Le check-in doit personnaliser l'accueil même sans réseau |
| Voir l'alerte liste noire | **Hors-ligne** | C'est une alerte de sécurité, elle ne peut pas dépendre du réseau |
| Créer une fiche minimale au comptoir | **Hors-ligne** | Un walk-in pendant une coupure doit pouvoir être enregistré |
| Fusionner, dé-fusionner, apparier | **En ligne** | Un appariement hors-ligne serait ingérable et dangereux |
| Modifier une fiche existante | **En ligne** | Évite les conflits sur une donnée nominative |
| Anonymiser, exporter | **En ligne** | Opérations irréversibles |

**Le risque de la création hors-ligne** : deux terminaux créent une fiche pour la même personne pendant une coupure. C'est un **doublon**, pas un conflit — il se résout par le dédoublonnage à la reconnexion, avec validation humaine (M24-7).

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Consulter une fiche | Réception, commercial, marketing |
| Consulter une pièce d'identité | Rôle habilité — **journalisé** |
| Créer et modifier une fiche | Réception |
| Poser ou lever une liste noire | Chef de réception, directeur — **motif obligatoire, tracé** |
| Valider un appariement | Rôle habilité au niveau groupe ou établissement |
| Traiter une demande RGPD | Rôle de conformité |
| Consulter la vue 360° | Rôle habilité, dans son établissement |

---

## Écarts avec le code actuel

**Le code contient 80 % de la structure cible, mais ancrée au mauvais niveau.**

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M24-É1** | **La fiche client est globale à toute la plateforme** : aucun rattachement à un établissement ni à un groupe, aucune politique d'isolation. Tout établissement de tout groupe client voit les clients de tous les autres | **Critique** | ✅ **Fermé (chantier 1, commit `f298c56`, vérifié 9 août 2026)** — `guests.establishment_id` NOT NULL + RLS ; `CloisonnementKernelTest::V1` et `::V3` passent. La colonne `external_id` d'appariement inter-établissements ([M24-É3](#écarts-avec-le-code-actuel)) n'est pas affectée et reste à construire — voir chantier 7 |
| **M24-É2** | **La liste noire est portée par cette fiche globale** : un signalement dans un hôtel bloque le client chez tous les clients du SaaS, concurrents compris | **Critique** | ✅ **Fermé (21 août 2026, agent A1)** — `GuestBlacklist` table créée avec `BelongsToTenant` pour scope automatique par établissement. `Guest.isBlacklisted()` vérifie désormais `guest_blacklists` (pas la colonne `blacklist_status`). L'ancienne colonne reste en base mais n'est plus utilisée. Voir [audit A1](../../05-execution/audit-portal-access-2026-08-21.md). **Preuve complétée (Chantier 1, 21 août 2026)** : `EnsureGuestNotBlacklistedActionTest` posait encore l'ancienne colonne `blacklist_status` dans son fixture — jamais lue par le mécanisme réel, donc 3 de ses 6 cas passaient pour la mauvaise raison. Corrigé pour créer une vraie ligne `guest_blacklists` (révélant au passage que le modèle n'avait pas `use HasFactory;`, corrigé) ; deux tests ajoutés prouvant explicitement qu'une entrée d'un établissement B est invisible depuis A — c'était le volet manquant de la preuve attendue du Chantier 1 |
| **M24-É3** | **Aucun annuaire de correspondance** de niveau groupe. Un identifiant externe existe, commenté comme lien inter-établissements, mais sans mécanisme ni validation | **Élevée** | ✅ **Fermé (Chantier 7, 21 août 2026)** — voir [niveau-groupe/README.md#GR-É5](../niveau-groupe/README.md#11-écarts-identifiés-avec-le-code-actuel) pour le détail complet (modèle, Actions, routes, limites assumées) |
| **M24-É4** | Aucun **dédoublonnage** : ni détection, ni proposition, ni fusion, ni dé-fusion | **Élevée** | Tranché — M24-6 à M24-10 |
| **M24-É5** | Le chiffrement des données sensibles est **déclaré mais pas appliqué** : le champ de pièce d'identité est masqué en sortie sans être chiffré en base | **Élevée** | Tranché — M24-13 |
| **M24-É6** | Aucune journalisation des consultations de données sensibles | **Moyenne** | Tranché — M24-14 |
| **M24-É7** | Aucune fonction RGPD : ni anonymisation, ni export, ni propagation | **Élevée** | Tranché — M24-25, dépend de [M4-É5](M04-administration-securite.md#écarts-avec-le-code-actuel) |
| **M24-É8** | Le profil comportemental existe mais **n'est pas recalculé** : aucun traitement ne l'alimente | **Moyenne** | Tranché — M24-15 |
| **M24-É9** | Les segments existent comme entité mais sans mécanisme de calcul dynamique | **Moyenne** | Tranché — M24-16 |
| **M24-É10** | **Fuite cross-établissement sur les préférences client** — `GuestPreference` n'utilisait pas `BelongsToTenant` (contrairement à `Guest`), et le contrôleur (`GuestPreferenceAndLoyaltyController::listPreferences`/`deletePreference`) n'a jamais vérifié que `guest_id` appartenait à l'établissement courant. `upsertPreference` faisait en outre confiance à un `establishment_id` fourni par l'appelant HTTP en repli. La couche base (RLS via `guests`, migration `2026_08_09_000001`) limitait le risque réel, mais la règle « deux couches indépendantes » (service.md) n'était pas respectée | **Critique** | ✅ **Fermé (chantier 24, 21 août 2026)** — trait `BelongsToTenant` ajouté à `GuestPreference` ; le contrôleur résout `Guest::findOrFail($guestId)` (lui-même tenant-scopé) avant toute lecture/écriture/suppression ; `establishment_id` ne provient plus jamais de l'entrée HTTP. Preuve : `tests/Feature/Api/V1/Guest/GuestPreferenceIsolationTest.php` (4 cas, dont un guest étranger → 404, et un `establishment_id` usurpé dans le corps → ignoré) |
| **M24-É11** | **`guest_preferences.key` n'a jamais existé en base** dans aucune des trois migrations qui touchent la table, alors que `RecordGuestPreferenceAction` et le contrôleur l'utilisent dans leurs requêtes (`->where('key', ...)`) — `GET/POST/DELETE .../guests/{id}/preferences` étaient cassés à 100 % (erreur SQL), sans aucun test pour le révéler. Découvert en écrivant les tests de M24-É10. Un second défaut du même type a été trouvé dans la foulée : le modèle déclare `use SoftDeletes;` depuis toujours, sans que la table ait jamais eu de colonne `deleted_at` — même symptôme (requête en échec SQL dès qu'on l'exerce réellement) | **Critique** | ✅ **Fermé (chantier 24, 21 août 2026)** — migration `2026_08_23_000002_fix_guest_preferences_schema` : colonnes `key` et `deleted_at` ajoutées (backfill défensif puis NOT NULL sur `key`), `establishment_id` passée NOT NULL + FK (backfill depuis `guests`), index unique partiel `(guest_id, category, key) WHERE deleted_at IS NULL` rendant réelle l'idempotence revendiquée par `RecordGuestPreferenceAction`, policy RLS basculée sur un contrôle direct de `establishment_id` plutôt qu'un `EXISTS` via `guests`. Preuve : `tests/Unit/Domain/Guest/RecordGuestPreferenceActionTest.php` (premier test de cette Action) |
| **M24-É12** | **Levée de liste noire par suppression physique** — `GuestController::liftBlacklist` faisait `$g->blacklists()->delete()` : la ligne `guest_blacklists` (motif, auteur, date du signalement d'origine) disparaissait sans laisser de trace, en violation de la règle « données client : jamais de suppression physique » (service.md). Non couvert par la fermeture de M24-É2 (21 août 2026, agent A1), qui portait sur l'isolation par établissement, pas sur la levée | **Élevée** | ✅ **Fermé (chantier 24, 21 août 2026, option registre durable arbitrée par le porteur produit)** — colonnes `lifted_at`/`lifted_by_user_id`/`lift_reason` ajoutées (migration `2026_08_23_000003`), l'entrée n'est plus jamais supprimée. `Guest::isBlacklisted()` ignore désormais les entrées levées (`whereNull('lifted_at')`). Nouvelle action `LiftGuestBlacklistAction` (symétrique à `BlacklistGuestAction`), nouvel événement `GuestBlacklistLifted`. Un nouveau signalement après une levée ouvre un nouvel épisode plutôt que d'écraser l'historique (`BlacklistGuestAction` ne réutilise que l'épisode actif) ; index unique partiel `WHERE lifted_at IS NULL` (remplace l'unique inconditionnelle) garantissant au plus un épisode actif à la fois |
| **M24-É13** | **`GuestBlacklisted implements DomainEvent`** au lieu de `extends` — `DomainEvent` est une `abstract class`, pas une interface : fatal PHP à **chaque** pose ou levée de liste noire (`BlacklistGuestAction::execute()` plantait sur `$this->emit(new GuestBlacklisted(...))`), vérifié par exécution réelle dans le conteneur. Aucun test ne couvrait `GuestController::blacklist()`, d'où l'absence de détection | **Critique** | ✅ **Fermé (chantier 24, 21 août 2026)** — `extends DomainEvent`, `readonly` déplacé des la classe vers chaque propriété promue (seule forme compatible, cf. note historique dans `DomainEvent.php`), `parent::__construct($guest->establishment_id)` ajouté |
| **M24-É14** | **`GuestCreated` porte le même bug que M24-É13** (`implements DomainEvent`) — `POST /guests` (création de client) plantait en fatal PHP à chaque appel. Hors périmètre initial de l'audit, trouvé en corrigeant M24-É13 dans le même fichier ; corrigé dans le même lot sur arbitrage du porteur produit (même cause, même correctif d'une ligne, gravité plus élevée que le reste de l'audit) | **Critique** | ✅ **Fermé (chantier 24, 21 août 2026)** |
| **M24-É15** | `GuestPreference` est absent de la liste `AUDITED_MODELS` (journalisation des consultations de données personnelles, M24-14) | **Faible** | Consigné, non traité dans ce chantier — hors périmètre des six défauts audités, à reprendre avec M24-14 |
| **M24-É16** | **Front — l'échec des requêtes préférences/fidélité était avalé en silence** : `guests/[id]/page.tsx` n'a jamais lu `prefs.isError`/`loyalty.isError` — un 500 backend (M24-É11, avant sa fermeture) était indiscernable d'un « aucune préférence » légitime | **Critique** | ✅ **Fermé (chantier 24, 21 août 2026)** — état Erreur dédié (`PageError kind="load"`, avec reprise) sur les deux requêtes |
| **M24-É17** | Une **liste de catégories divergente** existe dans `packages/*/schemas/guest.schema.ts` (ROOM, FOOD, BEVERAGE, TEMPERATURE…), différente de l'énumération réelle du backend. Vérifié à la fermeture : l'écran réel (`guests/[id]/page.tsx`) utilisait déjà la bonne liste — le schema Zod concurrent est un fichier mort, jamais consommé par aucun écran | **Mineur** | Requalifié à la fermeture — pas un défaut d'écran actif. Constante `PREFERENCE_CATEGORIES` extraite dans `guests/[id]/page.tsx` (source unique locale). Suppression du fichier `guest.schema.ts` mort : consignée, non faite dans ce lot (vérification d'absence totale de référence à faire avant suppression) |
| **M24-É18** | **Aucune UI ne permettait de signaler ou lever une liste noire** : les routes backend `blacklist`/`lift-blacklist` existaient (routing) mais aucun module `api-client` ne les consommait — l'action C1/Lot 2 aurait été inatteignable pour un utilisateur réel | **Majeur** | ✅ **Fermé (chantier 24, 21 août 2026)** — nouveau module `packages/api-client/src/modules/guests.ts` (`show`/`blacklist`/`liftBlacklist`), action « Signaler en liste noire » / « Réhabiliter le client » sur `guests/[id]/page.tsx`, motif obligatoire via `ConfirmDialog` (pas de `prompt()` navigateur) |
| **M24-É20** | **Aucune liste de clients n'existait côté écran.** La fiche détail (`guests/[id]`) était complète et fonctionnelle, mais orpheline : aucun lien n'y menait nulle part dans l'application (atteignable seulement en tapant l'URL), et aucun endpoint de liste (`GET establishment/guests`) n'existait côté serveur — seul `search` (limité à 20 résultats, sans pagination) existait, pensé pour la recherche rapide en réservation, pas pour un écran de gestion | **Élevée** | ✅ **Fermé (24 août 2026, Chantier 27, lot lourd)** — nouvel endpoint `GET establishment/guests` (`GetGuestListAction`, pagination + filtres recherche/liste noire/VIP, isolation par établissement héritée de `BelongsToTenant`) ; écran `/guests` construit (`GuestListPage`), lien de menu ajouté (section « Relation client », sidebar établissement). Vérifié par 4 tests Pest (`GuestListApiTest` : isolation, pagination, recherche, filtre liste noire) et par navigateur réel. |
| **M24-É21** | **Le geste de création rapide de client était un échafaudage fictif, jamais fonctionnel.** `GuestCreateDialog`/`useCreateGuest`/`guest.schema.ts` ciblaient un endpoint `/guests` qui n'a jamais existé côté serveur (seul `establishment/guests` existe) — écart déjà repéré (commentaire dans `reservation-create-sheet.tsx`). En creusant pour le corriger : la dérive était plus profonde qu'un simple mauvais chemin. Les champs du formulaire (`locale`, `country_code` à 2 lettres, `vip` booléen, `notes`, `blacklisted`) ne correspondaient à **aucun** champ du contrat réel (`nationality` à 3 lettres, `vip_status` enum, `marketing_consent`/`data_processing_consent`, aucun champ `notes`) — même chose pour le type `CreateGuestInput`/`UpdateGuestInput`/`Guest` de `domain-types/guest.ts` (champs `type`, `document_number`, `loyalty_tier`… qui n'existent nulle part côté backend). `useUpdateGuest` n'avait même pas de contrepartie serveur : **aucune action, aucune route de modification de fiche client n'existe**, pas seulement un mauvais chemin | **Élevée** | ✅ **Fermé pour la création (24 août 2026, Chantier 27)** — l'ancien échafaudage (mort, jamais monté nulle part, confirmé par recherche exhaustive) supprimé plutôt que réparé au champ par champ. Nouveau `GuestCreateDialog`/`useCreateGuest` reconstruits contre le contrat réel (`CreateGuestPayload`, `establishment/guests`), champs alignés un à un sur `CreateGuestRequest.php`. **La modification de fiche reste hors périmètre** — voir M24-É22 (nouveau, non fermé). |
| **M24-É22** *(nouveau)* | **Aucune action, route ou validation de modification de fiche client n'existe côté serveur.** Une fois qu'un client est créé, rien ne permet de corriger une coquille ou de mettre à jour ses coordonnées — ni écran, ni endpoint. Trouvé en vérifiant M24-É21 | **Moyenne** | Consigné, non corrigé — construction d'une vraie Action + route + validation, hors périmètre du lot « liste manquante » |
| **M24-É23** *(nouveau, critique)* | **La fiche client plantait à chaque ouverture, pour tout utilisateur réel.** `guests/[id]/page.tsx` : `guest.data?.blacklists.find(...)` — `GuestResource.php` n'a **jamais** renvoyé de champ `blacklists` (tableau brut), seulement les champs dérivés `is_blacklisted`/`blacklist_reason`/`blacklist_since`. `blacklists` valait donc toujours `undefined`, et l'appel `.find()` levait une `TypeError` non rattrapée à chaque montage du composant — masqué depuis la fermeture de M24-É18 (21 août 2026) faute d'un lien réel menant vers cette page pour la déclencher en usage normal (M24-É20 la rendait orpheline) | **Critique** | ✅ **Fermé (24 août 2026, Chantier 27)** — `activeBlacklist` (dérivé du tableau fantôme) remplacé par les champs réels `is_blacklisted`/`blacklist_reason`, déjà correctement calculés côté serveur. Le champ `blacklists` retiré du type front `GuestDTO` (aucun autre consommateur, confirmé par recherche exhaustive) pour qu'un futur écran ne retombe pas dans le même piège. Vérifié par navigateur réel : la fiche s'ouvre sans erreur, avant et après un signalement/une levée de liste noire. |
| **M24-É24** *(nouveau)* | **`establishment/guests` (toutes les routes du module) n'est protégé par aucune vérification de permission RBAC** — seuls `auth:sanctum`/`ScopeToCurrentEstablishment`/`establishment.active` gardent le groupe de routes. Les permissions `ESTABLISHMENT_GUEST_READ`/`LIST`/`CREATE`/`UPDATE`/`BLACKLIST`/`LIFT_BLACKLIST`/`MERGE` existent bien dans le catalogue RBAC (attribuées par défaut à certains rôles établissement dans le seeder) mais ne sont vérifiées **nulle part** côté serveur pour ce module — tout utilisateur authentifié de l'établissement peut aujourd'hui lire, créer, signaler ou réhabiliter n'importe quelle fiche cliente, quel que soit son rôle réel | **Élevée** | Consigné, non corrigé — trouvé en vérifiant la matrice « droit refusé » requise par `/ecran` pour le nouvel écran liste : rien à gater puisqu'aucune vérification n'existe. Nécessite un arbitrage produit sur la granularité exacte avant d'ajouter `require.permission:...` sur chaque route (risque de casser des parcours existants si mal calibré) — signalé, non tranché seul (règle 2) |
| **M24-É19** | **Identifiants et jargon technique visibles à l'écran** — titre « Client {uuid.slice(0,8)}… », badges « Module 24 », « M25 + M26 » — violation directe de la règle « aucun élément technique visible » (`interfaces.md`) | **Élevée** | ✅ **Fermé (chantier 24, 21 août 2026)** — titre remplacé par le nom réel du client (nouvelle requête `client.guests.show()`), badges retirés |

**Ce qui est conforme, et directement réutilisable** : le **profil par établissement** existe déjà avec la bonne forme — nombre de séjours, revenu, valeur moyenne, durée moyenne, catégorie préférée, scores de propension, date du dernier séjour, et **unicité par couple client-établissement**. C'est exactement la structure que D-009 demande pour les données d'exploitation. Il manque à la fiche d'identité de descendre au même niveau. Existent également : contacts multiples, consentements datés, statut liste noire avec motif, auteur et date, événements émis.

---

## Zones ouvertes

**Q1 — Que devient la fiche d'un client externe non hébergé ?** Un client du spa ou du restaurant sans séjour ([M21-10](M21-spa-bien-etre.md#clientèle-externe)). *Ma recommandation : la même fiche, avec un indicateur distinguant résident et externe* — dupliquer le référentiel dupliquerait le dédoublonnage, la liste noire et le traitement RGPD.

**Q2 — Le score de propension est-il utile en V1 ?** Il suppose un volume d'historique que les premiers établissements n'auront pas. *Ma recommandation : le documenter, le construire en dernier* — un score calculé sur trois séjours n'a aucune valeur prédictive et discrédite la fonctionnalité.

**Q3 — Combien de temps conserve-t-on une fiche client sans séjour ?** Un client venu une fois il y a huit ans. La durée de conservation relève de M6, mais la **valeur métier** de la mémoire longue est réelle en hôtellerie. *Ma recommandation : conservation longue de l'historique, anonymisation des seuls champs identifiants à l'échéance* — on garde la mémoire statistique sans garder la personne.
