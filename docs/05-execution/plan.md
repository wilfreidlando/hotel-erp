# Plan d'exécution et avancement

> ## ⚠ Fichier unique — source de vérité de l'avancement
> **Le plan et l'état sont dans le même fichier, volontairement.** Deux fichiers séparés divergent toujours.
>
> **Règle absolue** : l'état d'un chantier se met à jour **dans le même lot** que le code. Un avancement mis à jour « plus tard » est faux dès le lendemain — c'est exactement ce qui a périmé le plan précédent.

**Dernière mise à jour** : 11 août 2026 (audit design + cloisonnement des portails — chantiers 7 et 12) · **Branche de travail** : `develop`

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
| **1** | Isolation de la fiche client | Sécurité | 🟨 | 0 |
| **2** | Chambre occupée non attribuable | Sécurité | ⬜ | 0 |
| **3** | Devise, décimales et arrondi | Marché | ⬜ | 0 |
| **4** | Folio → facture : la chaîne du revenu | Revenu | ⬜ | 3 |
| **5** | Circuit de remontée hors-ligne | Hors-ligne | ⬜ | 0 |
| **6** | Gestion documentaire (M39) | Socle | ⬜ | 0 |
| **7** | Niveau Groupe | Structure | 🟨 | 0 |
| **8** | Règles métier hors des points d'entrée | Structure | ⬜ | 0 |
| **9** | Raccordement des stocks | Raccordement | ⬜ | 8 |
| **10** | Déversement comptable complet | Raccordement | ⬜ | 4, 9 |
| **11** | Notifications multi-canal (M41) | Socle | ⬜ | 6 |
| **12** | Direction visuelle et échelles | Interface | 🟨 | 0 |
| **13** | Décisionnel et consolidation (M40) | Pilotage | ⬜ | 7 |
| **14** | Partenaires et compte débiteur (M12) | Commercial | ⬜ | 4 |

**Avancement global** : 0 / 15 fait (preuve attendue non satisfaite pour aucun) · 3 en cours substantiel (1, 7, 12) · **Chantier 0** : 🟨 12 vagues engagées (64 vérifications écrites, 12 rouges documentent les écarts encore ouverts, 1 incomplète, 51 vertes confirment les invariants respectés — détail §Vagues)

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
| **0.2** — Droits (V4, V5, V6) | Bypass, transitivité, auto-attribution | 3 | 3 | 0 | 0 |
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
| **V6** — Aucune auto-attribution d'habilitation | 🔴 rouge | Aucune contrainte CHECK `granted_by <> user_id` sur `user_roles`. Le défaut est sans garde au niveau DB |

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

### Chantier 1 — Isolation de la fiche client 🟨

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
| Un signalement de liste noire dans un établissement ne bloque pas ailleurs | ⚠️ **Non testé explicitement** — `blacklist_status` vit sur la même ligne `guests` désormais isolée par établissement, donc structurellement acquis, mais **aucun test dédié** ne le prouve (aucun test ne contient `blacklist` dans `tests/`). À ajouter avant de clore |

**Point d'attention non tranché** : la migration `2026_08_09_000001` purge les lignes `guests` sans `establishment_id` par un `DELETE` direct (« ces lignes n'ont aucun établissement d'origine traçable »). Le produit n'est pas en production, donc l'impact réel est nul, mais la décision de supprimer plutôt que d'arbitrer au cas par cas n'a été **ni signalée ni arbitrée** — en tension avec P8 (*rien ne disparaît*) et la règle 6 de conduite de chantier. Sans conséquence ici ; à ne pas reproduire sur une table qui contiendrait de la donnée réelle.

**Chantier non clos** : preuve partielle (1/2 volets), garde-fous 0.2 encore rouges (V4, V6) non requis par ce chantier mais listés dans son périmètre d'origine.

---

### Chantier 2 — Chambre occupée non attribuable ⬜

> **Objectif** — Empêcher qu'une chambre habitée soit attribuée à un autre client.

| | |
|---|---|
| **Écarts fermés** | M2-É1, M9-É7, M2-É3 |
| **Règles cibles** | [M2-10, M2-11](../01-metier/modules/M02-chambres.md#statuts) · ajout de l'état **en cours de nettoyage** |
| **Preuve attendue** | Un test prouve qu'une chambre **occupée** est refusée à l'attribution · l'état *en cours de nettoyage* existe et est produit par le démarrage d'une tâche de ménage |
| **Référence** | [M2](../01-metier/modules/M02-chambres.md), [M15-7](../01-metier/modules/M15-housekeeping.md#cycle-dune-tâche) |

**Le moins coûteux des chantiers critiques.** Correction ciblée, effet immédiat sur un risque d'exploitation réel.

---

## Phase Marché

### Chantier 3 — Devise, décimales et arrondi ⬜

> **Objectif** — Faire du nombre de décimales et de la règle d'arrondi des **propriétés de la devise**, et non des constantes du système.

| | |
|---|---|
| **Écarts fermés** | M8-É2, M9-É6, M19-É2, M30-É2, M31-É8, M33-É6, M34-É6 |
| **Règles cibles** | [M6-8bis, M6-8ter](../01-metier/modules/M06-configuration.md#fiscalité-et-devises), [M30-14 à M30-16](../01-metier/modules/M30-facturation.md#taxes-et-montants) |
| **Preuve attendue** | Un montant en franc CFA **ne porte aucune décimale** · un total à payer est arrondi au multiple de 25 · une **ligne d'arrondi explicite** apparaît · la somme des lignes reste réconciliable |
| **Référence** | [D-027](../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun), [D-032](../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |

**Pourquoi si tôt** — Ce chantier touche **sept modules**. Chaque module écrit ou modifié avant lui devra être repris. Le coût de report est linéaire dans le temps, contrairement aux autres chantiers.

**Arbitrage encore ouvert** : l'arrondi s'applique-t-il par facture ou par folio quand un folio est ventilé ? Voir [M30-Q2](../01-metier/modules/M30-facturation.md#zones-ouvertes). **À trancher avec un comptable avant de commencer.**

---

## Phase Revenu

### Chantier 4 — Folio → facture : la chaîne du revenu ⬜

> **Objectif** — Faire que la facture soit **construite depuis le folio**, et que la chaîne du séjour boucle de bout en bout.

| | |
|---|---|
| **Écarts fermés** | M30-É1, X1, M30-É3, M30-É5, M14-É6 |
| **Règles cibles** | [M30-5 à M30-13](../01-metier/modules/M30-facturation.md#facture) |
| **Preuve attendue** | **La somme des factures ventilées est strictement égale au total du folio** · une facture émise est immuable · la taxe de séjour est calculée avec ses exonérations · aucune consommation non imputée ne passe la clôture |
| **Référence** | [M30](../01-metier/modules/M30-facturation.md), [M14](../01-metier/modules/M14-check-in-check-out.md) |

**Le cœur du produit.** Tant que ce chantier n'est pas fait, l'établissement ne peut pas facturer de façon fiable — et c'est la raison d'être d'un système de gestion hôtelière.

---

## Phase Hors-ligne

### Chantier 5 — Circuit de remontée hors-ligne ⬜

> **Objectif** — Rétablir la transmission des écritures locales vers le serveur, et la **rendre visible**.

| | |
|---|---|
| **Écarts fermés** | O-É0, O-É0bis, O-É0ter, X0, U-É2 |
| **Règles cibles** | [O14 à O24](../02-architecture/offline-powersync.md#8-le-contrat-de-remontée), [U8](ui-ux.md#2-ce-que-le-terminal-impose-et-que-le-bureau-nimpose-pas) |
| **Preuve attendue** | **Les cinq preuves** du [test de bout en bout](../02-architecture/offline-powersync.md#84-ce-que-doit-prouver-le-test-de-bout-en-bout) · l'indicateur de synchronisation affiche état, file en attente et dernière réussite |
| **Référence** | [D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé) |

**Règle bloquante attachée à ce chantier** : tant qu'il n'est pas terminé, **aucune écriture locale nouvelle ne s'ouvre** sur aucun domaine. Les six domaines qui écrivent déjà sont soit raccordés, soit fermés en écriture locale.

**À faire avant le premier usage réel d'un terminal en établissement.**

---

## Phase Socle

### Chantier 6 — Gestion documentaire (M39) ⬜

> **Objectif** — Créer le stockage documentaire, sans lequel ni la fiche de police ni la facture archivée n'existent.

| | |
|---|---|
| **Écarts fermés** | M39-É1 à M39-É7, M14-É2, M14-É3, X14 |
| **Preuve attendue** | Une fiche de police est **générée et conservée** au check-in · une pièce d'identité est capturée, chiffrée, avec consultation journalisée · une facture émise est archivée · une échéance de conservation déclenche une alerte |
| **Référence** | [M39](../01-metier/modules/M39-gestion-documentaire.md) |

**Trois modules en dépendent** : M14 check-in, M30 facturation, M13 contractualisation. C'est ce qui en fait un socle et non un module de confort.

**À vérifier avant de commencer** : les catégories documentaires et leurs durées légales au Cameroun, **auprès d'un juriste local**.

---

### Chantier 11 — Notifications multi-canal (M41) ⬜

> **Objectif** — Donner à M41 des canaux réels, des destinataires par rôle, et un lien avec le quota.

| | |
|---|---|
| **Écarts fermés** | M41-É1 à M41-É8, X12 |
| **Preuve attendue** | Une alerte part par au moins un canal externe · le destinataire est résolu **par rôle** et non par personne nommée · un envoi consomme le quota · un événement hors-ligne produit sa notification **à la reconnexion, horodatée au fait** |
| **Référence** | [M41](../01-metier/modules/M41-notifications.md) |

**Dépend de M5** pour au moins un canal externe — SMS ou messagerie, prioritaires sur le marché cible.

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

---

### Chantier 8 — Règles métier hors des points d'entrée ⬜

> **Objectif** — Rendre les règles métier vérifiables sans interface.

| | |
|---|---|
| **Écarts fermés** | M14-É5, M31-É1, M31-É2, C-É1, C-É3, S-É3, S-É6 |
| **Règles cibles** | [C7, C8, C9](../02-architecture/conventions.md#4-où-vit-une-règle-métier) |
| **Preuve attendue** | Le check-in, le check-out et la caisse ont **chacun une unité testable sans interface** · un seul point d'entrée par opération de caisse · un test par règle numérotée |
| **Périmètre** | Check-in / check-out · caisse · toute règle découverte dans un point d'entrée |

**Condition de vérifiabilité** de tout le reste. Une règle qu'on ne peut pas tester isolément ne peut pas être prouvée conforme.

**Non engagé**, mais un précédent favorable existe : les contrôleurs RBAC livrés avec le chantier 7 (`EstablishmentRoleController`, `GroupRoleController`, `PlatformRbacController`, 104 à 196 lignes) respectent déjà le seuil C8, contrairement aux 7 contrôleurs hérités qui le dépassent toujours (jusqu'à 300 lignes sur `BillingController`). À généraliser, pas encore une correction.

---

## Phase Raccordement

### Chantier 9 — Raccordement des stocks ⬜

> **Objectif** — Faire que les modules consommateurs alimentent réellement le stock.

| | |
|---|---|
| **Écarts fermés** | M34-É1, M19-É6, M17-É1, X2 |
| **Preuve attendue** | Une vente de point de vente, un relevé minibar, une consommation de produits d'entretien et une pièce de maintenance **produisent chacun un mouvement de stock** · le solde se recalcule · un seuil bas déclenche son alerte |
| **Référence** | [M34](../01-metier/modules/M34-stocks.md) |

**Le module le mieux conçu du système ne reçoit rien.** Raccorder coûte bien moins cher que construire.

---

### Chantier 10 — Déversement comptable complet ⬜

> **Objectif** — Faire qu'aucune opération financière n'échappe à la comptabilité, et produire un export exploitable.

| | |
|---|---|
| **Écarts fermés** | M32-É1, M32-É2, M32-É4, M32-É5, M33-É2, X3 |
| **Preuve attendue** | Caisse, achats et stocks **déversent** · chaque écriture référence son opération d'origine · un export complet et rejouable est produit · un rôle de consultation externe existe |
| **Référence** | [M32](../01-metier/modules/M32-comptabilite.md), [D-036](../00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres) |

**À établir avant de commencer** : le référentiel comptable applicable, **par un comptable local**.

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

## Phase Pilotage

### Chantier 13 — Décisionnel et consolidation (M40) ⬜

> **Objectif** — Donner au portail groupe ce qu'il doit afficher.

| | |
|---|---|
| **Écarts fermés** | M40-É1 à M40-É8 |
| **Preuve attendue** | Un indicateur consolidé **s'ouvre jusqu'à l'établissement** · il porte sa date d'arrêté, son périmètre et sa devise · un comparatif signale les établissements exclus |
| **Référence** | [M40](../01-metier/modules/M40-business-intelligence.md) |

---

### Chantier 14 — Partenaires et compte débiteur (M12) ⬜

> **Objectif** — Créer la table de partenaires absente et rendre le compte débiteur opérationnel.

| | |
|---|---|
| **Écarts fermés** | M12-É1 à M12-É4, M30-É7, X11 |
| **Preuve attendue** | Un partenaire existe · un contrat porte ses conditions · un compte débiteur est rattaché à un partenaire réel · un tarif négocié prime sur le tarif public |
| **Référence** | [M12](../01-metier/modules/M12-gestion-commerciale.md), [D-031](../00-vision/journal-decisions.md#d-031--le-b2b-contractuel-passe-avant-les-allotements) |

**Avant les allotements de M9**, conformément à D-031.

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

- [Vérifications automatiques](verifications-automatiques.md) — le contenu du chantier 0
- [Définition de terminé](../03-developpement/definition-of-done.md) · [Liaisons](../01-metier/liaisons-modules.md)
- [Journal des décisions](../00-vision/journal-decisions.md)
