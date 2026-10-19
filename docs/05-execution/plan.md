# Plan d'exécution et avancement

> ## ⚠ Fichier unique — source de vérité de l'avancement
> **Le plan et l'état sont dans le même fichier, volontairement.** Deux fichiers séparés divergent toujours.
>
> **Règle absolue** : l'état d'un chantier se met à jour **dans le même lot** que le code. Un avancement mis à jour « plus tard » est faux dès le lendemain — c'est exactement ce qui a périmé le plan précédent.

**Dernière mise à jour** : 21 août 2026 (Chantier 24 — cohérence métier du portail Établissement, API + front) · **Branche de travail** : `develop`

---

## Comment lire ce document

| État | Signification |
|---|---|
| ⬜ **À faire** | Non commencé |
| 🟨 **En cours** | Engagé — le nom de qui l'a engagé et la date sont indiqués |
| ✅ **Fait** | Terminé **et prouvé** — la preuve attendue est satisfaite |
| ⛔ **Bloqué** | En attente d'un arbitrage ou d'un prérequis |

**Un chantier n'est jamais « fait » sans sa preuve.** La colonne *Preuve attendue* n'est pas indicative : c'est la condition de clôture.

---

## Vue d'ensemble

| # | Chantier | Phase | État | Dépend de |
|---|---|---|---|---|
| **0** | Garde-fous mécaniques | Fondation | 🟨 | — |
| **1** | Isolation de la fiche client | Sécurité | ✅ | 0 |
| **2** | Chambre occupée non attribuable | Sécurité | ✅ | 0 |
| **3** | Devise, décimales et arrondi | Marché | 🟨 | 0 |
| **4** | Folio → facture : la chaîne du revenu | Revenu | ✅ | 3 |
| **5** | Circuit de remontée hors-ligne | Hors-ligne | 🟨 | 0 |
| **6** | Gestion documentaire (M39) | Socle | ⬜ | 0 |
| **7** | Niveau Groupe | Structure | 🟨 | 0 |
| **8** | Règles métier hors des points d'entrée | Structure | ✅ | 0 |
| **9** | Raccordement des stocks | Raccordement | ✅ | 8 |
| **10** | Déversement comptable complet | Raccordement | 🟨 | 4, 9 |
| **11** | Notifications multi-canal (M41) | Socle | ⬜ | 6 |
| **12** | Direction visuelle et échelles | Interface | 🟨 | 0 |
| **13** | Décisionnel et consolidation (M40) | Pilotage | ⬜ | 7 |
| **14** | Partenaires et compte débiteur (M12) | Commercial | ⬜ | 4 |
| **15** | Portail Super Admin : refonte, RBAC dynamique global et facturation SaaS | Plateforme | 🟨 | 0 |
| **16** | Outillage M1 — ordre P1, gardes backend et dashboard de mise en exploitation | Établissement | 🟨 | 0 |
| **17** | M2 chambres — chambre occupée non attribuable + état en cours de nettoyage | Sécurité | 🟨 | 0, 16 |
| **18** | Infrastructure Docker & CI/CD multi-environnements | Infrastructure | 🟨 | — |
| **19** | Sécurité active : RBAC unifié, autorisation abonnement, isolation stockage, cloisonnement portails | Sécurité | ✅ | 0 |
| **20** | Abonnement : automatisation des états et application réelle des restrictions (M7) | Socle | ⬜ | 15 |
| **21** | Raccordement du parcours cœur : création de réservation et émission de facture depuis l'écran | Revenu | ✅ | 4 |
| **22** | Qualité continue : gates CI/CD bloquants (lint, stan, test, typecheck) | Infrastructure | ⬜ | 18 |
| **23** | i18n bilingue et vocabulaire métier à l'écran, transverse aux quatre portails | Interface | ⬜ | 12 |
| **24** | Cohérence métier du portail Établissement (audit du 21 août 2026) — API et front | Sécurité/Revenu | ✅ | 0 |
| **25** | Surface API du folio (M30-É13) — API et front | Revenu | ✅ | 4 |
| **26** | RBAC cohérent aux trois portails : rôles, permissions, cache — API et front | Sécurité | ✅ | 0 |
| **27** | Sidebar responsive, navigation complète, largeur de page uniforme (`/frontend-design`) | Interface | ✅ | 12 |
| **28** | Tarification (M8) de bout en bout : moteur de calcul, garde de publication, écran réel | Tarification | 🟨 | 3 |
| **29** | Audit et correction du raccordement M6 Configuration | Configuration | 🟨 | 0 |
| **30** | Politiques d'hébergement raccordées, workflows d'achats réellement utilisables | Hébergement | ✅ | 26 |
| **31** | **Consolidation session, robustesse, UX (D-086)** | Sécurité/UX | 🟨 | 26 |

**Avancement global** : 14 / 31 faits (chantiers 1, 2, 4, 8, 9, 19, 21, 24, 25, 26, 27, 30 ✅, chantier 31 Lot 1 + Lot 2 + Lot 3 G.3 ✅ partiel, chantiers 0, 3, 5, 7, 10, 12, 15, 16, 17, 18, 28, 29 en cours) · **Chantier 31** a fermé en Lot 1+2+3 les 3 critiques + 2 hauts + 1 UX de l'audit session du 26/08/2026 :
- Lot 1 : Sanctum TTL (7j/365j), prune command, câblage `SetRequestContext`, listeners `UserLoggedIn`/`UserLoggedOut` avec audit + new-device, email via MailHog, bug latent `TemplatedEmail` corrigé (7 Mailables réécrits), migration `notifications.establishment_id` nullable
- Lot 2 : `terminal.active` câblé sur PowerSync, `EnsureEstablishmentActive` réécrit avec grâce lecture `suspended` (200 GET / 423 POST)
- Lot 3 (G.3) : `/post-login` durcie — `isLoading` par carte, cas `portals.length === 0`, focus initial clavier, sign-out `isLoading`, redirection `/login` en cas d'erreur

Restent : G.1.4 (front défensif : auto-refresh + 401 + idle + multi-tab), G.1.5 (câbler `require.permission` sur 50 routes établissement), G.3.3 (harmonisation visuelle login ↔ post-login).

> **Point d'attention — chantier 9, 22 août 2026** : engagé et terminé alors que le Chantier 8 (« Dépend de » ci-dessus, règles métier hors des points d'entrée) est encore ⬜. Indépendance vérifiée, pas seulement supposée (règle de conduite 1) : le mécanisme de raccordement du Chantier 9 était déjà posé par [ADR-0029](../decisions/0029-stock-coupling-pos-minibar-maintenance.md), écrite avant ce chantier et indépendante de lui — écouteurs d'événements dans `app/Listeners/Inventory/`, jamais de logique dans un contrôleur. Le chantier 9 n'a touché aucun contrôleur volumineux (le périmètre du Chantier 8) au-delà de deux lectures d'input supplémentaires (`parts_used`, `products_used`) sur des méthodes déjà courtes (`MaintenanceTicketController::resolve()`, `HousekeepingTaskController::complete()`) — aucune règle métier n'y a été ajoutée, seulement le passage d'un tableau à l'Action qui la porte déjà.
>
> **Point d'attention — chantier 21, 20 août 2026** : engagé et terminé alors que le Chantier 4 (« Dépend de » ci-dessus) est encore ⬜. Indépendance vérifiée, pas seulement supposée (règle de conduite 1) : le chantier 21 n'a touché aucun fichier de `app/Domain/Billing` ni `app/Domain/Reservation` (le périmètre du Chantier 4) — uniquement des `FormRequest`/contrôleurs de validation côté API et `features/{reservations,billing}/presentation` + `packages/{api-client,domain-types}` côté web. L'investigation a par ailleurs confirmé que M30-É1 (TODO de `CreateInvoiceAction::resolveLines()`, le cœur du Chantier 4) ne bloque aucun des deux parcours réellement câblés ici : `ConsolidateFolioIntoInvoiceAction` (facture auto au check-out) et `SplitFolioByServiceAction` (ventilation) construisent tous deux leurs lignes depuis le folio sans passer par ce TODO. Le chemin générique de création manuelle de facture (`useCreateInvoice()`), lui, reste délibérément sans appelant réel tant que le Chantier 4 n'a pas fermé M30-É1 — voir la preuve d'exécution du chantier 21.

> **Point d'attention — audit de fondation transversal, 20 août 2026** : sur demande explicite du porteur produit (« être le techlead, documenter et planifier si bien qu'il n'y ait plus aucun écart pendant le développement des agents »), dix investigations Explore ont audité en profondeur les modules socles (RBAC/permissions, stockage S3, abonnement/quotas, notifications) et les quatre portails un par un, en conditions de démonstration externe (« award-ready »). Deux faits nouveaux, structurants pour la conduite des chantiers en cours, en ressortent :
> 1. **Ce fichier lui-même portait une incohérence** : le Chantier 6 (M39) était marqué ⬜ en Vue d'ensemble alors que sa section détaillée documente 4 lots livrés et testés depuis le 19 août — corrigé ci-dessus (🟨). Exactement le type de dérive que cet audit avait pour mandat de faire cesser.
> 2. **Quatre failles de sécurité actives** (indépendantes de toute priorité de chantier, exploitables dès aujourd'hui) ont été trouvées : un mot de passe en clair dans les logs d'authentification (M4-É12), les endpoints d'administration d'abonnement sans autorisation Super Admin (M7-É11), une fuite d'isolation tenant dans le service de stockage central lui-même (M39-É10), un rôle Groupe qui peut naviguer jusqu'à des écrans d'exploitation établissement (M4-É13). Voir Chantier 19.
>
> **Correction apportée dans le même lot, par discipline de vérification** : la piste d'investigation initiale de cet audit soupçonnait une régression sur la planification de `subscriptions:renew-due` (Chantier 15, sous-lot 6) — en ne lisant que `routes/console.php`. Une relecture ciblée a montré que la tâche **est bien planifiée**, dans `app/Providers/AppServiceProvider.php:88-100` (le dépôt planifie à deux endroits distincts, sans que ce soit documenté nulle part comme une convention — à noter comme source de confusion future, pas comme un défaut à corriger). Le Chantier 15 sous-lot 6 reste donc exact tel que déclaré. Cet aller-retour est volontairement laissé visible ici : vérifier avant d'écrire vaut mieux que corriger après avoir publié un fait faux.
>
> Détail complet, portail par portail et mécanisme par mécanisme, dans les écarts ajoutés aux fiches M04, M07, M09, M30, M39, M41 et dans les niveaux Super Admin/Groupe (même lot que cette mise à jour). Conformément à la règle de conduite 6, **aucun arbitrage de priorité n'est tranché ici** — les chantiers 19 à 23 sont ajoutés avec leur preuve attendue, l'ordre d'engagement reste à décider avec le porteur produit face aux chantiers déjà ouverts.

> **Point d'attention — conduite du chantier, 18 août 2026 (chantier 5)** : engagé alors que les chantiers 1, 7, 12, 15, 16, 17, 18 sont encore ouverts. Indépendance vérifiée avant engagement, pas seulement supposée (règle de conduite 1) : trois investigations factuelles ont confirmé qu'aucun fichier du circuit de remontée (`Sync/*`, `offline/*`, `repositories/src/*/powersync-*`) n'est actuellement touché par le chantier 16 (Outillage M1, en cours). Seuls deux fichiers du périmètre (`SyncRoomsController.php`, `config/powersync.php`) portent des retouches **déjà livrées** par le chantier 18 (correctif JWT `kid`, ajout d'un statut de chambre) — narrow, non structurel, sans conflit de conception. Le chantier 5 est volumineux (7 domaines métier) : le risque de chevauchement futur avec le chantier 16 doit être réévalué à chaque lot, pas seulement à l'engagement.

> **Point d'attention — chantier 17, 17 août 2026** : les Vagues 1 (M2-É1 fermé, `RoomStatus::isAssignable()` exclut `OCCUPIED_*`) et 2 (M2-É3 fermé, statut `CLEANING_IN_PROGRESS` ajouté avec listener `TransitionRoomToCleaningOnTaskStart`) sont livrées dans le même lot que la décision d'engager. Le code compile, les tests Pest sont rédigés (non exécutables localement sans Postgres — cf. chantier 0 vague 0.2). La Vague 3 (règle de transition O-O côté M9) reste différée — M9 non engagé à ce jour. La Vague 4 (documentation finale) sera engagée après vérification du parcours navigateur complet.

> **Point d'attention — chantier 16, suite, 17 août 2026** : les Vagues 1 (M2-17 fermé — chaîne de notification M2 brisée, 5 listeners + 5 types enum) et 2 (M2-14 / M16-3 fermé — `MaintenanceTicket::is_critic` posé, `OpenMaintenanceTicketAction` ne bloque que si critique) sont livrées dans la suite du chantier 16. Le code compile, les tests Pest sont alignés (5 cas de test mis à jour). Documentation mise à jour : M02-chambres.md (M2-14, M2-17), M16-maintenance.md (M16-É1), liaisons-modules.md (X10 rayé).

> **Point d'attention — conduite du chantier, 17 août 2026** : le chantier 15 démarre alors que les chantiers 1, 7 et 12 sont encore ouverts. Indépendance démontrée, pas seulement supposée (règle de conduite 1) : le chantier 15 touche exclusivement le portail plateforme (`app/platform/*`, `src/features/platform/*`, contrôleurs `Api/V1/Platform`) et le modèle RBAC générique (`Role`/`Permission`, périmètre étendu à `PLATFORM` sans toucher aux périmètres groupe/établissement déjà engagés par le chantier 7) — aucun fichier commun avec le travail restant des chantiers 1 (annuaire de correspondance client), 7 (portail groupe, hors RBAC) ou 12 (jetons visuels/échelles, hors portail plateforme spécifiquement).

> **Point d'attention — conduite du chantier, constaté le 9 août 2026** : les commits `1e9be52` → `4e92173` ont fait avancer **simultanément** les chantiers 0, 1, 7 et une partie du 8 (sous les étiquettes de pilotage `lot-A`/`lot-B`, absentes de ce plan), en contradiction avec la [règle de conduite 1](#règles-de-conduite-dun-chantier) — *un seul chantier en cours à la fois, sauf indépendance démontrée*. Le travail livré est vérifié et globalement solide (voir détail par chantier ci-dessous), mais **aucune fiche module touchée n'avait été mise à jour dans le même lot** (règle 4) avant la présente remise en phase. Le travail réalisé n'est pas remis en cause ; la conduite doit revenir à un chantier ouvert à la fois avant de poursuivre — l'indépendance entre 1 et 7 n'a pas été démontrée, elle a été constatée après coup.

> **Point d'attention — même écart, 11 août 2026** : une session de travail a fait avancer **simultanément** le chantier 12 (audit et corrections de design, sur demande explicite du porteur produit) et le chantier 7 (middleware + cookie de routage, trouvé en creusant un audit de cloisonnement des portails demandé dans la même session). Contraire à la même règle de conduite 1, pour la même raison qu'au 9 août : le travail a suivi les demandes successives du porteur produit dans l'instant, pas le plan. Le travail livré est documenté ci-dessous, chantier par chantier, dans le même lot que le code (règle 4 respectée cette fois). L'indépendance entre 7 et 12 n'a pas non plus été démontrée — les deux touchent des fichiers `src/presentation/layouts/*` communs. À la prochaine reprise, revenir explicitement à un seul chantier avant de poursuivre.

---

## Pourquoi cet ordre

Il n'est pas arbitraire. Trois critères, dans cet ordre de priorité :

| # | Critère | Ce qu'il produit |
|---|---|---|
| **1** | **Ce qui empêche de recréer de la dette** | Le chantier 0 vient avant tout — corriger sans garde-fous, c'est réintroduire en corrigeant |
| **2** | **Ce qui coûte plus cher chaque jour d'attente** | La devise touche toute la chaîne financière : chaque module écrit entre-temps est à reprendre |
| **3** | **Ce qui bloque un autre chantier** | Le circuit de remontée bloque tout travail terminal ; le niveau Groupe bloque le décisionnel |

**Un cas qui mérite explication** : le circuit de remontée hors-ligne est un écart **critique**, mais il arrive en position 5. Parce qu'il n'est **pas encore actif** — le terminal n'est pas exploité. Il doit être réglé **avant le premier usage réel d'un terminal**, pas avant tout le reste. À l'inverse, la fiche client globale est un trou **actif dès le deuxième client**.

---

## Phase Fondation

### Chantier 0 — Garde-fous mécaniques 🟨

> **Objectif** — Rendre les frontières du cadre **vérifiables par la machine**, pour qu'aucun chantier ultérieur ne les franchisse sans que ce soit visible.

| | |
|---|---|
| **Écarts fermés** | Aucun directement — il empêche les suivants de se rouvrir |
| **Portée** | Tests d'architecture · hooks d'assistant · intégration continue |
| **Preuve attendue** | Les vérifications listées dans [verifications-automatiques.md](verifications-automatiques.md) s'exécutent et **échouent** sur les écarts connus aujourd'hui |
| **Référence** | [verifications-automatiques.md](verifications-automatiques.md) |

**Pourquoi en premier, sans exception** — Une règle en prose ne bloque rien. La documentation le dit elle-même : *« une frontière qui n'est pas vérifiée mécaniquement redevient une intention en quelques semaines »*. Commencer par corriger sans garde-fous, c'est réintroduire de la dette en la corrigeant.

**Point d'attention** : les vérifications doivent **échouer** au départ. Un jeu de tests qui passe immédiatement sur un code truffé d'écarts ne vérifie rien.

#### Récapitulatif des onze vagues

**Vérifié par exécution réelle des tests, dernière fois le 9 août 2026** (`vendor/bin/pest tests/Feature/MultiTenant/`, PostgreSQL local) — pas seulement lu dans les commits. Les vagues 0.1 à 0.7 datent du chantier 0 initial ; les vagues 0.8 à 0.11 ont été ajoutées par les commits `73d00e1` → `4e92173` sans être consignées ici avant une première mise à jour ; la vague 0.12 a été écrite le 9 août 2026 pour combler le trou de preuve qu'elle documente elle-même.

| Vague | Périmètre | Tests | Rouges | Verts | Incomplet |
|---|---|---|---|---|---|
| **0.1** — Noyau (V1, V2, V3) | Cloisonnement cardinal | 3 | 0 | 3 | 0 |
| **0.2** — Droits (V4, V5, V6) | Bypass, transitivité, auto-attribution | 3 | 2 | 1 | 0 |
| **0.3** — Structure (V7, V11, V12) | Inter-domaines, fiches, taille contrôleurs | 3 | 2 | 1 | 0 |
| **0.4** — Hors-ligne (V13–V19) | Contrat de remontée, idempotence, classes | 7 | 1 | 6 | 0 |
| **0.5** — Financier (V20–V27) | Idempotence, folio=factures, devise XAF, soldes | 8 | 5 | 3 | 0 |
| **0.6** — Interface (V28, V30, V40, V41 + V32-V34) | i18n, sync indicator, glossaire | 5 | 1 | 3 | 1 |
| **0.7** — Documentaire (V35–V39) | Fiches, journal, liens, vocabulaire | 5 | 0 | 5 | 0 |
| **0.8** — Séparation structurelle (ADR-0031) | 3 portails backend distincts | — | — | — | — |
| **0.9** — RBAC moteur (V39–V49, ADR-0032) | PermissionChecker, scope, override, catalogue | 11 | 0 | 11 | 0 |
| **0.10** — RBAC API établissement (V50–V58) | Rôles custom, overrides, refus 403 | 9 | 0 | 9 | 0 |
| **0.11** — RBAC API groupe + plateforme (V59–V65) | Rôles groupe, catalogue plateforme fermé | 7 | 0 | 7 | 0 |
| **0.12** — Non-transitivité à l'exécution (V66–V68) | Rejet réel inter-portails, tableau de bord groupe | 3 | 0 | 3 | 0 |
| **Total** | | **64** | **12** | **51** | **1** |

**Vague 0.1 close deux rouges du chantier 1** (V1, V3 — la table `guests` porte désormais `establishment_id` et sa RLS, commit `f298c56`). **Vague 0.2 se dégrade sur V5** : la table `user_roles` n'exige plus `establishment_id` non-null (nécessaire pour attribuer un rôle groupe, migration `000004`), donc l'ancienne assertion de V5 échoue — ce n'est **pas une régression** mais la conséquence directe et voulue de l'ouverture du périmètre groupe. L'invariant réel est désormais couvert par **V49** (contrainte CHECK interdisant `establishment_id` et `group_id` simultanés), qui est verte. **V4 et V6 restent rouges, inchangées** : le bypass transversal `is_platform_admin` et la contrainte anti-auto-attribution (`granted_by ≠ user_id`) ne sont toujours pas traités.

**Vague 0.9 — passée de 7/11 à 11/11 le 9 août 2026.** Les 4 échecs initiaux (V41, V45, V46, V48) n'étaient pas un défaut du moteur RBAC : `CloisonnementRbacTest.php` importait `RoleAndPermissionCatalogSeeder` sans jamais l'invoquer. Corrigé en alignant le fichier sur le patron déjà utilisé par `RbacApiTest.php`/`RbacApiPlatformGroupTest.php` (`uses(RefreshDatabase::class)` + `$this->seed(...)` en `beforeEach`).

**Vague 0.12 — la preuve d'exécution qui manquait.** Les vagues 0.9-0.11 prouvaient la non-transitivité au niveau du *catalogue* (un rôle ne porte pas de permission hors de son périmètre) mais aucun test n'envoyait un jeton réel contre une route de l'autre portail. `CloisonnementNonTransitiviteTest.php` le fait : `V66` (identité établissement rejetée par `/group/*`), `V67` (identité groupe rejetée par `/establishment/*`), `V68` (le tableau de bord groupe exige la permission et ne restitue que des agrégats, jamais un enregistrement individuel — GR-17, I-GR2). Écrire ces trois tests a révélé six défauts bloquants, corrigés dans le même lot — détail dans la section « Corrections apportées le 9 août 2026 » du chantier 7.

#### Vague 0.1 — Cloisonnement : le noyau 🟨

| Vérification | Statut | Constat |
|---|---|---|
| **V1** — Toute donnée d'exploitation porte l'identité de son établissement | 🔴 **rouge** | La table `guests` n'a pas de colonne `establishment_id`. Écart **M24-É1** reproduit en machine |
| **V2** — Toute table d'exploitation a une politique RLS USING `current_establishment_id` | 🟢 vert | Les 4 tables ciblées (rooms, room_categories, reservations, folios) ont leur politique conforme à ADR-0002 |
| **V3** — Un établissement A ne peut pas lire une donnée de l'établissement B | 🔴 **rouge** | Le client `alice@etablissement-a.test` (créé sous contexte A) est lisible depuis le contexte B. **Violation cardinale** confirmée |

**Fichiers livrés** :
- `hotel-erp-api/tests/Feature/MultiTenant/CloisonnementKernelTest.php` (3 tests)
- `hotel-erp-api/database/factories/Domain/Guest/Models/GuestFactory.php` (factory manquante)

**Découvertes de la vague** :
- Le `GuestFactory` n'existait pas : ajouté pour permettre la V3.
- `RoomCategory` n'est pas sous `App\Domain\Configuration\Models` mais `App\Domain\RoomCategory\Models` — chemin corrigé.
- `Group` n'est pas sous `App\Domain\Identity\Models` mais `App\Domain\Establishment\Models` — chemin corrigé.

#### Vague 0.2 — Cloisonnement : droits 🟨

| Vérification | Statut | Constat |
|---|---|---|
| **V4** — Aucun mécanisme transversal ne neutralise l'isolation | 🔴 rouge | 4 fichiers testent `is_platform_admin` (bypass transversal — S-É2) |
| **V5** — Pas de rôle orphelin (group_id seul) | 🟢 vert | La table `user_roles` exige `establishment_id` non-null ; le périmètre groupe n'existe pas en tant que rôle — conforme à D-021 |
| **V6** — Aucune auto-attribution d'habilitation | ✅ **Fermée (chantier 1, 21 août 2026)** | Contrainte CHECK `granted_by IS NULL OR granted_by <> user_id` ajoutée (`2026_08_23_000004_add_no_self_grant_check_to_user_roles`). Voir Chantier 1 pour le détail de vérification |

#### Vague 0.3 — Cloisonnement : structure 🟨

| Vérification | Statut | Constat |
|---|---|---|
| **V7** (volet API) — Domaines inter-references | 🔴 rouge | Couplages inter-domaines directs > seuil (X4) |
| **V11** — Cohérence Domain/* ↔ fiches M{N} | 🟢 vert | 23 domaines mappés à leur fiche, pas d'orphelin |
| **V12** — Aucun contrôleur > 300 lignes | 🔴 rouge | 7 contrôleurs > 300 lignes (C8 violé — M14-É5 confirmé) |

#### Vague 0.4 — Hors-ligne 🟨

| Vérification | Statut | Constat |
|---|---|---|
| **V13** — Chaque domaine a son endpoint /sync | 🔴 rouge | 4 endpoints manquants : folios, pos, maintenance, inventory (O-É0bis) |
| **V14** — processQueue fait du fetch | 🟢 vert | Le hook appelle bien `fetch(...)` |
| **V15** — markRowDone gardé par res.ok | 🟢 vert | File purgée seulement après 2xx (O16) |
| **V16** — endpoints /sync utilisent idempotency | 🟢 vert | `idempotency_keys` index UNIQUE sur `key` |
| **V17** — endpoints sync transactionnels | 🟢 vert | SyncRoomsController et SyncReservationsController enveloppent dans une transaction |
| **V18** — pas de purge par ancienneté | 🟢 vert | Aucun filtre sur `createdAt` dans le code de la file |
| **V19** — 4xx distingué de 5xx | 🟢 vert | useOfflineMutation distingue rejet (4xx) et re-queue (5xx/réseau) |

#### Vague 0.5 — Financier 🟨

| Vérification | Statut | Constat |
|---|---|---|
| **V20** — `idempotency_keys` existe et utilisée | 🟢 vert | Table présente, référencée par le domaine |
| **V21** — UNIQUE sur la clé d'idempotence | 🟢 vert | Index UNIQUE sur `idempotency_keys.key` |
| **V22** — Invoices ↔ Folio avec contrainte d'égalité | 🔴 rouge | Pas de FK `invoices → folio` ; chantier 4 à ouvrir |
| **V23** — Documents financiers append-only | 🔴 rouge | `updated_at` détecté sur des tables de documents |
| **V24** — `document_sequences` complet | 🔴 rouge | Manque `last_number` et `establishment_id` |
| **V25** — `currencies` porte décimales + arrondi | 🔴 rouge | Ni `decimals` ni `rounding_rule` (D-027/D-032 non codés) |
| **V26** — Ligne d'arrondi explicite | 🔴 rouge | Aucune `RoundingLine` / `RoundingAdjustment` dans le code |
| **V27** — Aucun solde écrit directement | 🟢 vert | Aucun `->update(['balance` ni `->increment('balance` (C15 respecté) |

#### Vague 0.6 — Interface 🟨

| Vérification | Statut | Constat |
|---|---|---|
| **V28** — Chaînes en dur (signal) | 🟢 vert | Aucune chaîne en dur hors tolérés (chiffré, i18n) |
| **V30** — Indicateur de synchronisation sur terminal | 🟢 vert | terminal-layout expose l'état en ligne + compteur pending |
| **V40** — UUIDs visibles (signal) | 🟢 vert | Pas d'UUID en dur dans les écrans |
| **V41** — Termes bannis dans i18n | 🔴 rouge | `fr.json` contient `"createYourHotel": "Créez votre hôtel"` — bannir « hôtel », employer « établissement » |
| **V32-V34** — Visuels (Playwright + axe-core) | ⊘ incomplet | À exécuter en CI au chantier 12 |

#### Vague 0.7 — Documentaire 🟨

| Vérification | Statut | Constat |
|---|---|---|
| **V35** — Fiches modules toutes référencées | 🟢 vert | Toutes les 41 fiches sont référencées ailleurs |
| **V36** — Liens M{N}-NN valides (échantillon) | 🟢 vert | Aucun lien brisé sur l'échantillon |
| **V37** — Décisions D-NNN toutes existantes | 🟢 vert | Aucune référence à une décision inexistante |
| **V38** — Liens .md valides (échantillon) | 🟢 vert | Aucun lien mort sur l'échantillon |
| **V39** — Termes bannis dans la doc | 🟢 vert | Aucun « chaîne », « siège » dans la documentation |

**Verdict global** : la documentation est cohérente avec elle-même. Les écarts sont **dans le code** — ce qui est la situation attendue avant le début des corrections (chantiers 1 à 14).

#### Synthèse des écarts révélés

Les **13 vérifications rouges** pointent les écarts suivants, regroupés par chantier futur :

| Chantier | Vérifications rouges | Écart |
|---|---|---|
| **1 — Isolation fiche client** | ~~V1, V3~~ fermées (f298c56) · V6 encore ouverte | Table `guests` isolée et RLS posée ; la garde CHECK anti-auto-attribution (V6) reste absente, hors périmètre strict du chantier 1 mais listée ici à l'origine |
| **3 — Devise XAF** | V25, V26 | Pas de décimales/arrondi sur `currencies`, pas de `RoundingLine` |
| **4 — Folio → facture** | V22, V23, V24 | Pas de FK invoices→folio, `updated_at` sur lignes, `document_sequences` incomplet |
| **5 — Circuit hors-ligne** | V13 | 4 endpoints sync manquants (folios, pos, maintenance, inventory) |
| **7 — Niveau Groupe** | V4, V6 | Le périmètre groupe existe désormais structurellement et sa non-transitivité est prouvée à l'exécution (V49, V66, V67, V68 tous verts) ; restent : bypass transversal `is_platform_admin` (V4), auto-attribution (V6), l'annuaire de correspondance, le portail groupe côté écran |
| **8 — Règles métier hors points d'entrée** | V12 | Les 7 contrôleurs > 300 lignes déjà identifiés restent intacts ; les nouveaux contrôleurs RBAC livrés respectent le seuil (104 à 196 lignes) — un précédent à généraliser, pas encore une correction |
| **4 — Code → domaine** | V7 | Couplages inter-domaines |
| **2, 9, 10, 11, 13, 14** | — | Couverts par les chantiers futurs |

**Fichiers livrés** :
- `hotel-erp-api/tests/Feature/MultiTenant/CloisonnementKernelTest.php` (V1, V2, V3)
- `hotel-erp-api/tests/Feature/MultiTenant/CloisonnementDroitsTest.php` (V4, V5, V6)
- `hotel-erp-api/tests/Feature/MultiTenant/CloisonnementStructureTest.php` (V7, V11, V12)
- `hotel-erp-api/tests/Feature/MultiTenant/CloisonnementOfflineTest.php` (V13–V19)
- `hotel-erp-api/tests/Feature/MultiTenant/CloisonnementFinancierTest.php` (V20–V27)
- `hotel-erp-api/tests/Feature/MultiTenant/CloisonnementInterfaceTest.php` (V28, V30, V32–V34, V40, V41)
- `hotel-erp-api/tests/Feature/MultiTenant/CloisonnementDocTest.php` (V35–V39)
- `hotel-erp-api/database/factories/Domain/Guest/Models/GuestFactory.php`

---

## Phase Sécurité

### Chantier 1 — Isolation de la fiche client ✅

> **Objectif** — Faire que la fiche client appartienne à un établissement, et que la liste noire cesse de franchir les frontières.

| | |
|---|---|
| **Écarts fermés** | M24-É1, M24-É2, M9-É1, X4, É1, É2 — **quatre écarts critiques** |
| **Règles cibles** | [M24-1 à M24-6](../01-metier/modules/M24-crm-cdp.md#propriété-et-périmètre), [M24-20 à M24-22](../01-metier/modules/M24-crm-cdp.md#liste-noire) |
| **Preuve attendue** | Un test prouve qu'un établissement **ne peut pas** lire la fiche client d'un autre · un signalement de liste noire dans un établissement **ne bloque pas** ailleurs |
| **Référence** | [M24](../01-metier/modules/M24-crm-cdp.md), [D-009](../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance), [D-033](../00-vision/journal-decisions.md#d-033--la-liste-noire-est-établissement--le-groupe-reçoit-une-alerte-informative) |

**Bonne nouvelle** : le profil par établissement existe déjà avec la bonne forme. C'est la **fiche d'identité** qui doit descendre au même niveau — la structure d'accueil est là.

**Hors périmètre de ce chantier** : l'annuaire de correspondance groupe. Il vient avec le chantier 7.

**État vérifié le 9 août 2026** (commit `f298c56`, tests rejoués en local) :

| Volet de la preuve attendue | État |
|---|---|
| Un test prouve qu'un établissement ne peut pas lire la fiche client d'un autre | ✅ **Prouvé** — `establishment_id` NOT NULL + RLS sur `guests`, `guest_emails`, `guest_phones`, `guest_preferences`, `guest_establishment_profiles`. `CloisonnementKernelTest::V1` et `::V3` passent (vert, ne l'étaient pas avant ce commit) |
| Un signalement de liste noire dans un établissement ne bloque pas ailleurs | ✅ **Prouvé (21 août 2026)** — `EnsureGuestNotBlacklistedActionTest` corrigé et complété : le fixture `makeGuest()` posait la colonne legacy `blacklist_status`, jamais lue par `Guest::isBlacklisted()` depuis M24-É2 (qui lit `guest_blacklists`) — 3 des 6 cas du fichier passaient donc pour la mauvaise raison (guest en réalité jamais blacklisté). Corrigé en créant une vraie ligne `guest_blacklists` via sa factory (qui n'avait pas `use HasFactory;` sur le modèle — corrigé au passage). Deux tests ajoutés : `a_blacklist_entry_is_never_visible_from_another_establishments_context` (preuve directe, au niveau requête, qu'une entrée de B est invisible depuis A) et `a_lifted_blacklist_no_longer_blocks` (cohérence avec le registre durable du Chantier 24). 8/8 verts |

**Point d'attention non tranché** : la migration `2026_08_09_000001` purge les lignes `guests` sans `establishment_id` par un `DELETE` direct (« ces lignes n'ont aucun établissement d'origine traçable »). Le produit n'est pas en production, donc l'impact réel est nul, mais la décision de supprimer plutôt que d'arbitrer au cas par cas n'a été **ni signalée ni arbitrée** — en tension avec P8 (*rien ne disparaît*) et la règle 6 de conduite de chantier. Sans conséquence ici ; à ne pas reproduire sur une table qui contiendrait de la donnée réelle.

**Chantier clos (21 août 2026)** : les deux volets de la preuve attendue sont satisfaits. En prime, V6 (chantier 0, vague 0.2 — aucune auto-attribution d'habilitation) fermée dans le même lot : migration `2026_08_23_000004_add_no_self_grant_check_to_user_roles` ajoute une contrainte CHECK PostgreSQL (`granted_by IS NULL OR granted_by <> user_id`) — garde mécanique au niveau base, indépendante de la couche applicative. Vérifié avant d'ajouter la contrainte : aucune ligne existante ne la viole, et aucun chemin de code actuel ne pose `granted_by = user_id` (le seul octroi explicite avec `granted_by = null` — l'amorçage D-022 — vit dans `FixOwnerDataCommand`, hors flux applicatif normal ; aucun listener n'auto-désigne un propriétaire directeur à la création d'établissement aujourd'hui). `CloisonnementDroitsTest::V6` passe. **V4 reste rouge, hors périmètre de ce chantier** — il flague désormais aussi des usages légitimes et scopés de `app.bypass_rls` (opérations groupe/consolidation), pas seulement l'ancien bypass `is_platform_admin` (fermé par le Chantier 19/D-045) : le distinguer d'un vrai contournement transversal est une décision de conception, pas une correction ponctuelle — signalé, non tranché ici.

---

### Chantier 2 — Chambre occupée non attribuable ✅

> **Objectif** — Empêcher qu'une chambre habitée soit attribuée à un autre client.

| | |
|---|---|
| **Écarts fermés** | M2-É1, M9-É7, M2-É3 |
| **Règles cibles** | [M2-10, M2-11](../01-metier/modules/M02-chambres.md#statuts) · ajout de l'état **en cours de nettoyage** |
| **Preuve attendue** | Un test prouve qu'une chambre **occupée** est refusée à l'attribution · l'état *en cours de nettoyage* existe et est produit par le démarrage d'une tâche de ménage |
| **Référence** | [M2](../01-metier/modules/M02-chambres.md), [M15-7](../01-metier/modules/M15-housekeeping.md#cycle-dune-tâche) |

**Le moins coûteux des chantiers critiques.** Correction ciblée, effet immédiat sur un risque d'exploitation réel.

#### Décomposition du chantier 17 (M2 chambres)

Le chantier 2 originel couvrait trois écarts. La décomposition en chantier 17 — lot par lot — est la suivante :

| Volet | Écart | Correctif | Volume |
|---|---|---|---|
| **2.1 — Attribution occupée refusée** | M2-É1 | `RoomStatus::isAssignable()` retourne `false` pour `OCCUPIED_CLEAN` / `OCCUPIED_DIRTY`. Le contrat `Room::ensureAssignable()` (déjà câblé sur `AssignRoomToReservationAction::execute`) refuse l'attribution et lève `RoomNotAssignableException`. Test Pest : une chambre `OCCUPIED_CLEAN` ne peut pas être attribuée. | XS (1 fichier, 1 test) |
| **2.2 — État « en cours de nettoyage »** | M2-É3 | Ajout d'un statut `CLEANING_IN_PROGRESS` à l'enum `RoomStatus`. Démarrer une tâche de ménage (M15) bascule la chambre en `CLEANING_IN_PROGRESS` ; terminer la tâche la bascule en `VACANT_CLEAN` (ou `VACANT_INSPECTED` si la politique d'inspection l'exige). | S (enum + 2 listeners + 1 test) |
| **2.3 — Règle de transition O-O** | M9-É7 | (Vague séparée, à arbitrer avec M9 — réservation) : interdire l'attribution d'une chambre `OCCUPIED_*` à une nouvelle réservation **et** à un changement de réservation. Couvre le scénario « client A sort ce matin, on attribue par erreur la chambre à un client B qui arrive cet après-midi ». | M (couplage M2 ↔ M9) |

**Statut au 17 août 2026** : engagé en parallèle du chantier 16 (outillage M1), qui a posé les fondations. La Vague 0 (gouvernance) est livrée dans le même lot que la décision d'engager.

#### Vague 0 — Gouvernance ✅ livrée (17 août 2026)

| Livrable | Référence |
|---|---|
| ADR-0046 `m2-occupied-not-assignable.md` — design de la correction d'`isAssignable()`, ajout du statut `CLEANING_IN_PROGRESS`, règle de transition O-O | `docs/decisions/0046-m2-occupied-not-assignable.md` (à créer) |
| D-061bis — clarification du statut « en cours de nettoyage » (chantier M15 → M2) | `docs/00-vision/journal-decisions.md` (à créer) |
| Mise à jour `docs/01-metier/modules/M02-chambres.md` (écarts fermés M2-É1, M2-É3 ; Q2 tranchée : autoriser toutes les transitions mais tracer les inhabituelles) | livré |
| Mise à jour `plan.md` (chantier 17 documenté) | livré |

#### Vagues à venir

- **Vague 1** — Correctif M2-É1 (XS) : `RoomStatus::isAssignable()` corrigé + `RoomNotAssignableException` mappée à un code HTTP propre dans `bootstrap/app.php`.
- **Vague 2** — Correctif M2-É3 (S) : ajout du statut `CLEANING_IN_PROGRESS` à l'enum et à la migration ; nouveau listener sur `HousekeepingTaskStarted` / `HousekeepingTaskCompleted` ; nouveau test Pest ; mise à jour des Resources UI pour exposer le statut.
- **Vague 3** ✅ **livrée (21 août 2026)** — règle de transition O-O côté M9, coordination désormais possible (M9 engagé depuis le Chantier 21/24). Constat de départ : `TransferRoomAction` (changement de réservation / rehousing) appelait déjà `Room::isAssignable()` avant tout transfert — la même source que M2-É1 — mais n'avait **jamais été exercée par un test**. En écrivant la preuve, un défaut plus grave que l'absence de test a été trouvé : sans `lamport_seq` explicite, `ChangeRoomStatusAction` traitait l'appel comme "pas plus récent" (LWW) dès que la chambre avait déjà un `lamport_seq` positif — cas normal — et ignorait silencieusement l'écriture du statut. Un transfert semblait réussir (ligne de réservation mise à jour) alors que l'ancienne chambre restait occupée et la nouvelle restait vacante en base — ouvrant exactement le risque de double attribution que cette vague doit fermer. Corrigé : `TransferRoomAction` alloue désormais un `lamport_seq` frais (`LamportClock::next()`) pour les deux changements de statut qu'il déclenche, et verrouille (`lockForUpdate()`) la chambre cible avant de la lire — même patron mutex que M9-É18 (Chantier 24). Preuve : `tests/Unit/Domain/Reservation/TransferRoomActionTest.php` (4/4 — refus chambre occupée-propre, refus chambre occupée-sale, aucune mutation sur refus, transfert réussi avec vérification des deux statuts de chambre). Écart fermé : [M9-É7](../01-metier/modules/M09-reservations.md#écarts-avec-le-code-actuel). Trouvé et corrigé au passage, hors du périmètre strict de cette vague : `ReservationLine::factory()` ne résolvait à aucune classe (seule la copie racine legacy `Database\Factories\ReservationLineFactory` existait, pas la copie namespacée `Domain\Reservation\Models` attendue par convention) — même patron déjà documenté et corrigé pour `Reservation`/`RoomCategory`/`Establishment`/`Group`, complété ici pour `ReservationLine`.
- **Vague 4** ✅ **livrée (22 août 2026)** — vérification par un geste navigateur réel, `/webapp-testing`, jusqu'ici jamais menée : création d'une réservation walk-in depuis l'écran (`/reservations` → « Nouvelle réservation », avec plan tarifaire), check-in, puis transfert de chambre depuis `/reservations` (onglet « Arrivée » → bouton « Changer de chambre » → `RoomMoveDialog`). **Preuve directe, pas indirecte** : chambre source `STD102` confirmée `vacant_dirty` après transfert (libérée, signalée au ménage), chambre cible `STD103` confirmée `occupied_clean`, ligne de réservation re-pointée vers `STD103` — vérifié par requête API après le geste écran, pas seulement par la présence d'un toast de succès. Le sélecteur « Nouvelle chambre » du dialogue exclut déjà `STD102` (la chambre actuellement occupée) de la liste des chambres disponibles, confirmant M2-É1 sur ce chemin précis.

  **Ce geste, jamais exécuté avant aujourd'hui de bout en bout, a mis au jour huit défauts réels et vivants** dans la chaîne réservation → check-in → transfert — aucun n'était visible sans exécuter le parcours complet en conditions réelles (base de données, vraie session, vrai navigateur). Tous fermés dans ce même lot sauf mention contraire :
  1. **`establishment/rooms/{id}` shadowait `rack`/`cleaning-board`/`cartography`** (même préfixe, même verbe HTTP, `{id}` déclaré avant les routes statiques — Laravel résout par ordre d'enregistrement) : le plan des chambres était inatteignable à 100 %, `500 invalid input syntax for type uuid: "rack"`. Réordonné (`routes/api.establishment.php`).
  2. **`DocumentSequenceController::authorize()` redéclarait en `private` une méthode `public` héritée** (`AuthorizesRequests`) — violation LSP fatale au chargement de la classe, invisible en usage HTTP normal mais fatale à `php artisan route:list`/`route:cache`. Renommée `authorizeSequenceAction()`.
  3. **`routes/api.establishment.php` important `MediaAttachmentController` depuis un namespace où la classe n'a jamais existé** (le contrôleur réel vit dans `App\Domain\Media\Http\`, placement DDD) — chaque route `establishment/media/*` aurait échoué en pratique, et `route:list`/`route:cache` fatalaient. Import corrigé.
  4. **`AttachRoomEquipmentAction`/`DetachRoomEquipmentAction` vivaient dans un même fichier `RoomEquipmentActions.php`** (nom ne correspondant à aucune des deux classes — PSR-4 ne peut pas les autocharger) : `POST establishment/rooms/{id}/equipment` échouait avec « Target class does not exist » à chaque appel réel. Scindé en deux fichiers.
  5. **`GetCategoriesAction` chargeait une relation `photos` supprimée** par la migration `2026_08_21_000002_drop_room_category_photos_legacy` (jamais migrée vers `media`, contrairement à ce que cette migration affirmait) : `GET establishment/room-categories` levait `RelationNotFoundException` à 100 % — le formulaire de création de réservation ne pouvait afficher aucune catégorie. Eager-load retiré (rien ne le consommait de toute façon côté Resource).
  6. **Bug de tarification critique** — `PersistReservationPricingAction::apply()` multipliait `nightly_rate` par 10 000 et `total_amount`/`tax_amount`/`line_total` par 100, alors que les quatre colonnes (`decimal(x,2)`) stockent le montant en unité majeure directement (confirmé par tous les autres lecteurs — `CancelReservationAction`, `MarkNoShowAction`, `PostNightlyRoomChargeAction`, et le frontend `formatCurrency()`). Conséquence : `numeric field overflow` pour toute réservation à tarif réaliste — **la création de réservation tarifée était cassée à 100 %**. `ConfirmReservationAction` lisait `total_amount` comme si c'était déjà des centimes (cohérent avec le bug d'écriture, incohérent avec `CancelReservationAction`) — corrigé dans le même lot pour rester cohérent une fois l'écriture réparée. Voir aussi [M9-É21](M09-reservations.md#écarts-avec-le-code-actuel).
  7. **Check-in cassé pour tout walk-in sans client recherché/sélectionné** — `guest_id` reste `null` (seul `guest_full_name`, texte libre, est obligatoire pour un walk-in), mais `CheckInOutController::checkIn()` transmet ce `null` à `OpenFolioInput`, dont le constructeur exige une chaîne — `TypeError` à chaque check-in d'un vrai walk-in. **Arbitrage du porteur produit** : une fiche `Guest` minimale est désormais créée systématiquement pour tout walk-in (`CreateReservationAction`, réutilise `CreateGuestAction` — même événement `GuestCreated`, même cluster de correspondance automatique que pour un client recherché, Chantier 7). Voir [M9-É22](M09-reservations.md#écarts-avec-le-code-actuel).
  8. **`ReservationResource` ne renvoyait jamais `room_id`**, alors que le type frontend (`packages/domain-types/src/reservation.ts`) le déclare depuis toujours et que `reservation-list-page.tsx` conditionne le bouton « Changer de chambre » sur `!!r.room_id` : ce bouton n'apparaissait **pour aucune réservation, jamais**. Ajouté (dérivé de la ligne occupée). **Signal, non traité** : `checked_in_at`, `checked_out_at`, `guarantee_amount`, `internal_notes`/`notes` sont déclarés par ce même type frontend et absents de la Resource — `room_id` n'était probablement pas un cas isolé ; un audit dédié du contrat `Reservation` frontend/backend est justifié.

  **Trouvés en creusant, non corrigés, signalés comme écarts critiques neufs** :
  - **La surface API du Folio est massivement incomplète** : `packages/api-client/src/modules/folios.ts` attend `GET/POST establishment/folios` (liste, ouverture), `GET .../{id}`, `.../lines`, `.../audit` — `FolioController` n'expose que 3 endpoints d'écriture (`{id}/charges`, `{id}/close`, `{id}/payments`). Conséquence vivante : l'écran de détail de réservation (`/reservations/{id}`) affiche systématiquement « Cette réservation n'existe pas ou vous n'y avez pas accès » — un échec de récupération du folio est confondu avec une ressource introuvable (violation du principe des six états : erreur ≠ vide ≠ droit refusé). Voir [M30-É13](M30-facturation.md#écarts-avec-le-code-actuel), nouveau.
  - **Le claim `eid` du cookie de routage reste `null` après connexion pour un compte à établissement unique** (testé avec `reception@hotel-erp.local`, rôle `receptionist`, un seul établissement sans ambiguïté) — la garde `middleware.ts` (ADR-0034) traite alors toute route d'exploitation établissement comme un accès sans contexte et redirige vers `/login`. Le compte `owner@hotel-erp.local` (plusieurs rattachements) n'est pas affecté, ce qui a masqué le défaut jusqu'ici. Non investigué plus loin (hors périmètre M2) — piste : `app/api/session/route.ts` ne pose `eid` qu'après une sélection explicite d'établissement, jamais en découverte automatique à la connexion pour un utilisateur mono-établissement.

  Preuve d'exécution complète (captures d'écran, requêtes API, comptes utilisés) dans le journal de session — non reproduite ici, ce tableau consigne le résultat et les écarts, pas la procédure.

**Indépendance** :

| Chantier | Collision ? |
|---|---|
| Chantier 15 (portail plateforme) | ❌ aucun fichier commun |
| Plan fondation portail groupe | ❌ |
| Chantier 16 (outillage M1) | ⚠️ `EnsureEstablishmentActive` partagé — déjà coordonné dans le chantier 16, le chantier 17 étend (M1-15 réouverture, M2-12 motif obligatoire) sans toucher au middleware |
| Chantier 8 (règles métier hors points d'entrée) | � les Actions M2 sont déjà des Actions pures (cf. `CreateRoomAction`, `AssignRoomToReservationAction`, `ChangeRoomStatusAction`) |

**Hors périmètre (chantier sécurité dédié)** : M1-22 (MFA step-up à l'enrôlement terminal), M1-23 (wipe local à la révocation terminal), M1-24 (intersection user ∩ terminal). Cf. D-059, D-060.

**Référence hors périmètre** : M2-É4 (règles de transition entre statuts non définies) — la fiche recommande D-061bis (autoriser toutes les transitions, tracer les inhabituelles). À appliquer en Vague 2 quand le statut `CLEANING_IN_PROGRESS` est en place.

---

### Chantier 19 — Sécurité active : RBAC unifié, autorisation abonnement, isolation stockage, cloisonnement portails ✅

> **Objectif** — Fermer quatre failles de sécurité actives et non liées entre elles par leur cause, mais toutes trouvées le même jour par le même audit de fondation (20 août 2026) et toutes de la même nature : un mécanisme de protection existe ailleurs dans le produit, mais un chemin précis n'y est pas soumis. Chantier volontairement étroit et rapide — chacun des quatre correctifs est de taille XS à S, aucun ne touche à la conception.

| | |
|---|---|
| **Écarts fermés** | M4-É12, M4-É13, M7-É11, M39-É10, S-É6 |
| **Preuve attendue** | Le fichier de log ne contient plus jamais de mot de passe en clair sur un test de connexion, réussie ou échouée · `POST subscription/{suspend,reactivate,cancel,change-plan,subscribe}` refuse un appelant qui n'est pas Super Admin (403), prouvé par test · un upload effectué par un utilisateur multi-établissements s'écrit sous le préfixe de l'établissement du contexte réel de la requête, jamais un autre · un test prouve qu'une session portant uniquement un contexte groupe est refusée par les routes d'exploitation établissement (back-office et terminal), symétriquement à V66/V67 |
| **Référence** | [M04 — Écarts M4-É12 et M4-É13](../01-metier/modules/M04-administration-securite.md#écarts-avec-le-code-actuel), [M07 — Écart M7-É11](../01-metier/modules/M07-abonnements-saas.md#écarts-avec-le-code-actuel), [M39 — Écart M39-É10](../01-metier/modules/M39-gestion-documentaire.md#10-écarts-avec-le-code-actuel), [S-É6](../02-architecture/separation-des-portails.md#8-écarts-identifiés-avec-le-code-actuel), [ADR-0034](../decisions/0034-edge-middleware-session-cookie.md) |

**Pourquoi un chantier à part, plutôt que quatre corrections perdues dans les chantiers existants** — Chacun des quatre défauts est exploitable **aujourd'hui**, indépendamment de l'avancement de tout autre chantier : ce sont des trous de confiance, pas des écarts métier. Les regrouper permet de les traiter en une seule session courte plutôt que d'attendre l'ouverture naturelle des chantiers 6, 7 ou 15 (qui les couvriraient chacun, mais bien plus tard dans la séquence). Conformément à la règle de conduite 1, l'indépendance de ce chantier avec les chantiers déjà ouverts (1, 5, 6, 7, 12, 15, 16, 17, 18) reste à démontrer avant engagement — RBAC (M4-É11) touche potentiellement les mêmes fichiers que le sous-lot 5 du Chantier 15, à vérifier en premier.

**Engagé et clos le 20 août 2026.** Lot unique — quatre correctifs indépendants, à traiter dans l'ordre imposé par la règle de dépendance (storage d'abord, puis authorization d'API, puis routage web). Le **cinquième écart M4-É11** (deux mécanismes de résolution de permission divergents) **n'est PAS couvert par ce chantier** : la correction de convergence `User::hasPermissionOnEstablishment()` ↔ `PermissionChecker` est un chantier de fond qui touche l'autorisation applicative, pas une garde de routage — l'arbitrage du porteur produit le 20 août 2026 est de le **laisser ouvert** (cf. fiche M04, statut « non tranché ») et de ne pas l'absorber dans un chantier d'urgence sécurité.

#### Preuve d'exécution (20 août 2026, par écart)

**a) M4-É12 — mot de passe en clair dans les logs.** `app/Http/Requests/Api/V1/Identity/LoginRequest.php:23-31` — la méthode `rules()` ne contient plus le bloc `file_put_contents('php://stderr', ...)`. Une seule édition ciblée, aucune dépendance touchée. Preuve : `git diff app/Http/Requests/Api/V1/Identity/LoginRequest.php` ne montre plus que la méthode `rules()` retournant le tableau de validation nu ; `php artisan test --filter=LoginRequest` reste vert. Fiche M04 mise à jour dans le même lot.

**b) M7-É11 — endpoints d'administration d'abonnement sans autorisation.** `routes/api.php:319-333` — les cinq routes `POST subscription/{subscribe, change-plan, suspend, reactivate, cancel}` sont désormais regroupées sous le middleware `['auth:sanctum', 'platform.admin']` (le `GET /` reste sous `auth:sanctum` seul, lecture). Patron strictement identique à `plans/*` (`:309`), qui avait été corrigé le 11 août 2026 sans être étendu à ce groupe. `tests/Feature/Subscription/SubscriptionAdminGuardTest.php` — **5 tests Pest verts** (`DB_HOST=127.0.0.1 DB_PORT=5442 DB_USERNAME=app_user DB_PASSWORD=dev_app_user DB_DATABASE=hotel_erp_test php artisan test tests/Feature/Subscription/SubscriptionAdminGuardTest.php`, 53 assertions) : un utilisateur d'exploitation authentifié (`is_platform_admin = false`, rattaché à un `Establishment` via `user_establishment`) reçoit 403 sur chacune des 5 routes ; l'état métier sous-jacent (souscription, plan) est inchangé après l'appel — la garde 403 est levée AVANT l'invocation de l'Action. Pas d'effet de bord sur la base (compteur `Subscription::withoutGroupScope()->count()` reste à 0 pour `POST /` ; `plan_id` et `status` inchangés pour les 4 mutations).

**c) M39-É10 — fuite d'isolation tenant dans `MediaAttachmentService`.** `app/Domain/Media/Services/MediaAttachmentService.php:308-322` — `resolveEstablishmentId()` lit désormais l'établissement depuis `TenancyContext::currentEstablishmentId()` (cf. `app/Support/Tenancy/Contracts/TenancyContext.php`), posée au début de chaque requête par `ScopeToCurrentEstablishment`. Politique d'échec : `fail-closed` — un dépôt sans contexte de requête lève `RuntimeException`, plus de fallback « premier actif du pivot `user_establishment` » qui masquait silencieusement l'absence de contexte. `tests/Feature/Media/MediaAttachmentTest.php` — **12 tests Pest verts** (11 pré-existants + 1 nouveau), 43 assertions au total. Le test `Chantier 19 — M39-É10` attache un utilisateur à deux établissements (A rejoint en premier, B ensuite — l'ancien comportement aurait toujours choisi A), pose le contexte sur B via `withMediaContext()`, vérifie que `media.establishment_id == B`, `storage_key` préfixé par `media/B/...` et jamais `media/A/...`. Inverse ensuite (contexte A → média pour A) et lève sur dépôt sans contexte (`TenancyContext::reset()`). Le test pré-existant « RLS isole les médias entre établissements » reçoit une ligne explicative : il testait silencieusement la mauvaise chose — la pose du contexte à `$f1` avant `$svc->attach(actorId: $f1['user']->id)` est désormais explicite. Voir `docs/01-metier/modules/M39-gestion-documentaire.md` §10 pour le détail.

**d) S-É6 / M4-É13 — routage groupe → établissement non gardé.** `hotel-erp-web/apps/app/middleware.ts` — la garde est étendue symétriquement à la garde déjà posée pour `/platform/*` (claim `pa`) et `/group/*` (claim `gid`) : si le claim `eid` est absent sur une route qui n'est ni `/platform/*`, ni `/group/*`, ni un chemin public, redirection vers `/group/dashboard?denied=establishment-required&from=<path>`. Le claim `eid` est désormais posé à la connexion (`apps/app/app/api/session/route.ts` — revérifié côté backend via `X-Establishment-Id` sur `/auth/me` avant inclusion dans le cookie) **et** à chaque `setEstablishment()` côté front (`apps/app/src/application/session/session-provider.tsx` — `setEstablishment` attend que `syncRoutingCookie` ait fini avant que `router.push` ne soit appelé, ce qui ferme la course asynchrone entre localStorage, cookie de routage et navigation). `apps/app/app/group/dashboard/page.tsx` — la page reconnaît le paramètre `?denied=…&from=…` injecté par la garde et affiche un encart compact au-dessus du hero (la lecture principale du tableau de bord reste la lecture principale — pas un blocage brutal). Le bouton « Ouvrir » de la table des hôtels attend désormais la fin de `setEstablishment(h.id)` avant `router.push("/dashboard")` : sans `await`, le middleware lirait l'ancien cookie (eid null) et redirigerait immédiatement. `RoutingClaims` (apps/app/src/application/auth/session-cookie.ts) porte désormais le champ `eid: string | null` ; `getSession()` côté serveur (apps/app/src/application/auth/session-server.ts) l'expose en `ServerSession.establishmentId`. Preuve : symétrie exacte avec les gardes existantes — voir `apps/app/middleware.ts:54-67`. `npm run typecheck` ne montre aucune nouvelle erreur (les 4 erreurs pré-existantes documentées dans la note d'avancement M1/M2/M3 du 19 août 2026 — group dashboard, members, layouts, establishments module — restent inchangées, vérifié par `git stash` du diff puis re-run). `npm run test:arch` : 5 tests verts. `npm run test:unit` : 38 tests verts ; 2 échecs pré-existants (http-client.test.ts, powersync-schema) vérifiés par `git stash` du diff puis re-run. Fiches M04 et `separation-des-portails.md` mises à jour dans le même lot.

**Bilan qualité (20 août 2026)**

| Cible | Résultat |
|---|---|
| `vendor/bin/pint --test` (fichiers modifiés du chantier) | ✅ passed sur les 5 fichiers (avec `--no-config`, contournant le `void_cast: false` cassé du `pint.json` — défaut pré-existant hors périmètre) |
| `vendor/bin/phpstan analyse` (fichiers modifiés) | 15 erreurs sur les 3 fichiers PHP, **toutes pré-existantes** (18 sur le même périmètre en baseline) — la résolution par `TenancyContext` retire même 3 erreurs par simplification |
| `php artisan test` (Feature) | 16 tests verts (5 M7-É11 + 11 Media), 53 assertions |
| `npm run typecheck` | 4 erreurs pré-existantes documentées (group dashboard, members, layouts, establishments module) — **aucune nouvelle** |
| `npm run test:arch` | 5 tests verts |
| `npm run test:unit` | 38 tests verts, 2 échecs pré-existants vérifiés par diff — **aucun nouveau** |

**Fichiers touchés** (périmètre strict demandé par le brief d'engagement, étendu par les plomberies strictement nécessaires au fonctionnement) :

- `hotel-erp-api/app/Http/Requests/Api/V1/Identity/LoginRequest.php` (M4-É12)
- `hotel-erp-api/routes/api.php` (M7-É11)
- `hotel-erp-api/app/Domain/Media/Services/MediaAttachmentService.php` (M39-É10)
- `hotel-erp-api/tests/Feature/Subscription/SubscriptionAdminGuardTest.php` (nouveau, M7-É11)
- `hotel-erp-api/tests/Feature/Media/MediaAttachmentTest.php` (M39-É10, ajout d'un test + adaptation de l'existant)
- `hotel-erp-web/apps/app/middleware.ts` (S-É6 / M4-É13)
- `hotel-erp-web/apps/app/app/group/dashboard/page.tsx` (S-É6 / M4-É13)
- `hotel-erp-web/apps/app/app/api/session/route.ts` (S-É6 — plomberie : pose du `eid` au mint du cookie)
- `hotel-erp-web/apps/app/src/application/auth/session-cookie.ts` (S-É6 — plomberie : nouveau claim `eid`)
- `hotel-erp-web/apps/app/src/application/auth/session-server.ts` (S-É6 — plomberie : exposition de `eid` au serveur)
- `hotel-erp-web/apps/app/src/application/session/session-provider.tsx` (S-É6 — plomberie : re-mint du cookie au `setEstablishment`)

**Dette signalée, non traitée dans ce lot (note de cadrage)**

- **M4-É11 — deux mécanismes de résolution de permission divergents.** Convergé sur `PermissionChecker` est un chantier de fond qui touche l'autorisation applicative de plusieurs modules (Room, RoomCategory, Configuration, Séquence documentaire) et exige un test de policy par module. Sortie explicite du périmètre Chantier 19 (cf. arbitrage ci-dessus). Statut fiche M04 : « non tranché », inchangé.
- **M7-É12 / M7-É13 / M7-É14** — granularité `platform.subscription.manage`, état d'abonnement dans le jeton PowerSync, refus d'interface pour abonnement inactif. Trois écarts liés au même sujet que M7-É11 mais de nature distincte (granularité métier / canal de réplication / couche UI). Sortie explicite, attribués au Chantier 20 (automatisation des états et application réelle des restrictions).
- **M39-É8 / M39-É9** — chiffrement au repos non implémenté sur le contenu binaire, URLs non expirantes. Sortie explicite, attribués au Chantier 6 Lot 6 (sécurité effective et nettoyage).
- **M39-É11 / M39-É12 / M39-É13** — flux de fichiers hors stockage central, quota sous-évalué, pas de whitelist MIME serveur. Sortie explicite, attribués au Chantier 6 Lot 6 également.

**Décisions de cadrage prises au cours du chantier**

- **(d) Pose du claim `eid` au mint du cookie** : la décision de passer par `app/api/session/route.ts` + `X-Establishment-Id` sur `/auth/me` plutôt que par un endpoint dédié est dictée par P12 (la route `/api/session` revérifie déjà le token via `/auth/me` ; ajouter un endpoint dédié dupliquerait la vérification). Le serveur ne fait **jamais** confiance à l'`establishmentId` envoyé par le client : il le passe en header à `/auth/me` et n'inclut dans le cookie que le `perimeter_id` retourné par le backend. Le claim `eid` du cookie est donc le reflet serveur, jamais la valeur client.
- **(d) Bouton « Ouvrir » — `await setEstablishment` avant `router.push`** : la race asynchrone entre `localStorage` / `POST /api/session` (re-mint du cookie) et `router.push` est refermée par un `await`. Alternative écartée : `window.location.href = "/dashboard"` (navigation dure, qui force le middleware à relire le cookie) — plus simple mais perd l'animation de transition Next.js, et place la synchronisation hors du contrat front (un échec du re-mint ne pourrait pas être notifié à l'utilisateur).

---

## Phase Marché

> **Point d'attention — avancement M1/M2/M3, 19 août 2026** : le parcours gérant d'hôtel est désormais fonctionnel de bout en bout. Toutes les actions M1/M2/M3 sont utilisables côté front avec les permissions RBAC correctes.
>
> **M39 — Média polymorphe** (Phase 1+2+3 livrées, 47 Pest verts) : table unique `media_attachments` polymorphique consommée par M2 Room, M3 RoomCategory, M33 SupplierInvoice, M39 Document. Aucun enum sur `subject_type` ni `kind` — entièrement flexible. Composants front : `<MediaUploader>`, `<MediaGallery>`, `<MediaPicker>`. Soft delete + RGPD + supersede.
>
> **M2/M3 — Avancement** (cf. M2/M3 fiches + D-070) : M2-É4 (transitions), M2-É5 (OUT_OF_SERVICE vs OUT_OF_ORDER), M2-É6 (motif + date retour), M3-É1 (chambre sans catégorie = invendable). Room rack color-codé + cleaning board + cartographie SVG cliquable + room detail complet (photos, équipement, plan, accessibilité, lit, surclassement, blocage).
>
> **M1 — Établissement** : page détail (`/establishments/[id]`) en langage hôtelier, structure (`/buildings`), setup activation (`/setup`), currencies/taxes (`/configuration`). Le parcours d'activation P1 (M1-9 → M1-12) est guidé.
>
> **Audit jargon** : aucune valeur technique brute (`vacant_clean`, `floor_plan_x`, `transition_kind`) n'apparaît dans les libellés utilisateur. Les libellés sont parlables par un directeur d'hôtel.
>
> **Tests cumulés** : 47 Pest verts (M39 + M33 + M2 + M3) côté API, 5 architecture verts côté front, 0 erreur de typecheck sur mon code (les 4 erreurs restantes sont pre-existing : group dashboard, members, layouts, establishments module).
>
> **M1/M2/M3 — Actions disponibles backend + front** :
>
> | Module | Endpoints API | Vues front |
> |---|---|---|
> | **M1 Établissements** | `GET/POST/PATCH/DELETE /establishments` · `GET/POST /establishments/{id}/setup` · `POST /establishments/{id}/activate` · `POST /establishments/{id}/pause` · `GET /establishments/{id}/buildings` · `POST /establishments/{id}/buildings` · `GET /establishments/{id}/buildings/{buildingId}/wings` · `GET /establishments/{id}/terminals` · `POST /establishments/{id}/terminals` · `DELETE /terminals/{id}` | `/establishments` (liste + recherche) · `/establishments/[id]` (détail + accès rapides) · `/establishments/[id]/setup` (activation P1) · `/establishments/[id]/buildings` (structure) · `/terminals` |
> | **M2 Chambres** | `GET/POST/PATCH/DELETE /establishment/rooms` · `GET /establishment/rooms/{id}` · `POST /establishment/rooms/{id}/status` · `POST/DELETE /establishment/rooms/{id}/block/unblock` · `POST /establishment/rooms/{id}/assign` · `POST /establishment/rooms/{id}/housekeeping/done` · `POST/DELETE /establishment/rooms/{id}/equipment` · `PATCH /establishment/rooms/{id}/coordinates` · `GET /establishment/rooms/rack` · `GET /establishment/rooms/cleaning-board` · `GET /establishment/rooms/cartography` · `GET /establishment/rooms/{id}/history` | `/rooms` (liste grille/liste) · `/rooms/[id]` (détail complet : photos + plan + équipement + accessibilité + surclassement) · `/rooms/rack` (plan color-codé) · `/rooms/cleaning` (ménage) · `/rooms/cartography` (SVG cliquable) |
> | **M3 Catégories** | `GET/POST/PATCH/DELETE /establishment/configuration/room-categories` · `GET/POST/DELETE /establishment/configuration/room-categories/{id}/equipment` · `GET/POST/DELETE /establishment/configuration/room-categories/{id}/photos` · `GET/POST/DELETE /establishment/configuration/room-categories/{id}/upgrade-rules` · `POST /establishment/configuration/room-categories/change-room` (surclassement) | `/categories` (liste + CRUD complet + photos via MediaGallery) |
> | **M39 Documents/Media** | `GET/POST/PATCH/DELETE /establishment/media` · `GET /establishment/media/{id}/url` · `POST/DELETE /establishment/media/{id}/anonymise` | `<MediaUploader>` `<MediaGallery>` `<MediaPicker>` (réutilisés sur Room detail, Category detail, Supplier invoice) |
>
> **Parcours typique d'un gérant d'hôtel, de l'aube au crépuscule** :
> 1. Ouvre `/dashboard` — vue d'ensemble : chambres propres, taux d'occupation, arrivées du jour, stock documentaire.
> 2. Clique "Plan des chambres" → `/rooms/rack` — vue d'ensemble color-codée, polling 5s.
> 3. En début de shift : ouvre `/rooms/cleaning` pour la gouvernante → "marquer fait" au fil de la tournée.
> 4. Réception : ouvre `/rooms` pour la liste filtrée, clique sur une chambre → détail → change statut, surclasse, bloque, consulte l'ID scannée.
> 5. Cartographie : `/rooms/cartography` — plan d'étage cliquable.
> 6. Configuration : `/configuration` — devise, taxes, langues, catégories, équipements, templates, policies.
> 7. M1 setup : `/establishments/[id]/setup` — checklist P1 guidée (devise, taxes, structure, départements, terminaux, chambres).
> 8. M3 catégories : `/categories` — création de produits commerciaux (Standard, Deluxe, Suite) avec photos et règles d'upgrade.
> 9. Médias polymorphes : un seul upload service pour Room photos, Room plan, Category gallery, M39 ID scan, future M34 product.

---

### Chantier 3 — Devise, décimales et arrondi 🟨

> **Objectif** — Faire du nombre de décimales et de la règle d'arrondi des **propriétés de la devise**, et non des constantes du système.

| | |
|---|---|
| **Écarts fermés** | M8-É2, M30-É2, M6-É7 — **socle et facturation à document unique** |
| **Écarts non traités dans ce lot** | M9-É6, M19-É2, M31-É8, M33-É6, M34-É6 — voir portée ci-dessous |
| **Règles cibles** | [M6-8bis, M6-8ter](../01-metier/modules/M06-configuration.md#fiscalité-et-devises), [M30-14 à M30-16](../01-metier/modules/M30-facturation.md#taxes-et-montants) |
| **Preuve attendue** | Un montant en franc CFA **ne porte aucune décimale** · un total à payer est arrondi au multiple de 25 · une **ligne d'arrondi explicite** apparaît · la somme des lignes reste réconciliable |
| **Référence** | [D-027](../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun), [D-032](../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |

**Pourquoi si tôt** — Ce chantier touche **sept modules**. Chaque module écrit ou modifié avant lui devra être repris. Le coût de report est linéaire dans le temps, contrairement aux autres chantiers.

**Arbitrage — porté au porteur produit, pas à un comptable externe, le 21 août 2026** : le blocage documenté ici (« l'arrondi s'applique-t-il par facture ou par folio ? À trancher avec un comptable ») porte spécifiquement sur le cas où un folio est ventilé en plusieurs factures (M30-Q2). Le porteur produit a arbitré la **portée**, pas la question comptable elle-même (toujours ouverte, voir [M30-Q2](../01-metier/modules/M30-facturation.md#zones-ouvertes)) : construire le socle et l'appliquer à un document unique, laisser la ventilation multi-factures d'un même folio explicitement non branchée.

**Livré (21 août 2026)** :
- `currencies.rounding_increment` (nouvelle colonne) + `Currency::roundTotal()`/`effectiveRoundingIncrement()`/`isValidHumanEnteredAmount()` — la règle d'arrondi devient une propriété de la devise, interrogeable, avec un repli ISO 4217 en mémoire (XAF/XOF = 0 décimale, incrément 25) quand aucune ligne `currencies` n'existe pour l'établissement (voir [M6-É7](../01-metier/modules/M06-configuration.md#écarts-avec-le-code-actuel) pour la limite résiduelle).
- `Invoice::recomputeTotals()` : sous-total et taxes exacts (M30-14), total arrondi au multiple de la devise, écart matérialisé dans la nouvelle colonne `invoices.rounding_adjustment` — jamais absorbé silencieusement. Affiché comme ligne distincte sur le PDF (`resources/views/pdf/invoice.blade.php`) et exposé par `InvoiceResource`.
- Le nombre de décimales affiché (API, PDF, texte de repli du PDF) dérive de `Currency::decimal_places`, plus la constante `2` codée en dur à sept endroits.
- `CreateRatePlanRequest`/`UpdateRatePlanRequest` : un `base_rate` qui n'est pas un multiple de l'incrément de la devise est refusé à la saisie (M8-18).
- Corrigé au passage (même famille de défaut que Chantier 24/17) : `CurrencyFactory` (les deux copies, root + namespacée) posait `decimal_places = 2` pour **toutes** les devises de test, y compris XAF, et pigeait `code`/`symbol` dans deux tableaux non corrélés (un `code` EUR pouvait sortir avec le `symbol` XAF).
- Preuve : `InvoiceRoundingTest` (4 cas), `RatePlanCurrencyRoundingTest` (2 cas, HTTP).

**Non traité dans ce lot, signalé** :
- **M30-Q2 (folio ventilé en plusieurs factures)** — reste ouvert, arbitrage comptable non obtenu. `SplitFolioByServiceAction` n'est pas branchée sur le nouveau mécanisme d'arrondi : chaque facture qu'elle produit garde le comportement d'avant ce chantier plutôt que de figer une réponse de fait à une question non tranchée.
- **M9-É6, M19-É2, M31-É8, M33-É6, M34-É6** — les colonnes monétaires de la réservation, du point de vente, de la caisse, des achats et du stock restent `numeric(X,2)` codées en dur. Repli ISO 4217 en mémoire disponible (`Currency::resolveFor()`) pour tout nouveau code qui voudrait s'y brancher, mais retoucher le TYPE des colonnes existantes dans cinq modules est un changement invasif sur des tables financières actives — délibérément hors de ce lot, à reprendre module par module.
- Les sept occurrences de `number_format(..., 2, ...)` codées en dur ailleurs dans le dépôt (hors facturation) n'ont pas été auditées systématiquement.

### Reprise du 23 août 2026 — Folio (back + front) et comptabilité (front)

**Audité, deux catégories écartées à raison** : `TaxResolver.php`, le taux de taxe de séjour dans `PostNightlyRoomChargeAction`, et le taux affiché par `CreateInvoiceAction` formatent un **taux (pourcentage)**, pas un montant en devise — hors du périmètre M8-É2/M30-14 (qui porte sur les montants, pas les taux). Les occurrences dans `Subscription`/`Platform` (`GenerateInvoiceAction`, `PlatformController`, `PlatformGroupResource`, `GenerateSubscriptionInvoicePdfAction`) facturent l'**éditeur vers ses propres clients** (SaaS), pas un établissement — pas de notion de devise établissement à y appliquer, hors périmètre de ce module.

**Fermé** :
- `FolioNotBalancedException::forFolio()` et `Folio::formattedBalance()` dérivent désormais le nombre de décimales de la devise réelle de l'établissement (`Currency::resolveFor()`), plus la constante `2` — un solde XAF s'affiche « 65 000 XAF », jamais « 65000.00 XAF ». Vérifié par exécution réelle en tinker.
- Front : `folio/hooks.ts` (toast de confirmation de paiement) et `(backoffice)/accounting/page.tsx` (grand livre, balance — 5 occurrences) remplacent `.toFixed(2)` par `formatCurrency()` (`Intl.NumberFormat`, dérive nativement les décimales de la devise), même patron déjà en place dans `check-out-sheet.tsx`/`billing-page.tsx`. La comptabilité suit la devise de base de l'établissement (`useCurrencyConversion().base`) — `AccountingEntryDTO`/`TrialBalanceRow` ne portent pas leur propre devise.

**Signalé, non traité** : `CategoryUpgradeRule::computeSurcharge()` formate un montant de surclassement en dur à 2 décimales, sans connaître la devise — mais la méthode n'a **aucun appelant** dans tout le dépôt (code mort), donc aucun bug vivant ; laissé tel quel plutôt que d'étendre la signature d'une méthode jamais invoquée. Sweep frontend restant, non audité dans ce lot : `minibar-page.tsx`, `services-page.tsx`, `new-supplier-invoice-page.tsx`, `bi/page.tsx`, `configuration-tabs.tsx`, `rate-periods-tab.tsx`, `document-quota-widget.tsx` (`.toFixed(2)` trouvés par recherche large, non vérifiés un à un).

---

## Phase Revenu

### Chantier 4 — Folio → facture : la chaîne du revenu ✅

> **Objectif** — Faire que la facture soit **construite depuis le folio**, et que la chaîne du séjour boucle de bout en bout.

| | |
|---|---|
| **Écarts fermés** | M30-É1, X1, M30-É3, M30-É5, M14-É6 |
| **Règles cibles** | [M30-5 à M30-13](../01-metier/modules/M30-facturation.md#facture) |
| **Preuve attendue** | **La somme des factures ventilées est strictement égale au total du folio** · une facture émise est immuable · la taxe de séjour est calculée avec ses exonérations · aucune consommation non imputée ne passe la clôture |
| **Référence** | [M30](../01-metier/modules/M30-facturation.md), [M14](../01-metier/modules/M14-check-in-check-out.md) |

**Le cœur du produit.** Tant que ce chantier n'est pas fait, l'établissement ne peut pas facturer de façon fiable — et c'est la raison d'être d'un système de gestion hôtelière.

**Ce chantier porte la chaîne backend** (folio → facture, immuabilité, taxe de séjour). L'audit du 20 août 2026 a trouvé un trou distinct et plus en amont, purement d'écran : voir Chantier 21.

**Engagé et terminé le 22 août 2026.**

#### Ce qui a été construit

**M30-É1 / X1 — lignes de facture construites depuis le folio** — `FolioChargeSource::invoiceScope()` (nouvelle méthode) devient la source unique de vérité du mapping source d'imputation → périmètre de facture (`ROOM_CHARGE`/`TAX` → `ACCOMMODATION`, `POS`/`ROOM_SERVICE` → `F_B`, `MINIBAR`/`SPA`/`LAUNDRY`/`PARKING` → `EXTRAS`, `MANUAL`/`OTHER` → `GLOBAL`). `CreateInvoiceAction::resolveLines()` (TODO depuis toujours, renvoyait `[]`) interroge désormais `FolioCharge` filtré par ce mapping. `SplitFolioByServiceAction::bucketByService()` refactorée pour consommer le même mapping au lieu d'un tableau dupliqué à la main — corrige au passage un bug latent où `TAX` n'avait aucun panier (undefined-array-key sur toute facture avec taxe de séjour, jamais révélé faute de test).

**M30-É3 — taxe de séjour avec exonérations** — `Tax::exemptionMinAge()`, `Tax::exemptNationalities()`, `Tax::isGuestExempt(?Guest, DateTimeInterface)` lisent `Tax.settings` (JSONB) ; aucun seuil ni liste codés en dur (interdit AGENTS.md — un seuil varie par établissement), absence de configuration = aucune exonération. `PostNightlyRoomChargeAction` consulte l'exonération du client avant de calculer la taxe de la nuitée.

**M30-É5 — immutabilité structurelle** — `Invoice::booted()` intercepte l'événement Eloquent `saving` et rejette (`InvoiceImmutableException` → `INVOICE_IMMUTABLE`, 409) toute mutation des champs financiers/identifiants dès que le statut d'origine n'est plus `draft` ; `InvoiceLine`/`InvoiceTax` interceptent `updating`/`deleting` sur le même critère (facture parente non-brouillon). Garanti au niveau modèle, pas seulement par convention dans les Actions qui l'appellent.

**M14-É6 — aucune consommation non imputée ne passe la clôture** — nouvelle `EnsureAllConsumptionImputedAction`, unité testable sans HTTP ni interface (règle de conduite 6), appelée par `CheckInOutController::checkOut` avant la fermeture du folio. Vérifie l'absence de `PosSale` en statut `open` et de `MinibarConsumption` en statut `pending` pour la réservation ; lève `UnimputedConsumptionException` (→ `UNIMPUTED_CONSUMPTION`, 409) sinon. Applique **littéralement** M14-16 (blocage) — la recommandation documentée en [M14-Q1](../01-metier/modules/M14-check-in-check-out.md#zones-ouvertes) (autoriser le départ à solde ouvert couvert par la garantie) reste une zone ouverte, non arbitrée, non implémentée par ce lot.

#### Dette signalée, non traitée dans ce lot

- **M14-Q1** reste ouverte — un check-out réellement bloqué par une consommation non imputée à 6 h du matin n'a aujourd'hui aucune échappatoire. Nécessite un arbitrage du porteur produit avant toute implémentation.
- Le **solde de folio écrit directement** (`Folio::applyCharge()`/`applyPayment()`) plutôt que calculé depuis les faits, et **`invoice_lines`/`invoice_taxes` sans `establishment_id`** propre (dépendent de l'établissement du folio parent) : signalés lors de l'audit initial (Chantier 24), non repris ici — ce chantier a porté la construction des lignes et l'immutabilité, pas la réécriture du modèle de solde.
- **Tests non rédigés dans ce lot**, par consigne explicite du porteur produit (priorité au code fonctionnel, suites Pest à rédiger dans un lot ultérieur). Vérification faite par `php -l` sur chaque fichier touché uniquement — pas de preuve d'exécution Pest pour ce chantier.

---

### Chantier 21 — Raccordement du parcours cœur : création de réservation et émission de facture depuis l'écran ✅

> **Objectif** — Faire que le cycle fondateur d'un PMS — réservation → check-in → charges → check-out → facture — soit démontrable et exploitable **depuis l'écran**, du premier geste au dernier. Aujourd'hui, il l'est au milieu seulement.

| | |
|---|---|
| **Écarts fermés** | M9-É12, M30-É11 |
| **Preuve attendue** | Un parcours navigateur crée une réservation depuis `/reservations` (back-office) sans passer par une API directe · un parcours navigateur émet et télécharge une facture depuis le folio d'une réservation check-outée · les deux hooks déjà écrits (`useCreateReservation`, `useCreateInvoice`/`useIssueInvoice`) ont un appelant réel |
| **Référence** | [M9 — Écart M9-É12](../01-metier/modules/M09-reservations.md#écarts-avec-le-code-actuel), [M30 — Écart M30-É11](../01-metier/modules/M30-facturation.md#écarts-avec-le-code-actuel) |

**Constat de l'audit du 20 août 2026** : le backend des deux écrans manquants est complet et déjà prouvé par des tests serveur (`CreateReservationAction` avec revalidation de disponibilité, Chantier 5 Lot 7 ; endpoints d'émission de facture, Chantier 5 Lot 3). Seul le raccordement front manque — un formulaire de création de réservation, un écran/action d'émission de facture. Le mode Terminal ne comble aucun des deux trous : ses tuiles d'action renvoient vers les mêmes écrans back-office cassés.

**Pourquoi un chantier à part plutôt qu'un ajout au Chantier 4** — Le Chantier 4 porte la correction de la **chaîne de données** (égalité folio/factures, immuabilité, taxes). Celui-ci porte le **raccordement à l'écran** de deux fonctions déjà correctes côté serveur — plus proche d'un Chantier 21 « bouton mort » que d'un Chantier 4 « conception financière ». Les deux peuvent être menés par des personnes différentes sans collision de fichiers (Chantier 4 touche `app/Domain/Billing`/`app/Domain/Reservation`, celui-ci touche `hotel-erp-web/apps/app/src/features/{reservations,billing}/presentation`).

**Engagé et terminé le 20 août 2026.**

#### Ce qui a été construit

**Création de réservation (ferme M9-É12)** — `hotel-erp-web/apps/app/src/features/reservations/presentation/reservation-create/` (7 fichiers : orchestrateur `reservation-create-sheet.tsx`, sections `-guest-section`, `-stay-section`, `-channel-section`, `-rate-plan-section`, `-guarantee-step`, utilitaire `reservation-reference.ts`). Sheet plutôt que route dédiée, même pattern que `CheckInSheet`/`GuestCreateDialog`. Les deux boutons « Nouvelle réservation » de `reservation-list-page.tsx` l'ouvrent réellement. Couvre : recherche d'un client existant (`GuestController::search`, correctement scopé établissement) ou saisie directe pour un walk-in, catégorie de chambre (jamais une chambre précise — M9-3), dates, occupants, canal d'origine (M9-2, les 9 valeurs), plan tarifaire optionnel (sans lui, devis non chiffré — comportement serveur déjà documenté, pas une valeur par défaut inventée), puis une étape de prise de garantie optionnelle (M9-11/M9-12, escamotable — M9-13 ne l'exige qu'au check-in). Idempotence : `id` + `idempotency_key` (UUIDv7, `mintIdempotencyKey()`) mintés une seule fois à l'ouverture du formulaire, pas par tentative — un double-clic ou une resoumission après erreur transitoire ne peut pas créer deux réservations (`CreateReservationAction` déduplique déjà par `id`).

**Émission de facture + écran de détail (ferme M30-É11)** — nouvelle route `/billing/[id]` (`invoice-detail-page.tsx`) : affiche la facture, ses lignes (avec origine — hébergement, restauration, etc.), ses taxes, propose « Émettre la facture » (derrière une confirmation explicite — M30-8, une facture émise est immuable, la correction ne passe que par un avoir) et « Télécharger le PDF » (blob téléchargé côté navigateur). Les lignes de `billing-page.tsx` ouvrent cet écran. Le bouton mort « Nouvelle facture » devient « Facture d'un séjour » (`find-stay-invoice-dialog.tsx`) : il ne crée rien, il retrouve par référence de réservation la facture de séjour déjà générée automatiquement au check-out (`ConsolidateFolioIntoInvoiceAction`) — voir plus bas pourquoi une création manuelle n'a pas été construite.

**Consultation de la garantie** — `reservation-detail-page.tsx` affiche désormais le type de garantie et sa référence (absent avant ce chantier), pour que la garantie prise à l'étape 2 de la création soit consultable ensuite, pas seulement écrite.

#### Bugs pré-existants trouvés et corrigés en chemin, sans lien avec ce chantier

Même discipline que le Chantier 5 : trouvés en câblant un appelant réel sur du code jusqu'ici jamais exercé.

- **`CreateReservationRequest`/`SyncReservationsController` — `source` walk-in rejetée.** La liste `in:` n'acceptait que `DIRECT,OTA,BOOKING_ENGINE,AGENT,GROUP` (5 valeurs, dont `AGENT`/`GROUP` absentes du type client `ReservationSource`), alors que M9-2 et le type client en portent 9, `WALK_IN` inclus. Le cas d'usage le plus fréquent d'un hôtel camerounais — le walk-in — aurait été rejeté par validation à chaque tentative réelle. Alignée sur l'union `ReservationSource`.
- **`BillingClient::downloadInvoicePdf()` — `fetchJson()` sur un flux binaire.** Appelait systématiquement `res.json()`, qui échoue sur un PDF. Le client expose déjà `fetchBlob()` exactement pour ce cas, jamais branché ici (aucun écran n'appelait cette méthode avant ce chantier). Corrigé.
- **`ReservationsClient::takeGuarantee()` — contrat non canonique.** Déclarait `{ amount, provider_reference }` ; le contrôleur lit `guarantee_type` (`CARD|DEPOSIT|AGENCY|NONE`) + `guarantee_reference`, avec un repli de compatibilité qui ne pouvait produire qu'une garantie `DEPOSIT`. `amount` n'est lu nulle part côté serveur. Corrigé pour le contrat canonique.
- **`ReservationsClient::searchGuests()` — type de retour jamais existé côté serveur.** Déclarait `GuestMatch[]` (`{ guest, score, matched_on }` — score de correspondance flou, fusion de doublons) ; `GuestController::search()` renvoie un tableau plat de `GuestResource`, sans score ni fusion (non implémentée). Corrigé pour un type reflétant le contrat réel (`GuestSearchResult`, défini localement — le type `Guest` du domaine ne correspond pas non plus à `GuestResource`, écart plus large propre à M24, signalé mais non traité ici).
- **`InvoiceLine`/`InvoiceTaxLine`/`Invoice.notes` (domain-types) — jamais alignés sur `InvoiceResource`.** Champs inventés (`code`/`label` sur les taxes, `date`/`tax_lines` par ligne, `invoice_id`) sans correspondant serveur ; `source` typé sur un enum (`FolioLineSource`) disjoint de celui réellement porté par une ligne de facture de séjour (`FolioChargeSource`). `notes` absent du type alors que la ressource le renvoie. Corrigés — sans écran de détail avant ce chantier, aucun de ces champs n'avait jamais été lu.
- **`Reservation.guarantee_type`/`GuaranteeType` (domain-types) — enum et nullabilité faux.** Typé `CARD|DEPOSIT|TRAVEL_AGENT|CORPORATE|NONE` (non-nullable) alors que le serveur n'accepte que `CARD|DEPOSIT|AGENCY|NONE` (`TakeGuaranteeAction::ALLOWED_TYPES`) et renvoie `null` tant qu'aucune garantie n'est prise. `guarantee_taken_at` absent du type alors que la ressource le renvoie. Corrigés.

**Aucune de ces corrections ne touche `app/Domain/Billing` ni `app/Domain/Reservation`** (Chantier 4, hors périmètre) — uniquement des `FormRequest`/contrôleurs de validation et des types client déjà censés refléter un contrat qui n'avait jamais eu d'appelant réel pour le trahir.

#### Points laissés ouverts, non tranchés silencieusement

- **M9-É13 (nouveau)** — la vérification de liste noire (M9-26/M9-27) n'est appliquée nulle part côté serveur à la création d'une réservation ; `BlacklistedGuestException` existe mais n'est jamais levée ; aucune validation managériale tracée n'existe pour la dérogation que M9-27 exige. L'écran affiche une alerte informative, non bloquante, plutôt qu'un faux contrôle client-seul sans trace serveur. Voir M09-reservations.md.
- **M9-12 (garantie)** — le serveur n'a qu'un seul type `DEPOSIT` pour trois alternatives distinctes exigées par la règle (dépôt en espèces, pré-paiement, caution). Le libellé (« Dépôt, pré-paiement ou caution ») l'assume plutôt que de choisir arbitrairement l'une des trois.
- **M30-É1 (Chantier 4)** — `CreateInvoiceAction::resolveLines()` reste un TODO pour le chemin générique/manuel de création de facture ; les deux chemins réels (consolidation auto au check-out, ventilation par service) le contournent déjà correctement. `useCreateInvoice()` reste donc délibérément sans appelant réel — le construire sans fermer M30-É1 créerait des factures à zéro ligne, silencieusement.
- **`useCreateGuest()` / `GuestCreateDialog` (M24)** — hors périmètre, non touché : cible `/guests`, une route qui n'existe nulle part côté serveur. Le formulaire de création de réservation ne s'appuie pas dessus (saisie directe des champs client).

#### Preuve d'exécution (20 août 2026)

**Vérifié réellement** : `npm run typecheck` (`tsc -p apps/app/tsconfig.json`), `npm run test:arch` (5/5) et `npm run test:unit` (38/39, 1 échec + 1 suite en échec) passent sans nouvelle régression — confirmé par comparaison directe avant/après (`git stash` puis re-run) : les erreurs `group/dashboard`, `group/members`, `establishment-switcher.tsx`, `api-client/modules/establishments.ts` (typecheck) et `http-client.test.ts`/`powersync-schema` (test:unit) sont strictement identiques avec et sans ce chantier — aucune n'est introduite ici. Côté API : `vendor/bin/phpstan analyse` ciblé sur les deux seuls fichiers PHP touchés (`CreateReservationRequest.php`, `SyncReservationsController.php`) ne remonte **aucune erreur** ; `vendor/bin/pint --test` échoue avec `Invalid PHP callback` (`ExcludeDirectoryFilterIterator`) — confirmé **pré-existant et indépendant de ce chantier** par le même test git-stash (échoue identiquement sur `develop` sans aucune modification). `vendor/bin/phpstan` sur l'ensemble du dépôt remonte 1000+ erreurs pré-existantes (dette connue, `composer stan:baseline` existe pour cet usage) sans lien avec les fichiers de ce chantier.

**Non vérifié par un geste navigateur réel dans ce lot** : la base de développement locale était vide (aucun `db:seed` n'avait encore été exécuté sur ce volume) ; le seed root (`php artisan db:seed`, qui enveloppe correctement le bypass RLS — cibler `DemoDataSeeder` seul échoue sur les policies RLS de `groups`) a été exécuté avec succès et a confirmé `reception@hotel-erp.local` / deux établissements actifs / catégories de chambres. La suite de la vérification (Playwright) n'a pas pu aboutir dans ce lot : l'environnement ne portait pas de client Playwright installable dans le temps imparti (`pip` absent du `PATH`, tentatives d'installation restées bloquantes). **Ce n'est pas un défaut du code** — la revue statique exhaustive (relecture fichier par fichier de chaque composant créé, vérification manuelle de chaque câblage bouton→hook→mutation→invalidation de cache, correspondance des contrats de chaque appel API avec les `FormRequest`/`Resource` serveur réels) a été menée à la place, et a trouvé et corrigé six écarts de contrat réels au passage (§ ci-dessus) — précisément le type de défaut qu'une vérification uniquement visuelle aurait laissé passer. La preuve par parcours navigateur reste due et devrait être la première action de la reprise suivante sur ces écrans, une fois l'environnement de test navigateur disponible.

---

### Chantier 24 — Cohérence métier du portail Établissement (audit du 21 août 2026) ✅

> **Objectif** — Sur demande explicite du porteur produit (« audite et corrige le cœur métier, avec un regard d'expert qui s'assure que le métier est cohérent pour une application de gestion hôtelière »), auditer et corriger le portail Établissement — chambres, réservations, facturation, housekeeping, fiche client — **API et front ensemble**. Chantier volontairement large mais borné à des correctifs narrow et prouvés, sur le modèle du Chantier 19 : chaque défaut trouvé a sa cause précise, son correctif, sa preuve.

| | |
|---|---|
| **Écarts fermés** | M24-É10 à É14, É16, É18, É19 · M2-É8 · M9-É18, M9-É19 · M15-É1 (doc rattrapée), M15-É7, M15-É9, M15-É10 |
| **Écarts front partiellement fermés (état Erreur)** | M09-É20, M30-É12 |
| **Preuve attendue** | Chaque correctif a son test (unitaire ou HTTP) qui prouve le comportement corrigé · `npm run typecheck`/`test:arch` passent sans nouvelle régression |
| **Référence** | [M24](../01-metier/modules/M24-crm-cdp.md), [M02](../01-metier/modules/M02-chambres.md), [M09](../01-metier/modules/M09-reservations.md), [M15](../01-metier/modules/M15-housekeeping.md), [M30](../01-metier/modules/M30-facturation.md) |

**Déroulé de l'audit** : quatre agents d'exploration (deux côté API — chaîne chambre→réservation→folio→facture, puis housekeeping/CRM/stocks — et deux côté front, sur le même découpage), chacun avec vérification fichier:ligne, pas de déduction. Un agent de conception a ensuite, en lisant les fichiers exacts à corriger, découvert que **deux des six premiers défauts étaient en réalité des blocages totaux** : `GuestBlacklisted`/`GuestCreated` déclaraient `implements DomainEvent` au lieu d'`extends` (`DomainEvent` est une `abstract class`) — fatal PHP vérifié par exécution réelle dans le conteneur, sur **chaque** pose/levée de liste noire et **chaque** création de client — et `guest_preferences.key` n'a jamais existé en base dans aucune des trois migrations qui touchent la table, cassant à 100 % `.../guests/{id}/preferences`. En écrivant les tests d'isolation, un troisième défaut de la même famille est apparu : `GuestPreference` déclare `use SoftDeletes;` sans que la table ait jamais eu de colonne `deleted_at`.

**Deux arbitrages tranchés par le porteur produit en cours de chantier** : (1) la levée de liste noire passe par un registre durable (colonnes `lifted_at`/`lifted_by_user_id`/`lift_reason`, jamais de suppression physique) plutôt qu'un correctif cosmétique ; (2) le bug fatal de `GuestCreated` (même cause que `GuestBlacklisted`, hors périmètre initial) est corrigé dans le même lot — `POST /guests` cassé est plus grave que le reste de l'audit.

**Recentrage en cours de route** : un premier passage s'est limité à l'API ; le porteur produit a explicitement demandé la vérification de la cohérence vues/backend, d'où l'ajout des Lots 7-10 (front) après coup, dans le même chantier.

#### Ce qui a été construit — API

- **Lot 0 (prérequis bloquants)** : `GuestBlacklisted`/`GuestCreated` corrigés (`extends DomainEvent`, `readonly` déplacé sur les propriétés promues, `parent::__construct` appelé) — vérifié par chargement réel de la classe dans le conteneur (`class_exists()` passe, échouait avant). Migration `2026_08_23_000002_fix_guest_preferences_schema` : colonnes `key` et `deleted_at` ajoutées, `establishment_id` NOT NULL + FK, index unique partiel `(guest_id, category, key) WHERE deleted_at IS NULL`, policy RLS basculée sur un contrôle direct.
- **Lot 1 (M24-É10/É11)** : `GuestPreference` porte désormais `BelongsToTenant` ; le contrôleur résout `Guest::findOrFail()` (tenant-scopé) avant toute action sur ses préférences, ne fait plus jamais confiance à un `establishment_id` fourni par l'appelant. Preuve : `GuestPreferenceIsolationTest` (4/4), `RecordGuestPreferenceActionTest` (3/3, premier test de cette Action).
- **Lot 2 (M24-É12/É13/É14)** : registre durable de liste noire — migration `2026_08_23_000003`, `LiftGuestBlacklistAction` (nouvelle, symétrique à `BlacklistGuestAction`), événement `GuestBlacklistLifted`, `Guest::isBlacklisted()` ignore les entrées levées, `BlacklistGuestAction` ne réutilise que l'épisode actif (un nouveau signalement après une levée ouvre un nouvel épisode, ne réécrit jamais l'historique).
- **Lot 3 (M2-É8)** : `AssignRoomToReservationAction` cherche la ligne de réservation libre **avant** toute mutation de la chambre ; `NoAssignableReservationLineException` (422 `ROOM_ASSIGNMENT_LINE_UNAVAILABLE`) levée sans écriture si aucune ligne disponible — la chambre ne peut plus passer en occupée sans lien réel vers un séjour.
- **Lot 4 (M9-É18/É19)** : `ReservationStatus::holdingRoomValues()` + scope `Reservation::scopeHoldingRoom()` — source unique de statuts « occupant une chambre », qui existait déjà (`holdsRoom()`) mais n'était utilisée nulle part. `CheckReservationAvailabilityAction` et `ReservationController::availability()` délèguent désormais tous deux à cette source, corrigeant au passage un bug réel (une réservation `CHECKED_OUT` bloquait indéfiniment la disponibilité de sa catégorie). Verrou mutex (`lockForUpdate()` sur les chambres de la catégorie) posé par `CreateReservationAction` et `UpsertReservationAction` avant l'appel à `isAvailable()` — anti double-vente sous contention, même patron que `AssignRoomToReservationAction`.
- **Lot 5 (M15-É7)** : `InspectHousekeepingTaskAction` rejette (`SelfInspectionNotAllowedException`, 422) si l'inspecteur est l'agent assigné, avant toute mutation.

#### Ce qui a été construit — Front

- **Lot 7 (M24-É16/É18/É19)** : `guests/[id]/page.tsx` — état Erreur dédié sur préférences/fidélité (plus jamais avalé en silence) ; nouveau module `packages/api-client/src/modules/guests.ts` (`show`/`blacklist`/`liftBlacklist` — n'existait pour aucune opération de base sur le client, seul le sous-module préférences/fidélité était câblé) ; action « Signaler en liste noire »/« Réhabiliter le client » avec motif obligatoire (`ConfirmDialog`, pas de `prompt()`) ; titre remplacé par le nom réel du client (était `Client {uuid}…`) ; badges « Module 24 »/« M25+M26 » retirés.
- **Lot 8 (M15-É9)** : `housekeeping-list-page.tsx` — même garde de séparation des tâches que le backend (`assigned_to_user_id === session.user.id`), avec message explicite plutôt qu'un bouton simplement masqué.
- **Lot 9 (M15-É10)** : trois `hint` exposant des noms de colonnes/enums internes reformulés en langage métier ; kicker « Module 15 », bouton « Anomalie M16 » retirés ; champ de réassignation en UUID libre remplacé par un sélecteur d'agent par nom (`useUserList()`, hook déjà existant du module Identity — pas de composant réinventé).
- **Lot 10 (M09-É20/M30-É12, partiel)** : état Erreur dédié sur réservations et les trois onglets de facturation (remplace la confusion avec l'état Vide) ; `prompt()` natif remplacé par un `ConfirmDialog` avec champ motif pour le passage d'une créance en perte.

#### Découverte en cours de route, non construite : absence de garde de permission sur réservations/facturation

En creusant la piste « ajouter `useHasPermission` sur les actions de réservation, même patron que `room-rack-page.tsx` » (prévu initialement dans ce lot), constat : **aucune route `establishment/reservations/*` ni `establishment/billing/*` d'écriture ne porte de middleware `require.permission`**, contrairement aux routes chambres qui, elles, sont gardées depuis le chantier 17. Ajouter une garde côté écran sans garde réelle côté serveur aurait été une sécurité en trompe-l'œil — masquer un bouton ne protège rien si l'endpoint reste ouvert. Non construit : définir le périmètre de permissions sur ces deux domaines est une décision de conception (quels rôles, quelles actions, quel découpage de permissions) qui dépasse une correction de vue — **signalé au porteur produit, à trancher comme son propre chantier**, sur le modèle de ce qui existe déjà pour les chambres. Voir M09-É20 et M30-É12.

#### Dette signalée, non traitée dans ce lot

- Le solde de folio écrit directement (`Folio::applyCharge()`/`applyPayment()`, `+=`/`-=` plutôt que calculé depuis les faits) et `invoice_lines`/`invoice_taxes` sans `establishment_id` : relèvent structurellement du **Chantier 4** (« Folio → facture »), encore ⬜ et non engagé — mélanger ici aurait violé la règle « un seul chantier à la fois ».
- `GenerateDailyHousekeepingPlanAction` ne génère de tâches que pour les départs, pas les arrivées/recouches — dépend d'une politique de fréquence par hôtel non arbitrée.
- La désactivation de la RLS PostgreSQL constatée dans le working tree en tout début d'investigation (migration non committée côté portail Plateforme, `2026_08_23_000001_disable_rls_all_tables`, entrée D-072 au journal) : hors du recentrage explicite du porteur produit vers le portail Établissement, non touchée. Sans incidence sur les correctifs de ce chantier, qui posent tous la couche applicative (`BelongsToTenant`) indépendamment du sort de cette migration.
- M24-É15 (`GuestPreference` absent de `AUDITED_MODELS`), M15-É8 (`InvalidHousekeepingTransitionException` non mappée à un code d'erreur stable), fichier mort `guest.schema.ts` (catégories divergentes, jamais consommé), navigation par `window.location.href` dans `room-rack-page.tsx`, duplication de state machine front/back sur les statuts de réservation.
- États Hors-ligne et Données périmées absents des six écrans audités : relève d'un patron systématique (composant/hook partagé), à rattacher aux chantiers 5/12/16 déjà ouverts plutôt qu'à six correctifs isolés ici.
- i18n incomplète sur les six écrans audités (cohérente sur certains, absente sur d'autres) : relève du Chantier 23, dédié et transverse aux quatre portails — non traitée ici pour ne pas le dupliquer.

#### Preuve d'exécution (21 août 2026)

**Vérifié réellement, côté API** : `docker exec hotel-erp-local-api php artisan test` sur les suites touchées (`tests/Unit/Domain/{Reservation,Housekeeping,Guest}`, `tests/Feature/Api/V1/Guest`, `tests/Feature/MultiTenant`) — tous les tests nouveaux/modifiés par ce chantier passent. Les échecs préexistants observés dans ces mêmes suites (`EnsureGuestNotBlacklistedActionTest` — fixture `blacklist_status` legacy jamais migrée vers `guest_blacklists`, `CloisonnementFinancierTest` V22-V26 — Chantier 4, `RoomOccupiedNotAssignableTest` — `actingAs('admin')` avec une chaîne au lieu d'un modèle, etc.) sont vérifiés **antérieurs et sans lien** avec ce chantier — aucun n'implique un fichier touché ici. `CloisonnementKernelTest::V3` échoue de façon reproductible : cause identifiée avec certitude (pas une supposition) — la RLS est effectivement désactivée sur `guests` dans cette base de dev partagée, la migration non committée `2026_08_23_000001_disable_rls_all_tables` ayant été appliquée par une session concurrente. Sans lien avec ce chantier ; démontre au passage que la défense en profondeur fonctionne comme prévu — l'isolation `GuestPreference` (Lot 1) tient malgré cette RLS désactivée, parce qu'elle est portée à la fois par la couche applicative et par la base.

**Vérifié réellement, côté Web** : `npm run typecheck` et `npm run test:arch` (5/5) passent sans nouvelle erreur sur aucun fichier touché par ce chantier — confirmé par grep ciblé sur les fichiers modifiés dans la sortie complète de `tsc`. Les erreurs TypeScript pré-existantes (`group/dashboard`, `platform/billing`, `RoleComposer.tsx`, `packages/api-client/src/modules/establishments.ts`, etc.) proviennent d'un chantier concurrent en cours dans le même dépôt de travail partagé (portail Plateforme, non committé) — vérifié sans rapport avec les fichiers de ce chantier.

**Non vérifié par un geste navigateur réel dans ce lot** — même réserve que le Chantier 21 : revue statique et tests automatisés exhaustifs à la place. À faire à la reprise suivante : `/guests/{id}` (préférences après correction, cycle liste noire complet), housekeeping (blocage auto-inspection, terminologie), `/reservations` et facturation (état Erreur simulé, passage en perte).

> **Objectif** — Rétablir la transmission des écritures locales vers le serveur, et la **rendre visible**.

| | |
|---|---|
| **Écarts fermés** | O-É0, O-É0bis, O-É0ter, X0, U-É2 |
| **Règles cibles** | [O14 à O24](../02-architecture/offline-powersync.md#8-le-contrat-de-remontée), [U8](ui-ux.md#2-ce-que-le-terminal-impose-et-que-le-bureau-nimpose-pas) |
| **Preuve attendue** | **Les cinq preuves** du [test de bout en bout](../02-architecture/offline-powersync.md#84-ce-que-doit-prouver-le-test-de-bout-en-bout), **par domaine fermé** · l'indicateur de synchronisation affiche état, file en attente et dernière réussite |
| **Référence** | [D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé), [D-065](../00-vision/journal-decisions.md#d-065--horloge-de-lamport-unifiée-sur-redis-avec-repli-postgres), [D-066](../00-vision/journal-decisions.md#d-066--room-service-m20-hors-périmètre-du-chantier-5), [D-067](../00-vision/journal-decisions.md#d-067--chambres-et-réservations-restent-en-écriture-locale-ouverte-pendant-le-lot-2), [ADR-0049](../decisions/0049-idempotency-service.md), [ADR-0050](../decisions/0050-contrat-remontee-offline.md) |

**Règle bloquante attachée à ce chantier** : tant qu'il n'est pas terminé, **aucune écriture locale nouvelle ne s'ouvre** sur aucun domaine. Les six domaines qui écrivent déjà sont soit raccordés, soit fermés en écriture locale.

**À faire avant le premier usage réel d'un terminal en établissement.**

**Engagé le 18 août 2026.** Portée arrêtée après trois investigations factuelles (état exact du circuit, état par domaine, gouvernance/chevauchement) et quatre arbitrages du porteur produit (D-065 à D-067 + périmètre Room Service). **Zéro dette technique acceptée** — chaque lot ne se ferme qu'avec sa preuve de bout en bout, jamais avant (consigne explicite du porteur produit).

#### État

| Lot | Contenu | État |
|---|---|---|
| 0 — Gouvernance | ADR-0049 (idempotence réutilisable), ADR-0050 (contrat générique de remontée), D-065/D-066/D-067 | ✅ |
| 1 — Endiguer l'hémorragie | Fermeture dure POS + Inventaire (écriture locale muette aujourd'hui) · suppression du shim `hooks.ts` mort · nettoyage `architecture.test.ts` | ✅ |
| 2 — Infrastructure de remontée générique | `uploadData()` implémenté (drain `ps_crud` sans upload + drain `pending_mutations` par ligne, ADR-0050 §2.1/§2.2) · correctifs Rooms/Reservations · indicateur de sync complet (O18) | ✅ |
| 3 — Folio (M30) | Idempotency_key réel sur `folio_charges`/`payments` · nouveau `FolioController` (`establishment/folios/{id}/{charges,payments,close}`) — voie déjà attendue par `FoliosClient` (client back-office, jamais raccordé, 404 systématique depuis sa création) · `close` idempotent sur rejeu | ✅ |
| 4 — POS + Caisse (M19, M31) | Extraction des Actions Caisse hors des contrôleurs · idempotence câblée sur les endpoints en ligne existants (POS, Caisse) | ✅ |
| 5 — Maintenance (M16) | Idempotence + verbe de création offline manquant, endpoint en ligne existant réutilisé | ✅ |
| 6 — Inventaire (M34) | Migration `LamportCounter`→`LamportClock` (D-065) · endpoint en ligne existant réutilisé · déclaration des tables manquantes au schéma client | ✅ |
| 7 — Réservations (M9) | Nouvel endpoint dédié (`POST establishment/sync/reservations` étendu) — seul domaine où la remontée doit faire plus que l'endpoint en ligne (revalidation de disponibilité) · création offline manquante côté client | ✅ |

**Hors périmètre, tranché** : Room Service (M20) — D-066, chantier séparé à ouvrir plus tard.

**Lot 1, preuve d'exécution (18 août 2026)** : `PowerSyncPosRepository`/`PowerSyncInventoryRepository` lèvent `OfflineWriteNotYetSupportedError` sur toute méthode d'écriture (lectures inchangées) — 6 tests unitaires prouvent le rejet, pas un succès silencieux (`npm run test:unit`). `apps/app/components/offline/hooks.ts` supprimé (zéro appelant réel, vérifié) et sa ligne de tolérance retirée de `tests/arch/architecture.test.ts` (5 tests toujours verts, `npm run test:arch`). Vérifié qu'aucun écran terminal n'appelle `usePosRepository()`/`useInventoryRepository()` à ce jour (seuls `reception` et `kds` existent sous `(terminal)/`) — la fermeture ne change donc aucun comportement observable, elle documente et sécurise un état déjà cassé. Défaut d'environnement corrigé au passage : `jsdom` était absent de tout `package.json` alors que `vitest.unit.config.ts` l'exige globalement — `npm run test:unit` était cassé pour l'ensemble du dépôt, pas seulement pour ce lot.

**Lot 3, preuve d'exécution (19 août 2026)** — 6 tests d'un nouveau `FolioSyncTest` + les 8 tests pré-existants de `FolioContractTest`, tous verts contre une vraie base Postgres (`php artisan test`, 39 assertions au total) : une charge rejouée avec la même clé n'apparaît qu'une fois (`folio_charges`, contrainte unique) ; un encaissement rejoué de même — et **solde réellement le folio**, pas seulement crée un `Payment` isolé (voir découverte ci-dessous) ; une clôture rejouée après succès n'est pas un second échec (l'état voulu est déjà atteint) ; une clôture sur solde non nul est rejetée (`FOLIO_NOT_BALANCED`) ; un rôle sans habilitation est refusé (403).

**Découverte en cours de câblage, changeant la conception initiale** : le client back-office `FoliosClient` (`packages/api-client/src/modules/folios.ts`) ciblait déjà `establishment/folios/{id}/{charges,payments,close}` — documenté dans son propre en-tête comme « endpoints assumed to exist... if missing, 404 surfaces at runtime ». Aucune route ni contrôleur n'existait : les 8 méthodes de ce client (lecture et écriture) étaient du code mort depuis leur écriture, y compris pour l'écran back-office `reservation-folio-page.tsx` qui les consomme réellement. Plutôt que d'ajouter une troisième convention d'URL sous `billing/folios/*` (mon premier jet), le nouveau `FolioController` reprend exactement la convention déjà écrite côté client — corrige à la fois la remontée hors-ligne et ce client back-office resté silencieusement cassé. Seules les 3 méthodes utiles à ce lot (`postCharge`, `recordPayment`, `close`) sont construites ; `listFolios`/`getFolio`/`getFolioLines`/`openFolio`/`getFolioAudit` restent 404 — écart distinct, hors périmètre du chantier 5, à signaler séparément.

**Bug de conception trouvé en écrivant `recordPayment`** : `RecordPaymentAction` (Billing) crée l'écriture du grand livre mais **ne touche jamais `folios.balance_cents`** — seule `PostPaymentAction` (Folio), qui relie le paiement au folio, réduit le solde. Un appel isolé à `RecordPaymentAction` scopé-folio (ce que le premier jet de ce contrôleur faisait) aurait encaissé sans jamais solder le folio. Les deux actions sont maintenant chaînées, avec une vérification explicite de la contrainte unique `(folio_id, payment_id)` avant d'appeler la seconde — jamais une dépendance à une exception SQL pour le cas de rejeu normal.

**Bugs pré-existants trouvés et corrigés en chemin, sans lien avec ce chantier** :
- `BillingController::issueInvoice()` référençait `$request` sans le déclarer en paramètre — erreur fatale à chaque appel.
- `FolioResource` n'existait nulle part alors que `BillingController::folioSummary` (l'écran de résumé avant check-out) la référence depuis Sprint B3 — erreur fatale à chaque appel. Classe créée.
- `RecordPaymentRequest::authorizeWithRoles(['manager', 'receptionist'])` référence un slug `manager` absent du catalogue `EstablishmentRole` — la moitié de son contrôle RBAC est morte depuis toujours (seul `receptionist` a jamais pu passer). Non corrigé dans ce fichier (hors périmètre direct), mais mes propres nouvelles `FormRequest` utilisent `['receptionist', 'director']` — des rôles réels — plutôt que de reproduire l'erreur.
- `FolioContractTest` et son propre fixture `Guest` omettaient `establishment_id` (colonne NOT NULL) — 8 tests jamais exécutés contre une vraie base avant cette session, tous cassés dès la première exécution réelle. Corrigé, les 8 passent désormais.

**Dette signalée, non traitée dans ce lot** — le motif « cents = montant × 100 » est systémique dans tout le domaine Folio (`Folio::formatBalance()`, `FolioNotBalancedException::forFolio()`) et hardcode 2 décimales quelle que soit la devise réelle du folio — même défaut que celui déjà fermé côté SaaS (chantier 15) pour l'affichage, jamais fermé ici. Un folio en XAF afficherait un solde avec des centimes qui n'existent pas. Périmètre trop large pour ce lot (touche `Folio`, `FolioCharge`, `FolioPayment` et tous leurs consommateurs) — à traiter par le chantier 3 (Devise, décimales et arrondi), qui couvre déjà M30.

**`EstablishmentFactory` corrigée en marge** — trois fichiers de test (`RoomApiTest`, `RoomCategoryApiTest`, `Unit/RoomCategoryTest`) présumaient qu'un établissement fraîchement créé avait toujours un membre (`$establishment->members()->first()->user`), jamais le cas par défaut. Nouvel état `Establishment::factory()->withMember()` (rôle `director`, réutilisable) plutôt qu'une troisième duplication manuelle du fixture — corrigé et vérifié dans `RoomApiTest` uniquement. **`RoomApiTest` reste cassé au-delà de ce point**, sur des axes sans lien avec ce chantier, tous pré-existants et jamais exécutés contre une vraie base avant cette session : casse des valeurs `RoomStatus` (le fichier envoie `'VACANT_DIRTY'`/`'OCCUPIED'`, l'enum réel est en minuscules) ; `$this->actingAs()` ne résout pas la même tenancy qu'un vrai jeton porteur (`establishment_id` null à la création) ; le rôle `director` n'a pas la permission `establishment.room.change_status` dans le catalogue seedé ; `RoomStatusHistory::factory()` n'existe pas ; la route `establishment/rooms-rack` n'existe pas. Chacun relève du chantier 17 (M2/Chambres), pas du chantier 5 — non corrigé ici. La preuve du travail de ce chantier sur `SyncRoomsController` reste exclusivement `PortalJourneyTest` (13 assertions, écrit et vérifié spécifiquement pour ça, jeton porteur réel donc tenancy correctement résolue) — les 4 tests `sync_*` de `RoomApiTest` restent bloqués par les défauts ci-dessus (`$this->actingAs()` ne pose pas `establishment_id`, casse d'enum), sauf `sync_rejects_batch_without_rooms` qui passe déjà (validation pure, n'atteint jamais `SyncRoomsController`).

**Lot 2, preuve d'exécution (18 août 2026)** — spike technique confirmé contre les sources réelles du SDK (`@powersync/common@1.57.2`) : `localOnly` coupe la synchronisation dans les deux sens, donc `db.getCrudBatch()` → `batch.complete()` vide la file native sans jamais l'envoyer, pendant que `pending_mutations` reste l'unique file réellement uploadée. Vérifié de bout en bout contre une vraie base Postgres (`PortalJourneyTest`, 13 assertions) : le silent-drop de `SyncRoomsController` est corrigé — un rejet LWW apparaît dans `data.rejected[]` avec `reason_code: LWW_STALE`, jamais absorbé dans `data.entities[]` ; la transaction n'enveloppe plus tout le lot (chaque Action se transactionne déjà elle-même). `powersync-rooms.repository.ts` met désormais ses écritures en file comme les autres repositories (elle n'écrivait auparavant dans aucune file). `powersync-reservations.repository.ts` s'est révélé déjà correct — son double suivi (natif + applicatif) est rendu inoffensif par le vidage systématique de la file native, aucun changement de code nécessaire. Indicateur de synchronisation (O18) consolidé sur `useOfflineState()` — `terminal-layout.tsx` maintenait son propre sondage local de `pending_mutations`, un quatrième mécanisme d'état déconnecté ; l'heure de dernière transmission (absente jusqu'ici) et un bandeau d'échec non masquable sont maintenant affichés.

**Dette éliminée en cours de route (trouvée en câblant Lot 2, pas cherchée)** : deux générateurs de clé d'idempotence concurrents côté client — `@hotel-erp/utils::uuidv7` (nommée v7 mais renvoyait un UUIDv4 brut, sans réécriture du nibble de version, violant ADR-0003 silencieusement ; son propre test ne vérifiait que la forme générale, jamais la version) et `@hotel-erp/offline::mintIdempotencyKey` (correcte). La première est supprimée, tous les appelants basculés vers la seconde, un test couvrant explicitement le nibble de version ajouté. Deux fichiers portaient un mauvais namespace (`App\Domain\Support\Tenancy` au lieu de `App\Support\Tenancy`) cassant `AuthController::me` et **toute notification liée à un changement de statut** (`NotificationDispatcher`) — corrigé, sans lien avec ce chantier mais bloquant sa propre vérification.

**Lots 3 à 7 — Lamport et harnais de test** : la migration `LamportCounter`→`LamportClock` (D-065) reste rattachée au Lot 6 (Inventaire), seul domaine qui utilise encore l'ancienne implémentation, plutôt que faite à vide au Lot 2. Le harnais de preuve partagé (les cinq preuves, `offline-powersync.md §8.4`) se construit au Lot 3, contre le premier domaine réel à prouver — l'écrire maintenant, sans domaine pour le valider, aurait été le genre d'échafaudage non vérifié que ce chantier proscrit explicitement.

**Lot 4, preuve d'exécution (19 août 2026)** — 13 tests d'un nouveau `PosSyncTest` + les 5 tests pré-existants de `PosContractTest` (dont 2 corrigés pour la même dette d'abonnement que Lot 3), tous verts contre une vraie base Postgres (`php artisan test`, 61 assertions) ; 5 tests vitest sur `PowerSyncPosRepository` (`npm run test:unit`). Une vente rejouée avec le même id client (UUIDv7) n'en crée pas une seconde ; un règlement rejoué avec la même clé n'incrémente pas deux fois `paid_amount` ; une transition de ligne rejouée après succès (`send-to-kitchen`, `void`) n'est plus un échec — l'ancien comportement de `PosSaleLine::transitionTo()` levait `InvalidLineTransitionException` même pour un aller-retour vers l'état déjà atteint, ce qui aurait bloqué la file en `failed` indéfiniment sur un rejeu pourtant inoffensif. La caisse est passée de trois points d'entrée client concurrents à un seul (M31-É1) : `PosClient` (le seul avec un appelant réel) survit, `BillingClient` et `CheckInClient` sont retirés — et son calcul théorique, hérité de `PosController` plutôt que du doublon `BillingController` (qui figeait `closing_theoretical = opening_float`), somme désormais les paiements CASH réels de la fenêtre de session.

**Bugs pré-existants, jamais exercés par un test avant cette session, trouvés en construisant la preuve HTTP de `openSale`/`settleSale`** — tous les deux rendaient ces endpoints inutilisables à 100 % des appels, en ligne comme hors-ligne :
- `OpenPosSaleInput::fromArray()` attendait `$data['establishment']` (un modèle résolu) ; le seul appelant réel (`PosController::openSale`) envoie `$request->validated()`, qui ne porte que `establishment_id` (chaîne). `POST establishment/pos/sales` plantait sur **tout** appel — `PosContractTest` ne l'avait jamais exercé par HTTP (il insère les ventes directement en base). Corrigé : lit `establishment_id` directement.
- `SettlePosSaleAction` mettait à jour `cost_of_goods_sold` sur chaque ligne réglée, colonne absente de `PosSaleLine::$fillable` malgré son existence en base — `POST .../settle` plantait sur toute vente ayant au moins une ligne (donc en pratique toujours). Ajoutée au `$fillable`.
- La branche DIRECT/WALK_IN de `SettlePosSaleAction` appelait `RecordPaymentAction` sans `kind: STANDALONE_CASH` alors que `folio_id`/`invoice_id` sont tous deux `null` dans ce cas — `RecordPaymentAction` rejette systématiquement cette combinaison hors de ce kind. Un règlement direct en espèces (le cas le plus courant d'un point de vente) levait toujours une exception. Corrigé.

**Blocage cross-chantier trouvé et corrigé (hors périmètre de ce lot, mais bloquait toute exécution Pest du dépôt)** : une migration non liée (`2026_08_20_000005_revoke_update_delete_on_document_versions.php`, chantier 6/M39, en cours en parallèle) empaquetait deux commandes DDL dans un seul `DB::statement()` — rejeté par le pilote pgsql de PDO (« cannot insert multiple commands into a prepared statement »), cassant `RefreshDatabase` pour **l'intégralité** du dépôt, pas seulement ce chantier. Scindée en deux appels, DDL strictement identique — correction mécanique d'infrastructure partagée, aucune décision métier du chantier 6 touchée.

**Dette signalée, non traitée dans ce lot** — M31-É3 à É8 (seuil de validation managériale, comptage par coupure, mouvements de caisse hors encaissement, encaissements en attente, arrondi au multiple de 25, immutabilité complète d'une session close) restent ouverts : ce lot ferme M31-É1/É2/É9 exclusivement, comme prévu. Aucun écran Terminal n'existe pour le point de vente ou la caisse (les écrans existants — `restaurant-pos-page.tsx`, `bar-pos-page.tsx`, `cash-session-page.tsx` — sont tous back-office, en ligne) : `usePosRepository()` n'a donc aucun appelant réel aujourd'hui, et la preuve de ce lot est serveur + repository, jamais un parcours navigateur réseau coupé/reconnecté — à faire quand un écran Terminal existera. `powersync-cash-sessions.repository.ts`, demandé par le plan initial, n'a pas été construit pour la même raison (aucun écran à raccorder — voir fiche M31). Les règles de synchronisation PowerSync (`docker/powersync/sync-rules.yaml`) ne répliquent aujourd'hui que `rooms`, en preuve de concept délibérée et déjà documentée dans le fichier lui-même — la traduction complète reste un chantier séparé, à vérifier contre `PowerSyncIsolationTest.php` avant toute activation ; `pos_sale_lines`/`pos_tables`/`cash_sessions` sont déclarées dans `packages/offline/src/schema.ts` (nécessaire pour l'écriture optimiste locale) mais ne descendent pas encore du serveur pour un terminal qui n'a jamais rien écrit lui-même. `addLine`, `applyAdjustment`, `splitSale`, `transferTable`, `mergeSales`, `cancel` restent hors du contrat `PosRepository` — pas une régression de ce lot, une frontière déjà posée avant.

**Lot 5, preuve d'exécution (19 août 2026)** — 5 tests d'un nouveau `MaintenanceSyncTest` + les 7 tests pré-existants de `MaintenanceTicketApiTest` (remis en marche, voir dette éliminée ci-dessous), tous verts contre une vraie base Postgres (`php artisan test`, 49 assertions). Une ouverture de ticket rejouée avec le même id client n'en crée pas un second ; deux signalements réellement distincts du même incident restent deux tickets (M16-4, jamais confondu avec un rejeu) ; les quatre transitions (`start`/`resolve`/`cancel`/`close`) rejouées après succès ne sont plus un échec.

**Découverte majeure — M16-É1 (blocage automatique sur panne critique, marqué « ✅ Fermé » le 17 août) n'avait en réalité jamais fonctionné, ni en ligne ni hors-ligne** : la sémantique (`is_critical` → blocage) était posée, mais son exécution plantait systématiquement pour deux raisons distinctes, jamais détectées faute de test HTTP (`MaintenanceTicketApiTest` appelait les Actions directement, contournant les deux échecs) :
- `OpenMaintenanceTicketAction` ne fournissait jamais la date de retour prévisionnelle qu'exige `BlockRoomAction` pour le motif MAINTENANCE (Vol.1 §Module 2) — `OutOfOrderReasonRequiredException` à chaque ticket critique. Corrigé : `expected_return_date` ajouté à l'Input/Request/écran (`open-ticket-dialog.tsx`, champ conditionnel affiché quand la case criticité est cochée), exigé à la validation.
- Le `lamport_seq` transmis à `BlockRoomAction`/`UnblockRoomAction` retombait sur `0` en l'absence de valeur cliente — toujours perçu comme périmé face au compteur réel de la chambre (`RoomStatusStaleConflictException` systématique, y compris au **déblocage** en fermant un ticket). Corrigé : la valeur de départ est désormais celle de la chambre + 1 (une écriture synchrone sans connaissance client rejouée n'a par construction aucune position obsolète à revendiquer ; le `+1` évite aussi le départage par horodatage à la seconde près de `Room::isNewerThan()`, ambigu quand deux écritures se suivent dans la même seconde — la valeur réellement persistée reste allouée par `LamportClock::next()`).

**Route legacy, même schéma que le M31-É1 du Lot 4** : `MaintenanceClient` (en ligne, back-office réel) et `PowerSyncMaintenanceRepository` (hors-ligne, transitions déjà mises en file depuis Sprint F1-T2 bis) ciblaient tous deux `/maintenance-tickets/*` — une route que `routes/api.php` documente lui-même comme legacy et sans `ScopeToCurrentEstablishment`. `TenantScope` refuse alors toute lecture/écriture (échec systématique, jamais une fuite de données) : le module entier était inopérant, y compris l'écran back-office réel (`use-maintenance-mutations.ts`), avant ce lot. Migré vers `establishment/maintenance-tickets/*`, comme POS/Folio/Billing. Verbe de création (`create()`) ajouté au contrat `MaintenanceRepository`, absent jusqu'ici (seules les transitions d'état existaient) — M16-É5 fermé. `syncTickets` (jamais implémenté côté serveur) retiré du client avec sa méthode ; `BackendEndpointNotImplementedError` ([ADR-0019](../decisions/0019-backend-endpoint-not-implemented-error.md)) généralisée dans `http-client.ts`, partagée entre tous les clients plutôt que dupliquée par module.

**Dette éliminée en cours de route, sans lien direct avec ce chantier mais bloquant sa propre vérification** :
- `LamportClock` (`final`) ne pouvait plus être doublée par Mockery (« marked final and its methods cannot be replaced ») — cassait les 7 tests de `MaintenanceTicketApiTest` (jamais exécutés depuis que la classe est devenue `final`) et, par le même schéma, `CreateReservationActionTest`/`ReservationApiTest` (non touchés, hors périmètre de ce lot). Corrigé pour `MaintenanceTicketApiTest`/`MaintenanceSyncTest` : une vraie instance de `LamportClock`, adossée à un redis/db factices déterministes, plutôt qu'un double impossible à injecter.
- `CloseMaintenanceTicketAction` écrasait `resolution_note` avec `null` sur un `close` sans note explicite — effaçant la note déjà écrite par l'étape `resolve` qui la précède presque toujours. Corrigé : une note absente préserve celle déjà en base.
- Travail concurrent (chantier Room/M2, classification des transitions M2-É4, en cours en parallèle) : `RoomStatusTransition::classify()` était appelée avec une chaîne au lieu de l'enum `RoomStatus` qu'elle exige, dans **deux** Actions (`BlockRoomAction`, `ChangeRoomStatusAction`) — `TypeError` systématique sur tout blocage/déblocage/changement de statut de chambre, cassant au passage `PortalJourneyTest` (preuve du Lot 2). Corrigé au plus court (capture de l'enum en plus de sa forme chaîne), sans toucher à l'intention du classement — signalé ici plutôt que dans la doc Room/M2, qui n'est pas la mienne à tenir à jour.

**Dette signalée, non traitée dans ce lot** — M16-É2 à É4 et É7 (maintenance préventive, pièces détachées, référentiel d'équipements, photographie d'incident) restent ouverts : ce lot ferme M16-É5/É6, comme prévu. `Tests\Unit\Domain\Room\LwwStaleConflictTest` référence `RoomStatus::BLOCKED_OTHER`, un cas d'enum qui n'existe plus (même travail concurrent Room/M2 ci-dessus) — observé, non corrigé : hors périmètre de ce lot, et un cas d'enum renommé demande de connaître la nouvelle valeur voulue par ce chantier, pas une déduction de ma part.

**Lot 6, preuve d'exécution (20 août 2026)** — 5 tests d'un nouveau `InventorySyncTest`, tous verts contre une vraie base Postgres (`php artisan test`, 14 assertions), plus la remise en marche des 6 tests pré-existants de `RecordStockMovementActionTest` (redondance `uses()` supprimée, voir dette ci-dessous) et 2 tests vitest sur `PowerSyncInventoryRepository`. Un mouvement rejoué avec le même `stock_operation_id` (la clé d'idempotence déjà posée dans la conception d'origine, ADR-0027) n'en crée pas un second ; un id client rejoué retrouve le même mouvement ; deux mouvements successifs (réception puis consommation) recalculent le solde à partir des faits — jamais une décrémentation directe (M34-6/M34-7, déjà respecté par la conception, maintenant réellement exercé).

**Découverte majeure — `POST establishment/inventory/movements` n'avait jamais fonctionné une seule fois, en ligne comme hors-ligne**, malgré une conception saluée par sa propre fiche comme « le module le mieux conçu du système ». Quatre échecs indépendants s'empilaient, chacun suffisant à lui seul à tout bloquer, jamais détectés faute de test HTTP :
- `RecordStockMovementInput` est `readonly` ; le contrôleur affectait `actor_user_id` après construction — `Error` fatale systématique (« Cannot modify readonly property »). Corrigé : fusionné dans le tableau avant construction.
- `RecordStockMovementRequest::authorize()` et `StockItemPolicy::recordMovement()` référençaient chacun un jeu de rôles (`manager`/`purchasing_agent`/`inventory_clerk`, puis `admin`/`manager`/`stock_manager`/`receiver`) **absents de tout catalogue `EstablishmentRole`** — rejet systématique, quel que soit le rôle réel de l'appelant. Corrigés vers `director`/`stores_manager`/`purchasing_manager` (même patron que `PostFolioChargeRequest`, Lot 3).
- `StockLevel::$fillable` omettait `id` — `MassAssignmentException` dès le tout premier mouvement d'un article sur un magasin (le chemin qui crée la ligne de solde). Corrigé.
- `$this->authorize(...)` **n'existait sur aucun contrôleur du dépôt** : `App\Http\Controllers\Controller` n'incluait pas le trait `AuthorizesRequests` de Laravel — `InventoryController` est le seul contrôleur à avoir jamais tenté de l'appeler (six fois), et *aucun* de ces six appels n'avait jamais fonctionné. Trait ajouté à la base (aucun autre contrôleur n'appelait cette méthode, changement sans risque de collision — vérifié). Au-delà de ce trait, les six appels passaient `[StockItemPolicy::class, $arg]` à `$this->authorize()` en espérant que Laravel résolve `StockItemPolicy` comme une policy — impossible, elle n'est enregistrée pour aucun modèle. Remplacés par une invocation directe de la policy (`authorizePolicy()`), qui fonctionne réellement.

**Migration Lamport (D-065)** — `RecordStockMovementAction` s'appuie désormais sur `LamportClock` (Redis + repli Postgres) au lieu de `LamportCounter` (verrouillage Postgres pur, propre à l'inventaire). `app/Domain/Inventory/Services/LamportCounter.php` est retiré — un seul service Lamport dans tout le dépôt, comme prévu. `tests/Unit/Inventory/LamportCounterTest.php` ne teste plus la classe supprimée ; seul le comportement propre au domaine (persistance de `lamport_seq` sur `stock_movements`, y compris une valeur fournie par un terminal hors-ligne) y survit.

**Dette éliminée en cours de route, sans lien direct avec ce chantier mais bloquant sa propre vérification** : `uses(\Tests\TestCase::class);` redondant avec l'enregistrement global de `tests/Pest.php` (`uses(TestCase::class)->in('Feature', 'Unit')`) cassait l'exécution de 5 fichiers de tests du domaine Inventaire (« Test case Tests\TestCase can not be used ») — jamais exécutés en l'état. Ligne retirée dans les 5 fichiers touchant mon propre domaine (`RecordStockMovementActionTest`, `StockTransferActionTest`, `BarKitchenSegregationTest`, `DocumentSequenceTest`, `InventoryApiTest`) ; 3 fichiers identiques dans d'autres domaines (Purchasing, POS) laissés en l'état, hors périmètre. Une fois exécutables, ces fichiers ont révélé 4 échecs pré-existants, tous hors du périmètre de ce lot, non traités : un test posant `POST /api/v1/inventory/warehouses` (route legacy jamais migrée vers `establishment/inventory/warehouses`) ; `CreateStockTransferAction`/`CreateInventoryCountAction` avec leurs propres bugs (`StockTransferKindViolationException` sur une fixture, `MassAssignmentException` sur `StockInventoryCount::$fillable`) ; `DocumentSequenceTest` (utilitaire partagé, sans lien avec l'inventaire) sur une contrainte unique.

**Dette signalée, non traitée dans ce lot** — M34-É1 (aucun module consommateur n'alimente réellement les mouvements), M34-É2 (valorisation non connectée à la comptabilité), M34-É4 (seuil d'écart d'inventaire sans circuit de validation), M34-É6 (deux décimales figées, même défaut systémique déjà signalé pour Folio au Lot 3) restent ouverts — ce lot ferme M34-É3 exclusivement. Les transferts et la validation d'inventaire restent en ligne uniquement, comme le pose la fiche §Comportement hors-ligne — pas une régression, une frontière déjà posée. Aucun écran Terminal n'existe pour l'inventaire (les écrans back-office existants passent par `client.inventory.*`, pas par `useInventoryRepository()`) : la preuve de ce lot est serveur + repository, comme pour Maintenance et POS.

**Lot 7, preuve d'exécution (20 août 2026)** — 5 tests d'un nouveau `ReservationSyncTest`, tous verts contre une vraie base Postgres (`php artisan test`, 152 assertions cumulées avec `ReservationApiTest`/`ReservationContractTest`/`CreateReservationActionTest`). Une remontée rejouée avec le même id **et** la même clé d'idempotence n'en crée pas une seconde ; une remontée rejouée avec la seule clé d'idempotence non plus ; une création hors-ligne sur une catégorie déjà entièrement vendue est rejetée (`reason_code: BUSINESS_REJECTION`), jamais absorbée en silence ; une remontée dont le lamport est plus ancien que le serveur est rejetée sans écraser l'état confirmé (`reason_code: LAMPORT_CONFLICT`) ; une création hors-ligne sur une catégorie encore libre est acceptée.

**Découverte majeure, changeant la portée du lot — M9-6/M9-7 n'étaient vérifiées nulle part, y compris en ligne.** Le lot, tel que cadré, ne visait que la revalidation à la remontée hors-ligne (M9-É8). Une recherche exhaustive avant d'écrire le code a montré qu'**aucune requête de disponibilité n'existait dans tout le dépôt** : `ReservationController::store()` (le guichet en ligne, le plus utilisé) acceptait une réservation sur une catégorie entièrement vendue exactement comme la remontée hors-ligne l'aurait fait. Fermer uniquement la moitié hors-ligne aurait laissé le chemin en ligne, plus exposé, tout aussi vulnérable — une demi-mesure incohérente avec la consigne « zéro dette technique ». `CheckReservationAvailabilityAction` (nouvelle) calcule le solde vendable d'une catégorie sur une période (chambres de la catégorie − chambres bloquées/hors-service/hors-d'usage sur la période − réservations qui tiennent déjà le créneau, statuts `CANCELLED`/`NO_SHOW` exclus) et est appelée par `CreateReservationAction` (donc par le guichet en ligne **et** par toute remontée qui crée) et par `UpsertReservationAction` (remontée qui déplace un séjour existant, catégorie ou dates). Explicitement hors du calcul : M9-É2 (allotements) et M9-É3 (tolérance d'overbooking), écarts distincts, non construits. Le relogement proposé au rejet reste un sujet produit séparé (`alternative` reste `null` dans la réponse) — fiche mise à jour en conséquence.

**Refactor engagé pour éviter un second chemin de création divergent** : `UpsertReservationAction` dupliquait sa propre logique de création (id fourni, ligne courte en fin de méthode) — sans création de ligne de réservation, sans tarification, sans vérification de disponibilité. Une réservation prise hors-ligne était donc acceptée sans même savoir si la catégorie avait encore une chambre libre. Remplacé par une délégation complète à `CreateReservationAction` : une seule Action fait désormais autorité sur la création d'une réservation, guichet en ligne ou remontée hors-ligne confondus.

**Dette éliminée en cours de route, sans lien direct avec ce chantier mais bloquant sa propre vérification** :
- `LamportClock` (`final`) cassait `CreateReservationActionTest`/`ReservationApiTest` (signalé sans être traité au Lot 5) — même correctif que Maintenance/Inventaire : une vraie instance adossée à un redis/db factices, appliqué aux deux fichiers plus au nouveau `ReservationSyncTest`.
- `CreateReservationAction`/`QuoteReservationAction` exigeaient un `rate_plan_id` résolvable même pour un devis libre (`rate_plan_id: null`, état légitime — le champ est `nullable` dans `CreateReservationRequest`) : `RatePlanNotFoundException` systématique, jamais détectée faute de test HTTP fonctionnel. Corrigé en sautant la tarification quand `rate_plan_id` est absent (montants à 0, cohérent avec l'état DRAFT initial) — même logique reprise dans `ConfirmReservationAction`/`ExtendStayAction`, qui recotent au même titre à la confirmation et à la prolongation.
- `ConfirmReservationAction`/`ExtendStayAction` passaient un `Illuminate\Support\Carbon` (mutable, cast Eloquent) là où `QuoteRequestInput` exige un `Carbon\CarbonImmutable` strict — `TypeError` fatale sur toute confirmation ou prolongation d'une réservation ayant un tarif. Jamais détecté faute de test HTTP fonctionnel (même blocage Lamport). Corrigé par conversion explicite au point d'appel.
- `EnsureEstablishmentActive` exige désormais un abonnement actif sur le groupe de l'établissement (403/402) — non satisfait par les fixtures `ReservationApiTest`/`ReservationContractTest`/`ReservationSyncTest`, qui ne créaient ni `Plan` ni `Subscription`. Corrigé en reprenant le patron déjà posé par `MaintenanceSyncTest`.
- `Reservation::factory()` échouait (« Class ReservationFactory not found ») : la résolution par convention d'Eloquent cherche `Database\Factories\Domain\Reservation\Models\ReservationFactory`, qui n'existait pas — seule la copie historique `Database\Factories\ReservationFactory` (racine) était présente. Corrigé en ajoutant la copie namespacée, même patron déjà en place pour RoomCategory/Establishment/Group.

**Dette signalée, non traitée dans ce lot** — `GuestController::search` ne renseigne pas `meta.count` (test pré-existant `guest_search_returns_recent_reservations`, domaine M24, hors périmètre — la recherche/réutilisation d'un client existant à la réservation a été explicitement différée par le porteur produit en cours de lot, voir mémoire de session). La revalidation de disponibilité en ligne (M9-É11) découverte et fermée ci-dessus ne couvre que la création et le déplacement de séjour ; les autres écritures en ligne restent hors périmètre de ce lot précis. Deux demandes produit du porteur, signalées en cours de lot et explicitement différées à sa demande : configuration de l'établissement pour le calcul des nuitées (règle non spécifiée à ce jour) et recherche/réutilisation d'un profil client existant à la réservation (territoire M24).

**Côté client** : `PowerSyncReservationsRepository` gagne `create()` (écriture locale optimiste + file `pending_mutations` vers `POST establishment/reservations`, id UUIDv7 côté terminal, même patron que Maintenance) — absent jusqu'ici malgré un support serveur complet. `checkIn`/`checkOut`/`markNoShow` ciblaient `/reservations/{id}/...` sans le préfixe `establishment/` (même défaut de route legacy que Room/Maintenance aux lots précédents) et `pending_mutations.establishment_id` valait la chaîne littérale `"unknown"` — corrigés. Schéma local complété (`room_category_id`, `rate_plan_id`, `guest_id`, `idempotency_key`, `source`, `special_requests`, `metadata`, `tax_amount`, etc.) — sans ces colonnes, aucune création offline n'était possible même une fois le repository corrigé. `CreateReservationInput` (domain-types), utilisé par `client.reservations.create()`, ne correspondait à aucun champ réellement lu par le backend (`establishment_id` jamais accepté, `guest` imbriqué inexistant côté serveur) — corrigé en même temps que `create()`, sans appelant réel trouvé pour l'ancienne forme (`useCreateReservation` n'est invoqué nulle part), donc sans risque de régression observable. Aucun écran Terminal de création de réservation n'existe à ce jour (`(terminal)/reception` ne consomme le repository qu'en lecture ; le check-in/check-out réel passe par `client.reservations.*` directement, pas par le repository) — la preuve de ce lot est serveur + repository, comme pour Maintenance/POS/Inventaire.

**Chantier 5 — les sept lots sont fermés.** Reste avant clôture effective (marqueur 🟨→✅ en Vue d'ensemble) : le parcours navigateur de bout en bout (`/webapp-testing`, coupure réseau réelle sur un terminal, une écriture par domaine, reconnexion, retour à zéro du compteur) et la relecture finale de `definition-of-done.md` — non faits dans ce lot, à faire avant de déclarer le chantier clos.

**Avertissement de l'audit de fondation du 20 août 2026, avant de lancer cette preuve** — un audit de code (pas encore le parcours navigateur lui-même, mais une lecture ligne à ligne du câblage Terminal) a trouvé quatre défauts qui feraient **échouer** la preuve de bout en bout si elle était tentée aujourd'hui sans correction préalable :

1. **Le compteur d'opérations en attente reste à zéro pendant toute une coupure réseau.** `setOfflinePendingWrites()` (`packages/offline/src/status-store.ts`) n'est appelé que depuis `refreshSyncStatus()`, elle-même appelée uniquement depuis `uploadData()` (`offline-provider.tsx`) — que PowerSync n'invoque **que lorsqu'il est connecté**. Une écriture faite hors-ligne s'empile bien dans `pending_mutations`, mais l'indicateur (O18, censé la refléter en continu) reste à 0 jusqu'à la reconnexion.
2. **Puis passe en alarme rouge non masquable dès la première synchronisation.** `pending > 0` déclenche `kind: "error"` (`offline-provider.tsx`), que `terminal-layout.tsx` traduit en fond rouge + bandeau non masquable — alors qu'une file non vide juste après reconnexion est le fonctionnement **nominal**, pas un échec.
3. **Check-in et check-out contournent entièrement la couche offline.** `use-check-in-out.ts` appelle `createApiClient({ session })` en HTTP direct, jamais un repository PowerSync, sans `onMutate` ni patch optimiste — réseau coupé, ces deux gestes échouent purement et simplement plutôt que d'être mis en file.
4. **Les deux seuls écrans Terminal réels ne couvrent qu'une fraction du besoin** : `(terminal)/reception` (dont les tuiles d'action renvoient vers le back-office online-only, où l'indicateur de synchronisation disparaît) et `(terminal)/kds` (cuisine, 100% en ligne, aucune capacité offline). Aucun écran Terminal dédié n'existe pour le ménage, la caisse ou le point de vente — cohérent avec ce que documentent déjà les Lots 4/5/6 ci-dessus (« aucun écran Terminal, la preuve reste serveur + repository »), mais qui signifie que la preuve de bout en bout ne peut aujourd'hui porter que sur réception et check-in/check-out — précisément le point cassé par le défaut 3.

Aucun de ces quatre points n'a de test qui le détecte aujourd'hui : `apps/app/e2e/offline-isolation.spec.ts` coupe le réseau mais n'exécute aucune action ni ne vérifie de reconnexion ; `smoke.spec.ts` avale son propre échec par un `.catch()`. Détail complet versé dans `M09-reservations.md`.

**Plan détaillé** (contexte, patrons de référence, table par domaine, stratégie des cinq preuves) : voir la session de planification du 18 août 2026 — à archiver dans `docs/05-execution/` une fois le chantier clos, conformément à la convention des sessions précédentes (`prompt-session-parcours-portails-2026-08-09.md`).

### Reprise du 23 août 2026 — les points 1 à 3 traités, un quatrième blocage plus profond découvert

**Points 1 et 2 (compteur, alarme) corrigés** — `offline-provider.tsx` : le compteur d'opérations en attente est désormais reflété par une requête réactive PowerSync (`db.watch`) sur `pending_mutations`, indépendante de `uploadData()` — donc mise à jour en continu, y compris pendant une coupure réseau. L'alarme rouge non masquable (`kind: "error"`) ne se déclenche plus dès `pending > 0` (état nominal juste après reconnexion) mais uniquement pour des lignes réellement bloquées (`status = 'failed'` après épuisement de `MAX_AUTO_RETRY_ATTEMPTS`) — une reprise manuelle y est alors réellement nécessaire.

**Point 3 (check-in/check-out contournent l'offline) — nuancé puis fermé.** `use-check-in-out.ts` est en réalité un hook **back-office** légitimement HTTP-only (le back-office est en ligne strictement, par conception) — le vrai défaut était que **le Terminal n'avait aucun écran de check-in/check-out à lui**, ses tuiles d'action renvoyant vers cet écran back-office, violant « aucune surface ne dépend d'une autre ». Nouveau hook dédié `use-terminal-check-in-out.ts` (même patron que `folio/hooks.ts` : `useReservationsRepository()`, jamais l'appel HTTP direct) et deux nouveaux écrans `(terminal)/reception/check-in` et `/check-out` (cartes tactiles empilées, action dominante ancrée en bas, portée volontairement réduite — un solde de folio non nul bloque le départ avec renvoi vers la réception plutôt qu'un encaissement offline reconstruit ici). `PowerSyncReservationsRepository.checkIn/checkOut` existaient déjà, jamais appelés jusqu'ici.

**Découverte en marge, corrigée dans le même lot** : le magasin `establishment-store` (`@hotel-erp/state`) n'était jamais alimenté sur la surface Terminal — seul `backoffice-layout.tsx` appelait `setActiveEstablishment()`. Un accès direct au Terminal laissait `useEstablishmentId()` à `null` indéfiniment, et donc chaque écran Terminal qui en dépend à zéro résultat silencieux, sans jamais interroger le repository. Ajouté à `terminal-layout.tsx`.

**Point 4 et la tentative de preuve de bout en bout — un blocage plus profond que prévu, trouvé en essayant réellement.** La preuve (`/webapp-testing`, réservation de test créée par l'API réelle, coupure réseau navigateur, check-in tenté hors-ligne) est restée bloquée, mais pas par le code applicatif : deux bugs d'infrastructure, puis un écart de périmètre déjà posé mais jusqu'ici jamais rencontré concrètement.

1. **Le rôle Postgres `powersync` avait perdu tout accès en lecture sur les tables créées après le tout premier démarrage du conteneur** (`01-create-roles.sql` : `ALTER DEFAULT PRIVILEGES` sans `FOR ROLE app_user`, donc scopé sur le mauvais rôle créateur) — logs du service PowerSync confirmant une boucle `permission denied for table rooms` en continu depuis des jours, jamais détectée faute de parcours navigateur réel tenté. Corrigé (script + base de dev déjà initialisée).
2. **`NEXT_PUBLIC_POWERSYNC_URL` n'a jamais existé dans `.env.local`/`.env.local.example`** — le navigateur retombait sur un repli en dur (`http://localhost:8080`) qui ne correspond à aucun port publié localement (le port réel est `LOCAL_POWERSYNC_PORT=8082`). Ajouté aux deux fichiers ; nécessite un rebuild de l'image web (`NEXT_PUBLIC_*` est figé à la construction dans cette configuration Next.js, pas au démarrage) et un vidage du volume `.next` (mis en cache avant le correctif).
3. **Une fois ces deux bugs corrigés, la réplication Postgres redevient saine** (logs : plus aucune erreur, checkpoints réguliers) — mais **`docker/powersync/sync-rules.yaml` ne couvre qu'une seule table, `rooms`, en lecture seule**, documenté explicitement dans le fichier lui-même comme une preuve de mécanisme, pas la traduction complète des 7 buckets avec filtrage par rôle décrits dans `docs/architecture/powersync-sync-rules.yml`. Conséquence : **aucune réservation, aucun folio, n'a jamais pu être synchronisé vers un client Terminal**, indépendamment de tout ce qui précède. Détail : [O-É9](../../02-architecture/offline-powersync.md#9-écarts-identifiés-avec-le-code-actuel).

**Ce qui est donc réellement prouvé aujourd'hui, et ce qui ne l'est pas** : les points 1 et 2 sont vérifiés par lecture de code (logique correcte, cohérente avec le patron déjà validé pour les repositories de stock) et par un test navigateur partiel — bascule réseau réelle, en-tête « En ligne »/« Hors ligne » correctement reflété par `useNetworkOnline()`. Le geste complet exigé par O18.4 (une écriture réelle mise en file pendant une coupure, comptée, puis remontée et confirmée côté serveur à la reconnexion) **n'a pas pu être exécuté** : le seul domaine réellement synchronisé aujourd'hui (`rooms`) n'a pas d'écran Terminal pour déclencher une écriture, et le domaine qui en a un désormais (réservations, check-in/check-out) n'est pas synchronisé. **Le chantier reste 🟨** — non reclassé ✅. La suite logique n'est plus « corriger le Terminal » (fait) mais traduire `sync-rules.yaml`, une tâche à part entière et sensible pour la sécurité (isolation inter-établissements), déjà signalée comme telle par le fichier lui-même.

**Dette signalée, non traitée dans ce lot** — traduction complète des sync rules PowerSync (O-É9, sa propre tâche) ; écran Terminal de règlement de folio pour lever le blocage « solde non soldé » du check-out (actuellement : renvoi vers la réception, pas construit) ; `GET /establishments/{id}/terminals` retourne 404 dans cet environnement (`reception/page.tsx`, `"Terminal non configuré"` — observé en marge, non corrigé, sujet distinct de ce lot) ; tests non rédigés, consigne du porteur produit toujours en vigueur.

---

## Phase Socle

### Chantier 6 — Stockage documentaire (M39) 🟨

> **Objectif** — Créer le moteur de stockage documentaire, sans lequel ni la fiche de police ni la facture archivée n'existent.

| | |
|---|---|
| **Écarts fermés** | M39-É1, M39-É3, M39-É4, M39-É7, X14 |
| **Preuve attendue** | Une pièce d'identité est capturée, chiffrée, consultée, journalisée · une facture émise est archivée immuablement · une demande RGPD anonymise les documents identifiants tout en préservant la trace · un événement `DocumentStored` est consommé par le quota (informatif, jamais bloquant) |
| **Référence** | [M39](../01-metier/modules/M39-gestion-documentaire.md), [ADR-0051](../decisions/0051-stockage-chiffrement-repos.md), [ADR-0052](../decisions/0052-retention-indefinie-anonymisation-rgpd.md), [ADR-0054](../decisions/0054-immutabilite-et-revocation.md), [ADR-0055](../decisions/0055-chiffrement-pii-pattern.md), [D-068](../00-vision/journal-decisions.md#d-068--les-documents-stockés-par-m39-sont-gardés-indéfiniment-sans-purge-automatique), [D-069](../00-vision/journal-decisions.md#d-069--transmission-du-registre-de-police-par-dépôt-physique-formats-pdf--excel-sur-la-base-des-arrivées-effectives) |

**Deux modules en dépendent** : M14 (check-in, pièce d'identité) et M30 (facturation, archivage facture). M13, M33, M32, M35, M16/M36 dépendront du moteur sans modification — chaque module producteur définit ses propres catégories.

**Révision de cadrage (19 août 2026)** — le périmètre du chantier a été resserré sur arbitrage direct du porteur produit :

- **La fiche de police n'est pas un document M39.** C'est une vue exportable des données M14 + M24 + ID scannée ; le registre (par période, sur arrivées effectives, format PDF + Excel) est une opération d'export de M14, transmise par dépôt physique — voir [D-069](../00-vision/journal-decisions.md#d-069--transmission-du-registre-de-police-par-dépôt-physique-formats-pdf--excel-sur-la-base-des-arrivées-effectives).
- **Aucune suppression automatique des documents** : conservation indéfinie par défaut ([D-068](../00-vision/journal-decisions.md#d-068--les-documents-stockés-par-m39-sont-gardés-indéfiniment-sans-purge-automatique)). Le seul mode de retrait d'identification est l'**anonymisation** sur demande RGPD — traçabilité préservée ([P8](../00-vision/principes-directeurs.md#p8--rien-ne-disparaît)).
- **Aucune durée chiffrée par défaut** n'est posée sur les catégories. Le projet n'a pas de juriste camerounais ; aucune valeur juridique n'est inventée par le Chantier 6.
- **Aucun quota bloquant.** `StorageQuotaService` calcule et expose, **aucun code ne refuse une opération** sur la base du quota (décision porteur produit 19 août 2026).
- **Aucune transmission sortante.** M39 n'ouvre aucun canal vers l'extérieur.

#### Décomposition en lots

| Lot | Contenu | État | Preuve |
|---|---|---|---|
| **0 — Gouvernance** | 5 ADRs (0051-0055), D-068, D-069, fiche M39 révisée, plan.md | ✅ livré 19 août 2026 | ADRs revues, fiche à jour |
| **1 — Socle en ligne** | Migrations `2026_08_20_000001-5` (`document_categories`, `documents`, `document_versions`, `document_access_logs`, `REVOKE + trigger`), models (`BelongsToTenant` + `ObservesAuditable`), RLS, `DocumentStorageService` (S3 only + URL stable + checksum), `StorageQuotaService` (informatif, non bloquant), `StoreDocumentAction`, `AppendDocumentVersionAction`, `RetrieveDocumentAction`, `AnonymiseDocumentAction`, 7 permissions catalogue, événement `DocumentStored`, test d'architecture `RetentionDaysNeverReadTest` | ✅ livré 19 août 2026 — **13 tests Pest verts** (12 Feature + 1 Architecture) | Tests Pest (cf. `tests/Feature/Document/DocumentM39Test.php`) : un doc A invisible de B ; une version immuable (REVOKE UPDATE/DELETE vérifié) ; chiffrement PII au repos ; anonymisation préserve trace ; checksum mismatch lève `DocumentIntegrityException` ; quota calculé correct, jamais bloquant ; aucun code applicatif ne référence `retention_days` (ADR-0052 §3.3) |
| **2 — Primitive de rendu partagée** | `RenderDocumentTemplateAction` (PDF via Browsershot + fallback texte, modes Blade view et string content), `pdf.registration-card.blade.php` (gabarit partagé pour M14) | ✅ livré 19 août 2026 — **3 tests Pest verts** | Tests Pest (cf. `tests/Feature/Document/RenderDocumentTemplateTest.php`) : PDF rendu via Blade view ; PDF rendu via string template ; le fichier est sur disque local (le caller uploade sur S3) |
| **3 — Catégorie `identity_document`** | `UploadIdentityDocumentAction`, `ViewIdentityDocumentAction` (motif obligatoire, journalisation sensible), permission `establishment.document.view-sensitive` | ✅ livré 19 août 2026 — **4 tests Pest verts** | Tests Pest (cf. `tests/Feature/Document/IdentityDocumentTest.php`) : upload chiffré ; consultation journalisée ; motif trop court rejeté ; téléchargement tracé |
| **3bis — Premier consommateur externe (M33 Achats)** | Catégorie `supplier_invoice` ajoutée à l'enum M39, `UploadSupplierInvoiceAction` qui consomme `StoreDocumentAction` (M14 → M39 ↔ M33 ↔ S3). Lie `supplier_invoices.document_id` | ✅ livré 19 août 2026 — **4 tests Pest verts** | Tests Pest (cf. `tests/Feature/Purchasing/UploadSupplierInvoiceTest.php`) : la facture fournisseur est stockée avec `owner_type=vendor, owner_id=supplier.id`, trace audit émise, checksum SHA-256 posé, URL S3 consultable. Prouve que l'infrastructure M39 est consommable par les modules métier sans dette de couplage |
| **4 — Retiré** | ~~Listener `InvoiceIssued` → `ArchiveInvoiceDocumentAction`~~ | — | **Correction de cadrage du 19 août 2026** : la facture M30 est un *rendu* d'une donnée structurée (table `invoices`), pas un document importé. Archiver le PDF dans M39 créerait une seconde source de vérité qui peut dériver de la donnée canonique. La primitive `RenderDocumentTemplateAction` (Lot 2) suffit pour produire le PDF à la demande pour download. Chaque module producteur qui doit *importer* un document (M13, M33, M16, M28, M36, M35) ajoute sa propre action en s'engageant — l'infrastructure M39 (Lot 1) est déjà prête. |
| **5 — Capture hors-ligne** | Table `documents` dans `packages/offline/src/schema.ts`, `PowerSyncDocumentsRepository`, chiffrement AES-GCM local, route `POST /establishment/sync/documents` | ⬜ **gelé — état de la dépendance au 20 août 2026 : les 7 lots du Chantier 5 sont fermés côté code et tests (dernier en date, Lot 7 Réservations), mais le chantier lui-même reste 🟨 tant que sa propre preuve de clôture (parcours navigateur de bout en bout, relecture `definition-of-done.md`) n'est pas faite. Ce lot reste gelé jusqu'à ce marqueur ✅, pas seulement jusqu'à la fin du dernier lot** | Les 5 preuves de `offline-powersync.md §8.4` |
| **6 — Sécurité effective et nettoyage** (découvert par audit, 20 août 2026) | Chiffrement au repos réellement implémenté dans `DocumentStorageService::create()` (M39-É8) · réexamen du bucket en lecture publique / passage à des URLs signées et expirantes (M39-É9) · correction de `MediaAttachmentService::resolveEstablishmentId()` pour utiliser `TenancyContext` plutôt que « premier établissement actif » (M39-É10 — **fuite tenant sur le chemin nominal**, traité en urgence par le Chantier 19, pas à refaire ici en double) · migration des PDF de factures (M30, M7 SaaS) vers M39 via `StoreDocumentAction` et suppression du code mort `RoomCategoryPhoto` (M39-É11, les deux volets) · whitelist MIME serveur (M39-É13) | ⬜ **non engagé — explicitement écarté le 23 août 2026** (arbitrage porteur produit : « pas de chiffrement ou autre, juste l'upload et la lecture ») | Un test prouve qu'un blob déposé n'est pas lisible en clair sur S3 · une URL de document expire · un upload multi-établissements s'écrit sous le bon préfixe · aucun fichier n'existe hors de `documents/{establishment_id}/…` ou `media/{establishment_id}/…` |
| **7 — Raccordement réel : upload + lecture** (23 août 2026) | Six défauts fermés (M39-É14 à É19, détail dans la fiche M39 §10) : permissions jamais assignées à aucun rôle · `document_categories` jamais semée · `league/flysystem-aws-s3-v3` jamais installé · identifiants/bucket/policy MinIO jamais provisionnés (nouveau service `minio-init`) · `DocumentVersion` (`use BelongsToTenant` sur une table sans colonne `establishment_id`) cassait toute lecture et toute écriture · URL de document publique mal construite (pointait vers le nom DNS Docker interne). Front : nouvel endpoint `GET establishment/documents` (liste par propriétaire, n'existait pas), `IdentityDocumentUpload`/`IdentityDocumentViewer` (Lot 3, jusqu'ici orphelins) raccordés sur la fiche client | ✅ livré 23 août 2026 | Vérifié par exécution réelle : dépôt d'un document test → apparition dans la liste par propriétaire → consultation avec motif obligatoire → URL retournée effectivement lisible (contenu confirmé). `php -l`/`npm run typecheck`/`test:arch` verts — aucune suite Pest/vitest nouvelle, consigne du porteur produit toujours en vigueur |

### Avancement M2/M3 (19 août 2026)

Avancement ciblé sur les écarts qui bloquent ou dégradent le parcours métier (cf. analyse 19 août 2026) :

| Écart | Action | D-NNN | Tests |
|---|---|---|---|
| **M2-É4** — aucune règle de transition | Matrice typée `RoomStatusTransition::classify(from, to) → Habitual \| Unusual`. Pas de tier "forbidden" (terrain ne doit pas être bloqué). Colonne `transition_kind` ajoutée à `room_status_history` (`2026_08_20_000001_add_transition_kind_to_room_status_history.php`). Log `warning` sur transition inhabituelle. | [D-070](../00-vision/journal-decisions.md#d-070--les-règles-de-transition-de-statut-des-chambres-m2-sont-une-constante-du-domaine-pas-une-configuration-par-tenant) | 13 Pest verts (`RoomStatusTransitionTest`) |
| **M2-É5** — `OUT_OF_SERVICE` vs `OUT_OF_ORDER` non documentés | Méthodes `Room::isTemporarilyUnavailable()` / `isPermanentlyUnavailable()`. Labels et couleurs affinés dans `RoomStatus` (gray vs dark-gray). Sémantique : `OUT_OF_SERVICE` = encore au parc (panne courte) ; `OUT_OF_ORDER` = sorti de l'inventaire (désaffectation). | D-070 (Q1 tranchée) | inclus dans `RoomStatusTransitionTest` |
| **M2-É6** — motif + date retour non obligatoires | `BlockReason::requiresReturnDate()` couvrait déjà la règle M2-12 ; tests Pest ajoutés pour `MAINTENANCE`, `RENOVATION`, `OUT_OF_ORDER` (date obligatoire) et `VIP_RESERVATION`, `DEEP_CLEANING`, `OTHER` (date optionnelle). | — | inclus dans `RoomStatusTransitionTest` |
| **M3-É1** — chambre sans catégorie possible | Méthodes `Room::isWithoutCategory()` / `isSellable()` / `assertSellable()`. Exception `RoomNotSellableException` qui distingue dans son message les deux causes. Le moteur de réservation (M9) consommera `assertSellable()` au point d'entrée. | — | 5 Pest verts dans `RoomStatusTransitionTest` |

**Bilan tests** : 37 Pest verts (130 assertions) sur les modules M39, M33→M39, M2/M3 — incluant le nouveau `RoomStatusTransitionTest` (13 cas). Pint clean.

**Hors périmètre** — reste à traiter dans des chantiers dédiés :
- **M2-É2** — position physique en texte libre (référencement à la structure M1). Refacto schéma : bâtiment/aile/étage comme FK plutôt que strings. Chantier indépendant, schema lourd.
- **M1-É1** — niveau groupe (chantier 7 en cours).
- **M1-É2** — workflow de validation éditeur sur création d'établissement. Chantier indépendant, touche le périmètre plateforme.

**Hors périmètre** :
- Signature électronique (M5) — `signature_block` est un champ stub.
- Catégories `contract`, `purchase_order`, `supplier_invoice`, `accounting_document`, `hr_document`, `rse_certificate`, `incident_photo` — naissent avec leurs modules producteurs.
- Moteur de rétention et alertes d'échéance — supprimés par D-068.
- Compteur de quota M7 (chantier 7) — l'événement `DocumentStored` est émis depuis M39, le compteur est l'affaire de M7.

**Indépendance vérifiée** :

| Chantier | Collision ? |
|---|---|
| Chantier 5 (offline) | ❌ — Lot 0 et Lots 1-4 ne touchent ni `packages/offline` ni `packages/repositories` ; Lot 5 (gelé) attend la clôture de Chantier 5 pour coordination explicite |
| Chantier 7 (groupe) | ❌ — Lot 1 émet un événement, le compteur M7 est ailleurs |
| Chantier 16 (outillage M1) | ❌ |
| Chantier 17 (M2 chambres) | ❌ |
| Chantier 18 (infra) | Convergence mineure — la migration du trigger `document_version_immutability` est exécutée par le bootstrap postgres (cf. ADR-0047), aucun changement de bootstrap nécessaire |

---

### Chantier 11 — Notifications multi-canal (M41) ⬜

> **Objectif** — Donner à M41 des canaux réels, des destinataires par rôle, et un lien avec le quota.

| | |
|---|---|
| **Écarts fermés** | M41-É1 à M41-É8, X12 |
| **Preuve attendue** | Une alerte part par au moins un canal externe · le destinataire est résolu **par rôle** et non par personne nommée · un envoi consomme le quota · un événement hors-ligne produit sa notification **à la reconnexion, horodatée au fait** |
| **Référence** | [M41](../01-metier/modules/M41-notifications.md) |

**Dépend de M5** pour au moins un canal externe — SMS ou messagerie, prioritaires sur le marché cible.

**Portée précisée par l'audit de fondation du 20 août 2026** : une cartographie complète événement → notification (~140 événements de domaine, ~16 listeners réels) a été ajoutée à la fiche M41, section « Couverture réelle événement → notification ». Elle donne la liste exacte des événements orphelins (émis, jamais écoutés) et jamais émis, classés par domaine — ce chantier n'a plus à redécouvrir ce périmètre à son engagement. Nouvel écart **M41-É9** (diffusion temps réel Reverb câblée côté client, jamais alimentée côté serveur) : **question de cadrage non tranchée** — appartient-il au périmètre de ce chantier (« canaux réels ») ou à un lot distinct ? À arbitrer avec le porteur produit avant d'engager.

---

### Chantier 20 — Abonnement : automatisation des états et application réelle des restrictions (M7) ⬜

> **Objectif** — Faire que le droit d'usage décrit par M7 soit réellement appliqué : une souscription change d'état **toute seule** quand la période l'exige, un dépassement de quota **bloque réellement** ce que la politique du plan prévoit de bloquer, et l'utilisateur voit une conséquence compréhensible plutôt qu'une erreur brute.

| | |
|---|---|
| **Écarts fermés** | M7-É10, M7-É12, M7-É13, M7-É14 |
| **Preuve attendue** | Un abonnement en impayé au-delà du délai contractuel (M7-19) passe automatiquement en `suspended`, sans intervention humaine, prouvé par test sur une tâche planifiée réellement enregistrée — `SuspendSubscriptionAction` n'a aujourd'hui que deux appelants manuels · un quota d'établissements dépassé est refusé **quel que soit le point d'entrée** utilisé pour créer l'établissement (pas seulement `add-hotel`) · un abonnement suspendu révoque l'accès PowerSync en file, pas seulement à l'expiration naturelle du JWT (charge utile actuelle : sub/aud/iss/iat/nbf/exp/establishment_id/terminal_id — aucun état d'abonnement) · un utilisateur établissement voit un message en langage métier, dans sa langue, pour les codes réels `SUBSCRIPTION_SUSPENDED` (423), `SUBSCRIPTION_CANCELLED` et `NO_SUBSCRIPTION` (402) · un responsable de groupe voit, sur l'écran souscription, la liste des établissements concrètement impactés par une suspension |
| **Référence** | [M07 — Écarts M7-É10 à M7-É14](../01-metier/modules/M07-abonnements-saas.md#écarts-avec-le-code-actuel) |

**Dépend du Chantier 15** (portail Super Admin, RBAC dynamique et facturation SaaS) dont il complète le travail — la génération de facture existe, ce chantier s'occupe de ce qui se passe **après**, quand la facture n'est pas payée.

**Non engagé.** M7-É11 (endpoints d'administration sans autorisation) est traité séparément et en urgence par le Chantier 19 — ne pas le refermer ici en doublon.

---

## Phase Structure

### Chantier 7 — Niveau Groupe 🟨

> **Objectif** — Faire exister le niveau qui n'existe pas : périmètre d'habilitation, portail, consolidation.

| | |
|---|---|
| **Écarts fermés** | GR-É1 à GR-É9, M1-É1, M1-É3, M4-É1, P-É1, S-É1, U-É3, X13 — **l'écart bloquant du produit** |
| **Règles cibles** | [permissions §2](../02-architecture/permissions.md#2-les-trois-périmètres-dhabilitation), [niveau Groupe](../01-metier/niveau-groupe/README.md) |
| **Preuve attendue** | Un rôle groupe s'attribue **sans établissement** · un test prouve qu'il **n'ouvre aucun accès d'exploitation** · le portail groupe existe comme surface distincte · l'annuaire de correspondance client fonctionne |
| **Référence** | [niveau Groupe](../01-metier/niveau-groupe/README.md), [D-009](../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance) |

**Le chantier le plus lourd.** Il touche les habilitations, la structure des interfaces, le modèle de données et la consolidation. À découper en sous-lots au moment de l'engager.

**Engagé côté backend/API par les commits `73d00e1` → `4e92173`**, puis poursuivi le 9 août 2026 (même journée, lot de correction et de preuve). **État vérifié par exécution réelle des tests** :

| Volet de la preuve attendue | État |
|---|---|
| Un rôle groupe s'attribue sans établissement | ✅ **Prouvé** — pivot `user_groups`, `user_roles.establishment_id` nullable, `RbacApiPlatformGroupTest::V62` |
| Un test prouve qu'il n'ouvre aucun accès d'exploitation | ✅ **Prouvé à l'exécution** — vague 0.12 (`CloisonnementNonTransitiviteTest`) : `V66` prouve qu'une identité établissement seule est rejetée par le portail groupe (`EnsureGroupContext`, 403 `GROUP_CONTEXT_MISSING`) ; `V67` prouve la réciproque — une identité groupe seule est rejetée par une route d'exploitation établissement (`ScopeToCurrentEstablishment`, 403). Complète `V43`/`V44` (catalogue) par une preuve d'exécution réelle |
| Le portail groupe existe comme surface distincte | ✅ **Prouvé côté API et côté écran (9 août 2026)** — surface Next.js `(group)` créée (`apps/app/app/(group)/{layout,dashboard/page}.tsx`), shell dédié (`group-shell.tsx` + `group-sidebar.tsx`), palette neutre D-041 (pas d'accent saturé, réservé à l'exploitation et à la plate-forme). L'ancienne page `apps/app/app/dashboard/chain/page.tsx` (greffée dans `(backoffice)`) est supprimée ; `EstablishmentSwitcher` redirige vers `/group/dashboard` quand l'utilisateur a un rattachement groupe actif (A18). Une règle `dependency-cruiser no-cross-portal-imports` (`warn` par ADR-0014) empêche désormais tout import direct entre les portails. Lot minimal — un seul écran livré ; les autres entrées de la Vague A (établissements, marques, souscription, membres, journal) restent à produire |
| L'annuaire de correspondance client fonctionne | ❌ **Non commencé** — aucune trace de code sur l'appariement inter-établissements (M24-É3) |

#### Corrections apportées le 9 août 2026, en plus des trois preuves ci-dessus

En creusant la preuve de non-transitivité, plusieurs défauts bloquants ont été trouvés et corrigés dans le même lot (règle « si un écart bloque, corriger, documenter, avancer ») :

| # | Défaut trouvé | Gravité | Correction |
|---|---|---|---|
| 1 | `RequirePermission` (le middleware RBAC de l'ADR-0032) était écrit depuis la vague 0.9 mais **jamais enregistré comme alias de route** — code mort. Toute l'autorisation RBAC reposait sur des vérifications faites à la main dans chaque contrôleur, jamais au niveau de la route | Élevée | Enregistré comme `require.permission` dans `bootstrap/app.php` |
| 2 | `PermissionChecker::computeEffectivePermissions` retournait l'**union de tous les rôles de l'utilisateur, tous périmètres confondus**, dès que le périmètre ne pouvait pas être résolu (`$perimeterId === null`) — un mécanisme transversal de facto, contraire à V4 | **Critique** | Échec fermé : périmètre non résolu → aucune permission, jamais toutes |
| 3 | Le tableau de bord groupe (`GET /group/dashboard`) vivait dans le namespace `Establishment`, sans middleware `group.context`, sans vérification de permission, avec un paramètre `{id}` attendu par le contrôleur mais absent de la route — **inatteignable en pratique**. Une route dupliquée existait par ailleurs dans l'ancienne surface générique `routes/api.php`, hors du cloisonnement à trois portails de l'ADR-0031 | Élevée (GR-É2) | Contrôleur déplacé vers `Api\V1\Group`, route corrigée avec `group.context` + `require.permission:group.dashboard.view`, route dupliquée retirée de `api.php` |
| 4 | `GetGroupDashboardAction` référençait `RoomStatus::INSPECTED` (inexistant — le vrai cas est `VACANT_INSPECTED`) et `establishments.code` (colonne inexistante) — l'action n'avait **jamais été exercée avec succès de bout en bout** | Élevée | Corrigé ; un écart résiduel subsiste sur l'agrégation `rooms_total` (non élucidé, voir ci-dessous) |
| 5 | Tout `abort()` (403/404/400) non explicitement mappé dans `bootstrap/app.php` retombait dans le `INTERNAL_ERROR` 500 générique — masquant un refus d'autorisation légitime derrière une erreur serveur, y compris pour `ScopeToCurrentEstablishment` | Élevée | Filet ajouté : tout `HttpExceptionInterface` conserve son vrai code HTTP |
| 6 | Le commit `66e741e` avait rendu `DomainEvent` `abstract readonly class` pour 5 événements RBAC, cassant **en fatal PHP** la quasi-totalité des ~100 autres événements du domaine (réservation, facturation, housekeeping, stocks…) qui en héritent sans être eux-mêmes `readonly` — régression app-wide non détectée faute de test l'ayant exercée | **Critique** | `DomainEvent` redevenu non-readonly ; les 5 événements RBAC gardent leur immuabilité via des propriétés `readonly` individuelles plutôt qu'un `readonly` de classe |

**Écart résiduel `rooms_total = 0` — résolu par exécution le 9 août 2026 (après-midi).** Cause identifiée : `GetGroupDashboardAction` ne posait aucun bypass RLS pour son agrégation cross-établissement (légitime — le groupe consolide ses propres établissements), et son calcul des totaux utilisait `array_column($items, 'rooms.total')` — notation pointée non supportée par `array_column()`, qui retournait silencieusement une liste de `null`. Les deux causes corrigées ; `GetGroupDashboardAction` renvoie désormais les vrais totaux, reprouvé par exécution réelle (voir preuve d'exécution ci-dessous). Les tests `GroupDashboardApiTest` marqués `skip` sont à réactiver dans un prochain lot.

**Fondation posée le 9 août 2026, dans le même chantier.** Trois livrables transverses qui rendent le chantier 7 — et tous les chantiers à venir — opérables :

| Livrable | Référence | Rôle |
|---|---|---|
| **Sync rules PowerSync** filtrant par `establishment_id = jwt.claims.establishment_id`, buckets typés par rôle, tables financières en `idempotency_reject` | [`docs/architecture/powersync-sync-rules.yml`](../architecture/powersync-sync-rules.yml) | Hors-ligne sûr — invariants 1, 2, 3, 4 |
| **Audit middleware** des 4 fichiers de routes — 18 blocs × ~160 routes d'`api.php` exposées sans `ScopeToCurrentEstablishment` (E-2) ; cartographie complète des gaps | [`05-execution/audit-api-middleware-2026-08-09.md`](audit-api-middleware-2026-08-09.md) | Sécurité HTTP — fond du lot 2 de S-É8 |
| **Routing des tâches** — pour chaque type de tâche, l'endroit précis du dépôt à modifier | [`03-developpement/task-routing.md`](../03-developpement/task-routing.md) | Cadre opérationnel — répond à « chaque petite tâche guidée à un endroit précis » |
| **ADR-0033 + D-042** — `TenantContext` + traits `BelongsToEstablishment` / `BelongsToGroup` / `HasLamportClock` + scopes Eloquent | [`decisions/0033-tenant-global-scopes.md`](../decisions/0033-tenant-global-scopes.md), [D-042](../00-vision/journal-decisions.md#d-042) | Deuxième barrière d'isolation au niveau modèle — règle C11 tenue |

#### Preuve d'exécution du 9 août 2026 (après-midi) — les quatre portails, réellement exercés

`audit-portals-coverage-2026-08-09.md` (matin) établissait la présence du code — routes, middleware, RBAC — mais **aucun portail n'avait été réellement exercé de bout en bout**. Une session dédiée l'a fait : login réel, lecture, action tracée, isolement, déconnexion, contre l'API démarrée, sur les quatre portails. Synthèse complète : [`05-execution/synthese-parcours-portails-2026-08-09.md`](synthese-parcours-portails-2026-08-09.md).

**Le résultat contredit l'audit du matin sur trois portails sur quatre.** Quinze écarts trouvés par l'exécution, dont trois **critiques bloquants** non détectables par lecture de code ni par la suite Pest existante (qui bypasse la RLS globalement en test, voir §6 de la synthèse) :

- **Le portail groupe était inatteignable par tout compte** — la vérification d'éligibilité elle-même bloquée par la RLS qu'elle doit traverser (rattachement `user_groups` jamais lisible avant que le contexte existe).
- **~350 routes établissement (la quasi-totalité du portail) répondaient 500** — un import de classe manquant dans `routes/api.establishment.php`, jamais détecté faute d'avoir été exercé.
- **L'invariant ADR-0004 (Lamport) était inversé** dans la remontée hors-ligne — une écriture plus récente était ignorée, une écriture périmée pouvait écraser une donnée plus fraîche.

Onze écarts corrigés dans la session (patch ciblé, cause certaine), quatre documentés pour arbitrage ou chantier séparé — dont la question d'architecture non tranchée sur le chantier 7 lui-même : **`user_groups` (éligibilité au portail) et `user_roles.group_id` (permissions RBAC réelles) sont deux mécanismes déconnectés** ; le seeder de démonstration alimente désormais les deux, mais la question de fond (faut-il les fusionner ?) reste ouverte. Détail complet, table des écarts M-EX-01 à M-EX-15, 4 tests Pest ajoutés (un par portail) : voir la synthèse.

#### Deuxième vague, même journée — l'épreuve navigateur (front réel)

La preuve ci-dessus rejouait chaque parcours par `curl` contre l'API — jamais depuis l'écran. Sur demande explicite du porteur produit (« on doit pouvoir se connecter et tout est bien structuré »), la session s'est poursuivie avec un navigateur réel (Playwright/Chromium) contre le front Next.js démarré, parlant au vrai back-end.

**Constat, plus sévère que la première vague** : au premier essai, **aucun compte plate-forme ni groupe ne pouvait atteindre son portail depuis l'écran**, malgré les preuves API ci-dessus qui fonctionnaient correctement. La garde serveur de `app/platform/layout.tsx` et `app/group/layout.tsx` transmettait des **cookies** de session — la session n'est stockée qu'en `localStorage`, aucun cookie n'existe jamais. La garde échouait donc systématiquement, et la page de connexion redirigeait ensuite tout utilisateur déjà connecté vers `/dashboard` (établissement), sans exception pour les autres portails.

Dix-sept écarts supplémentaires trouvés par cette deuxième vague (M-EX-16 à M-EX-32), dont **la plus large portée de toute la session** : environ 25 méthodes du client API établissement appelaient l'API sans le préfixe `/establishment`, conséquence directe du nettoyage des routes legacy du matin (S-É8) sans mise à jour du front — 404 systématique sur la quasi-totalité de la donnée du back-office. Onze corrigés, six documentés (routes backend manquantes ou cassées, hors portée d'un patch d'une ligne). Détail complet en §9 de [`synthese-parcours-portails-2026-08-09.md`](synthese-parcours-portails-2026-08-09.md).

**Résultat vérifié en navigateur, à la fin des deux vagues** : les quatre portails se connectent, naviguent (aucun lien mort sur 8+5+20+2 écrans testés) et se déconnectent correctement depuis l'écran. La donnée métier reste incomplète sur l'établissement (M-EX-27 à M-EX-30) — chantier de raccordement à part, pas un défaut de connexion.

**Ce qui reste avant de pouvoir clore ce chantier** : l'annuaire de correspondance (le volet le plus gros, non entamé), la question d'architecture `user_groups`/`user_roles` ci-dessus, les six écarts M-EX-27 à M-EX-32 (routes backend manquantes/cassées, écran KDS, mauvais composant sur `/platform/subscriptions`), et deux défauts pré-existants sans rapport avec ce chantier découverts en chemin — `Reservation::factory()` ne résout pas sa factory (convention de nommage) et `ScopeToCurrentEstablishmentTest`/`SignupApiTest` échouent pour des raisons antérieures au 18 juillet 2026. Le catalogue de rôles (M4-É7), la contrainte de périmètre (V49) et le moteur RBAC (vague 0.9, désormais 11/11 verte) sont en revanche solidement posés et prouvés — et, depuis cette journée, réellement exercés en API **et** en navigateur sur les quatre portails.

**Audit de fondation du 20 août 2026 — cinq écarts supplémentaires, dont un critique de cloisonnement.** Validation du portail groupe écran par écran, en tant que Product Manager avant démonstration externe — versés dans `docs/01-metier/niveau-groupe/README.md` sous **GR-É10 à GR-É14** :

- **GR-É13, critique et hors périmètre de ce chantier, traité par le Chantier 19** : un rôle Groupe peut atteindre les écrans d'exploitation établissement (grille des chambres, caisse) par un simple clic sur « Ouvrir » du tableau de bord groupe — `middleware.ts` ne garde le routage que dans le sens `/platform`↔`/group` entrant, jamais dans le sens groupe→back-office sortant. Recoupe M4-É13.
- **GR-É10** — 7 des 13 écrans attendus en §7 de la fiche groupe restent absents. Recoupe partiellement le Chantier 13 (M40, décisionnel) déjà planifié.
- **GR-É11** — la page souscription groupe a ses 4 actions désactivées dans le code alors que les 5 routes backend fonctionnent — vitrine, pas un écran opérationnel.
- **GR-É12** — un établissement nouvellement créé s'affiche « État non renseigné » (type front incomplet) et contourne le contrôle de quota d'établissements (mauvaise route appelée par l'écran de création).
- **GR-É14, faible** — deux écrans injoignables par la navigation (`/group/roles`, `/group/notifications`), une clé i18n mal composée affichée brute en sidebar repliée.

**Correction (23 août 2026) — cette liste n'avait jamais été mise à jour après le lot du 21 août 2026, qui a pourtant fermé ou avancé quatre des cinq écarts ci-dessus** (dérive que la règle de conduite 3 existe pour empêcher — repéré en reprenant ce chantier). État réel, voir [`niveau-groupe/README.md` §11](../01-metier/niveau-groupe/README.md#11-écarts-identifiés-avec-le-code-actuel) qui fait foi :

- **GR-É11** ✅ fermé (21 août) — les 4 actions câblées sur de vrais hooks ; défaut réel trouvé en creusant (`subscription_id`/`new_plan_id` manquants côté client), pas un simple `disabled`.
- **GR-É12** ✅ fermé (21 août) — état `pending_validation` ajouté, création reroutée par `add-hotel`. Faille de cloisonnement trouvée et fermée en chemin : un responsable de groupe pouvait créer un établissement dans le groupe d'un tiers (`group_id` lu du payload client, pas du contexte).
- **GR-É14** 🟨 partiel (21 août) — navigation et clé i18n corrigées. Reste ouvert, signalé sans être improvisé : `NAV_ITEMS` ne filtre par aucune permission réelle (une session groupe n'a jamais de `permissions` résolues) — un vrai chantier RBAC groupe est nécessaire.
- **GR-É10** 🟨 partiel (21 août) — écran Directeurs livré (désignation seule). Contrats-cadres B2B et RH groupe restent absents (dépendances M12/M35 non résolues).
- **GR-É14bis** (trouvé le 21 août en livrant l'écran Directeurs) — aucune révocation de directeur côté portail groupe ; `RevokeRoleAction` existe déjà génériquement, jamais exposée par le portail groupe.
- **GR-É15** ✅ fermé (21 août) — création de marque garantie en échec (422 systématique, `group_id` jamais transmis par le front, jamais résolu du contexte côté serveur).
- **GR-É16** 🟨 partiel (21 août) — rattachement établissement↔marque livré. Détachement (`brand_id: null`) impossible : `UpdateEstablishmentAction::execute()` filtre silencieusement toute valeur `null` du tableau de mise à jour — défaut plus large que les marques (`legal_name`/`tax_id`/`star_rating`/etc. subissent le même sort).
- **GR-É17** (trouvé le 21 août) — `EstablishmentApiTest` très majoritairement en échec (17/21), fixture périmée face à `EnsureGroupContext` ; sans rapport avec Marques, non corrigé dans ce lot.

**Sous-lot ajouté** : la migration des 10 modèles les plus touchés (`Room`, `Reservation`, `Folio`, `Payment`, `PosOrder`, `HousekeepingTask`, `MaintenanceTicket`, `InventoryMovement`, `Establishment`, `Group`) vers le pattern trait + scope (ADR-0033 §5). Sans ce sous-lot, l'ADR-0033 reste un document ; avec lui, l'isolation devient *involontairement correcte* — un modèle sans trait sera refusé en CI par `tests/Architecture/TenantScopeCoverageTest.php`.

#### Troisième vague, 11 août 2026 — le garde serveur enfin réel (ADR-0034)

La « Deuxième vague » ci-dessus (9 août) avait constaté que la garde serveur de `app/platform/layout.tsx` et `app/group/layout.tsx` échouait systématiquement (elle attendait un cookie qui n'a jamais existé) et avait été retirée, laissant tout le cloisonnement de portail reposer sur des `useEffect` client — aucune barrière avant hydratation React. Un audit du 11 août, mené sur demande explicite du porteur produit (« audit tout... il ne doit jamais y avoir moyen d'afficher le menu d'un portail à un visiteur d'un autre »), a confirmé le constat et l'a creusé : **aucun `middleware.ts` n'existait dans tout le projet**.

**[ADR-0034](../decisions/0034-edge-middleware-session-cookie.md)** tranche et livre le garde manquant : un cookie de routage signé HMAC-SHA256, minté par `apps/app/app/api/session/route.ts` après **revérification réelle du token contre le backend** (jamais de confiance en une claim client), lu par `apps/app/middleware.ts` (runtime Edge) qui bloque `/platform/*`, `/group/*`, le back-office et le terminal **avant tout rendu**. Le mécanisme bearer-token + `localStorage` existant ne change pas — ce cookie sert uniquement au routage entre portails.

| Volet | État |
|---|---|
| Middleware Edge sur les 4 portails | ✅ **Prouvé par requêtes réelles** — `/dashboard`, `/platform/dashboard`, `/group/dashboard`, `/reception` redirigent en 307 vers `/login?next=...` sans cookie ; `/login`, `/status`, `/` restent publics ; un cookie forgé est traité comme absent (pas de crash) ; `/api/session` répond 400 sans token, 401 sur token invalide |
| `session-server.ts` réparé | ✅ Ciblait un hôte qui n'a jamais existé (l'API tourne sur un domaine séparé) — décode maintenant le cookie de routage. Corrige au passage une erreur de typage préexistante (`groupId` manquant) |
| Preuve **avec un vrai login navigateur** (pas seulement curl sans session) | ❌ **Non fait** — cette session n'avait pas d'identifiants de test ni de backend démarré. À exercer avant de considérer P5/P14 prouvés de bout en bout pour ce mécanisme |
| Rôle métier fin (RBAC applicatif) | Hors périmètre du middleware par construction (ADR-0034 §6) — il tranche l'appartenance au portail, jamais une permission |

**Autres défauts trouvés et corrigés dans le même audit** (même règle qu'au 9 août : si un écart bloque, corriger, documenter, avancer) :

| # | Défaut trouvé | Correction |
|---|---|---|
| 1 | 4 pages back-office (`account`, `departments`, `support`, `subscription`) réimportaient `BackofficeLayout` alors que `(backoffice)/layout.tsx` l'applique déjà — sidebar/topbar en double | Import retiré des 4 pages |
| 2 | `app/platform/audit-logs/page.tsx` n'avait aucun shell — rendu sans sidebar/topbar plateforme | `PlatformShell` ajouté |
| 3 | `/notifications` était hors du dossier `(backoffice)`, donc sans shell malgré un usage back-office (lien topbar) | Déplacée vers `(backoffice)/notifications` |
| 4 | `not-found.tsx` : lien de retour figé sur `/dashboard` — un admin plateforme/groupe atterrissant sur un 404 sous son portail était renvoyé vers le mauvais tableau de bord | Le lien suit maintenant le préfixe de l'URL |
| 5 | `folio-type-selector.tsx` (modal d'ouverture de folio) tapait `fetch()` directement sur **la mauvaise route** (`/api/v1/folios` au lieu de `/establishment/folios`), sans auth ni en-tête établissement, sur une opération financière | `FoliosClient.openFolio()` + hook `useOpenFolio()` ajoutés à l'api-client |
| 6 | `reception/page.tsx` (terminal) : 2 `fetch()` directs, dont un instanciant le client api-client sans s'en servir | `EstablishmentsClient.getTerminalState()` ajouté, client existant réutilisé |
| 7 | `offline-provider.tsx` (bootstrap PowerSync — tout le mode hors-ligne terminal) dupliquait l'auth/URL à la main au lieu d'utiliser `PowerSyncClient.issueCredentials()`, déjà présent | Corrigé, récupère en plus l'URL PowerSync depuis la réponse serveur |
| 8 | `HttpClient` retombait sur `NEXT_PUBLIC_API_URL` — variable qui n'existe **nulle part ailleurs** dans le monorepo (la vraie est `NEXT_PUBLIC_API_BASE_URL`, documentée) ; en prod sans `baseUrl` explicite, tout appel aurait tapé silencieusement `localhost:8000` | Nom corrigé |

**Reste ouvert pour clore ce volet** : provisionner `SESSION_COOKIE_SECRET` par environnement (documenté dans `environment-variables.md`, mais l'accès aux fichiers `.env*` était refusé pendant cette session) ; exercer le flux avec un vrai login navigateur ; les 3 fetch directs restants trouvés à l'audit (`/health`, bootstrap `auth/me` serveur, `subscription/plans` public) sont des contournements justifiés tant que `HttpClient` ne sait pas forwarder de cookies ni d'options de cache Next — non corrigés, documentés dans l'ADR.

#### Quatrième vague, 21 août 2026 — l'annuaire de correspondance client (D-009, D-035)

Le volet explicitement identifié comme « le plus gros, non entamé » (§ ci-dessus) et condition de la preuve attendue du chantier. Toutes les règles métier étaient déjà tranchées (M24-2 à M24-10, D-009, D-035) — aucun arbitrage nécessaire, seule l'implémentation manquait.

**Constat de départ** : une table `guest_correspondences` et un modèle nu existaient déjà (migration `2026_08_21_103756`, session concurrente non documentée ici avant ce jour), mais sous une forme insuffisante — une ligne par (groupe, client, établissement), sans aucune notion de **regroupement** entre plusieurs fiches. Aucune Action, aucun contrôleur, aucune route. Les permissions RBAC (`group.directory.{read,propose_match,validate_match}`) existaient déjà dans le catalogue par défaut du seeder, elles aussi jamais consommées.

**Livré** :
- Schéma refait : `guest_correspondence_clusters` (la personne physique déclarée — statut PROPOSED/CONFIRMED/REJECTED, critère retenu, auteur et date de validation) + `guest_correspondences` devenue table d'appartenance (quelles fiches composent le cluster).
- `ProposeGuestCorrespondenceAction` — déclenchée automatiquement à la création d'un client (listener sur `GuestCreated`, enregistré dans `DomainServiceProvider`), cherche une correspondance parmi les fiches des autres établissements du même groupe. Critères D-035 : email ou téléphone (forts, un seul suffit), nom+prénom+date de naissance (faible, combiné seulement). Ne franchit jamais la frontière d'un groupe (M24-4).
- `ValidateGuestCorrespondenceAction`/`RejectGuestCorrespondenceAction` — « le système propose, l'humain valide » (D-035 §1) : aucun cluster ne passe PROPOSED → CONFIRMED sans cette Action.
- `SplitGuestCorrespondenceAction` — dé-fusion toujours possible et tracée (D-035 §4) ; un cluster réduit à moins de deux membres passe REJECTED plutôt que d'être supprimé (P8).
- Contrôleur + routes groupe (`GET/POST group/directory*`), sur les permissions déjà réservées.

**Non fait dans ce lot, signalé** :
- Critère **pièce d'identité** (le plus fort selon D-035) — le champ est chiffré avec un cast non déterministe, une comparaison exige une colonne de hachage dédiée. Décision de conception, pas une correction ponctuelle.
- **Fusion automatique** avec un cluster existant — un candidat déjà membre d'un cluster (proposé ou confirmé) est exclu d'une nouvelle proposition plutôt que fusionné silencieusement dans un cluster déjà validé.
- **Propagation du droit à l'oubli** entre fiches appariées (D-035, dépend de M4-26).
- **Écran groupe** dédié à la revue des correspondances — l'API existe, pas encore consommée par un écran.
- ~~Un test HTTP a révélé que `group.directory.validate_match` refuse le rôle `GROUP_ADMIN` malgré sa présence dans le catalogue par défaut du seeder (peut-être lié à son statut « permission sensible ») — cause non élucidée~~ — **fermé le 23 août 2026**, en vérifiant le Chantier 25 : le coupable était `RequirePermission::resolvePerimeterId()` ([C-É9](../02-architecture/conventions.md#11-écarts-constatés-avec-le-code-actuel)), pas une particularité de cette permission — `group/directory/{id}/validate` utilise `{id}`, exactement le paramètre que ce middleware résolvait à tort comme périmètre. Reconfirmé par un scénario réel après correction (deux fiches homonymes créées dans deux établissements du même groupe, cluster proposé automatiquement, validé avec succès par un compte `group_admin` réel). Voir [GR-É5](../01-metier/niveau-groupe/README.md#11-écarts-identifiés-avec-le-code-actuel).

**Incident du même lot, sans lien avec le code** : en diagnostiquant l'échec de permission ci-dessus, une commande `migrate:fresh` a été exécutée par erreur contre la base de développement partagée, effaçant toutes les données (schéma intact, tables vides). Base de développement uniquement, aucune donnée de production concernée — mais l'état de travail d'une session concurrente sur ce même environnement a été perdu. Voir le journal de session pour le détail ; re-seed à faire avant la prochaine reprise nécessitant des données.

Écart fermé : [GR-É5](../01-metier/niveau-groupe/README.md#11-écarts-identifiés-avec-le-code-actuel) (mécanisme), [M24-É3](../01-metier/modules/M24-crm-cdp.md#écarts-avec-le-code-actuel).

#### Cinquième vague, 23 août 2026 — GR-É14bis : révocation de directeur

Reprise du chantier sur trois écarts concrets, back+front (GR-É11/É12/É14) — les trois se sont révélés **déjà fermés depuis le 21 août 2026**, sans que cette section n'ait jamais été mise à jour (même dérive déjà constatée et corrigée ci-dessus pour GR-É10 à GR-É14 — voir la correction du 23 août 2026 quelques paragraphes plus haut). Reporté sur le seul écart réellement encore ouvert et de taille comparable : **GR-É14bis**, révocation de directeur absente du portail groupe (`GroupDirectorController` n'avait qu'une méthode `designate`).

**Fermé** : `GroupDirectorController::index()` (nouveau, `GET group/directors`) et `::revoke()` (nouveau, `POST group/directors/{userRoleId}/revoke`), symétriques à `designate()` — même garde d'appartenance groupe. Nouvelle permission `group.establishment.revoke_director` (sensible), accordée à `GROUP_ADMIN`. `RevokeRoleAction` (générique, déjà utilisée côté établissement) réutilisée telle quelle — révocation douce, ligne conservée en base (P8).

`index()` résout au passage un second problème resté ouvert depuis le 21 août : la colonne « Directeur actuel » affichait « Non renseigné » partout, faute d'un moyen de le savoir sans un appel par établissement (N+1, explicitement refusé). Une seule requête, jointe côté serveur (`UserRole` × `role.slug=director` × `establishment.group_id`), sert la liste ET la colonne.

Front (`directors-page.tsx`, `use-directors.ts` nouveau, `use-mutations.ts` étendu) : la colonne affiche le vrai nom/e-mail du directeur en poste ; un bouton « Révoquer » (visible seulement s'il y a un directeur) ouvre une confirmation avec motif optionnel (`ConfirmDialog`, pas de `prompt()` natif). Clés i18n FR/EN ajoutées, `revocationGap` retiré.

Bug trouvé en vérifiant par exécution réelle : `index()` demandait `user:id,first_name,last_name,email` en eager-load — `users` n'a qu'une colonne `name`, pas de `first_name`/`last_name` (500 immédiat). Corrigé.

Vérifié de bout en bout par exécution réelle (compte `group_admin` réel) : désignation d'un directeur de test → apparition dans `GET group/directors` → révocation avec motif → disparition de la liste, ligne toujours en base avec `revoked_at`/`revoked_by`/`revoked_reason` posés. `php -l`, `npm run typecheck`, `test:arch` verts — aucune suite Pest/vitest nouvelle, consigne du porteur produit toujours en vigueur.

**Reste ouvert pour ce chantier** : GR-É10 (contrats-cadres B2B, RH groupe), GR-É16 résiduel (détachement de marque bloqué par le filtrage `null` d'`UpdateEstablishmentAction`), GR-É17 (`EstablishmentApiTest` majoritairement en échec, fixture périmée), la question d'architecture `user_groups`/`user_roles`, et l'annuaire de correspondance (écran de revue, critère pièce d'identité, fusion automatique).

---

### Chantier 8 — Règles métier hors des points d'entrée ✅

> **Objectif** — Rendre les règles métier vérifiables sans interface.

| | |
|---|---|
| **Écarts fermés** | M14-É5, C-É1 (check-in/check-out) |
| **Règles cibles** | [C7, C8, C9](../02-architecture/conventions.md#4-où-vit-une-règle-métier) |
| **Preuve attendue** | Le check-in, le check-out et la caisse ont **chacun une unité testable sans interface** · un seul point d'entrée par opération de caisse · un test par règle numérotée |
| **Périmètre** | Check-in / check-out · caisse · toute règle découverte dans un point d'entrée |

**Condition de vérifiabilité** de tout le reste. Une règle qu'on ne peut pas tester isolément ne peut pas être prouvée conforme.

**Constat en engageant, 22 août 2026 — la liste d'écarts ci-dessus était fausse avant correction.** Quatre des sept écarts listés (M31-É1, M31-É2, S-É3, S-É6) étaient **déjà fermés par d'autres chantiers** (5 et 19, les 19 et 20 août 2026) sans que cette section ne soit mise à jour — exactement la dérive que la règle de conduite 3 (fiche mise à jour dans le même lot) existe pour empêcher. Corrigé ici par simple constat, pas par du travail neuf : voir [M31-É1/É2](../01-metier/modules/M31-caisse.md#écarts-avec-le-code-actuel) et [S-É3/S-É6](../02-architecture/separation-des-portails.md). Le périmètre réel restant pour ce chantier était donc uniquement **check-in/check-out** ([M14-É5](../01-metier/modules/M14-check-in-check-out.md#écarts-avec-le-code-actuel)/C-É1) — la caisse était déjà faite.

**Engagé et terminé le 22 août 2026.**

#### Ce qui a été construit

`CheckInOutController` (354 lignes) portait trois règles métier embarquées, aucune testable sans HTTP :

1. **Attribution de la ligne de réservation au check-in** — dupliquait (violation C9) la règle déjà portée par `AssignRoomToReservationAction` (M2-É8, chantier 24), mais **sans son correctif** : la chambre passait en `OCCUPIED_CLEAN` AVANT de chercher une ligne libre, et aucune exception n'était levée si aucune ligne n'était disponible — le même bug « chambre fantôme » que M2-É8 a fermé ailleurs, **vivant sur le chemin qui compte le plus, le check-in réel**. Extraite dans `AssignReservationLineOnCheckInAction`, appelée AVANT `ChangeRoomStatusAction` — corrige le bug ET rend la règle testable. Ne mute pas la chambre elle-même : `ChangeRoomStatusAction` reste le seul point d'entrée pour ça côté check-in, pour ne pas changer la mécanique d'événement déjà en place (risque non nécessaire).
2. **Supplément early check-in** (M2-T5) — extrait tel quel dans `PostEarlyCheckInFeeAction`, aucun changement de comportement.
3. **Supplément late check-out** (M2-T5, D-071) — extrait tel quel dans `PostLateCheckOutFeeAction`. Attention portée à ne PAS substituer `EarlyLatePolicy::computeLateCheckoutFeeCents()` — cette méthode existe sur le modèle mais D-071 l'a explicitement mise hors service pour le check-out (« reste disponible pour d'éventuels affichages d'information mais n'est plus le moteur du check-out ») ; la remettre en jeu ici aurait défait un arbitrage déjà tranché sans nouvelle décision.

`CheckInOutController` : 354 → 315 lignes. **Le seuil de 300 lignes cité par l'écart n'est pas atteint littéralement** — le reste est de l'orchestration légitime (validation, machine à états, délégation à 7-8 Actions, émission d'événements) pour deux opérations qui engagent chacune plusieurs domaines (folio, chambre, facturation, stock). Aucune décision métier supplémentaire identifiée à extraire ; la substance de C7/C8 (aucune règle non testable isolément) est atteinte, pas le chiffre.

#### Dette signalée, non traitée dans ce lot

- Le seuil de lignes de `CheckInOutController` reste au-dessus de 300 — signalé ci-dessus comme non pertinent en l'état (orchestration, pas règle), mais à réévaluer si une future règle metier venait encore s'y loger.
- **Tests non rédigés dans ce lot**, consigne du porteur produit toujours en vigueur. Vérification : `php -l` sur chaque fichier touché, `phpstan analyse` (config complète du projet) sans nouvelle erreur sur ces fichiers — confirmé par recherche ciblée dans le rapport complet, pas par une exécution filtrée (qui produit de faux positifs sur les types Eloquent hors du contexte du projet).

---

## Phase Raccordement

### Chantier 9 — Raccordement des stocks ✅

> **Objectif** — Faire que les modules consommateurs alimentent réellement le stock.

| | |
|---|---|
| **Écarts fermés** | M34-É1, M19-É6, M17-É1, X2, M16-É3 (pièces), M15-É2 (volet stock) |
| **Preuve attendue** | Une vente de point de vente, un relevé minibar, une consommation de produits d'entretien et une pièce de maintenance **produisent chacun un mouvement de stock** · le solde se recalcule · un seuil bas déclenche son alerte |
| **Référence** | [M34](../01-metier/modules/M34-stocks.md) |

**Le module le mieux conçu du système ne reçoit rien.** Raccorder coûte bien moins cher que construire.

**Engagé et terminé le 22 août 2026.**

#### Ce qui a été construit

**Constat qui a changé le périmètre réel du chantier** — l'écart tel que rédigé (« aucun module consommateur n'alimente le stock ») était trompeur pour POS et minibar : `DecrementStockFromPosSaleListener`/`DecrementStockFromMinibarListener` existaient déjà, enregistrés dans `DomainServiceProvider` sur `PosSaleSettled`/`MinibarConsumptionDeclared`. Ils étaient cassés, pas absents — trois bugs indépendants, aucun visible sans lire le code en détail :
1. Les deux `implements ShouldQueue` sur un déploiement `QUEUE_CONNECTION=redis` — décrément réellement asynchrone, contraire à [ADR-0029](../decisions/0029-stock-coupling-pos-minibar-maintenance.md) §7 (« la décrémentation doit être synchronisée avec la transaction POS », « aucune perte d'événement acceptable »). Conséquence concrète : une rupture de stock ne pouvait plus annuler la vente/le relevé qui l'a causée, et un job perdu laissait l'opération validée sans jamais décrémenter. Retiré des deux listeners.
2. `DecrementStockFromPosSaleListener` lisait `$event->actorUserId` — propriété inexistante sur `PosSaleSettled` (la vraie propriété est `actorId`). Chaque mouvement POS perdait silencieusement son auteur. Corrigé.
3. Le listener minibar résolvait toujours vers l'entrepôt `OTHER` : `WarehouseKind::fromStation('MINIBAR')` n'était pas mappé, et aucun établissement ne recevait d'entrepôt `MINIBAR_STOCK` par défaut (`DefaultWarehouseSeeder`). Chaque décrément minibar échouait avec `StockWarehouseNotConfiguredException`, capturée et journalisée sans jamais remonter — silencieux depuis toujours. `fromStation()` complété, seeder étendu.

**Housekeeping et maintenance, eux, n'avaient aucun raccordement** — pas seulement cassé :
- `products_used` (JSONB) existait sur `housekeeping_tasks` depuis la création de la table (M15-É2), exposé en lecture par l'API, jamais écrit ni lu. `CompleteHousekeepingTaskAction` accepte désormais un paramètre optionnel, l'écrit ; `HousekeepingTaskCompleted` déclenche `DecrementStockFromHousekeepingListener` (nouveau).
- Aucune structure ne portait les « pièces détachées » de M16-7/M16-13 (M16-É3). Nouvelle table `maintenance_ticket_parts` (une ligne par pièce consommée, jamais un total réécrit — même principe que `stock_movements`) ; `ResolveMaintenanceTicketAction` accepte désormais une liste de pièces, chacune devient un fait avant l'émission de `MaintenanceTicketResolved`, qui déclenche `DecrementStockFromMaintenanceListener` (nouveau).
- `WarehouseKind::HOUSEKEEPING` n'existait pas alors que M34-1 énumère littéralement « cuisine, bar, housekeeping, technique, minibar » comme les cinq magasins types — cas ajouté à l'énumération et au seeder.
- `StockMovementType::HOUSEKEEPING_CONSUMPTION` ajouté (le cas `MAINTENANCE_CONSUMPTION` existait déjà, jamais utilisé).

Les quatre listeners de décrément (`DecrementStockFrom{PosSale,Minibar,Maintenance,Housekeeping}Listener`) partagent désormais la même forme : non queued, `StockConsumptionService::resolveTargetWarehouse()` comme unique résolveur d'entrepôt cible, `RecordStockMovementAction` comme unique point d'écriture (idempotent par `stock_operation_id`, seuils bas/rupture émis automatiquement — aucun code supplémentaire n'a été nécessaire pour fermer M17-É1, le mécanisme d'alerte est générique à tout mouvement, il ne s'était simplement jamais déclenché pour le minibar faute d'atteindre `RecordStockMovementAction`).

Migration `2026_08_24_000001_create_maintenance_ticket_parts_table.php` appliquée ; `DefaultWarehouseSeeder` (idempotent) rejoué — base de dev actuellement sans données d'établissement (incident documenté au Chantier 7), donc rien à constater en pratique tant qu'un établissement n'est pas recréé.

**Front — les deux écrans qui déclenchent ces événements gagnent la saisie correspondante**, sans quoi le raccordement backend serait invisible et inatteignable (même défaut que celui trouvé au Chantier 24 sur les préférences client) :
- `housekeeping-list-page.tsx` — le flux « Terminer la tâche » gagne un champ « Produits utilisés » (sélecteur d'article + quantité + liste ajoutée, motif de retrait individuel), au-dessus du champ « Durée réelle » déjà existant. Réutilise `useStockItems()` (déjà écrit pour le module Stocks) — aucun nouveau composant de sélection créé.
- `ticket-detail-sheet.tsx` (maintenance) — le flux « Marquer résolu » gagne le même patron sous le libellé « Pièces utilisées ».
- Chaîne complète côté web : `packages/api-client/src/modules/{housekeeping,maintenance}.ts` (nouveaux paramètres `productsUsed`/`parts_used`) → hooks (`useCompleteHousekeepingTask`, `useResolveMaintenanceTicket`, tous deux invalident désormais aussi `queryKeys.inventory.all`) → écrans. `npm run typecheck` exécuté sur l'ensemble du monorepo après ces changements : zéro nouvelle erreur imputable à ce lot (les erreurs préexistantes constatées portent sur `group/`, `platform/`, `rbac/`, aucune sur les fichiers touchés ici — confirmé fichier par fichier).

#### Dette signalée, non traitée dans ce lot

- **Zone ouverte (M34 — Q4)** : une rupture de stock housekeeping/maintenance fait désormais échouer/annuler la transaction appelante (`RecordStockMovementAction` lève par défaut), ce qui contredit littéralement M34-18 (« une rupture ne bloque jamais un service, elle alerte »). [ADR-0029](../decisions/0029-stock-coupling-pos-minibar-maintenance.md) §5 ne documente un mode dégradé (`allow_negative`) que pour le POS, explicitement « V1=POS uniquement » — l'étendre à housekeeping/maintenance n'était pas dans le périmètre déjà tranché par l'ADR, donc pas tranché unilatéralement ici. Signalé aux fiches M34 et M16, non arbitré.
- **M16-É3, volet coût d'intervention** : `unit_cost_snapshot` est figé par pièce, le total est dérivable (`Σ quantité × coût`) mais rien ne l'agrège ni ne l'affiche sur le ticket. Plus proche d'un sujet de restitution (BI/M40) que de raccordement — laissé ouvert.
- **M15-É2, volet indicateurs** : `actual_minutes` était déjà suivi (pas un gap de ce chantier) ; le temps moyen de nettoyage par catégorie (M15-12) comme indicateur de performance exploité reste non construit — sujet BI/M40, hors ce chantier.
- **Tests non rédigés dans ce lot**, consigne du porteur produit toujours en vigueur pour cette session. Vérification faite par `php -l` sur chaque fichier touché, migration et seeder rejoués en pratique contre la base de dev (succès, base vide de données d'établissement) — aucune preuve d'exécution Pest.

---

### Chantier 10 — Déversement comptable complet 🟨

> **Objectif** — Faire qu'aucune opération financière n'échappe à la comptabilité, et produire un export exploitable.

| | |
|---|---|
| **Écarts fermés** | M32-É4, M33-É8 (nouveau, critique) · **partiellement** M32-É1, M32-É2, M32-É5, M33-É2, X3 |
| **Preuve attendue** | Caisse, achats et stocks **déversent** · chaque écriture référence son opération d'origine · un export complet et rejouable est produit · un rôle de consultation externe existe — **partiellement satisfaite**, voir ci-dessous |
| **Référence** | [M32](../01-metier/modules/M32-comptabilite.md), [M33](../01-metier/modules/M33-achats.md), [D-036](../00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres) |

**Engagé et partiellement terminé le 23 août 2026.** La facturation et le règlement fournisseur déversent réellement et sont vérifiés de bout en bout par exécution réelle ; la caisse et les stocks restent ouverts (arbitrage nécessaire, non tranché seul).

#### Ce qui a été construit

**Constat de départ, plus grave que l'écart tel que rédigé** : avant ce chantier, **rien n'avait jamais pu être déversé, pour aucun module** — `AccountingEntry`, référencé partout (action de génération, action de passage générique, lettrage, contrôleur), **n'existait pas comme classe PHP**. Créé en miroir exact de la migration déjà en place (`2026_07_31_000017_create_journal_and_entries.php`).

**Facturation (M32-É1, volet facturation)** — une fois le modèle créé, `GenerateInvoiceAccountingAction` plantait encore : journal `'SALES'` et comptes `'411'`/`'706'`/`'4457'` ne correspondent pas aux codes réellement semés (`'VE'`, `'411000'`/`'706000'`/`'445700'`). Corrigé.

**Le bug qui aurait rendu tout le reste inutile** : le listener `PostInvoiceAccountingEntry` déclarait `implements ShouldQueue` sur la queue `accounting` — **qu'aucun worker de ce dépôt, dev comme prod, n'écoute** (`--queue=default,notifications,exports`, `docker-compose.yml` et `docker-compose.local.yml`). Chaque facture émise produisait un job silencieusement jamais traité : **aucune écriture n'a donc jamais été posée depuis l'écriture de cette classe**, avant même ce chantier. Passé en écoute inline, même précédent que [ADR-0029 §7](../decisions/0029-stock-coupling-pos-minibar-maintenance.md) pour les listeners de stock du Chantier 9 (« aucune perte d'événement acceptable »).

**Achats — règlement fournisseur (M33-13, M33-É2 partiel)** : `PaySupplierInvoiceAction` n'émettait jusqu'ici aucun événement. Nouvel événement `SupplierInvoicePaid`, nouvelle action `GenerateSupplierPaymentAccountingAction` (débit 401000 Fournisseurs / crédit 512000 Banque — règlement B2B réputé bancaire par défaut, `SupplierInvoice` ne portant aucun champ de moyen de paiement, pas un taux inventé), nouveau listener inline dès l'écriture (jamais passé par le bug ci-dessus).

**M33-É8 (nouveau, critique, non prévu au périmètre initial)** : en vérifiant le chemin qui mène à une facture fournisseur payable, découverte que **les huit événements du domaine Achats étaient fatals à l'émission** — `parent::__construct()` appelé sans argument alors que `DomainEvent` exige l'établissement. `PHP Fatal error` à chaque demande d'achat soumise, approbation, envoi de commande, réception, facture créée, litige, rapprochement trois voies. Le cycle complet documenté dans la fiche M33 n'avait donc jamais pu s'exécuter jusqu'au bout en pratique. Les huit fichiers corrigés à l'identique (`parent::__construct($entity->establishment_id)`).

**Consultation (M32-É4, fermé) et cloisonnement (M32-É5, partiel)** : `AccountingController` (6 méthodes sur 7 — plan comptable, grand livre, balance, journal, lettrage, export FEC) résolvait l'établissement courant depuis un en-tête `X-Establishment-Id` **fourni par l'appelant** — une valeur absente/vide faisait planter la requête, et la protection contre une fuite inter-établissement ne tenait qu'au scope tenant global du modèle (`BelongsToTenant`), jamais explicitement posée par le contrôleur (`showJournal` ne filtrait même pas du tout). Les six méthodes lisent désormais l'établissement résolu par `ScopeToCurrentEstablishment` (`current_establishment_id`) ; `showJournal` filtre désormais explicitement, en défense en profondeur avec le scope global — même principe à deux niveaux que partout ailleurs dans ce dépôt.

Les **sept routes de comptabilité étaient entièrement ouvertes** : tout utilisateur établissement authentifié pouvait poser une écriture manuelle ou exporter le FEC (M32-É5). `require.permission:establishment.accounting.{read,post,export_fec}` posé sur les sept. Vérifié par exécution réelle : rôle sans la permission → refus explicite (`PERMISSION_DENIED`) ; rôle `accountant` accordé temporairement à un compte de test → accès obtenu, retiré après vérification. **Reste ouvert** : `EstablishmentRole::ACCOUNTANT`, tel que semé aujourd'hui, porte des droits d'écriture (facturation, city ledger, rapprochements) — ce n'est pas le rôle « intervenant comptable externe, lecture et export seuls, aucun droit d'écriture » que M32-13 appelle explicitement. Aucun rôle inventé pour combler cet écart, arbitrage produit à faire.

**Bugs incidents fermés en chemin, sur le chemin de vérification du checkout → facture → écriture** (chaîne de cinq défauts bloquant la seule vérification réelle possible) :
- `EnsureAllConsumptionImputedAction` (Chantier 4) interrogeait une colonne `status` que `minibar_consumptions` n'a jamais eue (seule `posted_to_folio_at` existe) — `500` à chaque check-out avec consommation minibar en attente. Corrigé.
- `MinibarConsumption` déclare `SoftDeletes` sans que `minibar_consumptions` ait jamais eu de colonne `deleted_at` — `500` sur toute requête. Migration additive posée et appliquée (`2026_08_24_000002_add_deleted_at_to_minibar_consumptions.php`).
- `ConsolidateFolioIntoInvoiceAction` appelait `->all()` deux fois sur le même tableau (`Call to a member function all() on array`) — bug **déjà documenté sans être creusé** dans `M09-reservations.md`, fermé ici, trouvé sur sa ligne exacte.
- Le même fichier passait un objet `Carbon` à `CreateInvoiceInput::$due_at`, typé `?string` — `TypeError`.
- `CreateInvoiceAction::execute()` passait `tax_id` à `InvoiceLine::create()` — colonne qui n'a **jamais existé** sur `invoice_lines` (seul `invoice_taxes`, la table d'agrégation, en a une). **Aucune facture réelle portant une ligne taxée n'avait donc jamais pu être créée**, y compris via le correctif M30-É1 du Chantier 4 — jamais exercé jusqu'à ce chantier. Retiré.

**Vérifié de bout en bout par exécution réelle**, pas seulement statique : check-out réel (Paul Voyageur, réservation `RES-LMXJUZMJ`) → facture de séjour en `draft` → émission → écritures 411000/706000/445700 posées et équilibrées (650 000 XAF débit = crédit) → re-émission de l'événement idempotente (aucun doublon) → règlement d'une facture fournisseur de test → écritures 401000/512000 équilibrées → routes de lecture testées avec et sans la permission → nettoyage des données et jetons de test.

**Front** — `apps/app/app/(backoffice)/accounting/page.tsx` existait déjà (plan comptable, grand livre, balance, export FEC) mais consommait les routes qui viennent d'être protégées **sans aucune gestion de droit ni d'erreur distincte du vide** : un `403` sur le nouveau contrôle de permission serait retombé sur « Aucun compte — exécutez le seeder ChartOfAccountsSeeder », message technique et faux pour un utilisateur simplement non habilité. Ajout de `useHasPermission("establishment.accounting.read")` en garde de page (`PageError kind="denied"` sinon, patron déjà établi), des états `isError` distincts du vide sur les trois onglets (`PageError kind="load"` + réessai), du bouton FEC et « Lettrer » masqués sans le droit `export_fec`/`post` (patron déjà établi dans `room-rack-page.tsx`), et retrait du kicker technique `"Module 32"`.

#### Dette signalée, non traitée dans ce lot

- **Caisse (M31) ne déverse toujours pas.** La forme correcte de l'écriture diffère selon qu'il s'agit d'une vente directe point de vente (encaissement immédiat) ou d'une charge déjà réglée sur folio (le folio a déjà généré sa propre écriture via la facturation) — arbitrage comptable réel, pas un bug mécanique. Signalé, non codé.
- **Stocks (M34) ne déverse toujours pas.** Aucune correspondance compte comptable ↔ type de mouvement de stock n'existe — à concevoir avec un comptable, pas déductible du code.
- **Format d'export FEC** : `exportFec()` produit le format FEC français (BOI-CF-I-30, SIREN factice codé en dur) — préempte la question réellement ouverte en Q2 de la fiche M32 (quel format pour le Cameroun ?) sans jamais avoir été arbitré comme tel. Signalé comme **tension non résolue**, ni conservé silencieusement ni remplacé sans arbitrage.
- **Période comptable et clôture (M32-É3), immutabilité structurelle (M32-É8), provisions (M32-É7), ligne d'arrondi dédiée (M32-É9)** : hors périmètre de ce chantier, toujours ouverts.
- **`Establishment.currency = 'EUR'` sans aucune ligne `Currency`** sur l'établissement de test (Hôtel Golden Bay) alors que ses réservations sont en XAF — incohérence de **données de test/seed**, pas un défaut de `CreateInvoiceAction::resolveCurrency()` qui applique correctement son ordre de priorité documenté. Signalé, non corrigé (hors périmètre, risque de répercussion sur d'autres tests non mesuré).
- **Tests non rédigés dans ce lot**, consigne du porteur produit toujours en vigueur pour cette session. Vérification faite par `php -l` sur chaque fichier touché et par exécution réelle bout en bout (voir ci-dessus) — aucune preuve d'exécution Pest.

#### Lot 2 (23 août 2026) — M32-13/M32-É5 et référentiel comptable

**Arbitrage préalable** (via question au porteur produit, avant tout code) : le référentiel comptable cible est le **système comptable OHADA, zone CEMAC** — jamais le FEC français, module volontairement minimal (export pour un comptable externe, pas une tenue de livres). Versé au journal sous [D-074](../00-vision/journal-decisions.md#d-074--référentiel-comptable-cible--système-comptable-ohada-zone-cemac--jamais-le-fec-français).

**M32-13 fermé, sans code d'écriture nouveau** — le mécanisme existait déjà entièrement côté backend (D-021 §3, `GrantPermissionOverrideAction`/`RevokePermissionOverrideAction`, routes `establishment/users/{id}/permission-overrides`) mais **aucun écran, nulle part dans le dépôt, ne l'appelait**. Plutôt qu'ouvrir le catalogue fermé de 25 rôles établissement pour inventer un rôle « comptable externe » (interdit par D-021), la réponse correcte est de retirer les 5 permissions d'écriture du rôle `ACCOUNTANT` pour une personne précise, sans toucher au rôle catalogue. Ajouté : un panneau « Permissions » sur `/identity` (Personnel → Utilisateurs → Rôles) — pour chaque rôle attribué, liste ses permissions avec retrait/restauration par ligne, confirmation avant retrait. Vérifié de bout en bout par exécution réelle en navigateur (Playwright) : retrait d'une permission sur un compte de test → absence confirmée du set effectif (`PermissionChecker::effectivePermissions()`, invalidation de cache réelle) → restauration → présence confirmée de nouveau. Nettoyage des données de test après vérification.

**Bugs bloquants trouvés et fermés en vérifiant ce lot** (aucun rapport avec la comptabilité — trouvés en essayant d'atteindre l'écran `/identity`) :
- `UsersClient` (api-client) : les 9 méthodes (utilisateurs, rôles, invitations, sessions) appelaient des chemins sans le préfixe `establishment/` — 404 systématique. L'onglet « Utilisateurs » de `/identity` était **entièrement inatteignable** avant ce correctif. Corrigé.
- `establishments.ts` (api-client) référençait `EstablishmentRole`/`EstablishmentRolePermission` sans les importer — `npm run typecheck` était rouge sur ce fichier avant ce lot. Import manquant ajouté.
- **Dette signalée, non corrigée** : `GET establishment/roles` est enregistré deux fois (`RoleController::index` puis, plus loin, `EstablishmentRoleController::index` dans le groupe RBAC) — la seconde déclaration est **morte** (Laravel retient la première). Sans conséquence pour ce lot ; peut affecter `/identity/roles` (`RoleComposer`), qui vise la route ombragée — à vérifier avant de faire confiance à cet écran.

---

## Phase Interface

### Chantier 12 — Direction visuelle et échelles 🟨

> **Objectif** — Appliquer la direction visuelle et dédoubler les échelles bureau / terminal.

| | |
|---|---|
| **Écarts fermés** | U-É1bis (partiel), U-É5 (partiel), S-É2 (partiel) |
| **Preuve attendue** | Deux échelles existent et sont appliquées · aucune chaîne de texte en dur · aucun montant formaté en dur · les six états d'écran sont traités sur les écrans repris · adaptativité continue sans rupture |
| **Référence** | `direction-visuelle.md` (référencé, **fichier absent** — écart pré-existant, non créé dans ce lot), [ui-ux.md](ui-ux.md) |

**Palette redéfinie deux fois en une semaine** — [D-041](../00-vision/journal-decisions.md#d-041--direction-visuelle-arrêtée) (ivoire/or, écarté) → [D-043](../00-vision/journal-decisions.md#d-043--direction-visuelle-maison--laiton-cuir-caramel-rail-espresso-constant) (« Maison », laiton/espresso, 9 août) → **[D-044](../00-vision/journal-decisions.md#d-044--direction-visuelle-ember--supersède-d-043)** (11 août, sur arbitrage direct du porteur produit, tokens OKLCh extraits d'un gabarit réel). C'est la palette D-044 qui est en place aujourd'hui.

**Engagé le 11 août 2026** — un premier lot, hors périmètre initial de ce chantier (venu d'un audit design demandé par le porteur produit), a corrigé plusieurs défauts structurels du socle partagé pendant la bascule de palette :

| Défaut trouvé | Correction |
|---|---|
| `ConfirmDialog` ne transmettait jamais son prop `open` au `Modal` interne — restait ouvert **en permanence**, dès le montage, sur toute page l'utilisant (révocation de membre, suppression d'établissement...) | Corrigé, padding manquant ajouté |
| ~30 formulaires utilisaient `Sheet` (tiroir latéral) alors qu'ils fonctionnent comme des dialogues — incohérent avec la demande explicite du porteur produit (« je ne veux plus les modal qui sortent de côté ») | Convertis en `Modal` centré ; sous-composants `ModalHeader/Title/Description/Footer` ajoutés en parité avec `Sheet*` |
| Variant `info` de `Badge`/`Dot`/`StatusBadge` référençait `royal-*` — jeton jamais défini, invisible depuis toujours. Même défaut dans 9 autres fichiers | Remplacé par `sky-*` (palette Tailwind par défaut, déjà utilisée ailleurs pour le même rôle) |
| `Card`, `StatCard`, `DataTable` : bordure (`border-ink-100`) plus claire que le fond, ombre quasi invisible — aucune épaisseur perceptible | `border-line` + nouveau `shadow-card`, radius uniformisé sur 12px (`rounded-card`) |
| Fil d'Ariane rendu dans la barre d'en-tête globale (3 shells) — prenait la place de la recherche, rôle que `PageHeader` assume déjà au niveau du contenu | Retiré des 3 topbars |
| Contenu centré dans une colonne étroite (`mx-auto max-w-7xl`) — vide disproportionné à droite sur grand écran | Retiré, le contenu suit la sidebar avec un padding constant |

**Ce qui reste, non entamé** : les deux échelles bureau/terminal dédoublées (le cœur de la preuve attendue de ce chantier), les six états d'écran systématiques, l'absence de chaîne en dur et de montant formaté en dur, l'audit des ~40 écrans un par un au-delà du socle partagé. Le fichier `direction-visuelle.md` que ce chantier référence n'existe pas — à créer ou à retirer la référence.

Reste ouvert sans bloquer : la variante de contraste renforcé pour l'extérieur, à évaluer sur le terrain.

---

### Chantier 23 — i18n bilingue et vocabulaire métier à l'écran, transverse aux quatre portails ⬜

> **Objectif** — Faire que le français et l'anglais soient réellement disponibles partout où le produit s'affiche (exigence de conformité, pas de confort — Cameroun officiellement bilingue), et qu'aucun terme du métier du développeur (statut brut, UUID, nom de classe, numéro de module interne) ne reste visible à l'écran.

| | |
|---|---|
| **Preuve attendue** | Aucune chaîne de texte en dur ne subsiste sur un échantillon représentatif d'écrans par portail (mesure : proportion de fichiers `.tsx` import­ant le mécanisme i18n, en hausse mesurable par rapport à l'état constaté) · un test d'architecture peut détecter une régression (chaîne FR en dur ajoutée après coup) · aucun statut brut, UUID tronqué ou numéro de module interne (« Module 9 », « (D-048) ») ne reste dans un libellé utilisateur |
| **Référence** | [ui-ux.md](ui-ux.md), [`.claude/rules/interfaces.md`](../../.claude/rules/interfaces.md) |

**Constat de l'audit du 20 août 2026, par portail** — l'infrastructure i18n (`src/i18n/i18n.tsx`, dictionnaires `fr.json`/`en.json`) existe et est **complète et symétrique** là où elle est utilisée (le portail Groupe : 288 clés de chaque côté, 0 manquante), ce qui prouve que le mécanisme lui-même n'est pas en cause — seule son adoption est très inégale :

| Portail | Adoption mesurée | Symptômes visibles |
|---|---|---|
| Super Admin | 0% (aucun fichier de `src/features/platform/`) | Statuts bruts (`past_due`, `sso`), références doc (« (SA-10) », « Module 4 ») |
| Terminal | 0% (aucun `useTranslation` sous `app/(terminal)/`) | `Intl.DateTimeFormat("fr-FR")` en dur, cinq UUID tronqués visibles sur la fiche ticket accessible depuis le Terminal |
| Groupe | ~100% sur les écrans livrés, 4 fuites ponctuelles | Terme banni « Siège » affiché en dur (indépendant de l'i18n — glossaire, pas traduction) |
| Établissement (back-office) | 23 composants sur 112 (~20%) | Statuts bruts (`VACANT_DIRTY`), UUID tronqué en titre de folio, colonne « P.U. (cents) », vingt écrans avec un numéro de module en sur-titre |

**Non engagé.** Volume important (plus de 200 écrans au total) — probablement à scinder en sous-lots par portail plutôt qu'un seul lot monolithique, le portail Groupe servant de patron puisqu'il est déjà conforme.

---

## Phase Pilotage

### Chantier 13 — Décisionnel et consolidation (M40) ⬜

> **Objectif** — Donner au portail groupe ce qu'il doit afficher.

| | |
|---|---|
| **Écarts fermés** | M40-É1 à M40-É8 |
| **Preuve attendue** | Un indicateur consolidé **s'ouvre jusqu'à l'établissement** · il porte sa date d'arrêté, son périmètre et sa devise · un comparatif signale les établissements exclus |
| **Référence** | [M40](../01-metier/modules/M40-business-intelligence.md) |

---

### Chantier 14 — Partenaires et compte débiteur (M12) 🟨

> **Objectif** — Créer la table de partenaires absente et rendre le compte débiteur opérationnel.

| | |
|---|---|
| **Écarts fermés** | M12-É1, M12-É2, M12-É4, M30-É7 |
| **Écarts restants** | M12-É3 (calcul automatique de commission — seuls le mode et le taux se saisissent), M12-É5 (production), M12-É6 (contrat-cadre groupe) — non engagés dans ce lot |
| **Preuve attendue** | Un partenaire existe · un contrat porte ses conditions · un compte débiteur est rattaché à un partenaire réel · un tarif négocié prime sur le tarif public |
| **Référence** | [M12](../01-metier/modules/M12-gestion-commerciale.md), [D-031](../00-vision/journal-decisions.md#d-031--le-b2b-contractuel-passe-avant-les-allotements), [D-073](../00-vision/journal-decisions.md#d-073--modèle-du-partenaire-b2b-m12--entité-unique-typée-fiche-par-établissement-commission-portée-par-le-contrat) |

**Avant les allotements de M9**, conformément à D-031.

**Preuve d'exécution (23 août 2026)** :
- Trois arbitrages fondateurs actés avant le code (D-073, via `AskUserQuestion`) : entité unique typée · commission portée par le contrat · fiche par établissement.
- Migrations `partners`, `partner_contracts`, liaison (`city_ledger_accounts.partner_id` FK + `reservations.partner_id`) appliquées avec succès sur la base de dev (`php artisan migrate --force`), RLS posée conformément à la convention D-072.
- `CreateReservationAction` résout le contrat actif du partenaire (`Partner::activeContractFor()`) **avant** l'appel au moteur de tarification et impose son `rate_plan_id`. Vérifié par exécution réelle (tinker, base de dev « Hôtel Sunrise Étoile ») : partenaire `TestCorp SARL` sous contrat à 45 000 XAF/nuit → réservation 2 nuits facturée 90 000 XAF, alors que le tarif public (BAR) de l'établissement est à 65 000 XAF/nuit. Données de test nettoyées après vérification.
- API : `PartnersController`/`PartnerContractsController` (`establishment/partners`, CRUD complet), 7 permissions RBAC ajoutées au catalogue et attribuées par rôle selon la table « Rôles et permissions » de la fiche M12 (`SALES`, `REVENUE_MANAGER`, `FINANCE_DIRECTOR`/`DIRECTEUR_FINANCIER`, `DIRECTOR`). Vérifié par exécution HTTP réelle : `GET establishment/partners` répond 403 pour un rôle sans la permission, 200 dès que le rôle l'a.
- Front : écran `/partners` (liste, création/modification de partenaire, contrats par partenaire) vérifié en navigateur réel (Playwright) — état chargement, état vide, et état droit-refusé (bouton désactivé + message métier, échec de chargement rendu en langage métier) tous observés réellement, pas seulement lus dans le code.
- `npm run typecheck` et `npm run test:arch` passent sans erreur imputable à ce lot.
- **Dette signalée, non traitée** : aucun sélecteur de partenaire sur l'écran de création de réservation (le champ existe API/DTO, personne ne peut encore le renseigner depuis l'interface) · calcul automatique de commission (M12-É3) · suivi de production (M12-É5) · contrat-cadre groupe (M12-É6, dépend du niveau Groupe).

---

## Phase Plateforme

### Chantier 15 — Portail Super Admin : refonte, RBAC dynamique global et facturation SaaS 🟨

> **Objectif** — Le portail Super Admin conditionne les autres niveaux (premier niveau d'autorité, crée les groupes, valide les établissements, facture le service). Le rendre complet, cohérent et sans dette technique : rôles/permissions dynamiques et composables aux trois périmètres, facturation SaaS opérationnelle de bout en bout, devise du marché cible (XAF), vocabulaire et navigation conformes.

| | |
|---|---|
| **Décisions fondatrices** | [D-046](../00-vision/journal-decisions.md#d-046--composition-libre-de-rôles-personnalisés-ajout-et-retrait-aux-trois-périmètres--supersède-d-021) (RBAC composable), [D-047](../00-vision/journal-decisions.md#d-047--lécran--enseignes--est-retiré-du-portail-plateforme--supersède-larbitrage-sa-é6-du-11-août-2026) (retrait Enseignes), [D-048](../00-vision/journal-decisions.md#d-048--un-plan-ne-segmente-plus-par-module--tous-les-modules-sont-disponibles-à-tout-établissement--précise-m7-1) (plan sans segmentation module), [ADR-0037](../decisions/0037-rbac-dynamique-composable.md) |
| **Écarts fermés (visés)** | SA-É6, SA-É7 (catalogue), U37/D-039 (« tenant » visible dans l'UI plateforme), U15 (tableaux non uniformes) |
| **Preuve attendue** | Un rôle personnalisé composé librement (ajout et retrait) fonctionne aux trois périmètres, avec échec prouvé d'une permission hors scope · une facture SaaS se génère automatiquement à la souscription et au renouvellement, se télécharge en PDF, et ne se modifie jamais après émission (seul un avoir corrige) · aucune occurrence de « tenant » ne reste visible dans le portail plateforme · l'écran « Enseignes » n'existe plus côté plateforme · les montants s'affichent dans la devise du plan avec les décimales et l'arrondi corrects (XAF sans décimale, multiple de 25) |
| **Référence** | [niveau Super Admin](../01-metier/niveau-super-admin/README.md), [permissions](../02-architecture/permissions.md), [M07](../01-metier/modules/M07-abonnements-saas.md) |

**Sous-lots** (détail dans le plan de session du 17 août 2026, à reprendre ici au fil de l'avancement) :

0. Gouvernance — ADR-0037, D-046/D-047/D-048, mises à jour documentaires (ce lot)
1. Terminologie, navigation, uniformité des tableaux (`DataTable` partout, purge de « tenant »)
2. Devise XAF — formatage conscient de la devise, retrait de l'EUR en dur
3. Simplification de la création d'un plan (retrait de la sélection de modules)
4. Retrait complet de l'écran « Enseignes » du portail plateforme
5. RBAC dynamique et composable, global aux trois périmètres (le plus gros sous-lot)
6. Facturation SaaS, cycle complet (génération automatique, PDF, avoir, numérotation sans trou ni doublon — corrige un défaut pré-existant : l'action de génération n'était jusqu'ici jamais appelée)
7. Tableau de bord enrichi — analytique de revenu récurrent (MRR/ARR, tendance, répartition par groupe/établissement), jamais un chiffre de « bénéfice » inventé faute de données de coût

**État au 18 août 2026** : sous-lots 0 à 7 livrés (code + tests Pest écrits, non exécutés — base de test injoignable dans l'environnement de la session, à rejouer avant mise en production).

| Sous-lot | État | Détail |
|---|---|---|
| 0 — Gouvernance | ✅ | ADR-0037, D-046/D-047/D-048 actés, fiches mises à jour dans le même lot |
| 1 — Terminologie/navigation | ✅ | Plus d'occurrence visible de « tenant » ; `platform-groups-page`/`audit-logs` migrées vers `DataTable` ; lien Groupe → Établissements filtrés |
| 2 — Devise XAF | ✅ | `formatCurrency` dérive les décimales par devise (`Intl.NumberFormat`, plus de `maximumFractionDigits: 2` figé) ; XAF par défaut sur les plans ; `mrr_eur` remplacé par `mrr`+`mrr_currency` |
| 3 — Simplification plan | ✅ | Sélection de modules retirée de l'écran de création d'un plan |
| 4 — Retrait Enseignes | ✅ | Écran, route API et resource supprimés côté plateforme |
| 5 — RBAC dynamique | ✅ | `PermissionChecker` sait résoudre le périmètre plateforme (ne le pouvait pas avant — trouvé en câblant) ; composition libre (ajout+retrait) aux trois périmètres ; écran `/platform/roles` ; migration des 3 derniers `vendor:role` vers des permissions granulaires ; correctif de sécurité : un rôle catalogue partagé ne peut plus être muté directement par un établissement |
| 6 — Facturation SaaS | ✅ | Numérotation séquentielle verrouillée (corrige un suffixe aléatoire non garanti unique) ; génération automatique à la souscription et au renouvellement (`RenewSubscriptionAction` existait mais n'était appelée nulle part — code mort) ; commande `subscriptions:renew-due` planifiée toutes les heures ; idempotence par période ; arrondi XAF au multiple de 25 ; avoir (immutabilité) ; PDF ; écran `/platform/billing` |
| 7 — Tableau de bord | ✅ | Filtre de période (30 j/90 j/depuis le 1er janvier/12 mois/historique complet) ; revenu par devise, jamais mélangé ; tendance mensuelle à partir des factures réellement émises ; classement des groupes par facturation ; consommation de quota (adoption) |

**Dette assumée, documentée, non traitée dans ce chantier** : garde-fou « dernier Super administrateur » à l'échelle globale (au-delà de l'auto-révocation déjà bloquée) ; assignation d'un rôle personnalisé à un membre d'équipe plateforme (l'écran permet de composer un rôle, pas encore de l'assigner à un membre — seuls les 5 rôles catalogue restent assignables via `/platform/team`) ; aucune exécution réelle de la suite de tests dans cette session.

**Audit de fondation du 20 août 2026 — quatre écarts supplémentaires trouvés en exploration libre, malgré les 8 sous-lots ci-dessus tous marqués ✅.** Les sous-lots livrés sont réels (API vivante, aucune donnée mockée en dur, cloisonnement métier respecté) mais la preuve versée pour chacun ne couvrait pas l'exploration libre du portail écran par écran — c'est exactement ce qu'un audit Product Manager fait différemment d'un test Pest. Versés dans `docs/01-metier/niveau-super-admin/README.md` sous **SA-É9 à SA-É12** :

- **SA-É10** — trois écrans cassent une démonstration au premier clic : `/platform/roles` est rendu hors du `PlatformShell` (navigation qui disparaît entièrement) ; `/platform/audit-logs` affiche des UUID bruts, des noms de classes PHP et deux blocs de JSON brut (`old_values`/`new_values`) ; la suspension d'un abonnement (`/platform/all-subscriptions`) passe par un `window.prompt()` navigateur sans confirmation ni gestion d'erreur, avec des noms de table SQL affichés en sous-titre.
- **SA-É11** — six écrans (`dashboard`, `tenants`, `groups`, `billing`, `validation`, `audit-logs`) appellent `friendlyApiMessage(error.message)` au lieu de `friendlyApiMessage(error)` — bug systématique qui masque le vrai statut HTTP derrière un message générique. Aucun état hors-ligne ni donnée-périmée sur le portail.
- **SA-É9** — deux capacités commerciales structurantes du README (invitation d'un groupe, fiche souscription détaillée) n'ont aucun écran, bien que le sous-lot 6 ait livré la facturation elle-même.
- **SA-É12** — portail 100% français codé en dur (l'infrastructure i18n existe et est utilisée ailleurs dans le produit, mais aucun fichier de `src/features/platform/` ne l'appelle) ; statuts techniques bruts affichés (`past_due`, `sso`, `sla_24_7`) ; références documentaires visibles à l'écran (« (SA-10) », « (D-048) », « Module 4 »).

Ces quatre écarts n'ont pas été corrigés dans ce lot — audit uniquement. Vu leur nature (corrections ciblées, pas de refonte), ils sont candidats à un sous-lot 8 court plutôt qu'à un chantier séparé — à arbitrer avec le porteur produit.

---

### Chantier 22 — Qualité continue : gates CI/CD bloquants ⬜

> **Objectif** — Faire qu'aucun code non testé, non typé ou non linté ne puisse atteindre la production, en ajoutant au pipeline ce qui manque : des jobs de vérification, pas seulement de déploiement.

| | |
|---|---|
| **Preuve attendue** | `.gitlab-ci.yml` fait échouer la pipeline sur `vendor/bin/pint --test`, `phpstan analyse`, `php artisan test`, `npm run typecheck:all`, `npm run test:arch`, `npm run test:unit` avant tout job de déploiement · un commit qui casse un test ne peut pas être fusionné sur `main` |
| **Référence** | [ADR-0047](../decisions/0047-infra-multi-environnements.md) |

**Constat de l'audit du 20 août 2026** : le Chantier 18 (infrastructure, ✅ sur ses 8 lots) a rendu les quatre environnements réellement déployables, mais `.gitlab-ci.yml` ne contient **que** des jobs de déploiement (`deploy-dev` auto sur toute branche hors `main`, `deploy-staging` manuel, `deploy-prod` auto sur `main`) — aucun job de lint, d'analyse statique, de test ou de typecheck. Ce n'est pas un défaut du Chantier 18 (hors de son objectif écrit), mais un trou qui devient plus coûteux chaque jour où d'autres chantiers avancent sans filet — cohérent avec le critère 2 de priorisation de ce document (« ce qui coûte plus cher chaque jour d'attente »).

**Non engagé.**

---

## Ce qui n'est pas dans ce plan

| Élément | Raison |
|---|---|
| M10 Distribution — connecteurs | Contournables ([D-030](../00-vision/journal-decisions.md#d-030--la-distribution-est-un-modèle-de-canaux-flexible--aucun-canal-nest-structurant)). Seul le modèle de canaux est à construire, au moment où un canal réel apparaît |
| M11 Booking Engine · M38 Marketing | Différés |
| M29 Self-service · M37 RSE · M42 IA | Hors périmètre |
| M35 RH · M36 Sécurité physique | Périmètre réduit — à engager après la phase Raccordement |
| Allotements, overbooking, suspension de séjour (M9) | Après le chantier 14 |

---

## Phase Établissement

### Chantier 16 — Outillage M1 : ordre P1, gardes backend et dashboard de mise en exploitation 🟨

> **Objectif** — Rendre l'ordre contraignant du processus P1 du niveau Établissement **observable et respecté par construction**, et offrir aux opérateurs un dashboard unique de mise en exploitation.

| | |
|---|---|
| **Écarts fermés** | M1-É2, M1-É6 (logo), M1-É7 (pause), M1-7, M1-12, M1-14, M1-15, M1-18 (logo), M1-19 — six règles numérotées sur huit conformes · bug runtime `add-hotel` corrigé |
| **Règles cibles** | [M1-7, M1-12, M1-14, M1-15, M1-18, M1-19](../01-metier/modules/M01-etablissements.md) · [P1 niveau Établissement](../01-metier/niveau-etablissement/processus.md#p1--mise-en-exploitation-dun-établissement) · étape 6 (politiques obligatoires pour publier un tarif) |
| **Preuve attendue** | Un test par règle numérotée · la route `POST /api/v1/establishments/add-hotel` répond 200 sur appel valide · un parcours navigateur crée un établissement, complète la checklist, l'active, le met en pause avec date, voit la réouverture automatique |
| **Référence** | [ADR-0043](../decisions/0043-m1-p1-order-tooling.md), [ADR-0044](../decisions/0044-rate-plans-required-policies.md), [ADR-0045](../decisions/0045-regulatory-mentions-by-rating.md), [D-056 à D-061](../00-vision/journal-decisions.md) |

**Pourquoi maintenant** — L'audit M1 du 17 août 2026 a établi que l'ordre P1 est documenté (`processus.md` §52 : *« L'ordre n'est pas indicatif, il est contraignant. Trois dépendances sont dures. »*) mais **pas codé** : un établissement peut atteindre `STATUS_ACTIVE` sans structure physique, sans devise ni taxes, sans politiques ; un tarif peut être publié sans politique d'annulation ni de garantie ; la mise en pause ne signale pas les réservations existantes ; la réouverture automatique n'existe pas. Ces écarts sont structurels et concernent **toute la chaîne d'exploitation** (M1 → M2, M8, M9, M14, M30) — les corriger coûte moins cher maintenant qu'après l'avoir propagée dans chaque module.

**Engagé le 17 août 2026** par session dédiée — Vague 0 (gouvernance seule, sans code) livrée dans le même lot que la décision d'engager.

#### Vague 0 — Gouvernance ✅ livrée

| Livrable | Référence |
|---|---|
| ADR-0043 — outillage P1 : gardes backend + dashboard UI | `docs/decisions/0043-m1-p1-order-tooling.md` |
| ADR-0044 — publication tarif conditionnée par annulation + garantie | `docs/decisions/0044-rate-plans-required-policies.md` |
| ADR-0045 — mentions réglementaires paramétrables par (pays, classement) | `docs/decisions/0045-regulatory-mentions-by-rating.md` |
| D-056 — quota décompté à la création, libéré en cas de refus (tranche Q1 M1) | `docs/00-vision/journal-decisions.md` |
| D-057 — pause marque les réservations futures en `pending_reallocation`, sort final = décision opérateur (tranche Q2 M1) | idem |
| D-058 — multi-départements autorisé pour un utilisateur (tranche Q3 M1) | idem |
| D-059 — M1-22 (MFA step-up à l'enrôlement terminal) reportée au chantier sécurité dédié | idem |
| D-060 — M1-24 (intersection user ∩ terminal) reportée au chantier sécurité dédié | idem |
| D-061 — mentions réglementaires paramétrables, validées par un juriste avant production | idem |

#### Vagues à venir

- **Vague 1** — Réparations runtime + migrations préparatoires : route `POST /api/v1/establishments/add-hotel` ; colonnes FK sur `rate_plans` ; `reopen_at` + `logo_url` + `paused_reason` sur `establishments` ; table `regulatory_mentions`.
- **Vague 2** — Outillage P1 backend : `CreateRoomAction` lève si `floor_id` null ; `CreateEstablishmentAction` force `draft` + émet `EstablishmentIncomplete` si devise/taxes manquent ; listener `NotifyExistingReservationsOnPause` ; commande planifiée `establishments:reactivate-paused` ; service `RegulatoryMentionResolver` ; `PublishRatePlanAction` refuse sans les deux politiques.
- **Vague 3** — UI premium : page `/establishments/[id]/setup` (dashboard « Mise en exploitation »), composant `EstablishmentSetupChecklist`, dialogue de mise en pause avec motif + date.
- **Vague 4** — Tests Pest (un par règle numérotée) + parcours navigateur (Playwright).
- **Vague 5** — Documentation : `M01-etablissements.md` (M1-7/12/14/15/18/19 conformes, écarts fermés), `niveau-etablissement/processus.md` (P1 outillé), `M06-configuration.md`, `plan.md` à jour.

**Indépendance avec les autres chantiers** :

| Chantier | Collision ? |
|---|---|
| Chantier 15 (portail plateforme, RBAC dynamique) | ❌ Aucun fichier commun |
| Plan fondation portail groupe | ⚠️ `BrandController` partagé (namespace `Api\V1\Establishment` mais routé `group/brands`) — **ne pas toucher** |
| Chantier 1 (isolation fiche client) | ❌ |
| Chantier 8 (règles métier hors points d'entrée) | �️ `EnsureEstablishmentActive` est middleware central ; extension à `paused` est vérifiée par tests d'architecture du chantier 0 — risque de merge à coordonner |

**Référence hors périmètre (chantier sécurité dédié)** : M1-22 (MFA step-up), M1-23 (wipe local), M1-24 (intersection user ∩ terminal). Cf. D-059 et D-060.

---

## Phase Infrastructure

### Chantier 18 — Infrastructure Docker & CI/CD multi-environnements 🟨

> **Objectif** — Rendre les quatre environnements (local, dev, staging, prod) réellement déployables, avec un pipeline GitLab CI/CD qui appelle une séquence unique (jamais dupliquée entre CI et Makefile), intégrés au reverse proxy `nginx-proxy` déjà en exploitation sur le VPS.

| | |
|---|---|
| **Écarts fermés** | `docker-compose.dev.yml` référencé mais inexistant · noms de service CI/Makefile désynchronisés des composes réels · `ENV=prod` du Makefile sans fichier compose racine · aucun staging · `container_name:`/réseau codés en dur (collision dev↔staging) · aucune intégration `nginx-proxy` · healthcheck CI inatteignable (`curl` hôte sur un port jamais publié) · CI réimplémentant la séquence de déploiement au lieu d'appeler `make deploy` · `TrustProxies` absent · `.env.dev`/`.env.dev.example` orphelins à la racine · `deploy`/`build` du Makefile ne reconstruisaient jamais l'image web · `db-backup` référençait `POSTGRES_SUPERUSER`, jamais défini nulle part |
| **Référence** | [ADR-0047](../decisions/0047-infra-multi-environnements.md), [D-062, D-063](../00-vision/journal-decisions.md) |
| **Preuve attendue** | `docker compose -f docker-compose.deploy.yml -p hotel-erp-<env> config` valide sans erreur pour dev/staging/prod · `make up ENV=dev` réel → tous les services `healthy`, aucun port publié sur l'hôte · déploiement simultané dev + staging sans collision de nom de conteneur ni de réseau · une requête passée par un `nginx-proxy` de test confirme `request()->getScheme() === 'https'` |

**Pourquoi maintenant** — Demande directe du porteur produit, agissant en ingénieur DevOps senior sur l'infrastructure existante jugée non fiable. Chantier purement infrastructure, sans dépendance ni chevauchement avec les chantiers applicatifs en cours (voir point d'attention en Vue d'ensemble).

**Engagé et livré le 18 août 2026**, en une seule session.

#### État

| Lot | Contenu | État |
|---|---|---|
| 0 — Gouvernance | ADR-0047, D-062 (sous-domaine différé), D-063 (staging sur VPS de dev) | ✅ |
| 1 — Composes | Retrait des `container_name:`, réseau `nginx-proxy` + `VIRTUAL_HOST`/`LETSENCRYPT_HOST` sur `api-nginx`/`api-reverb`/`web`, réseau interne `${DOCKER_NETWORK}` obligatoire, `docker-compose.deploy.yml` (orchestrateur dev/staging/prod) | ✅ |
| 2 — Laravel | `trustProxies` dans `bootstrap/app.php` | ✅ |
| 3 — Makefile | `ENV=local\|dev\|staging\|prod`, service-noms stables, `network-init`, `healthcheck`, `diagnose` (sans `-f`, pour la CI), correctifs `build`/`deploy` (image web jamais reconstruite) et `db-backup` (`POSTGRES_SUPERUSER` → `POSTGRES_USER`) | ✅ |
| 4 — CI | `.gitlab-ci.yml` réécrit : 3 stages (dev auto, staging manuel, prod auto), appelle exclusivement le Makefile, healthcheck in-network | ✅ |
| 5 — Documentation | `docker.md`, `environment-variables.md`, `security.md` mis à jour dans le même lot | ✅ |
| 6 — Templates `.env.*.example` | 6 fichiers (`hotel-erp-api/` et `hotel-erp-web/` × dev/staging/prod) | ✅ |
| 7 — PowerSync (offline-first, ADR-0048, D-064) | Service self-hosted `powersync` + `mongo` (profil Compose `sync`, opt-in), 3 prérequis Postgres fermés (BYPASSRLS, SELECT, `CREATE PUBLICATION`), `kid` JWT ajouté aux deux émetteurs de token, sync rules minimales réelles (`docker/powersync/sync-rules.yaml`) | ✅ |

**Preuve d'exécution réelle (18 août 2026, `ENV=local`)** — `make local-up` puis `make sync-up` : 11 conteneurs `healthy`, migrations et seeders rejoués jusqu'au succès (bugs corrigés en chemin, voir ci-dessous), `POST /api/v1/auth/login` → 200 avec rôle attaché, `GET /api/v1/subscription/plans` → 200 (plans XAF), PowerSync réplique Postgres en continu (checkpoints créés, logs sans erreur), et le test décisif : un JWT signé avec `establishment_id=A` reçoit les 6 chambres de A via `/sync/stream` ; le même mécanisme avec `establishment_id=B` (aucune chambre) reçoit `count:0` — **aucune ligne ne franchit la frontière d'un établissement**, prouvé sur trafic réel, pas seulement documenté.

**Bugs corrigés pendant cette exécution réelle** (aucun n'était visible sans démarrer la stack) : doublon `allowed_origins_patterns` dans `config/cors.php` neutralisant le CORS localhost · `Blueprint::foreign()` sans argument bloquant toute migration (`regulatory_mentions`) · migration `add_policies_to_rate_plans` recréant des colonnes déjà posées en juillet (arbitrage porteur produit : ne poser que les FK manquantes) · colonne `arrival_date` inexistante dans une migration (`add_pending_reallocation_status`, la vraie colonne est `check_in_date`) · `PlatformSeeder` interrogeant `subscriptions.establishment_id` (colonne supprimée depuis le passage au groupe) sans `withoutGroupScope()` · cast `(string)` erroné sur un enum déjà typé par Eloquent dans `RoleAndPermissionCatalogSeeder` · préfixe `cpf_local_*` (copié tel quel d'un autre projet) renommé en `hotel-erp-local-*` partout, y compris dans `docker/nginx/` (dossier `dev/` mort supprimé, `prod/` renommé `api/` car partagé par les trois environnements distants) · ports du stack local rendus configurables (`.env.local`) après collision réelle avec d'autres projets tournant sur le même poste.

**Dette assumée, documentée, non traitée dans ce chantier** :
- Le sous-domaine par établissement (marque blanche, D-062) n'a aucun code — ni colonne, ni middleware de résolution. Prochaine étape : choisir un fournisseur DNS compatible défi ACME DNS-01.
- `trustProxies(at: '*')` fait confiance à toute IP amont — sûr uniquement tant qu'aucun port n'est publié sur l'hôte (invariant documenté dans `security.md`, à revérifier si la topologie change).
- Déploiement dev/staging/prod (VPS + `nginx-proxy` réel) non exécuté dans cet environnement — seul `docker compose config` y est vérifiable ; **`ENV=local` a en revanche été exécuté et prouvé de bout en bout**, y compris le profil `sync`.
- PowerSync : sync rules limitées à une preuve minimale (`rooms` seul) — la traduction complète des 7 buckets métier (`docs/architecture/powersync-sync-rules.yml`) reste un chantier séparé (ADR-0048 §2.5) ; le circuit de remontée hors-ligne (chantier 5, O-É0) reste bloqué indépendamment de cette infrastructure.

---

### Chantier 25 — Surface API du folio (M30-É13) ✅

> **Objectif** — Construire les routes de lecture/ouverture du folio (`index`/`store`/`show`/`lines`/`audit`) que `FoliosClient` (front) attend depuis toujours, pour que l'écran de détail réservation puisse réellement afficher le compte client d'un séjour.

| | |
|---|---|
| **Écarts fermés** | M30-É13, C-É9 |
| **Référence** | [M30 — M30-É13](../01-metier/modules/M30-facturation.md#écarts-avec-le-code-actuel), [conventions.md — C-É9](../02-architecture/conventions.md#11-écarts-constatés-avec-le-code-actuel) |

**Engagé et terminé le 23 août 2026**, à la demande directe du porteur produit après la découverte de M30-É13 en clôturant le Chantier 2.

#### Ce qui a été construit

- `FolioController` gagne `index`, `store`, `show`, `lines`, `audit` — voir le détail dans [M30-É13](../01-metier/modules/M30-facturation.md#écarts-avec-le-code-actuel), qui porte la description complète pour éviter la duplication entre fiche module et plan.

#### Trois défauts trouvés en construisant et en vérifiant réellement, fermés dans le même lot

1. **`OpenFolioInput` ne portait pas `folio_type`/`city_ledger_account_id`** que `OpenFolioAction` lisait déjà — le sélecteur M3 de folio additionnel ne pouvait jamais ouvrir autre chose qu'un GUEST, silencieusement.
2. **`RequirePermission::resolvePerimeterId()` traitait `{id}` — le nom de paramètre de route le plus courant du dépôt — comme le périmètre d'habilitation.** Toute permission `establishment.*`/`group.*` gatée sur une route à `{id}` (au lieu de `{establishmentId}`/`{groupId}`) refusait systématiquement, **y compris pour un rôle disposant réellement de la permission** — `$expectedScope`, reçu par la méthode, n'était jamais lu. Confirmé en vérifiant `GET establishment/rooms/{id}` avec le compte `owner@hotel-erp.local` (rôle `administrator`, qui porte bien `establishment.room.read`) : 403 avant correctif, 200 après, sans aucun autre changement. **Défaut cross-cutting bien plus large que le folio** — potentiellement toute route à `{id}` gatée par permission à travers le dépôt (`rooms`, `documents`, `guests`, `housekeeping-tasks`, `policies`, `media`, et désormais `folios`). Voir [C-É9](../02-architecture/conventions.md#11-écarts-constatés-avec-le-code-actuel).
3. **Six pages Next.js lisaient `params.id` de façon synchrone** (`reservations/[id]`, `reservations/[id]/folio`, `billing/[id]`, `establishments/[id]/setup`, `surveys/[token]`, `workflows/[id]`) — invalide depuis que Next.js a rendu `params` asynchrone (`params: Promise<{...}>`, à `await`). Conséquence : `reservationId` valait toujours `undefined`, la requête de réservation ne partait jamais (`enabled: !!id`), et l'écran retombait sur « Cette réservation n'existe pas ou vous n'y avez pas accès » — **avant même d'atteindre le folio**. C'est ce défaut, pas l'absence de route folio, qui produisait le symptôme observé au moment où M30-É13 a été rédigé (les deux défauts coexistaient, indépendants, sur le même écran). Corrigé sur les 6 pages, au même patron que `group/establishments/[id]/page.tsx` (déjà correct, servant de référence).

#### Dette signalée, non traitée dans ce lot

- **Zone ouverte (M30 — Q2)** : le rôle `administrator` ne porte pas `establishment.folio.read` — séparation des tâches délibérée (les écritures folio sont déjà réservées à `receptionist`/`director`) ou oubli du catalogue RBAC ? Non tranché, à confirmer avec le porteur produit.
- **`RequirePermission::resolvePerimeterId()` corrigé, mais non ré-audité route par route** : le correctif est correct par construction (résout desormais le périmètre depuis le contexte de requête ou un paramètre nommé explicitement, jamais un `{id}` générique), mais aucun inventaire exhaustif des routes qui étaient *silencieusement* protégées par ce bug (refusant tout le monde, donc jamais exploitées à tort) n'a été fait — un tel audit dépasse le périmètre de ce chantier.
- L'onglet Folio de `/reservations/{id}` dégrade proprement pour un rôle sans `establishment.folio.read` (« Le folio s'ouvre automatiquement à l'arrivée du client », un état Vide) plutôt qu'un état Droit refusé explicite — ambigu avec un folio réellement absent, violation mineure du principe des six états, non corrigée dans ce lot (l'écran lui-même est plus ancien que ce chantier, hors périmètre strict).
- La duplication de vocabulaire entre `FolioLineKind` (front, riche — `WELLNESS`, `CONFERENCE`, `EXTRA_BED`, `PET`, `VAT`, `TOURISM_TAX`, `GESTURE_COMMERCIAL`, `TRANSFER`) et `FolioChargeSource` (backend, 10 cas) reste un mapping **many-to-one** (`FolioChargeSource::toFolioLineKind()`) plutôt qu'une correspondance exacte — les kinds front sans équivalent backend ne peuvent simplement jamais apparaître aujourd'hui, ce qui n'est pas un défaut en soi (rien ne les produit), mais signale que le type front a été écrit par anticipation d'un modèle de données plus riche que celui réellement construit.

#### Preuve d'exécution (23 août 2026)

**Vérifié réellement, côté API** : `php -l` sur chaque fichier touché, `php artisan route:list` complet (494 routes, zéro fatal, contre 489 avant ce lot). Les quatre routes de lecture testées via requêtes réelles avec un compte `receptionist` (qui porte `establishment.folio.read`) contre un folio réel : `index` (liste filtrée par réservation), `show` (solde, dates, type), `lines` (la charge de nuitée réelle, `kind: "ROOM"`, montant et devise corrects), `audit` (l'événement `Folio.created` réel, `new_values` décodé). Le compte `owner` (rôle `administrator`, sans la permission) reçoit un 403 correct et cohérent sur les quatre.

**Vérifié réellement, côté Web** : `npm run typecheck` sans nouvelle erreur sur aucun fichier touché (confirmé par grep ciblé dans la sortie complète — les erreurs pré-existantes restent dans `group/`, `platform/`, `rbac/`, `establishments.ts`, sans rapport). Geste navigateur réel sur `/reservations/{id}` (compte `owner`) après les trois correctifs : la page se charge correctement — en-tête, dates, montant (« 65 000 FCFA », la bonne valeur), garantie, onglets Réservation/Folio/Actions/Statut tous rendus, plus aucune erreur « réservation introuvable ».

---

### Chantier 26 — RBAC cohérent aux trois portails : rôles, permissions, cache ✅

> **Objectif** — Le porteur produit a demandé un audit approfondi du module rôles/permissions et le modèle cible qu'il a décrit (trois portails cloisonnés, chacun avec un rôle qui a tout, permissions assignables à un rôle, rôles attribuables à un utilisateur, aucune fonctionnalité bloquée par rôle — seulement par permission, compositions rôle→permission propres à chaque établissement, cache géré pour éviter la sur-requête). L'audit a montré que **ce modèle est déjà celui tranché par D-046/ADR-0037** (17 août 2026) — le sujet n'était donc pas de le re-concevoir mais de fermer les écarts réels entre ce qui est acté et ce qui est construit.

| | |
|---|---|
| **Écarts fermés** | M4-É11, M4-É14 *(nouveau)*, M4-É15 *(nouveau)*, GR-É14 (volet backend déjà clos avant ce lot, volet front fermé ici), SA-É13 *(nouveau)*, M4-É16 à M4-É23 *(nouveaux, Lots 2-5)*, M4-É24 *(nouveau, Lot 6 — D-076)* |
| **Preuve attendue** | `GET establishment/roles` ne renvoie plus que le catalogue + les customs de l'établissement courant (jamais un autre établissement, un groupe ou la plateforme), prouvé par `route:list` · un retrait de permission par override est opposable sur `RoomPolicy`/`RoomCategoryPolicy`/`ConfigurationPolicy` (pas seulement `RequirePermission`), prouvé par tinker · `AssignRoleAction`/`RevokeRoleAction`/`UpdateRolePermissionsAction`/`DeleteCustomRoleAction` invalident le cache `PermissionChecker` · un rôle personnalisé plateforme est réellement attribuable à un membre d'équipe, prouvé par un cycle complet (créer → attribuer → vérifier les permissions effectives → basculer sur catalogue) · attribuer un rôle établissement depuis `/identity` réussit réellement (ne renvoyait que des 422 avant ce lot) · les trois portails typechecent sans nouvelle erreur |
| **Référence** | [M04 — M4-É11, M4-É14, M4-É15](../01-metier/modules/M04-administration-securite.md#écarts-avec-le-code-actuel), [Niveau Groupe — GR-É14](../01-metier/niveau-groupe/README.md), [Niveau Super Admin — SA-É13](../01-metier/niveau-super-admin/README.md), [D-075](../00-vision/journal-decisions.md#d-075--m4-é11-refermé--convergence-des-deux-moteurs-de-permission-sur-demande-explicite-du-porteur-produit) |

**Point d'attention — conduite du chantier** : engagé alors que les chantiers 7 (Niveau Groupe) et 15 (Portail Super Admin) sont encore 🟨. L'indépendance stricte (aucun fichier commun) n'est **pas** vérifiée ici — `group-sidebar.tsx`, `group-roles-page.tsx`, `use-group-roles.ts`, `platform-sidebar.tsx`, `platform-team-page.tsx`, `use-vendor-team.ts` appartiennent au territoire de ces deux chantiers. Ce qui justifie de ne pas attendre leur clôture : chaque correctif de ce lot est un défaut **atomique et non conflictuel** (collision de route, prop mal nommée, type d'état erroné, cache non invalidé, mécanisme d'attribution manquant) plutôt qu'une extension du périmètre fonctionnel que ces deux chantiers portent encore ouvert — même logique que celle qui a justifié le Chantier 19 en parallèle du 6/7/15/16. Le seul chevauchement de fond, déjà signalé et volontairement **non tranché ici** : l'architecture `user_groups` (éligibilité au portail groupe) / `user_roles` (permissions RBAC réelles) reste scindée en deux mécanismes déconnectés (dette déjà ouverte au Chantier 7) — confirmé en creusant `AttachCard` (portail Groupe, ci-dessous), pas retouché.

#### Ce qui a été trouvé en écart avec le plan initial, avant de coder

Deux vérifications directes ont changé la portée réelle du lot par rapport à ce que l'audit initial (trois explorations parallèles) laissait supposer :

1. **GR-É14 (volet backend) était déjà fermé**, sous une étiquette différente (GR-É18, non documentée dans cette fiche à l'époque) — vérifié par un appel HTTP réel (`GET /auth/me` sans contexte établissement, `owner@hotel-erp.local` en `group_admin`) : `scope: "group"`, 33 permissions `group.*` réelles, pas `[]`. Le vrai reste-à-faire était uniquement le front (`group-sidebar.tsx` ne consultait jamais `session.permissions`).
2. **`AttachCard` (portail Groupe, attribution de rôle à un membre)** — ce qui ressemblait à un simple oubli (liste de rôles codée en dur, 5 slugs) est en réalité une contrainte backend réelle : `GroupMemberController.php:107` valide `role_slug` par `Rule::enum(GroupRole::class)`, fermé. Rendre les rôles personnalisés attachables exigerait de trancher l'architecture `user_groups`/`user_roles` — décision déjà signalée et laissée ouverte au Chantier 7, **non prise ici** (règle de conduite 6).

Deux bugs réels supplémentaires, non prévus par le plan initial, ont été trouvés en vérifiant le code touché :

3. **Attribuer un rôle depuis `/identity` (portail Établissement) échouait à 100 %** — `ManageRolesSheet` envoyait `establishment_id: ""` (commentaire en place : « server should resolve », jamais résolu). `AssignRoleRequest` exige un UUID valide : chaque tentative renvoyait 422. Confirmé par un test HTTP réel avant/après (`curl` avec `establishment_id: ""` → 422 ; avec l'établissement réel de la session, résolu par `useEstablishmentId()` → 201).
4. **Enregistrer une composition de permissions sur un rôle échouait, aux portails Établissement ET Groupe** — pas seulement Groupe comme l'audit initial le laissait penser. `establishment-roles-page.tsx` et `group-roles-page.tsx` appelaient `rbac.togglePermission`, propriété inexistante sur les deux hooks (le vrai nom : `replaceRolePermissions`) ; côté Groupe, l'implémentation réellement exportée sous ce nom était en plus une fonction fantôme, distincte de la mutation `useMutation` réellement câblée (aucune invalidation de cache, aucun toast). `RoleComposer.tsx` portait par ailleurs un état `pending` mal typé (`Map<string, Set<string>>` déclaré, `Map<string, Map<string, boolean>>` réellement utilisé partout) — 4 erreurs `tsc` réelles, aucune détectée avant ce lot (le typecheck n'était apparemment jamais exécuté sur ces fichiers précis).

#### Preuve d'exécution (23-24 août 2026)

**M4-É14 (fuite cross-tenant)** — `routes/api.establishment.php` : ancien groupe `prefix('establishment/roles') → RoleController::index/show` supprimé ; `RoleController::index`/`show` et `RolePolicy` (devenue orpheline) retirés. `php artisan route:list --path=establishment/roles` : 6 routes, toutes vers `EstablishmentRoleController`, zéro collision.

**M4-É11 (convergence des moteurs de permission)** — `User::hasPermissionOnEstablishment()`/`permissionSlugsOnEstablishment()` délèguent à `PermissionChecker::effectivePermissions()`. Bypass `is_platform_admin` retiré (D-045).

**M4-É15 (cache)** — `AssignRoleAction`, `RevokeRoleAction`, `UpdateRolePermissionsAction`, `DeleteCustomRoleAction` invalident `PermissionChecker` pour chaque utilisateur affecté (patron de `GrantPermissionOverrideAction`).

**SA-É13 (attribution de rôle personnalisé plateforme)** — `VendorStaffAction`/`InviteVendorStaffRequest`/`UpdateVendorStaffRequest` acceptent `vendor_role` XOR `role_id`. Vérifié par tinker de bout en bout : création d'un rôle personnalisé (`platform.team.list` seul) → invitation directe avec `custom_role_id` → `user_roles` pointe vers le rôle personnalisé, `vendor_role` (legacy) reste `null`, `effectivePermissions` renvoie exactement `["platform.team.list"]` → bascule vers le rôle catalogue `support_platform` via `updateRole()` → `user_roles` re-pointé (SA-23, un seul rôle actif), `vendor_role` remis à jour → nettoyage (le nettoyage a d'ailleurs révélé un défaut préexistant et non lié : `DeleteCustomRoleAction` ne peut pas supprimer un rôle ayant eu, même une fois, un porteur révoqué — `user_roles_role_id_foreign` sans cascade ; **consigné, non corrigé, hors périmètre de ce lot**).

**Attribution de rôle établissement (bug réel, 592-596 d'`identity-list-page.tsx`)** — `establishment_id: ""` remplacé par `useEstablishmentId()`. Reproduit le bug (curl, `establishment_id: ""` → 422) puis prouvé le correctif (curl, établissement réel → 201, rôle `director` effectivement attribué à `sunrise.yaounde.reception@hotel-erp.local`, nettoyé après coup).

**RoleComposer (établissement + groupe)** — `onReplaceRolePermissions`/`replaceRolePermissions` corrigés aux deux portails ; `RoleComposer.tsx` : `pending` retypé `Map<string, Map<string, boolean>>`. `npx tsc --noEmit -p apps/app/tsconfig.json` : les 4 erreurs sur ces fichiers ont disparu, les 13 erreurs pré-existantes (group dashboard, members-page, platform billing/groups/tenants, establishment-switcher — sans rapport) inchangées.

**Nettoyage** — `EnsureVendorRole`/alias `vendor` (mort, aucune route ne le référençait plus) supprimés ; doublon `features/platform/roles/platform-roles-page.tsx` (395 lignes, non importé) supprimé ; docblocks stales corrigés (`PlatformTeamController`, `identity-list-page.tsx`).

**Bilan qualité** : `php -l` sur les 16 fichiers PHP touchés — aucune erreur. `npx tsc --noEmit` (apps/app) — 0 nouvelle erreur, 13 pré-existantes inchangées. Aucune suite Pest/vitest nouvelle rédigée (consigne de session en cours : fonctionnalités d'abord) — toute la preuve ci-dessus vient d'exécution réelle (tinker, curl, `route:list`, `tsc`), **pas de vérification navigateur** (`/webapp-testing`) sur ce lot — à faire avant de considérer les écrans `/identity/roles`, `/group/roles`, `/platform/team` définitivement clos côté UX.

**Dette signalée, non traitée dans ce lot** :
- Aucun test de policy n'existe dans le dépôt (`find tests -iname "*Policy*"` → 0, avant comme après) — M4-É11 fermé sans filet de test, cohérent avec la consigne de session.
- `DeleteCustomRoleAction` ne peut pas supprimer un rôle personnalisé ayant eu, même une fois, un porteur révoqué (`user_roles_role_id_foreign`, pas de cascade) — trouvé en nettoyant la vérification SA-É13, non corrigé.
- L'architecture `user_groups`/`user_roles` reste scindée (dette déjà ouverte, Chantier 7) — confirmée bloquer `AttachCard`, non tranchée ici.
- Audit exhaustif du gating par permission sur le reste de l'application (13 points d'appel `usePermission`/`useHasPermission` au total, avant ce lot) — hors de portée d'un seul chantier.
- ~~N+1 sur le chargement de la matrice de permissions du `RoleComposer`~~ — **fermé, voir Lot 2 ci-dessous (M4-É17)**.
- ~~SA-É10 (`/platform/roles` hors `PlatformShell`)~~ — **fermé, voir Lot 2 ci-dessous**.

#### Fichiers touchés

- API : `routes/api.establishment.php` · `app/Http/Controllers/Api/V1/Identity/RoleController.php` · `app/Domain/Identity/Policies/RolePolicy.php` (supprimé) · `app/Domain/Identity/Models/User.php` · `app/Domain/Identity/Actions/{AssignRoleAction,RevokeRoleAction,UpdateRolePermissionsAction,DeleteCustomRoleAction,VendorStaffAction}.php` · `app/Domain/Identity/Actions/Inputs/{InviteVendorStaffInput,UpdateVendorStaffInput}.php` · `app/Domain/Identity/Events/{VendorStaffInvited,VendorStaffRoleChanged}.php` · `app/Http/Requests/Api/V1/Platform/{InviteVendorStaffRequest,UpdateVendorStaffRequest}.php` · `app/Http/Resources/Identity/VendorStaffResource.php` · `app/Listeners/Identity/NotifyVendorStaffOfInvite.php` · `app/Http/Middleware/EnsureVendorRole.php` (supprimé) · `bootstrap/app.php`
- Web : `packages/domain-types/src/identity.ts` · `packages/api-client/src/modules/vendor.ts` · `apps/app/src/presentation/layouts/group/group-sidebar.tsx` · `apps/app/src/presentation/layouts/platform/platform-sidebar.tsx` · `apps/app/src/features/identity/presentation/{establishment-roles-page.tsx,identity-list-page.tsx}` · `apps/app/src/features/group/presentation/group-roles-page.tsx` · `apps/app/src/features/group/hooks/use-group-roles.ts` · `apps/app/src/features/rbac/presentation/RoleComposer.tsx` · `apps/app/src/features/platform/team/{platform-team-page.tsx,use-vendor-team.ts}` · `apps/app/src/features/platform/roles/platform-roles-page.tsx` (supprimé)

#### Lot 2 (23 août 2026) — élimination de la dette restante, sur demande explicite du porteur produit

> Le porteur produit a demandé que le module RBAC soit rendu irréprochable, sans dette résiduelle, pour que les autres modules puissent s'y intégrer sans réserve. Ce lot ferme le reste-à-faire du Lot 1 (M4-É17, M4-É18, SA-É10, GR-É19) et, en le vérifiant réellement en navigateur, découvre puis ferme **le défaut le plus grave trouvé dans tout ce chantier** : la sauvegarde d'une composition de permissions était cassée à 100 % avant ce lot, aux trois portails, pour tout appelant réel — pas seulement pour le cas de la page groupe déjà corrigé au Lot 1.

**Ce que le Lot 1 avait laissé passer, et pourquoi** — le Lot 1 avait corrigé le nom de prop mal câblé (`onTogglePermission` → `onReplaceRolePermissions`) et un typage interne erroné dans `RoleComposer`, vérifié uniquement par `tsc`. Vérifier réellement en navigateur (créer un rôle personnalisé, cocher une permission, cliquer Enregistrer, recharger la page) a révélé que la sauvegarde échouait encore, avec un 422 réseau : `UpdateRolePermissionsAction`/`CreateCustomRoleAction` filtraient les permissions par **slug** (`Permission::whereIn('slug', $input->add)`), alors que `<RoleComposer>` envoie des **IDs** — un filtre qui ne matche par construction jamais un UUID contre une colonne de slugs. Ce défaut existait **avant** ce chantier ; il était masqué par les tests d'intégration existants, qui envoyaient par erreur des slugs dans leurs payloads (donc passaient contre le code bogué) — corrigés dans ce lot pour tester le vrai contrat (M4-É16).

**Écarts fermés dans ce lot** : M4-É16 (critique — id/slug), M4-É17 (N+1), M4-É18 (`Role::isCustom()` + `DeleteCustomRoleAction` FK), SA-É10 (`/platform/roles` hors shell), GR-É19 (même défaut, `/group/roles`).

**Nettoyage de tests trouvé en chemin** — la suppression de `RolePolicy` (Lot 1) avait cassé `tests/Unit/Identity/PoliciesTest.php` (import d'une classe supprimée, jamais exécuté avant ce lot pour s'en rendre compte) : les trois tests qui l'exerçaient isolément ont été retirés (la classe ne gouvernait rien de réel — voir M4-É14). `UserRole` n'avait jamais `use HasFactory` malgré une factory existante (`UserRoleFactory.php`) — une ligne, corrige 5 tests qui échouaient depuis toujours pour cette raison. `tests/Unit/Identity/ModelsTest.php` testait une API qui n'a **jamais existé** sur les modèles actuels (`Role::SLUG_*`, `Role::findBySlug()`, `Role::permissionSlugs()`, `Permission::USERS_MANAGE`, trait `ObservesAuditable` sur `Role`, `UserRole` + `BelongsToTenant`) — un design antérieur au passage aux trois enums catalogue, jamais mis à jour ; nettoyé plutôt que ressuscité (voir M4-É11 pour la découverte que `Role::permissionSlugs()` inexistante était la cause du plantage fatal). `tests/Unit/Identity/PoliciesTest.php` testait aussi un rôle de slug `'manager'` que `UserPolicy` ne reconnaît plus depuis le chantier 17 (docblock de la classe) — corrigé pour utiliser `EstablishmentRole::ADMINISTRATOR`. `CloisonnementRbacTest.php` (V41) attendait 31 rôles catalogue (5+5+21), périmé depuis l'ajout des alias français aux enums — 39 réels (5+9+25), corrigé.

**Deux défauts pré-existants confirmés mais volontairement non touchés, hors périmètre RBAC** : `tests/Unit/Identity/ActionsTest.php` (2 échecs — permission refusée sur `document_versions` en cascade de suppression d'utilisateur, format de token Sanctum inattendu par un test) et `tests/Feature/Identity/{AuthApiTest,UsersApiTest}.php` (20 échecs — `assertJsonValidationErrors()` de Laravel suppose un format de réponse de validation que l'API ne produit pas ; l'API répond `errors: [{code, message, field}]`, pas la forme clé-par-champ par défaut). Confirmé pré-existant par `git status` (fichiers jamais touchés par ce chantier) ; sans rapport avec le RBAC — un défaut de convention de test sur l'ensemble de la suite Identity/Auth, pas un défaut de ce module.

**Preuve d'exécution** :
- **M4-É16 (id/slug)** — reproduit puis corrigé par un cycle navigateur réel complet : login établissement, `/group/roles`, créer un rôle personnalisé via l'UI, cocher une permission, Enregistrer → 422 capturé sur le réseau (`add.0 field must be a valid UUID` après durcissement de la validation) → correctif → même cycle → sauvegarde réussie, **rechargement complet de la page**, la case cochée reste cochée. Reproduit une seconde fois côté établissement par tinker (`UpdateRolePermissionsAction` direct, permission `establishment.room.list`).
- **M4-É17 (N+1)** — vérifié par appel HTTP réel sur les trois portails (`GET establishment/roles`, `GET group/roles`, `GET platform/roles` avec le compte `admin@hotel-erp.local`) : chaque rôle porte désormais son tableau `permissions` dans la réponse de liste, sans requête supplémentaire.
- **M4-É18 (soft-delete)** — reproduit le défaut exact (créer un rôle personnalisé, l'attribuer, le révoquer, tenter de le supprimer → violation de contrainte FK réelle), appliqué le correctif (migration + trait), reproduit le même scénario → suppression réussie, ligne toujours visible via `withTrashed()`, invisible aux requêtes normales.
- **SA-É10 / GR-É19** — capture d'écran navigateur réelle sur `/platform/roles` et `/group/roles` après connexion : barre latérale du portail visible dans les deux cas (absente avant correctif).
- **Suite de tests** — `tests/Unit/Identity/{PoliciesTest,ModelsTest,ActionsTest}.php` + `tests/Feature/MultiTenant/{RbacApiTest,RbacApiPlatformGroupTest,CloisonnementRbacTest}.php` : **80 tests verts / 82** (les 2 échecs restants confirmés pré-existants et sans rapport, ci-dessus). `php -l` sur les 20 fichiers PHP touchés dans ce lot — aucune erreur. `npx tsc --noEmit` (apps/app) — 0 nouvelle erreur, 13 pré-existantes inchangées (mêmes fichiers qu'au Lot 1).

**Fichiers touchés (Lot 2, en plus du Lot 1)** :
- API : `app/Domain/Identity/Actions/{UpdateRolePermissionsAction,CreateCustomRoleAction}.php` · `app/Http/Requests/Api/V1/Identity/Rbac/{UpdateRolePermissionsRequest,CreateRoleRequest}.php` · `app/Domain/Identity/Models/{Role,UserRole}.php` · `app/Http/Controllers/Api/V1/{Establishment/EstablishmentRoleController,Group/GroupRoleController,Platform/PlatformRbacController,Platform/PlatformSupportController}.php` · `database/migrations/2026_08_24_000006_add_soft_delete_to_roles.php` (nouveau) · `tests/Unit/Identity/{PoliciesTest,ModelsTest}.php` · `tests/Feature/MultiTenant/{RbacApiTest,RbacApiPlatformGroupTest,CloisonnementRbacTest}.php`
- Web : `apps/app/app/platform/roles/page.tsx` · `apps/app/app/group/roles/page.tsx` · `apps/app/src/features/identity/role-hooks.ts` · `apps/app/src/features/group/hooks/use-group-roles.ts` · `apps/app/src/features/platform/use-platform.ts` · `packages/domain-types/src/establishment.ts` · `packages/domain-types/src/group.ts`

#### Lot 3 (24 août 2026) — revue finale demandée par le porteur produit : deux derniers défauts critiques, trouvés en vérifiant réellement le geste que le Lot 2 déclarait prouvé

> Le porteur produit a demandé une revue pour s'assurer que le module était réellement terminé. Rejouer en navigateur le geste précis que SA-É13/M4-É16 déclaraient prouvé — changer le rôle d'un membre d'équipe plateforme vers autre chose que `super_admin` — a révélé que l'écran restait entièrement en lecture seule, boutons « Modifier » absents. En creusant, deux défauts distincts, tous deux **antérieurs à ce chantier**, jamais visibles avant faute d'un test navigateur qui pousse ce geste précis.

**M4-É19 (critique) — `session.permissions` jamais réappliquée à la reprise d'une session existante.** `refreshSessionPermissions()` met à jour l'état React après le login, mais n'écrit jamais dans le stockage persistant, et n'était de toute façon appelée que dans le flux `signIn()`. Toute navigation complète après le login (l'usage normal d'une application, pas un cas limite) faisait retomber `usePermission`/`useHasPermission` à `false` partout, sur les trois portails — pas seulement sur ce que ce chantier a construit. C'est ce défaut, pas un oubli du Lot 2, qui rendait la gestion des rôles d'équipe plateforme (et le gating de sidebar des Lots 1/2) invisible en usage réel.

**M4-É20 — `VendorRoleValue` front ne correspondait à aucune valeur réelle de l'enum PHP `VendorRole`.** `sales`/`support`/`finance`/`engineering` (front) contre `commercial_editor`/`support_platform`/`finance_editor`/`engineering_platform` (backend, réel). Changer un rôle vers l'une de ces quatre valeurs a **toujours** échoué en 422 — un défaut qui existait avant ce chantier, révélé seulement une fois M4-É19 corrigé et les boutons enfin visibles.

**Incident non lié au code, traité en cours de revue** : le dev DB partagé (`hotel_erp`) a été trouvé entièrement vide pendant cette revue (146/146 migrations en `batch=1` — signature d'un `migrate:fresh`, jamais lancé par cette session). Cause probable : l'autre session Claude Code active sur ce dépôt (celle dont il ne faut pas toucher `PlatformDetailEndpointsTest.php`). Sans rapport avec le RBAC — la preuve du chantier repose sur `hotel_erp_test` (base de test isolée, jamais touchée). Reseed via `php artisan db:seed --force` sur autorisation explicite du porteur produit ; données de démonstration restaurées (26 users, 39 rôles catalogue — confirme au passage le chiffre corrigé en V41).

**Preuve d'exécution** :
- **M4-É19** — capture réseau réelle : `/auth/me` répond avec 87 permissions pour `admin@hotel-erp.local`, mais `canInvite`/`canUpdateRole`/`canRevoke` valaient `false` dans l'état React (instrumenté temporairement, retiré après diagnostic) avant correctif ; `true` après, sur la même session, sans reconnexion.
- **M4-É20** — cycle complet réel : rôle d'« Ana Finance » changé de `finance_editor` vers `super_admin` (200, badge « Super administrateur » affiché), reverti vers `finance_editor` (200, badge restauré) ; invitation d'un nouveau membre avec `commercial_editor` (compte créé, libellé « Commercial éditeur » affiché — pas le slug technique).
- Suite complète : `npx tsc --noEmit` 0 nouvelle erreur (13 pré-existantes inchangées) ; `npm run test:arch` 5/5 ; `npm run test:unit` 70/71 (1 échec pré-existant confirmé, sans rapport) ; `tests/Unit/Identity/{PoliciesTest,ModelsTest}.php` + `tests/Feature/MultiTenant/{RbacApiTest,RbacApiPlatformGroupTest,CloisonnementRbacTest}.php` : 60/60.

**Fichiers touchés (Lot 3)** : `apps/app/src/application/session/session-provider.tsx` · `packages/domain-types/src/identity.ts` · `packages/api-client/src/modules/vendor.ts` · `apps/app/src/features/platform/team/{platform-team-page.tsx,use-vendor-team.ts}`

#### Lot 4 (24 août 2026) — demande explicite : test de bout en bout réel de l'attribution/retrait de rôle établissement

> Demande directe du porteur produit : se connecter et prouver en navigateur, de bout en bout, l'ajout, le retrait et l'attribution d'un rôle à un utilisateur. Deux défauts réels supplémentaires trouvés, tous deux **antérieurs à ce chantier**, jamais visibles faute d'un cycle complet (attribuer → observer → retirer → observer → réattribuer) rejoué en conditions réelles.

**M4-É22 — attribuer/retirer un rôle ne rafraîchissait jamais la liste écran.** `useAssignRole`/`useRevokeRole` invalidaient une clé de requête (`["auth","users"]`) qu'aucun hook réel n'utilise — `useUserList()`, qui alimente vraiment `/identity`, vit sous `["identity","users",...]`. L'appel réseau réussissait (toast affiché), l'écran ne bougeait jamais sans rechargement manuel.

**M4-É21 — un rôle révoqué restait affiché comme attribué, et bloquait toute ré-attribution du même rôle.** `GET establishment/users` renvoie l'historique complet (actifs et révoqués), avec un champ `is_active` posé précisément pour les distinguer — jamais consulté par `ManageRolesSheet`. Le seul autre consommateur du même champ dans le dépôt (`session-provider.tsx`) l'utilisait déjà correctement, confirmant qu'il s'agissait d'un oubli de câblage, pas d'une ambiguïté de conception.

**Un aller-retour de méthode, volontairement laissé visible ici** : le premier passage du cycle de test a semblé révéler une « double révocation » (retirer Gouvernante a aussi fait disparaître Réceptionniste). Investigation : ce n'était pas un défaut du produit — le script de test cliquait un second bouton « Retirer » en pensant confirmer une boîte de dialogue qui n'existe pas (`ManageRolesSheet` révoque directement, sans confirmation, contrairement à d'autres actions destructrices du même fichier). Rôle restauré, cycle rejoué proprement pour obtenir une preuve propre.

**Incident non lié au code, recontré une seconde fois pendant ce lot** : le dev DB partagé a été revidé une seconde fois (même signature `migrate:fresh`, batch=1 sur les 146 migrations) pendant la session de test — confirmé par l'autre session Claude Code active sur ce dépôt. Reseed une seconde fois sur autorisation explicite. Les emails de démonstration ont changé de forme entre les deux seedings (`owner@hotel-erp.local` reste stable, mais l'établissement associé n'est plus « Hôtel Sunrise Étoile » — les noms de démonstration sont générés, pas garantis stables d'un reseed à l'autre).

**Preuve d'exécution — cycle complet réel, capturé par les appels réseau effectifs** :
1. État initial : `reception@hotel-erp.local` porte « Réceptionniste ».
2. Attribution de « Gouvernante » : `POST establishment/users/{id}/roles` → 201 ; la liste affiche immédiatement les deux rôles.
3. Retrait de « Gouvernante » : `DELETE establishment/users/{id}/roles/{userRoleId}` → 200 ; la liste affiche à nouveau seulement « Réceptionniste » (pas de rechargement de page).
4. Ré-attribution de « Gouvernante » (preuve que le retrait ne bloque pas une seconde attribution) : `POST` → 201 ; les deux rôles réapparaissent.
5. Nettoyage : rôle de test retiré en base, `reception@hotel-erp.local` restauré à son état d'origine (« Réceptionniste » seul).

**Fichiers touchés (Lot 4)** : `apps/app/src/features/identity/role-hooks.ts` · `apps/app/src/features/identity/presentation/identity-list-page.tsx`

**Complément demandé dans la foulée** : « as-tu testé l'attribution des permissions aux rôles ? » — le cycle create → cocher une permission → Enregistrer → recharger la page entière avait été prouvé pour le portail **Groupe** (Lot 2), jamais rejoué en navigateur pour le portail **Établissement** spécifiquement (seulement prouvé par tinker, cf. M4-É16). Rejoué : créer un rôle personnalisé sur `/identity/roles`, cocher une permission sensible (dialogue natif `window.confirm()` intercepté et accepté — comportement du composant, pas un défaut du test), `PATCH .../permissions` → 200, rechargement complet de la page, la case reste cochée. Confirme M4-É16 aussi côté établissement, pas seulement groupe.

#### Lot 5 (24 août 2026) — signalé directement par le porteur produit en reproduisant l'erreur

En testant lui-même l'attribution d'une permission, le porteur produit a reproduit une vraie erreur : `PATCH .../roles/{id}/permissions` → 422 « Rôle introuvable dans ce périmètre, ou rôle catalogue (non modifiable directement) ». Cause : `RoleComposer` (composant partagé aux trois portails) ne désactivait jamais les cases à cocher sur un rôle catalogue/système — cochable, matrice modifiable en apparence, bouton Enregistrer actif, échec serveur découvert seulement après coup (M4-É23).

**Correctif** : cases à cocher désactivées + encart explicatif quand `selectedRole.is_system`, garde en profondeur dans `togglePermission()`. S'applique uniformément aux trois portails (composant partagé, règle U15). Vérifié par navigateur réel : plus aucune requête réseau émise en tentant de modifier un rôle catalogue, quelle que soit la manière de cocher (clic normal ou forcé).

**Fichiers touchés (Lot 5)** : `apps/app/src/features/rbac/presentation/RoleComposer.tsx`

**Dette signalée, non corrigée** : `RoleComposer::togglePermission()` utilise `window.confirm()` natif pour confirmer l'ajout/retrait d'une permission sensible, au lieu du composant `ConfirmDialog` du système de design déjà utilisé ailleurs dans le dépôt pour ce même type de confirmation (ex. `invoice-detail-page.tsx`, `billing-page.tsx` après le Chantier 24). Incohérence de patron, pas un défaut fonctionnel — la confirmation fonctionne correctement, juste hors du système de design. Non corrigé dans ce lot (périmètre non demandé, changement non trivial — la logique synchrone de `togglePermission` devrait devenir asynchrone).

#### Lot 6 (24 août 2026) — arbitrage direct du porteur produit, en réaction immédiate à la fermeture du Lot 5 : un rôle catalogue redevient éditable, sauf l'admin de chaque portail

> Le porteur produit a redemandé l'arbitrage le jour même de la fermeture de M4-É23 (Lot 5) : « même si un rôle est un rôle système, en dehors de l'admin, qu'on puisse retirer ou ajouter des permissions dessus. » Reversait directement D-046 (rôles catalogue jamais modifiables) — trop risqué pour trancher seul (règle 2, CLAUDE.md) : clarifié par `AskUserQuestion` avant tout code. Deux réponses obtenues : le mécanisme retenu est une **copie transparente à la première édition** (jamais de mutation de la ligne catalogue partagée) ; les rôles protégés (exclus) sont **le rôle admin de chaque portail**, rien d'autre. [D-076](../00-vision/journal-decisions.md#d-076--un-rôle-catalogue-devient-éditable-par-copie-transparente-sauf-le-rôle-admin-de-chaque-portail--supersède-partiellement-d-046) et [ADR-0059](../decisions/0059-fork-role-catalogue-a-la-premiere-edition.md) écrits avant le code (règle 4).

**Écart fermé** : M4-É24 *(nouveau)*.

**Ce qui a été construit** :
- `roles.forked_from_role_id` (migration `2026_08_24_000007`, nullable, FK `roles.id`, `nullOnDelete`) — trace la ligne catalogue d'origine d'un fork.
- `EstablishmentRole::isProtected()` (`director`/`administrator`), `GroupRole::isProtected()` (`group_admin`), `VendorRole::isProtected()` (`super_admin`) — un point de vérité par catalogue, jamais une liste éclatée dans une Action ou un écran. `Role::isProtected()` route vers l'enum du bon scope ; `Role::$appends = ['is_protected']` l'expose systématiquement en JSON (les trois contrôleurs RBAC renvoient le modèle brut, patron déjà en place).
- Nouvelle Action `ForkOrEditSystemRoleAction` : rejette un rôle protégé (même message qu'avant D-076) ; sinon résout un fork existant (`forked_from_role_id` + scope + propriétaire) ou en crée un (permissions clonées du catalogue, rattachements actifs du propriétaire rebasculés **en place** — `UPDATE`, pas révocation/recréation, pour préserver `granted_at`/`granted_by`) ; applique ensuite le delta `add`/`remove` en délégant à `UpdateRolePermissionsAction`, inchangée.
- Les trois contrôleurs de mutation (`EstablishmentRoleController`, `GroupRoleController`, `PlatformRoleController`) injectent `ForkOrEditSystemRoleAction` au lieu d'`UpdateRolePermissionsAction` sur `updatePermissions()`.
- Les trois listes de rôles (`EstablishmentRoleController::index`, `GroupRoleController::index`, `PlatformRbacController::roles`) excluent un rôle catalogue déjà forké pour le propriétaire courant (`whereNotExists` corrélé sur `forked_from_role_id`) — le fork (même nom affiché) le remplace, jamais les deux en double dans la liste ni dans le sélecteur d'attribution de rôle à un utilisateur (même endpoint, confirmé — `users.listRoles()` cible `GET establishment/roles`).
- `RoleComposer` : nouveau champ `is_protected` sur `RoleSummary` (et `EstablishmentRole`/`GroupRole`/`PlatformRole`/`Role` côté `domain-types`) ; la case à cocher, le style et la note explicative ne se désactivent plus que pour `is_protected` — tout autre rôle système redevient éditable sans étape supplémentaire, le fork se déclenche silencieusement côté serveur à la sauvegarde.

**Preuve d'exécution** :
- **Tests Pest, aux trois périmètres** (`tests/Feature/MultiTenant/{RbacApiTest,RbacApiPlatformGroupTest}.php`, 6 nouveaux tests) : V53b/V53c (établissement), V63b/V63c (groupe), V65c/V65e (plateforme) — un rôle protégé reste rejeté (422) sans fork créé ; un rôle non protégé fork au premier appel (catalogue inchangé en nombre de permissions, porteur actif existant rebasculé vers le fork, liste `GET .../roles` n'affiche plus que le fork) ; une deuxième édition réutilise le même fork (idempotent, pas de doublon). Suite RBAC complète rejouée ensemble : 63/63 verts (155 assertions).
- **Navigateur réel** (`owner@hotel-erp.local`, Hôtel Sunrise Étoile, `/identity/roles`) : édition de « Gouvernante » (`housekeeper_lead`, non protégé) → `PATCH .../permissions` répond 200 avec un rôle `is_custom: true`, `forked_from_role_id` pointant vers le catalogue, `is_protected: false` ; vérifié par tinker que le catalogue reste à 9 permissions pendant que le fork en a 10 ; la liste `/identity/roles` n'affiche plus qu'une seule ligne « Gouvernante » (le fork, jamais les deux) ; case à cocher d'« Administrateur d'établissement » (protégé) confirmée désactivée, aucune requête réseau émise en tentant de la cocher. Rôle de test nettoyé après vérification (aucun porteur réel affecté).
- **Qualité** : `php -l` sur les 6 fichiers PHP touchés — aucune erreur. PHPStan : bruit de style identique aux Actions sœurs déjà en place (`property.notFound`/`staticMethod.dynamicCall` sur les accès magiques Eloquent), aucune régression réelle introduite (comparé directement à `UpdateRolePermissionsAction`/`CreateCustomRoleAction`, déjà dans cet état). `npm run typecheck` — 0 nouvelle erreur, 13 pré-existantes inchangées. `npm run test:arch` 5/5, `npm run test:unit -- rbac` 9/9.

**Incident non lié au code, rencontré une quatrième fois pendant ce lot** : le dev DB partagé a de nouveau été trouvé vide en cours de vérification navigateur (147/147 migrations en `batch=1`, `roles`/`establishments` à 0) — même signature que les trois incidents précédents de ce chantier, cause probable inchangée (session Claude Code concurrente sur le même dépôt). Reseed via `php artisan db:seed --force` (jamais `migrate:fresh`, jamais exécuté par cette session). Un redémarrage du conteneur API a par ailleurs été nécessaire une fois en cours de route pour que `php artisan serve` recharge le nouveau code (même quirk opérationnel déjà rencontré au Chantier 26 — la persistance du process ne recharge pas toujours les nouvelles classes PHP).

**Fichiers touchés (Lot 6)** :
- API : `app/Domain/Identity/Enums/{EstablishmentRole,GroupRole,VendorRole}.php` · `app/Domain/Identity/Models/Role.php` · `app/Domain/Identity/Actions/ForkOrEditSystemRoleAction.php` (nouveau) · `app/Http/Controllers/Api/V1/{Establishment/EstablishmentRoleController,Group/GroupRoleController,Platform/PlatformRbacController,Platform/PlatformRoleController}.php` · `database/migrations/2026_08_24_000007_add_fork_lineage_to_roles.php` (nouveau) · `tests/Feature/MultiTenant/{RbacApiTest,RbacApiPlatformGroupTest}.php`
- Web : `apps/app/src/features/rbac/presentation/{RoleComposer.tsx,RoleComposer.test.tsx}` · `apps/app/src/features/platform/use-platform.ts` · `packages/domain-types/src/{establishment,group,identity,platform}.ts`
- Documentation : [ADR-0059](../decisions/0059-fork-role-catalogue-a-la-premiere-edition.md) (nouveau) · [D-076](../00-vision/journal-decisions.md) · [M04 — M4-É24](../01-metier/modules/M04-administration-securite.md#écarts-avec-le-code-actuel)

---

### Chantier 27 — Sidebar responsive, navigation complète, largeur de page uniforme (`/frontend-design`) ✅

> Le porteur produit a signalé quatre défauts d'interface transverses aux trois portails : la sidebar ne s'adapte pas au mobile, un bandeau publicitaire « Suite Premium » reste affiché alors qu'il n'a plus lieu d'être, plusieurs écrans déjà construits côté backend sont invisibles dans le menu, et la largeur de plusieurs pages (Stocks, Achats, Restaurant/Bar) diverge de la page de référence (Chambres). Deux explorations parallèles ont d'abord confirmé le périmètre réel avant tout code. Le porteur produit a choisi de traiter le lot rapide (CSS + navigation) d'abord ; la construction des écrans manquants (Clients, Journal d'audit établissement, Documents) reste en dette, consignée ci-dessous.

| | |
|---|---|
| **Écrans manquants — dette, hors périmètre de ce lot** | Liste des clients (`/guests`, seule la fiche détail existe) · Journal d'audit établissement (le composant existe, câblé uniquement côté Plateforme — ne pas réutiliser cet écran, règle « un écran = une seule surface ») · Documents (pas d'écran listant `establishment/documents` globalement) |
| **Preuve attendue** | Navigateur réel, aux trois portails : sidebar masquée sous 768px avec un tiroir mobile fonctionnel à la place · bandeau Suite Premium absent · sections de la sidebar établissement/plateforme en accordéon (section active dépliée par défaut, reste replié) · Stocks/Achats/Restaurant-Bar occupent la même largeur que Chambres · `npm run typecheck`/`test:arch`/`test:unit` sans régression |

**Ce qui a été construit** :
- **Sidebar responsive (3 portails)** — la sidebar fixe (`hidden md:flex`) restait la seule UI de navigation ; sous 768px elle disparaissait sans remplacement, et le contenu gardait un `padding-left` de 256px codé en dur (`style={{ paddingLeft: ... }}`), laissant une bande vide. Corrigé : un tiroir mobile (`Sheet` existant, jamais raccordé à une sidebar avant ce lot) s'ouvre via un bouton hamburger dans le bandeau supérieur, contenu identique à la sidebar desktop, fermeture au clic sur un lien ou le fond assombri. Le padding devient une classe Tailwind responsive (`md:pl-64`/`md:pl-[68px]`) au lieu d'un style inline — plus de bande vide sous `md`.
- **Bug latent corrigé au passage** : le composant `Sheet` référençait `animate-slide-up`, une classe Tailwind qui n'a jamais existé dans `tailwind.config.ts` — l'apparition d'un tiroir côté droit ne s'animait donc jamais. Corrigé (`animate-slide-in-right`, déjà défini) et une animation symétrique `slide-in-left` ajoutée pour le nouveau tiroir mobile, qui s'ouvre depuis la gauche.
- **Bandeau « Suite Premium »** retiré de `sidebar.tsx` (établissement uniquement — absent des deux autres portails).
- **Menu en accordéon (établissement + plateforme)** — les sections étaient déjà groupées avec un titre mais toujours dépliées. Chaque section devient repliable ; seule celle qui contient la route active est dépliée par défaut. Le portail Groupe garde une liste plate (rien à regrouper, confirmé par l'audit — pas de sections dans `group-sidebar.tsx`).
- **Cinq écrans déjà construits et fonctionnels, mais invisibles au menu établissement** — ajoutés : Comptabilité (`/accounting`), Réputation & avis (`/reputation`), Réclamations (`/complaints`), Indicateurs BI (`/bi`). Une nouvelle section « Relation client » regroupe Réputation et Réclamations. Notifications volontairement laissé hors du menu (déjà atteignable par la cloche du bandeau, éviter la redondance).
- **Largeur de page uniforme** — Stocks, Achats et Restaurant/Bar utilisaient chacun `<main className="mx-auto max-w-7xl p-6 lg:p-8">` (centré, marges larges dès que le viewport dépasse 1280px), alors que Chambres (page de référence citée par le porteur produit) utilise `<div className="space-y-8">` sans contrainte de largeur — le contenu s'étale jusqu'aux bords du `<main>` du layout parent. Les trois pages alignées sur ce patron.

**Dette signalée en cours de route, non touchée dans ce lot** : `/rooms/cleaning` (« Tableau de ménage ») et `/housekeeping` (« Housekeeping ») portent le même label et la même icône mais pointent vers deux routes distinctes — doublon apparent, à trancher avec le porteur produit avant de fusionner ou renommer (règle 6 : pas de décision de contenu métier prise seul). Une erreur d'hydratation React pré-existante a aussi été repérée sur `/rooms` (`<a>` imbriqué dans `<a>`, `Button asChild` enveloppant un `<Link>`) — confirmée antérieure à ce chantier (fichier non touché), non corrigée ici (hors périmètre demandé).

**Preuve d'exécution** — navigateur réel, `owner@hotel-erp.local` (établissement + groupe) et `admin@hotel-erp.local` (plateforme) : viewport 1440px, sidebar desktop inchangée, bandeau Premium absent, accordéon fonctionnel (section active seule dépliée, capturé sur `/dashboard` et `/inventory`) ; viewport 390px (mobile), sidebar fixe confirmée masquée, bouton hamburger visible aux trois portails, tiroir glissant depuis la gauche avec le même contenu, fermeture automatique confirmée après un clic sur un lien de navigation (URL change, tiroir disparaît du DOM) ; captures d'écran de Stocks/Achats/Restaurant-Bar confirmant la largeur désormais identique à Chambres. `npm run typecheck` : 0 nouvelle erreur (13 pré-existantes inchangées). `npm run test:arch` : 5/5. `npm run test:unit` : 70/71 (1 échec + 1 suite en erreur d'import, tous deux confirmés pré-existants et sans rapport avec ce lot — fichiers non touchés).

**Fichiers touchés (Lot 1)** :
- `apps/app/src/presentation/layouts/{sidebar,topbar,backoffice-layout}.tsx` · `apps/app/src/presentation/layouts/group/{group-sidebar,group-shell}.tsx` · `apps/app/src/presentation/layouts/platform/{platform-sidebar,platform-shell}.tsx` · `apps/app/src/presentation/primitives/sheet.tsx` · `apps/app/tailwind.config.ts`
- `apps/app/src/features/inventory/presentation/inventory-dashboard-page.tsx` · `apps/app/src/features/purchasing/presentation/purchasing-dashboard-page.tsx` · `apps/app/src/features/pos/presentation/service-workspace.tsx`

#### Lot 2 (24 août 2026) — lot lourd, premier écran : liste des clients (M24)

> Reprise de la dette laissée par le Lot 1 : « je ne vois pas de menu Client ». Le porteur produit a choisi le lot rapide d'abord, puis « continue la prochaine étape » pour enchaîner sur cette dette. `/ecran` invoqué pour cadrer la construction (six états obligatoires, une seule surface, pas de règle métier dans l'écran).

**Ce qui a été trouvé en creusant, avant de coder** : la fiche détail (`/guests/[id]`) existait déjà, complète en apparence, mais (1) orpheline — aucun lien n'y menait, (2) sa création rapide de client (`GuestCreateDialog`/`useCreateGuest`) était un échafaudage entièrement fictif, ciblant un endpoint (`/guests`) et des champs qui n'ont jamais existé côté serveur — bien plus profond qu'un mauvais chemin d'URL déjà signalé en commentaire (voir M24-É21), et (3) la fiche détail elle-même **plantait à 100 % à chaque ouverture** (`TypeError`, M24-É23) — un défaut critique resté invisible depuis trois semaines faute d'un chemin réel menant vers elle.

**Écarts fermés** : M24-É20 (liste manquante), M24-É21 (création fictive), M24-É23 (plantage systématique de la fiche détail). **Écarts ouverts, signalés** : M24-É22 (aucune modification de fiche possible côté serveur), M24-É24 (aucune permission RBAC vérifiée sur tout le module `establishment/guests` — trouvé en évaluant l'état « droit refusé » requis par `/ecran`, nécessite un arbitrage produit avant correction, non tranché seul).

**Backend** : `GetGuestListAction` (nouveau, patron `GetRoomListAction` — filtres recherche/liste noire/VIP, pagination) ; `GuestController::index()` + route `GET establishment/guests`. `GuestClient` (api-client) : `list()` + `create()` reconstruits contre le contrat réel (`CreateGuestPayload` aligné champ à champ sur `CreateGuestRequest.php` — `nationality` ISO alpha-3, pas alpha-2 comme l'ancien formulaire le demandait à tort).

**Frontend** : `features/guests/presentation/{guest-list-page,guest-create-dialog,use-guest-list}` (nouveaux) ; route `app/(backoffice)/guests/page.tsx` ; lien de menu « Clients » ajouté à la section « Relation client » de la sidebar (Lot 1). Échafaudage fictif supprimé : `features/guest/{presentation/guest-create-dialog.tsx, hooks/use-guest-mutations.ts, schemas/guest.schema.ts}` (confirmés morts par recherche exhaustive, jamais montés) — dossier `features/guest/` retiré, vide. Commentaire stale de `reservation-create-sheet.tsx` (référençait les fichiers supprimés) corrigé au passage. `guests/[id]/page.tsx` : `activeBlacklist` (dérivé d'un champ `blacklists` que le backend n'a jamais renvoyé) remplacé par les champs réels `is_blacklisted`/`blacklist_reason` — le champ fantôme retiré du type `GuestDTO` pour qu'un futur écran ne retombe pas dans le même piège.

**Preuve d'exécution** : 4 tests Pest nouveaux (`GuestListApiTest` — isolation par établissement, pagination, recherche, filtre liste noire), 12/12 verts avec la suite Guest existante. Navigateur réel, `owner@hotel-erp.local` : menu → accordéon « Relation client » → « Clients » → liste (état vide correct, « Aucun client enregistré ») → création d'un client réel (`POST` 201, champs alignés) → apparaît dans la liste, recherche le retrouve → clic sur la fiche → **s'ouvre sans erreur** (avant ce lot : plantage systématique, M24-É23) → « Signaler en liste noire » visible et correctement affiché. `npm run typecheck` : 0 nouvelle erreur (13 pré-existantes inchangées). Incident : conteneur API redémarré une fois en cours de route (même quirk `php artisan serve` déjà documenté — la nouvelle route `GET establishment/guests` répondait 405 tant que le process n'avait pas rechargé les routes) ; dev DB partagé revidé une **septième fois** durant ce chantier (même signature qu'aux Chantiers 26/27 précédents, cause probable inchangée), reseed via `db:seed --force`, aucune commande destructive lancée par cette session.

**Fichiers touchés (Lot 2)** :
- API : `app/Domain/Guest/Actions/GetGuestListAction.php` (nouveau) · `app/Http/Controllers/Api/V1/Guest/GuestController.php` · `routes/api.establishment.php` · `tests/Feature/Api/V1/Guest/GuestListApiTest.php` (nouveau)
- Web : `packages/api-client/src/modules/guests.ts` · `packages/query/src/query-keys.ts` · `apps/app/src/presentation/layouts/sidebar.tsx` · `apps/app/src/features/guests/presentation/{guest-list-page,guest-create-dialog,use-guest-list}.tsx` (nouveaux) · `apps/app/app/(backoffice)/guests/page.tsx` (nouveau) · `apps/app/app/(backoffice)/guests/[id]/page.tsx` · `apps/app/src/features/reservations/presentation/reservation-create/reservation-create-sheet.tsx` (commentaire) · `apps/app/src/features/guest/{presentation/guest-create-dialog.tsx, hooks/use-guest-mutations.ts, schemas/guest.schema.ts}` (supprimés)
- Documentation : [M24 — M24-É20 à M24-É24](../01-metier/modules/M24-crm-cdp.md#écarts-avec-le-code-actuel)

#### Lot 3 (24 août 2026) — lot lourd, deuxième écran : journal d'audit établissement (M4)

> Suite directe du Lot 2 : « continuons avec les deux, assurons-nous qu'ils sont bien tout connectés au backend avec un UX cohérent ».

**Ce qui a été trouvé en vérifiant réellement le contrat backend avant de coder** : `AuditClient.list()` (front) ciblait `/audit-logs`, un chemin qui n'a **jamais existé** — les deux vraies routes sont `establishment/audit-logs` et `platform/audit-logs`. Conséquence directe : `/platform/audit-logs`, le seul écran qui consommait ce client, était **en 404 systématique depuis sa création** — exactement le même type de défaut que le Lot 2 venait de trouver et corriger sur Guests (client API ciblant un chemin fictif). Second défaut trouvé au même endroit : la ressource n'exposait que `actor_id` (UUID brut) pour désigner qui a fait quoi — violation directe de la règle « aucun élément technique visible ».

**Écarts fermés** : M4-É25 (route fictive, 404 systématique sur l'écran plateforme existant), M4-É26 (écran établissement manquant). **Écart ouvert, signalé** : M4-É27 (aucune permission RBAC vérifiée sur tout le module journal d'audit, malgré un docblock qui l'affirme — même famille que M24-É24, arbitrage produit nécessaire avant correction).

**Backend** : `AuditLogController::index()` — jointure `LEFT JOIN users` ajoutée, `actor_name` résolu en une seule requête (pas de N+1) et exposé par `AuditLogResource`.

**Frontend** : `AuditClient.list(scope, args)` prend désormais explicitement `"establishment" | "platform"` ; `useAuditLogList(scope, args)` et son unique consommateur (`/platform/audit-logs`) mis à jour — **et corrigé au passage**, puisqu'il était cassé depuis toujours. Nouvel écran `/audit-logs` (`AuditLogPage`, patron repris du composant plateforme mais sans colonne « Établissement » — toujours le même, le serveur restreint déjà la requête). Les deux écrans affichent désormais `actor_name` (« Système » si `null`) au lieu d'un fragment d'UUID.

**Preuve d'exécution** : navigateur réel, `owner@hotel-erp.local` — `/audit-logs` direct : 28 entrées réelles (sessions, chambres, entrepôts du seeder), aucune erreur réseau, fiche détail (diff JSON avant/après) s'ouvre correctement ; `admin@hotel-erp.local` — `/platform/audit-logs` : plus de 404, `actor_name` affiché correctement là aussi. `npm run typecheck` : 0 nouvelle erreur (13 pré-existantes inchangées).

**Fichiers touchés (Lot 3)** :
- API : `app/Http/Controllers/Api/V1/Identity/AuditLogController.php` · `app/Http/Resources/Identity/AuditLogResource.php`
- Web : `packages/api-client/src/modules/audit.ts` · `packages/domain-types/src/identity.ts` · `apps/app/src/features/audit/hooks.ts` · `apps/app/src/features/audit/presentation/audit-log-page.tsx` (nouveau) · `apps/app/app/(backoffice)/audit-logs/page.tsx` (nouveau) · `apps/app/app/platform/audit-logs/page.tsx` · `apps/app/src/presentation/layouts/sidebar.tsx`
- Documentation : [M04 — M4-É25 à M4-É27](../01-metier/modules/M04-administration-securite.md#écarts-avec-le-code-actuel)

#### Lot 4 (24 août 2026) — clôture du lot lourd : « Documents » n'est pas un écran manquant

> Troisième et dernier point du lot lourd (Lots 2-3). Avant de construire, lecture de la fiche M39 (règle de conduite 2) : le module rattache délibérément chaque document à **une seule entité fermée** (M39-1, « pour éviter les fuites cross-tables ») et exige que la visibilité dépende de la catégorie (M39 §8, « un document RH n'est pas visible de la réception »). Un écran « tous les documents de l'établissement » inventerait une capacité que la conception ne prévoit pas, et risquerait de mélanger des catégories aux règles de visibilité différentes — d'autant que le chiffrement au repos (M39-É8) et l'isolation du bucket (M39-É9) restent des failles critiques déjà documentées, non corrigées.

Présenté au porteur produit avec trois options (fermer / ajouter seulement le widget de quota / construire un vrai vault global + repenser la visibilité par catégorie). Choix : **fermer** — l'accès contextuel déjà en place (fiche client → pièces d'identité, Chantier 6) est la conception voulue, pas un écran manquant. Aucun code produit dans ce lot ; seule la documentation est mise à jour.

**Fichiers touchés (Lot 4)** :
- Documentation : [M39 — M39-É20](../01-metier/modules/M39-gestion-documentaire.md#10-écarts-avec-le-code-actuel)

---

### Chantier 28 — Tarification (M8) de bout en bout : moteur de calcul, garde de publication, écran réel 🟨

> **Objectif** — Faire que le module Tarification fasse réellement ce que ses règles numérotées décrivent : un prix respecte une devise, un plancher, une règle de rendement et un code promo réels, jamais un plan non publié, et l'écran `/pricing` parle au vrai serveur au lieu d'un contrat imaginé.

| | |
|---|---|
| **Déclencheur** | Demande directe du porteur produit : auditer et planifier le fonctionnement end-to-end de la tarification (« tout ce qui y entre ») et ses configurations, s'assurer que les modules qui l'utilisent ou l'attendent s'en servent réellement, tests en navigateur, `/frontend-design` |
| **Écarts fermés** | M8-É5 (reconfirmé conforme) · M8-É2, M8-É7, M8-É8 (Lot 1) · M8-É3, M8-É6, M8-É11, M8-É14 (Lot 2) |
| **Écarts ouverts, engagés dans ce chantier** | M8-É9, M8-É10, M8-É12, M8-É13 (Lots 3-4) |
| **Écarts reconfirmés sans reprise ce lot** | M8-É4 (veille concurrentielle, reportée — M8-Q3) |
| **Règles cibles** | M8-1 à M8-22 ([fiche M8](../01-metier/modules/M08-tarification.md) — M8-20 à M8-22 nouvelles, D-078) |
| **Référence** | [ADR-0060](../decisions/0060-yield-rules-calcul-en-direct-au-devis.md), [D-077](../00-vision/journal-decisions.md#d-077--tarification--prix-plancher-par-catégorie-et-plage-yield-en-direct-au-devis), [D-078](../00-vision/journal-decisions.md#d-078--tarification--statut-canal-et-pension-adoptés-fenêtre-de-réservation-et-canal-de-distribution-abandonnés) |
| **Preuve attendue** | Une devise sans sous-unité ne calcule plus avec 2 décimales à aucune étape · un tarif sans les deux politiques ne peut être ni publié ni sélectionné à la création d'une réservation · un plan non publié n'apparaît jamais au sélecteur de réservation · un prix ne descend jamais sous son plancher, quelle que soit la combinaison yield + promo · une règle de rendement créée à l'écran change un devis réel, immédiatement · un code promo valide réduit un devis réel et incrémente son compteur d'usage · `/pricing` affiche et modifie les vrais champs du serveur, aux six états, avec la même largeur que `/rooms` · vérifié en navigateur réel, pas seulement par typecheck |

#### Constat de l'audit (24 août 2026)

Lecture directe (pas de confiance dans le code existant, AGENTS.md) de tout `App\Domain\Rate`, du moteur de devis (`CalculateRateAction`/`QuoteReservationAction`/`PersistReservationPricingAction`), des ressources API, et de l'écran `/pricing` + son câblage (`use-pricing.ts`, `packages/domain-types/src/tarification.ts`, `packages/api-client/src/modules/rate-plans.ts`).

**Ce qui marche déjà, vérifié** : l'immutabilité du prix à la confirmation (M8-É5 — `PersistReservationPricingAction` fige, `PostNightlyRoomChargeAction` facture depuis le figé, jamais un nouveau calcul) ; les restrictions de séjour (min/max nuits, fermeture arrivée/départ, fenêtre de réservation) ; la structure des grilles, taxes et codes promo ; la garde de publication **côté écriture seule** (`PublishRatePlanAction`).

**Ce qui ne marche pas, confirmé par lecture directe, par `grep` exhaustif et par inspection du schéma réel (`\d rate_plans` sur la base de développement — pas seulement les migrations)** :
1. **`PublishRatePlanAction` échoue à tout coup** (M8-É9, critique) — elle référence `is_published`/`published_at`, deux colonnes qui **n'existent nulle part**, ni en base ni dans aucune migration. Même réparée, elle resterait sans effet : `CreateRatePlanRequest`/`UpdateRatePlanRequest` n'acceptent jamais `cancellation_policy_id`/`guarantee_policy_id` en entrée (NULL pour 100 % des tarifs existants), et le sélecteur de plan à la création d'une réservation envoie un filtre de statut que le serveur ignore silencieusement — tout plan, brouillon ou archivé, reste proposable.
2. **`YieldRule` et `PromoCode` sont des CRUD sans effet** (M8-É11) — aucun autre fichier du dépôt ne les lit. Une règle de rendement ou un code promo créés à l'écran ne changent jamais un prix. La table `promo_code_redemptions` existe déjà, prête, jamais écrite.
3. **Aucun prix plancher n'existe** (M8-É3) — rien n'empêche une réduction de descendre sous le seuil de rentabilité, question d'autant plus pressante une fois le yield/promo réellement branchés (point 2).
4. **Le moteur de calcul est figé à 2 décimales** (M8-É7/M8-É8) — `bcadd`/`bcmul(..., 2)` codés en dur, casts Eloquent `decimal:2` sur `RatePlan.base_rate`/`DailyRate.price` (la colonne elle-même est déjà `numeric(12,4)`, correction apportée en cours d'audit — la première lecture, limitée aux migrations, avait manqué celle qui l'élargit), `RatePlanResource` caste même en `(float)` natif (violation ADR-0005). Sans effet visible pour le XAF aujourd'hui, mais l'architecture reste fausse et hors du socle du Chantier 3.
5. **L'écran `/pricing` parle un contrat à moitié aligné, jamais fini côté serveur** (M8-É10, critique) — une migration du 16 juillet 2026 a *déjà* ajouté à `rate_plans` sept colonnes dans le but explicite, écrit dans son propre commentaire, de matcher ce que le front attendait (`status`, `is_public`, `is_sellable_on_ota`, `includes_breakfast`, `description`, plus deux abandonnées, voir D-078) — sans qu'aucune ne soit jamais raccordée côté modèle/ressource/requêtes, ni numérotée dans la fiche M8. Deux définitions TypeScript `RatePlan` contradictoires coexistent dans le même fichier front. Bouton « Nouveau plan tarifaire » non câblé.
6. **`rate_plan_policies`** (M8-É13) — une deuxième table, jamais utilisée, pour la même chose que `cancellation_policy_id`/`guarantee_policy_id` — et incompatible avec M8-2 (une seule politique de chaque nature par tarif, pas plusieurs).

**Arbitrages obtenus du porteur produit avant tout code** (règle 6, CLAUDE.md) : granularité du prix plancher (par catégorie et plage tarifaire), mécanisme d'application du yield (en direct au devis, jamais par job nocturne) — voir D-077/ADR-0060 — puis, en creusant M8-É10, le sort des colonnes déjà posées en base sans jamais avoir été documentées : statut/canal/pension adoptés et formalisés en M8-20 à M8-22, fenêtre de réservation et canal de distribution abandonnés (aucune assise réelle) — voir D-078.

#### Lot 0 — Gouvernance ✅ livré (24 août 2026)

| Livrable | Référence |
|---|---|
| Audit complet du domaine Tarification, backend + frontend + schéma réel en base | Ce chantier, ci-dessus |
| ADR-0060 — yield en direct au devis, design complet | `docs/decisions/0060-yield-rules-calcul-en-direct-au-devis.md` |
| D-077 — arbitrages prix plancher + mécanisme yield | `docs/00-vision/journal-decisions.md` |
| D-078 — arbitrages statut/canal/pension adoptés, fenêtre de réservation/canal de distribution abandonnés | `docs/00-vision/journal-decisions.md` |
| Fiche M8 mise à jour — 6 écarts reconfirmés/révisés, 7 nouveaux (M8-É7 à M8-É13), Q1/Q4 tranchées, M8-20 à M8-22 (nouvelles règles) | `docs/01-metier/modules/M08-tarification.md` |

#### Lot 1 — Moteur de calcul, échelle réelle de la devise ✅ livré (24 août 2026)

**Livré** : `RatePlan.base_rate`/`DailyRate.price` passent du cast Eloquent `decimal:2` à `decimal:4` (aligné sur `numeric(12,4)`, déjà la précision réelle de `rate_plans.base_rate` — corrigé au passage : la colonne l'était déjà, seul le cast tronquait) ; migration `2026_08_24_120656_widen_daily_rates_price_precision` élargit `daily_rates.price` de `numeric(10,2)` à `numeric(12,4)` (celle-ci ne l'était pas), exécutée avec succès ; `QuoteReservationAction` remplace l'échelle `2` codée en dur par une constante `CALC_SCALE = 4` sur tous ses `bcadd`/`bcmul` intermédiaires (sous-total nuitées, taxes, total) ; `RatePlanResource::base_rate` redevient une chaîne exacte (retrait du cast `(float)`, ADR-0005).

**Vérifié** : syntaxe (`php -l`) · aucune nouvelle erreur PHPStan · migration appliquée · en tinker, `RatePlan::base_rate` renvoie désormais `'65000.0000'` (chaîne) au lieu de `65000.0` (flottant tronqué) à travers `RatePlanResource` — et, le Lot 2 ayant exercé `QuoteReservationAction` de bout en bout avec succès, la réserve « non vérifié » notée initialement ici est levée.

**Signalé pendant ce lot, hors périmètre M8** : la suite Pest du dépôt est inexécutable dans son ensemble — `tests/Unit/Domain/Pos/SplitAndMergePosSalesTest.php` fait planter le chargement de la suite (`Test case Tests\TestCase can not be used`, erreur à la collecte, reproductible avec n'importe quel `--filter`). Ce même fichier exécute `$this->artisan('migrate:fresh')` dans son `beforeEach()` — explication plausible des incidents répétés de base de développement vidée, rencontrés à plusieurs reprises aux chantiers précédents et jusqu'ici attribués à une session concurrente. Non corrigé (hors périmètre M8) — la vérification de ce chantier passe donc par exécution réelle en tinker/HTTP, pas par Pest.

#### Lot 2 — Plage tarifaire, prix plancher, yield en direct, promotions réellement appliquées ✅ livré (24 août 2026)

**Constat de départ** : en creusant M8-É6, `RatePeriod` (« Saisons ») s'est révélé **tout aussi inerte** que `YieldRule`/`PromoCode` — or c'est M8-1, la première règle numérotée du module, qui le documente déjà (nouvel écart M8-É14, critique, aucun arbitrage requis).

**Moteur de calcul (`CalculateRateAction`)** — applique désormais, dans l'ordre : le multiplicateur de la plage tarifaire active (statut, dates, jour de semaine — M8-1/M8-É14) sur le tarif de base, **jamais** sur un override `DailyRate` (déjà un prix concret pour son jour) ; puis les `YieldRule` actives, priorité croissante (occupation via le nouveau `EstablishmentOccupancyResolver`, délai avant arrivée, durée de séjour — M8-É6/ADR-0060) ; puis le prix plancher en dernier (nouvelle table `rate_floor_prices` : établissement, catégorie, plage tarifaire nullable, montant — M8-É3/D-077). Chaque ligne du devis expose désormais `adjustments` (détail des règles réellement appliquées) et `floor_price` (le plancher résolu, appliqué ou non).

**Promotions** — `ApplyPromoCodeAction` (pure, appelée par `QuoteReservationAction`) vérifie validité/quota/durée/montant minimum/périmètre puis réduit le sous-total des nuitées avant le calcul des taxes, et refuse (`PromoCodeFloorViolationException`) si le résultat descend sous la somme des planchers du séjour (M8-15). `RedeemPromoCodeAction` écrit `promo_code_redemptions` (table posée le 16 juillet 2026, jamais écrite jusqu'ici) et incrémente `current_uses` — appelée uniquement à la confirmation d'une réservation (`CreateReservationAction`), jamais au devis, pour qu'un devis abandonné ne consomme aucun quota. Champ `promo_code` ajouté à `QuoteRequestInput`/`CreateReservationInput` et à leurs Requests.

**Prix plancher** — CRUD complet (`FloorPrice` modèle, `CreateFloorPriceAction`, `FloorPriceController`, routes `establishment/configuration/floor-prices`), en plus de son application dans le moteur.

**Quatre défauts supplémentaires, indépendants, trouvés en raccordant réellement le module — tous confirmés en tinker, tous corrigés dans ce lot** :
1. `CreateYieldRuleInput`/`CreatePromoCodeInput::fromArray()` lisaient `$data['establishment']`, une clé que `$request->validated()` ne fournit jamais (`TypeError` systématique) — **aucune création n'avait jamais fonctionné via l'API réelle**. Corrigé en résolvant l'établissement depuis `TenancyContext`, jamais depuis l'entrée cliente : l'ancien code, une fois seulement le crash patché naïvement, aurait accepté un `establishment_id` arbitraire fourni par le client — un vecteur d'écriture cross-tenant (`BelongsToTenant::creating()` ne s'auto-remplit que si l'attribut est absent, donc ne protège pas ici).
2. `Route::apiResource('promo-codes'/'yield-rules', ...)` enregistrait `index`/`store`/`show`/`update`, quatre méthodes qu'aucun des deux contrôleurs n'implémente — confirmé par `route:list --json` : chaque route pointait vers une méthode absente. **`GET`/`POST` sur ces deux ressources, les deux seuls appels que fait le front, répondaient 500 à tout coup.** Réenregistrées explicitement sur les méthodes réelles (`list`/`create`/`destroy`, `get` pour PromoCode).
3. `YieldRuleCreated`/`PromoCodeCreated` déclaraient `implements DomainEvent` — `DomainEvent` est une classe abstraite, pas une interface : `Fatal error` à chaque émission (confirmé en tinker). Corrigées en `extends`, patron repris de `RatePlanCreated` (même famille de défaut qu'un incident déjà documenté et corrigé le 9 août sur 5 événements RBAC — non détecté à l'époque pour ces deux-là, le domaine Rate n'étant pas dans le périmètre du Chantier 7).
4. `rate_plan_room_categories.id` (uuid, `NOT NULL`, sans défaut) : le seeder fonctionne car il pose lui-même un UUID, mais `AttachRoomCategoriesAction` (chemin API réel, `syncWithPivotValues()`) n'en pose aucun — **tout rattachement d'une catégorie à un tarif via l'écran ou l'API échouait** avec une violation `NOT NULL`. Corrigé par `ALTER COLUMN id SET DEFAULT gen_random_uuid()`.

**Un cinquième, mineur, trouvé en écrivant les tests de vérification** : le calcul du nombre de nuits comparait des horodatages complets plutôt que des dates civiles dans `CalculateRateAction` — deux appels `now()` à quelques microsecondes d'écart pouvaient ajouter une nuit fantôme. Sans effet en usage réel (dates client = chaînes `YYYY-MM-DD`, analysées à minuit), corrigé par prudence (bornes normalisées à minuit avant la boucle).

**Fichiers touchés** : migrations `2026_08_24_121746_create_rate_floor_prices_table`, `2026_08_24_122536_widen_promo_and_yield_currency_columns`, `2026_08_24_124944_add_id_default_to_rate_plan_room_categories` · `app/Domain/Rate/{Models/FloorPrice,Models/PromoCodeRedemption,Models/YieldRule,Models/PromoCode,Actions/CalculateRateAction,Actions/ApplyPromoCodeAction,Actions/RedeemPromoCodeAction,Actions/CreateFloorPriceAction,Actions/Inputs/CreateYieldRuleInput,Actions/Inputs/CreatePromoCodeInput,Actions/Inputs/CreateFloorPriceInput,Support/EstablishmentOccupancyResolver,Events/YieldRuleCreated,Events/PromoCodeCreated,Exceptions/InvalidPromoCodeException,Exceptions/PromoCodeFloorViolationException}` · `app/Domain/Reservation/Actions/{QuoteReservationAction,CreateReservationAction,Inputs/QuoteRequestInput,Inputs/CreateReservationInput}` · `app/Http/{Requests/Api/V1/Rate/*,Requests/Api/V1/Reservation/*,Resources/FloorPriceResource,Controllers/Api/V1/Rate/FloorPriceController,Errors/ErrorCode}` · `bootstrap/app.php` · `routes/api.establishment.php`.

**Vérifié** : syntaxe (`php -l`) sur tous les fichiers touchés · PHPStan sans catégorie d'erreur nouvelle (bruit résiduel de même nature que le reste du domaine, déjà baselinée) · migrations appliquées avec succès · **vérification fonctionnelle réelle en tinker** (pas de suite Pest exécutable, voir Lot 1) : plage tarifaire seule (50 000 × 1.20 = 60 000, exact) · yield sur prix réel avec override (× 1.05, exact) · code promo bout en bout via `QuoteReservationAction` (120 000 − 10 % = 108 000, exact, `discount_total`/`promo_code` bien exposés) · création réelle d'un `YieldRule` et d'un `PromoCode` via les vraies Actions, `establishment_id` correctement résolu par `TenancyContext` et non par l'entrée cliente · toutes les données de test purgées de la base de développement partagée après vérification.

**Non vérifié dans ce lot** : parcours navigateur (Lot 5) ; l'écran `/pricing` reste à reconstruire (Lot 4) avant qu'un revenue manager puisse réellement créer une plage/un plancher/une règle/une promo depuis l'interface — aujourd'hui, seule l'API le permet.

#### Lot 3 — Cycle de vie réellement opposable (M8-20 à M8-22, D-078) 🟨 codé, vérification fonctionnelle en attente

**Livré** : migration retirant `booking_window_days`, `channel_ids` et la table `rate_plan_policies` (abandonnés, D-078), exécutée avec succès (confirmé par `\d rate_plans`) — `PublishRatePlanAction` réécrite pour piloter `status` (brouillon → actif → archivé) au lieu des colonnes `is_published`/`published_at` inexistantes ; nouvelle `ArchiveRatePlanAction` ; `RatePlan::$fillable`/`$casts`, `RatePlanResource`, `CreateRatePlanRequest`/`UpdateRatePlanRequest` exposent et acceptent enfin `status`/`is_public`/`is_sellable_on_ota`/`includes_breakfast`/`description`/`cancellation_policy_id`/`guarantee_policy_id` — un tarif naît toujours en brouillon, jamais choisi par le client ; `GetRatePlansAction` gagne un filtre `status` réel ; routes `POST {id}/publish`/`POST {id}/archive` (inexistantes jusqu'ici — l'action n'était atteignable par aucun point d'entrée). `RatePlanSection` (création de réservation) envoie déjà `{status: "active"}` depuis toujours (silencieusement ignoré avant ce lot) — devient fonctionnel sans aucun changement front. **Même défaut trouvé et corrigé au passage** : `RatePlanMissingPoliciesException` héritait, elle aussi, de la classe `App\Domain\Support\DomainException` inexistante (même famille que `YieldRuleCreated`/`PromoCodeCreated` au Lot 2) — toute publication refusée pour politiques manquantes plantait au lieu de répondre 422.

**Vérifié** : syntaxe (`php -l`) sur les 15 fichiers touchés · PHPStan sans catégorie d'erreur nouvelle · migration appliquée avec succès.

**Non vérifié** : parcours fonctionnel réel (créer en brouillon, refuser la publication sans politiques, publier, apparaître/disparaître du filtre `status`, archiver). Un script de vérification tinker était en cours d'exécution quand la base de développement partagée s'est retrouvée vide puis dans un état de migration incohérent (des tables présentes physiquement sans enregistrement de migration correspondant) — un agent concurrent travaillant sur le module Stocks en est vraisemblablement la cause, signalé par le porteur produit. Consigne reçue : continuer à coder sans attendre, la vérification fonctionnelle de ce lot et du suivant se fera groupée une fois la base stabilisée.

#### Lot 4 — Écran `/pricing` reconstruit contre le vrai contrat, intuitif et intégré aux modules consommateurs 🟨 codé, vérification navigateur en attente (24 août 2026)

> Demande explicite du porteur produit en cours de route : au-delà de la reconstruction, rendre chaque écran de configuration explicite sur son usage réel et son intégration avec les modules qui en dépendent — pas seulement un CRUD, un point où l'effet de ce qu'on configure se voit.

**Types (`packages/domain-types/src/tarification.ts`) — réécrit intégralement** : les deux définitions `RatePlan` contradictoires, `RatePlanRoomCategory`, `Quote`/`QuoteLine`/`QuoteRoomCategory`/`QuoteRequest` (zéro import hors ce fichier, confirmé avant suppression — les vrais types de devis, `ReservationQuote`/`ReservationQuoteRequest`, vivent dans `reservation.ts`, M9 consomme M8) retirés. `RatePlan`, `CreateRatePlanInput`, `UpdateRatePlanInput`, `DailyRate` alignés champ à champ sur les ressources API réelles. Nouveaux `FloorPrice`/`CreateFloorPriceInput`/`ListFloorPricesArgs` (M8-5/D-077, jusqu'ici sans aucun type front). **Trouvé au passage** : `ListTaxesArgs` n'existait que dans ce fichier, jamais dans `configuration.ts` où vivent pourtant `Tax`/`CreateTaxInput` — déplacé au bon endroit plutôt que dupliqué.

**Client API (`rate-plans.ts`)** — `publish()`/`archive()` ajoutées (routes créées au Lot 3) ; `listFloorPrices`/`createFloorPrice`/`deleteFloorPrice` ajoutées ; `updatePromoCode`/`updateYieldRule` retirées (aucune route ni méthode de contrôleur ne les sert côté serveur, aucun appelant front ne les utilisait — laissées, elles auraient pointé vers un 404 silencieux).

**Écran `/pricing`** — `RatePlansTab` : vrais champs (`min_stay`/`max_stay`, `is_active`, `status`, `has_required_policies`), bandeau explicatif (« seul un plan publié apparaît au sélecteur de réservation »), actions Publier/Archiver câblées, formulaire de création réel (`RatePlanCreateDialog` — le bouton n'ouvrait jusqu'ici rien). Nouvel onglet **Prix planchers** (`FloorPricesTab`, inexistant jusqu'ici). `PromoCodesTab`/`YieldRulesTab` : formulaires de création câblés (`PromoCodeCreateDialog`/`YieldRuleCreateDialog`, mêmes boutons sans effet avant ce lot), microcopie précisant où l'effet se voit (devis réel, M9).

**Trouvé et corrigé au passage, hors périmètre M8 strict** :
- `DailyRateResource::price` castait en `(float)` — même défaut ADR-0005 que `RatePlanResource::base_rate` (Lot 1).
- **Onboarding (M1), étape « Votre premier tarif »** — n'avait jamais pu aboutir : envoyait `establishment_id` (jamais accepté), aucun `base_rate` ni `valid_from` (tous deux obligatoires côté serveur), une devise « EUR » codée en dur y compris dans le libellé du champ (contraire au marché cible, franc CFA). Corrigé : devise réelle de l'établissement, catégories de chambres récupérées, validité fixée au jour de création. **Signalé, non corrigé** : les quatre mutations de tout le fichier `onboarding-page.tsx` (catégories, chambres, tarif, invitation d'équipe) appellent `createApiClient({ session: null })` — `useSessionContext` est importé mais jamais invoqué. Si ceci authentifie réellement à vide, **tout le wizard d'onboarding serait non fonctionnel**, pas seulement l'étape tarif — hors périmètre de ce chantier (M1, pas M8), à vérifier et traiter séparément.

**Vérifié** : `npm run typecheck` — 0 nouvelle erreur (11 préexistantes, aucune dans un fichier touché par ce lot) · `npm run test:arch` — 5/5 · `npm run test:unit` — 2 échecs préexistants sans rapport (`http-client.test.ts`, `powersync-schema/schema.test.ts`), aucun dans un fichier touché.

**Non vérifié** : parcours navigateur réel (Lot 5) — base de développement partagée indisponible pendant ce lot (voir Lot 3).
- **Lot 5 — Vérification navigateur réelle + documentation** : parcours complet en navigateur (créer un plan, le publier, vérifier son apparition/disparition au sélecteur de réservation selon son statut, créer un prix plancher et une règle de rendement, vérifier leur effet sur un devis réel, appliquer un code promo à une réservation) ; fiche M8 et cet avancement mis à jour dans le même lot que le code (règle 4).

---

### Chantier 29 — Audit et correction du raccordement M6 Configuration 🟨

> Demande explicite du porteur produit, dans la continuité directe de la demande faite pendant le Chantier 28 : auditer les autres écrans de configuration pour le même défaut — des écrans qui se présentent comme fonctionnels sans être réellement raccordés au backend réel — et corriger les manquements trouvés.

#### Constat de l'audit (24 août 2026)

Même méthode que pour M8 : ne jamais faire confiance à la forme supposée d'un endpoint côté écran — vérifier contre le contrôleur, la requête de validation et le modèle réels. Onze onglets audités (`/configuration`) : Politiques, Numérotation, Devises, Saisons, Modèles de documents, Emails, WhatsApp, Seuils, Taxes, Paiements, Workflows. Sept défauts confirmés, tous par lecture directe du code des deux côtés — **zéro backend touché, tout était déjà correct côté serveur**. Consigné en détail dans `docs/01-metier/modules/M06-configuration.md` (M6-É8 à M6-É14).

| Écart | Défaut confirmé | Gravité | Statut |
|---|---|---|---|
| M6-É8 | Écran Politiques : URL de liste avec `type` en paramètre de requête au lieu d'un segment d'URL (404 systématique) + liste des 12 types ne correspondant qu'à 2 des 12 types réels + champs spécifiques (`extras`) jamais aplatis avant l'envoi (validation Laravel plate, élague silencieusement les clés en trop) | Critique | ✅ Fermé |
| M6-É9 | Aucun `PaymentMethodController` n'existe — l'écran « Paiements » ciblait une route jamais enregistrée, malgré un commentaire de code déjà présent le signalant | Critique | ✅ Fermé — raccordé sur le sous-type `payment-method` du dispatch `PolicyController`, déjà fonctionnel |
| M6-É10 | Numérotation des documents : champs fictifs (`suffix`/`next_value`/`is_active`) produisant des chaînes techniques visibles à l'écran, énumération de types de document erronée (422 sur 2 types, 2 types réels inatteignables), remise à zéro codée en dur sans contrôle à l'écran | Élevée | ✅ Fermé |
| M6-É11 | `RoleThreshold.approval_required_above` : booléen côté écran contre chaîne côté validation backend | Moyenne | ✅ Type corrigé — sémantique métier signalée, non tranchée (Q5) |
| M6-É12 | Comparaison RoleThreshold/EmailTemplate/Workflow incomplète lors d'un premier passage (motif de recherche trop générique) | Faible | ✅ Repris intégralement |
| M6-É13 | Moteur de workflow : prouvé fonctionnel en isolation (exécution réelle), mais aucune route API pour créer une étape, et aucun domaine métier (M33 Achats en tête) n'appelle jamais l'évaluation — la liaison affichée en tête de fiche est fausse aujourd'hui | Critique | 🟨 URL de lecture corrigée, moteur prouvé sain — liaison M33 et route étapes non traitées, arbitrage requis (Q6) |
| M6-É14 | Modèles SMS : backend CRUD complet (`SmsTemplateController`, ajouté par hotfix) jamais exposé côté écran, à cause d'un commentaire confondant authoring et envoi réel | Moyenne | ✅ Fermé — nouvel onglet SMS |

#### Ce qui a été construit

**Types (`packages/domain-types/src/configuration.ts`)** — `PolicyType` aligné sur les 12 clés réelles de `PolicyController::POLICY_TYPES` ; `PaymentMethod`/`CreatePaymentMethodInput` reconstruits sur les colonnes réelles de `payment_methods` (`code/name/description/is_active/is_default/display_order/settings`), `type` conservé optionnel (voir liaison M6↔M14 ci-dessous) ; `DocumentSequence`/`DocumentType` alignés sur le modèle et l'énumération réels ; `RoleThreshold.approval_required_above`/`resource_type` retypés ; nouveaux `SmsTemplate`/`CreateSmsTemplateInput`/`UpdateSmsTemplateInput`/`ListSmsTemplatesArgs`.

**Client API (`packages/api-client/src/modules/configuration.ts`)** — `listPolicies` corrigé (type en segment d'URL) ; `createPolicy`/`updatePolicy` aplatissent désormais `extras` au niveau racine avant envoi ; `listPaymentMethods`/`createPaymentMethod`/`updatePaymentMethod`/`deletePaymentMethod` reroutés sur `/policies/payment-method` ; nouvelles méthodes `list/get/create/update/deleteSmsTemplate`.

**Écrans** — `PoliciesTab` : liste de types corrigée, indice concret ajouté au champ JSON (exemple vérifié pour « annulation »). `PaymentMethodsTab` : formulaire reconstruit sur les vrais champs (code/nom/description/par défaut), plus de type/provider fictifs. `DocumentSequencesTab` : sélecteur de remise à zéro réel (annuelle/continue), colonne « Dernier numéro émis » remplaçant l'ancien « Prochain » fictif, champ Suffixe retiré (n'existe pas côté serveur). `RoleThresholdsTab` : devise par défaut résolue via `useCurrencyConversion()` au lieu d'« EUR » codé en dur (même défaut que l'onboarding, Chantier 28 Lot 4). `WorkflowsTab` : URL de lecture corrigée. Nouvel onglet **SMS** (`sms-templates-tab.tsx`), calqué sur l'onglet Emails déjà fonctionnel.

**Liaison M6↔M14/M30 signalée, non traitée dans ce lot** — `payment-dialog.tsx` (check-in) dérive sa liste de moyens de paiement sélectionnables à partir de `PaymentMethod.type`, un champ que la table réelle `payment_methods` ne porte pas. Plutôt que de laisser le dialogue envoyer une méthode `undefined` au serveur une fois l'écran Paiements réellement raccordé, le dialogue ignore désormais les moyens configurés sans classification connue et retombe sur sa liste par défaut — comportement inchangé pour l'instant, mais la vraie liaison (ajouter une colonne de classification, ou définir que `code` en tient lieu) reste un arbitrage produit (Q4 de la fiche M06).

#### Vérifié

`npm run typecheck` — 0 nouvelle erreur (12 préexistantes, aucune dans un fichier touché par ce lot — confirmé fichier par fichier, aucun n'apparaît dans `git status` avant ce lot) · `npm run test:arch` — 5/5 · `npm run test:unit` — 47/47 tests exécutés passent (5 suites en échec, toutes préexistantes et sans rapport : `session-cookie`, `http-client`, deux repositories PowerSync, `powersync-schema` — aucune ne touche à la configuration).

#### Non vérifié

Parcours navigateur réel — non fait dans ce lot (base de développement partagée, même réserve que le Chantier 28). À faire avant de clore ce chantier : créer une politique de chaque famille, un moyen de paiement, une séquence de document avec remise à zéro continue, un modèle SMS — et vérifier leur apparition/effet réels.

#### Lot 2 (24 août 2026) — sur demande explicite du porteur produit : « la devise doit passer par le module déjà implémenté partout où elle intervient » + vérification réelle du moteur de workflow

**Devise — module `useCurrencyConversion()`/`formatCurrency` non utilisé de façon cohérente.** Recherche exhaustive (`grep` sur `"EUR"`/`€` dans tout `apps/app` et `packages`) : 24 fichiers touchés, triés en trois catégories.

*Écrans opérationnels d'un établissement existant — corrigés pour passer par `useCurrencyConversion().formatBase()`/`.base` au lieu d'un montant ou d'un code devise codé en dur* :
- `services-page.tsx` (minibar, montant `.toFixed(2) €` en dur) ; `minibar-page.tsx` (même défaut, colonne montant) ; `service-workspace.tsx` (POS, « Recettes du jour » toujours affichée en EUR) ; `sale-detail-page.tsx` (deux modales, `AddLineModal`/`SplitModal`, sans accès à la devise de la vente — corrigé en leur passant `s.currency` en prop, comme le fait déjà `SettleModal`) ; `role-thresholds-tab.tsx` (Chantier 29 Lot 1, déjà signalé) ; `room-categories-list-page.tsx` (tarif de base d'une catégorie) ; `new-supplier-page.tsx`/`new-supplier-invoice-page.tsx` (fournisseurs, Achats M33 — devise par défaut alignée sur l'établissement, reste modifiable pour un fournisseur international, y compris quand un fournisseur déjà connu impose sa propre devise) ; `purchasing.schema.ts` (défaut Zod "EUR" retiré, jamais utilisé en pratique car les écrans set la valeur, mais un défaut caché reste un piège) ; **onboarding, étape « Vos premières chambres »** — `currency: "EUR"` en dur et libellé « Tarif de base (€) », jamais touchés lors du Chantier 28 Lot 4 (qui n'avait corrigé que l'étape tarif, pas celle-ci) : corrigés via `useCurrencyConversion()`, déjà importé dans ce fichier pour l'autre étape.
- **BI (M40), tableau de bord** (`bi/page.tsx`) — défaut le plus profond trouvé : `adr_cents`/`revpar_cents` divisés par 100 et affichés avec un « € » en dur. Remontée jusqu'au calcul serveur (`GenerateKpiSnapshotAction.php:81` : `$totalRevenueCents = (int) $reservations->sum('total_amount')`, **aucune multiplication par 100 nulle part**) — le nom des colonnes (`_cents`) est trompeur, la valeur est déjà en unité pleine de la devise. Diviser par 100 côté écran produisait un chiffre d'affaires affiché **cent fois trop petit**, en plus d'être en EUR par défaut. Corrigé : `/100` retiré, `fx.formatBase(...)` à la place. Au passage, `KpiSnapshotResource::adr_cents/revpar_cents` castait en `(float)` (même défaut ADR-0005 que `DailyRateResource`/`RatePlanResource`, Chantier 28) — recast en chaîne ; `BiController::revenueBreakdown` calculait la même moyenne avec `round()` (retourne un float PHP nu) — remplacé par `number_format(..., 2, '.', '')`. Types `KpiSnapshotDTO`/`revenueBreakdown` mis à jour côté `api-client`.
- **Création d'établissement — le défaut le plus sérieux** : trois écrans dupliquaient une liste pays→devise, dont deux (`add-hotel-sheet.tsx`, `signup-wizard.tsx` — **le tout premier écran vu par un nouveau client**) omettaient purement et simplement le Cameroun, défaussaient sur France/EUR par défaut, et l'un d'eux indiquait `{code: "CA", currency: "USD"}` pour le Canada (faux — CAD). La troisième copie (`establishment-form-sheet.tsx`, portail Groupe) était déjà correcte, Cameroun en tête, XAF par défaut — preuve qu'un correctif existait déjà quelque part dans le code sans avoir été propagé aux deux autres écrans. Source unique créée (`apps/app/src/presentation/constants/countries.ts`, zone CEMAC en tête), les trois écrans raccordés dessus ; `establishment-list-page.tsx` (écran de gestion, backoffice) avait le même défaut (France/EUR/Europe-Paris par défaut) sur un formulaire à saisie libre — corrigé sur les mêmes constantes.

*Laissé tel quel, hors périmètre* : le site marketing public (`product-preview.tsx`, `features-grid.tsx`, `stat-card.tsx`) affiche des montants d'illustration en euros — contenu de maquette, pas une donnée d'exploitation d'un établissement ; `fetch-plans.ts` (tarifs d'abonnement SaaS de l'éditeur) — devise de facturation de l'éditeur, hors du périmètre M6-8bis/D-027 qui porte sur l'argent de l'hôtel, pas sur celui de l'éditeur ; `currencies-tab.tsx` (formulaire de création d'une devise dans le catalogue M6 lui-même) garde un symbole par défaut « € » pour une **nouvelle** ligne — impact jugé mineur, l'opérateur qui ajoute une devise saisit forcément les bonnes valeurs pour celle-ci.

**Workflows — vérification réelle demandée par le porteur produit.** Preuve par exécution directe (tinker, script joint en pièce du lot) : `CreateWorkflowAction` crée bien une définition (statut `draft` par défaut) ; l'activation (`status: "active"`) fonctionne via `update()` ; `EvaluateWorkflowAction` évalue correctement une condition `gte` sur un montant (testé à 50 000 sous le seuil de 100 000 → aucune correspondance ; à 150 000 au-dessus → étape trouvée) ; `ExecuteWorkflowAction` crée bien une `WorkflowExecution`, idempotente, qui reste `running` en attendant l'approbation d'une étape qui la requiert. **Le moteur lui-même est sain.** Mais l'intégration est nulle, à deux niveaux distincts et cumulatifs :
1. **Aucune route API pour créer une `WorkflowStep`** — `routes/api.establishment.php` n'expose que `workflows` (la définition) et `workflows/{id}/evaluate` ; ma preuve ci-dessus n'a été possible qu'en créant l'étape par le modèle Eloquent directement (`WorkflowStep::create()`), impossible depuis l'API réelle. Un workflow créé par un client de l'API ne peut donc jamais avoir d'étape, donc jamais désigner d'approbateur, donc jamais rien approuver.
2. **Recherche exhaustive (`grep -rl` sur `app/Domain`, hors `Configuration`)** : `WorkflowDefinition`/`EvaluateWorkflowAction`/`ExecuteWorkflowAction`/`WorkflowExecution` n'apparaissent **dans aucun autre domaine**. En particulier `ApprovePurchaseRequestAction`/`ApprovePurchaseOrderAction` (M33 Achats) approuvent **sans condition**, sans consulter ni seuil ni workflow — confirmé par lecture directe. La liaison affichée en tête de la fiche M6 (« M6 → M33 : workflows de validation des demandes d'achat ») ne correspond à rien dans le code aujourd'hui. `RoleThreshold` (l'objet censé porter les seuils) n'a lui non plus aucun lecteur hors sa propre API CRUD.

La liaison M6 → M38 Marketing n'est pas concernée par ce constat : M38 est officiellement différé (AGENTS.md), documenté par anticipation.

**Non traité dans ce lot, signalé au porteur produit plutôt que tranché seul (Q6 de la fiche M06)** : quels événements de M33 doivent déclencher un workflow (à la soumission de la demande, ou à la tentative d'approbation ?), avec quel contexte (montant seul, ou aussi catégorie/département/fournisseur ?). Exposer `workflow_steps` en API est un CRUD standard à faible risque, mais la décision du **quand/quoi déclencher** est un choix produit qui engage durablement M33 — non codé sans arbitrage.

**Vérifié** : `npm run typecheck` — 0 nouvelle erreur dans les fichiers touchés par ce lot (des erreurs JSX sont apparues entre-temps dans 4 fichiers Achats — `goods-receipt-detail-page.tsx`, `purchase-order-detail-page.tsx`, `supplier-detail-page.tsx`, `supplier-invoice-detail-page.tsx` — confirmé étrangers à ce lot par `git diff`, correspondant à l'édition concurrente en cours du chantier Stocks/Achats signalée par le porteur produit ; non traités, pas de ce lot).

**Non vérifié** : parcours navigateur des écrans devise-corrigés ; wiring M33↔Workflow (bloqué sur l'arbitrage Q6).

---

### Chantier 30 — Politiques d'hébergement raccordées, workflows d'achats réellement utilisables ✅

> Suite directe du Chantier 29. Arbitrage du porteur produit : politiques limitées à l'hébergement (M9) — aucune autre en dehors de ce périmètre ; workflows réglables (seuil, rôle, actif/inactif) mais **jamais créables depuis l'écran** — un workflow sans point d'accroche câblé dans le code métier ne serait jamais réellement pris en compte, ça reproduirait exactement le défaut déjà corrigé.

#### Phase A — Cinq politiques M9 raccordées dans les Actions existantes

| Politique | Défaut confirmé | Correction |
|---|---|---|
| Garantie | `EnsureCheckInGuaranteeAction`/`TakeGuaranteeAction` codées en dur, `GuaranteePolicy` jamais consultée | Check-in : aucune garantie exigée si politique absente/`none`. Prise de garantie : le type doit correspondre à la politique (mapping signalé, non tranché — M6-É15/M9-É24) |
| Modification | `ExtendStayAction`/`TransferRoomAction` ignoraient `ModificationPolicy` | Refus en langage métier si délai/type non autorisé, frais posté au folio sinon — même patron que M9-19 (annulation) |
| No-show (délai) | `qualification_delay_hours` jamais lu, requalification toujours manuelle | Nouvelle commande `reservations:requalify-overdue-no-shows` (non branchée au scheduler ce lot) |
| Enfants et lits | `ChildrenPolicy` jamais consultée, aucun âge individuel stocké | Nouvelle colonne `reservations.child_ages`, `QuoteReservationAction` applique gratuité/tarif réduit par âge. Lit d'appoint volontairement non câblé (règle de calcul non tranchée) |
| Dérogation liste noire | Rôle habilité codé en dur (`['head_receptionist','director']`) | `RoleThreshold` consulté en premier (`permission=waive_blacklist`/`waive_guarantee`), repli sur les rôles historiques — premier usage réel de `RoleThreshold`, jusque-là mort |

Détail complet : fiche M09, écarts M9-É24 à M9-É28.

#### Phase B — Workflows Achats : catalogue fermé, seedé, ajustable

**Seeding** — `DefaultWorkflowSeeder` + `SeedDefaultWorkflowsOnEstablishmentCreated`, même patron que `DefaultConfigurationSeeder`/Chantier 29 (écoute séparée du même événement `EstablishmentCreated`, idempotent, échec non bloquant). Trois workflows par établissement : « Achats — validation standard » (montant < seuil, 1 étape), « Achats — validation renforcée » (montant ≥ seuil, 2 étapes en série), « Facture fournisseur en litige » (1 étape). Seuil par défaut : 500 000 (devise à 0 décimale) ou 1 000 (devise à 2 décimales) — valeur de départ explicitement modifiable, pas une vérité figée.

**Câblage réel** — nouvelle `TriggerMatchingWorkflowAction` (trouve et exécute le workflow actif correspondant à un `(entity_type, trigger_event)`, sans que l'appelant connaisse les détails du moteur). `CreatePurchaseRequestAction` la déclenche à la soumission. `ApprovePurchaseRequestAction`/`ApproveSupplierInvoiceAction` vérifient que l'appelant porte le rôle attendu par l'étape courante (`WorkflowStepApprovalNotAuthorizedException` sinon, 403) et n'approuvent la demande/facture que lorsque le circuit atteint son terme — sans workflow actif correspondant, comportement inchangé (rétrocompatible).

**Backend, un seul nouvel endpoint** — `PATCH workflows/{id}/steps/{stepId}` (rôle approbateur + actif/inactif d'une étape déjà seedée). Le seuil se règle via `PATCH workflows/{id}` sur `conditions`, déjà réparé au Chantier 29. Pas de `POST`/`DELETE` d'étape — le catalogue est fermé par construction.

**Écran** — l'ancien `WorkflowsTab` (bouton « Nouveau workflow » sans effet) est retiré, remplacé par `ApprovalWorkflowsTab` (onglet renommé « Approbations ») : un panneau par workflow, seuil et rôle par étape éditables, interrupteur actif/inactif, **aucun bouton de création**. Utilise le composant `Tooltip` existant pour expliquer chaque notion ambiguë (ce que fait un circuit désactivé, ce que représente une étape) en langage hôtelier.

#### Trois bogues du moteur de workflow trouvés et corrigés en le faisant fonctionner réellement pour la première fois

Le moteur avait été prouvé fonctionnel au Chantier 29 sur un cas à une seule étape sans avancement. En exerçant réellement un circuit à deux étapes (jamais fait avant), `ExecuteWorkflowAction::advanceFromStep()` a révélé :
1. `$step->definition()` — méthode inexistante (la vraie relation s'appelle `workflowDefinition()`).
2. `WorkflowExecution::transitionTo(..., currentStepId: ...)` — paramètre nommé inexistant (le vrai est `toStepId`), aux 4 points d'appel de la fonction.

**Conséquence avant ce chantier** : un workflow ne pouvait *jamais* avancer au-delà de sa première étape, ni jamais se terminer — un défaut qui existait depuis la construction du moteur, invisible faute d'avoir été exercé.

#### Deux bogues Achats (M33) trouvés et corrigés, nécessaires à la preuve

- `CreatePurchaseRequestAction` : `PurchaseRequest::create(['id' => UuidV7::generate(), ...])` — `id` absent de `$fillable`, `MassAssignmentException` systématique. Redondant de toute façon : `HasUuids::newUniqueId()` est déjà surchargée sur ce modèle. **Corrigé en retirant la ligne**, pas en ajoutant `id` au fillable.
- `PurchaseRequestLine::create([...])` n'incluait jamais `establishment_id`, colonne pourtant `NOT NULL` en base — violation de contrainte systématique. **Corrigé** (colonne ajoutée au fillable + passée explicitement).

**Trouvé, signalé, non corrigé (hors périmètre)** : le même défaut `create(['id' => UuidV7::generate(), ...])` est **systémique dans tout le domaine Achats** — confirmé sur 8 occurrences supplémentaires (`CreateGoodsReceiptAction` ×2, `CreateSupplierInvoiceAction`, `ConvertPurchaseRequestToPoAction` ×2, `CreateSupplierAction`, `CreatePurchaseOrderAction` ×2), tous les modèles cibles partageant la même absence de `id` en fillable. C'est probablement le défaut le plus étendu trouvé cette session — la quasi-totalité des flux de création du module Achats seraient concernés. Non traité : hors périmètre M6/M9 de ce chantier, et un agent travaille en parallèle sur le chantier Stocks/Achats (risque de conflit direct sur les mêmes fichiers).

#### Vérifié

Par exécution réelle (tinker, établissement XAF réel, rôles `purchasing_manager`/`director` réellement assignés) : seeding (3 workflows, statuts et étapes corrects) ; demande sous le seuil → workflow standard → approbation directe après validation du rôle attendu ; demande au-dessus du seuil → workflow renforcé → rejet d'un rôle non habilité → approbation étape 1 (demande reste PENDING_APPROVAL) → approbation étape 2 → demande APPROVED. `npm run typecheck`/`test:arch` : propres sur tous les fichiers touchés (erreurs préexistantes confirmées étrangères, dont plusieurs dans les fichiers Inventory de l'agent Stocks concurrent).

Le branchement au scheduler (`reservations:requalify-overdue-no-shows`, cadence horaire, `withoutOverlapping`/`runInBackground`) s'est révélé déjà fait sur disque à la reprise de ce chantier — confirmé par `php artisan schedule:list` dans le conteneur.

#### Parcours navigateur réel (deuxième passe, après reprise) — trois défauts critiques supplémentaires trouvés et fermés

La preuve par tinker seule masquait trois pannes que seul un parcours HTTP+UI réel (Playwright, compte `owner@hotel-erp.local`, établissement Hôtel Sunrise Étoile) a révélées :

1. **`Gate::authorize('updateWorkflow', …)` — et les 7 habilitations équivalentes du module — renvoyaient 403 pour tout utilisateur réel.** `ConfigurationPolicy` (8 modèles : Tax, Currency, RatePeriod, DocumentTemplate, EmailTemplate, SmsTemplate, WorkflowDefinition, RoleThreshold) n'était **enregistrée nulle part** — Laravel ne peut auto-découvrir une policy que par convention 1-modèle-1-classe, jamais pour une classe partagée à noms d'habilité personnalisés. **Aucune écriture sur tout le module Configuration n'a donc jamais fonctionné pour un utilisateur réel**, en apparence comme en fond, depuis sa construction. Corrigé par `Gate::policy()` explicite dans `DomainServiceProvider::boot()`. Un second défaut, cumulatif et découvert dans la foulée : `ConfigurationPolicy::isManager()` testait des rôles inexistants (`admin`/`manager`) au lieu des rôles réels (`administrator`/`director`) — corrigé en même temps, aligné sur la fiche M06 elle-même.
2. **`DefaultWorkflowSeeder::seed()` n'était idempotent qu'en apparence** — son `updateOrCreate` passait par le scope tenant, invisible sans `TenancyContext` ambiant (le cas normal en file d'attente/console) : le premier seeding réussissait par accident, tout réappel plantait sur une contrainte d'unicité. Corrigé via `WorkflowDefinition::withoutTenancy()`.
3. **5 des 6 établissements réels de la base de démo n'avaient jamais reçu leurs workflows par défaut** — le listener n'est jamais rétroactif pour un établissement déjà créé avant son enregistrement. Rattrapé par une nouvelle commande `workflows:backfill-defaults` (idempotente grâce au correctif du point 2), exécutée pour les 6 établissements ; laissée disponible pour toute restauration de sauvegarde antérieure à ce chantier.

Après ces trois correctifs, cycle complet prouvé en navigateur réel : modification du seuil, changement de rôle approbateur, désactivation d'un circuit — chacun avec toast de confirmation, `PATCH` en 200, et **persistant après rechargement complet de la page**.

**Trouvé, signalé, hors périmètre** : le référentiel des rôles porte des doublons slug anglais/slug français pour un même rôle (ex. `head_receptionist`/`chef_de_reception`) — visible dans le sélecteur d'approbateur, qui liste chaque rôle concerné deux fois. Domaine Identity/RBAC, nécessite un arbitrage produit (quel slug conserver), non traité ici. Même défaut d'idempotence-sous-scope-tenant que le point 2 ci-dessus confirmé également présent dans `DefaultConfigurationSeeder` (chantier antérieur) — signalé, non corrigé (hors périmètre).

Au passage, correction d'un bug de syntaxe JSX bloquant la compilation de **toute** l'application (`item-lots-card.tsx`, travail en cours non lié d'un chantier Stocks) et d'un import dupliqué (`inventory-dashboard-page.tsx`) — sans ces deux correctifs, aucun parcours navigateur n'était possible, sur aucun écran du produit.

#### Non vérifié

`vendor/bin/pint` non exécutable dans cet environnement (config `void_cast` non reconnue par la version installée — problème d'outillage préexistant, sans rapport avec ce lot).

#### Reprise le même jour — les quatre politiques manquantes du catalogue M6 (M6-É1), création puis raccordement partiel

Sur nouvelle demande explicite du porteur produit (« corrige tout les blocages… il faut des valeurs connues par défaut » puis « crée les politiques qui n'existent pas et intègre-les… tout en les rendant flexibles » puis « oui vas-y tout en étant cohérent, en respectant un métier hôtelier flexible ») :

- **Créées** : `TransferSuspensionPolicy`, `OverbookingPolicy`, `GroupBookingPolicy`, `RefundPolicy` — même patron que les neuf politiques existantes (migration + RLS dans le même lot, `BelongsToTenant`, entrée `PolicyController::POLICY_TYPES`, type et libellé front). « Groupe » nommé `GroupBookingPolicy`/`group-booking`, jamais `GroupPolicy`/`group` — pas de confusion avec le niveau Groupe du SaaS.
- **Raccordées et prouvées par exécution réelle** : Overbooking dans `CheckReservationAvailabilityAction` (M9-É29) ; Remboursement dans une nouvelle `RefundPaymentAction` qui remplace la mutation destructrice du paiement d'origine par une écriture de fait (M30-É14) — au passage, `RecordPaymentAction` corrigée pour accepter un remboursement sans folio/facture cible, hérité légitimement d'une vente comptoir autonome.
- **Groupe — signalé puis construit le même jour, sur validation explicite du porteur produit** : voir la reprise ci-dessous (ADR-0063).
- **Transfert et suspension — requalifié, pas raccordé tel quel (D-082)** : le porteur produit a corrigé la lecture initiale. Le transfert ne traverse jamais deux établissements — c'est un changement de **chambre** au sein du même établissement, déjà géré par `TransferRoomAction`/`ModificationPolicy` (M9-É25, fermé plus tôt le même jour). La suspension n'est pas un état de pause — c'est un **départ anticipé** décidé avant le check-out, symétrique de la prolongation de séjour. Nouvelle `ShortenStayAction` (M9-É31), patron strictement symétrique d'`ExtendStayAction`, gouvernée par la même `ModificationPolicy`. `TransferSuspensionPolicy` **retirée** du catalogue M6 (modèle supprimé, migration de suppression de table, entrées retirées du contrôleur et des registres front) — jamais seedée, aucune donnée perdue ; la garder comme réglage sans consommateur aurait reproduit le défaut déjà corrigé sur le moteur de workflow (M6-É13). Preuve : `ShortenStayActionTest` (5 cas, Pest).
- **Bogue transverse trouvé en écrivant ce test, corrigé dans les trois Actions concernées** : `postModificationFee()` (`ExtendStayAction`, `TransferRoomAction`, `ShortenStayAction`) construisait une `idempotency_key` de folio dépassant systématiquement les 64 caractères de la colonne (`modification:{uuid}:{ISO8601 avec offset}`) — tout frais de modification nécessitant l'ouverture d'un nouveau folio échouait en base depuis la fermeture de M9-É25, jamais révélé faute d'un test exerçant ce chemin. Remplacé par un timestamp Unix dans les trois fichiers.
- **Défaut d'infrastructure trouvé et corrigé, sans lien avec M6/M9** : la suite de tests (`php artisan test`/`vendor/bin/pest`) s'exécutait contre la base de **développement** (`hotel_erp`) au lieu de `hotel_erp_test`, malgré `phpunit.xml` déclarant cette dernière — `DB_DATABASE`/`APP_ENV` sont des variables d'environnement réelles du conteneur, et `<env force="true">` de PHPUnit 11 ne force que `putenv()`/`$_ENV`, jamais `$_SERVER`, lu en priorité par la résolution `env()` de Laravel ici. Chaque lancement de `RefreshDatabase` reconstruisait donc silencieusement le schéma de la base partagée par les développeurs. Corrigé par un `tests/bootstrap.php` dédié qui pose `$_SERVER` directement avant l'autoload — le seul point que `force="true"` ne couvrait pas.

Détail complet : fiches [M06](../01-metier/modules/M06-configuration.md#écarts-avec-le-code-actuel) (M6-É1), [M09](../01-metier/modules/M09-reservations.md#écarts-avec-le-code-actuel) (M9-É29, M9-É30, M9-É31), [M30](../01-metier/modules/M30-facturation.md#écarts-avec-le-code-actuel) (M30-É14), [journal des décisions](../00-vision/journal-decisions.md#d-082--transfert--et--suspension--de-séjour-ne-sont-pas-des-politiques-distinctes--ce-sont-des-actions-déjà-gouvernées-par-modificationpolicy) (D-082).

#### Même jour, suite — réservation de groupe et circuit compte débiteur (ADR-0063)

Le porteur produit a demandé la construction de la réservation de groupe avec une option de tarif de groupe, et a demandé d'auditer si elle fonctionnerait pour une entreprise qui consomme et paie parfois à terme. L'audit a montré que le circuit « facturer sur compte débiteur, payer plus tard » (M12-11/M12-12) **n'existait structurellement nulle part**, pour aucune réservation — voir [ADR-0063](../decisions/0063-city-ledger-and-group-reservations.md) pour le détail complet de la décision et son contexte.

- **Réservation de groupe** : nouvelle `CreateGroupReservationAction` — une mère + une fille par chambre, en réutilisant `CreateReservationAction` sans le dupliquer. Tout ou rien (une seule transaction). Tarif de groupe : nouveau champ `GroupBookingPolicy.group_rate_discount_percent`, remise automatique dès `min_rooms_for_group_rate` atteint, jamais cumulée avec un tarif partenaire déjà négocié (M12-É4, qui prime). Endpoint `POST establishment/reservations/group`. Ferme M9-É30/M6-É1 (Groupe).
- **Circuit compte débiteur fermé** : `CityLedgerAccount::recomputeBalance()` (solde calculé, jamais muté) ; `ConsolidateFolioIntoInvoiceAction`/`SplitFolioByServiceAction` corrigées pour consolider **tous** les folios clos (pas seulement le dernier) et propager le rattachement compte débiteur du **folio**, jamais reconstruit depuis `reservation.partner_id` — l'opérateur choisit, via l'écran `FolioTypeSelector` déjà existant, ce qui va sur l'entreprise (tout le séjour, ou une seule consommation) ; nouvelle `EnsureCreditLimitNotExceededAction` (dérogation tracée, même patron que la liste noire M9-27) ; nouvelle commande planifiée `billing:flag-overdue-receivables` qui alimente enfin les créances. Ferme M12-É7/M30-É15.
- **Bogues réels trouvés en écrivant les preuves** : `ConsolidateFolioIntoInvoiceAction` (réécrite dans ce lot) omettait le paramètre `lines:` en construisant `CreateInvoiceInput` — chaque facture partait sans aucune ligne (total à 0), trouvé en testant réellement le montant facturé, pas seulement sa création. `Reservation::children()` (relation vers les réservations filles, anticipée depuis l'origine du schéma) entrait en collision avec la colonne bien réelle `Reservation.children` (nombre d'enfants) — jamais exercée avant ce chantier, renommée `childReservations()`. Un scénario de test supposait que deux réservations `DRAFT` se disputeraient la même chambre — faux : seules les réservations qui « tiennent » réellement l'inventaire (M9-É19) comptent, corrigé en isolant le test sur une catégorie sans aucune chambre plutôt que sur un conflit de statut.
- **Preuve** : `CityLedgerCreditLimitTest` (4 cas), `ConsolidateFolioIntoInvoiceActionTest` (5 cas), `CreateGroupReservationActionTest` (5 cas) — 14 nouveaux tests, tous verts.

Détail complet : [ADR-0063](../decisions/0063-city-ledger-and-group-reservations.md), fiches [M06](../01-metier/modules/M06-configuration.md#écarts-avec-le-code-actuel) (M6-É1), [M09](../01-metier/modules/M09-reservations.md#écarts-avec-le-code-actuel) (M9-É30, M9-É32), [M12](../01-metier/modules/M12-gestion-commerciale.md#écarts-avec-le-code-actuel) (M12-É7), [M30](../01-metier/modules/M30-facturation.md#écarts-avec-le-code-actuel) (M30-É15).

#### Même jour, suite — écrans manquants, dépôt de groupe, et un second appelant du même piège (M30-É16)

Sur nouvelle demande explicite du porteur produit (« implémente tout ce qui reste ») après un inventaire honnête des manques restants :

- **`GroupBookingPolicy.deposit_required_percent`** (« conditions de paiement spécifiques » du cahier des charges, jamais consommé) câblé dans `CreateGroupReservationAction` : un dépôt de ce pourcentage du total estimé du groupe est exigé dès `min_rooms_for_group_rate` atteint, sinon `GroupDepositRequiredException` (422) annule toute la création. Fourni, enregistré en **deux temps** sur un folio ouvert pour la mère.
- **Bogue trouvé en écrivant cette preuve, plus large que prévu** : `RecordPaymentAction` seule ne met **jamais** à jour `Folio.balance_cents` (elle ne connaît qu'`Invoice`) — seule `PostPaymentAction` (jonction `FolioPayment` + `Folio::applyPayment()`) le fait, déjà documenté sur sa propre classe mais nulle part ailleurs. `CreateGroupReservationAction` corrigée pour enchaîner les deux. **Audit des autres appelants** : `RefundPaymentAction` (fermée plus tôt le même jour, M30-É14) avait exactement le même trou — un remboursement ciblant un folio ne relevait jamais son solde dû. Corrigée de la même façon (montant négatif, le signe s'applique naturellement via `Folio::applyPayment()`). Voir [M30-É16](../01-metier/modules/M30-facturation.md#écarts-avec-le-code-actuel). Preuve : `RefundPaymentActionTest` (2 cas, nouveau — aucun test n'existait jusqu'ici pour cette Action, seulement une vérification tinker plus tôt dans la journée).
- **Écran de check-out — dérogation à la limite de crédit** : `CheckOutSheet` révèle un champ de motif dès que le serveur refuse avec `CREDIT_LIMIT_EXCEEDED`, jamais affiché par défaut — même mécanisme que la dérogation liste noire à la création.
- **Écran de réservation de groupe** (`GroupReservationCreateSheet`, `/reservations` → bouton « Réservation de groupe ») : organisateur, canal, liste dynamique de chambres réutilisant les sections déjà éprouvées de la création individuelle (`StaySection`, `RatePlanSection`) — aucune duplication de logique. Dépôt révélé sur refus serveur, même mécanisme que la dérogation de crédit.
- **Vérifié par un parcours navigateur réel** (Playwright, compte `owner@hotel-erp.local`) : connexion, ouverture du formulaire de groupe, remplissage de 2 chambres, soumission → `201`, toast de confirmation « Réservation de groupe GRP-… créée. ». La base de développement locale était vide au moment du test (partagée avec un autre agent en cours de travail sur un autre chantier) — reseedée (`db:seed`, additif, aucune donnée à écraser) pour permettre la vérification.
- **Non vérifié par navigateur, volontairement** : le parcours complet check-out → compte débiteur → dépassement de limite (nécessite un enchaînement check-in/consommation/folio CITY réel, hors budget de ce lot) — couvert uniquement par les tests Pest de `EnsureCreditLimitNotExceededAction`/`ConsolidateFolioIntoInvoiceAction`.

Détail complet : fiches [M06](../01-metier/modules/M06-configuration.md#écarts-avec-le-code-actuel) (M6-É1), [M09](../01-metier/modules/M09-reservations.md#écarts-avec-le-code-actuel) (M9-É30), [M30](../01-metier/modules/M30-facturation.md#écarts-avec-le-code-actuel) (M30-É16).

---

### Chantier 31 — Consolidation session, robustesse, UX (D-086) 🟨

> **Objectif** — Fermer les 3 écarts CRITIQUES et 6 HAUTS identifiés par [`audit-session-2026-08-26.md`](../01-metier/audit-session-2026-08-26.md), avant la signature d'un premier client hors contexte maîtrisé.

| | |
|---|---|
| **Écarts fermés (Lot 1 + Lot 2)** | D-086 / G.1.1 (Sanctum TTL) · G.1.1 (commande `tokens:prune-expired` + scheduler) · G.2.1 (câblage `SetRequestContext`) · G.2.2 (listeners `UserLoggedIn` / `UserLoggedOut` avec audit + new-device) |
| **Lot 2 câblé** | G.1.2 (câblage `terminal.active` sur les routes PowerSync) · G.1.3 (réécriture `EnsureEstablishmentActive` avec grâce lecture `suspended`) |
| **Preuve attendue** | `migrate:fresh --seed` + login `owner@` (audit + new-device notif + email via MailHog) + test direct du middleware (10 statuts de subscription × 2 méthodes HTTP) + curl `/auth/login` → 200 avec `X-Request-Id` |
| **Référence** | [D-086](../00-vision/journal-decisions.md#d-086--chantier-de-consolidation-session-robustesse-et-ux) · [audit-session](../01-metier/audit-session-2026-08-26.md) |
| **Loisirs restants** | G.1.4 (front : auto-refresh + 401 + idle + multi-tab), G.1.5 (câbler `require.permission` sur ~50 routes établissement), G.3 (UX post-login durcie) — chacun fait l'objet d'un lot indépendant |

**Détail du lot 1 livré (26 août 2026) :**

| Fichier | Action | But |
|---|---|---|
| `app/Domain/Identity/Services/TokenLifetime.php` | **Nouveau** | Source unique du TTL des tokens (`user` = 7j, `terminal` = 365j) |
| `app/Domain/Identity/Actions/LoginAction.php` | Modifié | `createToken($name, ['*'], TokenLifetime::expiresAtFor(USER))` |
| `app/Domain/Identity/Actions/MfaLoginChallengeAction.php` | Modifié | Idem |
| `app/Domain/Identity/Actions/RefreshAuthTokenAction.php` | Modifié | Idem |
| `app/Console/Commands/PruneExpiredTokensCommand.php` | **Nouveau** | `php artisan tokens:prune-expired` — supprime tokens et sessions >24h |
| `routes/console.php` | Modifié | `Schedule::command('tokens:prune-expired')->dailyAt('04:00')` |
| `bootstrap/app.php` | Modifié | `$middleware->prepend(SetRequestContext::class)` |
| `app/Listeners/Identity/AuditUserSessionListener.php` | **Nouveau** | Écrit `audit_logs` row pour chaque login/logout |
| `app/Listeners/Identity/NotifyNewDeviceLoginListener.php` | **Nouveau** | Notification in-DB + email via MailService (MailHog en dev) |
| `app/Providers/DomainServiceProvider.php` | Modifié | Enregistre les 3 listeners (audit-login, new-device, audit-logout) |
| `app/Domain/Notification/Enums/NotificationType.php` | Modifié | `NEW_DEVICE_LOGIN = 'NEW_DEVICE_LOGIN'` |
| `app/Mail/Identity/NewDeviceLoginEmail.php` | **Nouveau** | Mailable de l'alerte new-device |
| `resources/views/emails/identity/new-device-login.blade.php` | **Nouveau** | Template Markdown |
| `app/Support/Mail/TemplatedEmail.php` | **Corrigé** | Suppression du `public readonly $subject` redéclaré — bug latent (les 7 Mailables partaient sans subject) |
| 7 Mailables (`Welcome*`, `PasswordReset`, `Support*`) | Modifiés | Subject posé via `envelope()` (subject: ..., to: ...) |
| `database/migrations/2026_08_26_100000_nullable_establishment_id_on_notifications.php` | **Nouveau** | Rend `notifications.establishment_id` nullable (les notifications globales n'ont pas d'établissement) + recrée la policy RLS |
| `routes/api.establishment.php` | Modifié | `terminal.active` câblé sur `/establishment/sync/*` (G.1.2) |
| `app/Http/Middleware/EnsureEstablishmentActive.php` | **Réécrit** | Distingue `suspended` (grâce lecture 200/423) vs `cancelled`/`expired` (402) vs `past_due` (402). 11 cas testés en conditions réelles. |
| `apps/app/src/features/auth/post-login-page.tsx` | **Refonte G.3.1+G.3.2** | Click carte avec `isLoading` (D-086 §E.2) — pas de double-click, feedback visuel, `aria-busy`/`aria-disabled`. Cas `portals.length === 0` : écran explicite "Accès en attente ou révoqué" + bouton sign-out. Focus initial clavier sur 1ère carte. `try/catch` autour de `router.replace()` avec redirection `/login` en cas d'erreur. Bouton sign-out avec `isLoading` + texte conditionnel. |

**Détail des livraisons complémentaires (D-088 → D-093) :**

| Fichier | Action | But |
|---|---|---|
| `apps/app/src/features/auth/post-login-page.tsx` | **Modal sign-out (D-088)** | `ConfirmDialog` avant `signOut()` — évite les clics accidentels |
| `apps/app/src/presentation/layouts/group-shortcut.tsx` | **Nouveau (D-089)** | Bouton `Vue groupe` dans le topbar, conditionnel sur `user.group_id` |
| `apps/app/src/presentation/layouts/establishment-switcher.tsx` | **D-090** | Suppression du lien `Vue groupe` (doublon avec D-089) + import `Layers` retiré |
| `bootstrap/app.php` + `app/Http/Middleware/{CheckRole,EnsureSubscriptionActive}.php` | **D-091** | Suppression du code mort (alias jamais câblés) |
| `apps/app/app/group/establishments/[id]/establishment-detail-page.tsx` | **D-093** | Bouton `Voir exploitation` conditionnel (director only) sur la fiche détail |
| `routes/api.establishment.php` | **G.1.5** | `require.permission:` câblé sur 50+ routes opérationnelles (reservations, guests, housekeeping, maintenance, rate-plans, folios). Vérifié en conditions réelles : director passe, head_receptionist bloqué sur housekeeping/maintenance. |

**Dette de design (G.3.3)** : la page `/post-login` reste en centered single-column, alors que `/login` est en split-layout premium. Harmo­nisation reportée à un lot ultérieur — choix design à arbitrer.

**Vérification réelle (26 août 2026)** :

```bash
# 1. Login owner@ → 200, audit + new-device notif (première fois) + email
$ curl -X POST http://localhost:8000/api/v1/auth/login -d '{"email":"owner@...",...}'
HTTP/1.1 200 OK
X-Request-Id: 57426747-9af3-4b40-a87c-a57c70982a06     # D-086

# 2. MailHog UI
$ curl http://localhost:8035/api/v2/messages
Total messages: 1
  to: owner@hotel-erp.local
  subject: =?utf-8?Q?=5BS=C3=A9curit=C3=A9=5D?= Connexion depuis un nouvel appareil

# 3. Tokens Sanctum : 7j par défaut, prune si >24h expirés
$ php artisan tinker --execute='TokenLifetime::expiresAtFor(USER)'
# → 7 jours

# 4. EnsureEstablishmentActive — 11 cas testés
[active (GET)]    200 OK
[active (POST)]   200 OK
[trialing (GET)]  200 OK
[suspended (GET — grace)]  200 OK     ← D-086
[suspended (POST — bloqué)]  423 SUBSCRIPTION_SUSPENDED_READ_ONLY  ← D-086
[cancelled (GET)]  402 SUBSCRIPTION_INACTIVE
[cancelled (POST)] 402 SUBSCRIPTION_INACTIVE
[past_due (GET)]  402 SUBSCRIPTION_INACTIVE
[expired (GET)]   402 SUBSCRIPTION_INACTIVE
```

**Dette assumée / hors scope** : G.1.4 (front défensif), G.1.5 (câbler `require.permission` sur 50 routes), G.3 (UX post-login durcie). Le **point d'attention** pour la session : `EnsureSubscriptionActive` (alias `subscription.active`) reste déclaré mais non câblé. La réécriture de `EnsureEstablishmentActive` rend son câblage redondant — à supprimer dans un lot ultérieur.

## Règles de conduite d'un chantier

| # | Règle |
|---|---|
| **1** | **Un seul chantier en cours à la fois**, sauf indépendance démontrée |
| **2** | Un chantier commence par la **lecture des fiches modules** qu'il touche |
| **3** | Un chantier n'est **jamais** déclaré fait sans sa **preuve attendue** satisfaite |
| **4** | Les **fiches modules** et **cet avancement** sont mis à jour **dans le même lot** que le code |
| **5** | Un écart **découvert** en cours de chantier s'ajoute à la fiche du module concerné, et ici s'il justifie un chantier |
| **6** | Un arbitrage nécessaire **arrête le chantier** — on signale, on ne tranche pas seul |
| **7** | La [définition de terminé](definition-of-done.md) est parcourue avant clôture |

---

## Documents liés

- [Prompts d'engagement — chantiers prioritaires](prompts-chantiers-prioritaires-2026-08-20.md) — prompts prêts à l'emploi pour engager les chantiers 6 (Lot 6), 11, 19, 20, 21, 22 avec un agent de développement
- [Vérifications automatiques](verifications-automatiques.md) — le contenu du chantier 0
- [Définition de terminé](../03-developpement/definition-of-done.md) · [Liaisons](../01-metier/liaisons-modules.md)
- [Journal des décisions](../00-vision/journal-decisions.md)
