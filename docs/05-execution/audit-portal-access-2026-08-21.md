# Audit — Accès aux Portails et Cloisonnement

**Date** : 21 août 2026
**Porteur** : audit agent (session Tech Lead)
**Statut** : en cours de correction
**Écart avec documentation** : les écarts trouvés dans le code sont des défauts du code, pas de la documentation — [P1, règle 1](../00-vision/principes-directeurs.md#p1--lestablissement-est-le-tenant)

---

## 1. Vue d'ensemble du modèle cible

### 1.1 Les trois portails et leurs frontières

| Portail | Chemin | Niveau | Middleware backend | Autorisé par |
|---|---|---|---|---|
| **Super Admin** | `/platform/*` | Éditeur | `auth:sanctum` + `platform.admin` | Rôle plateforme (`VendorRole`) |
| **Groupe** | `/group/*` | Siège client | `auth:sanctum` + `group.context` | Rattachement `user_groups` |
| **Établissement** | `/(backoffice)/*` | Exploitation | `auth:sanctum` + `ScopeToCurrentEstablishment` + `establishment.active` | Rattachement `user_establishment` |
| **Terminal** | `/(terminal)/*` | Hors-ligne | Même stack + JWT PowerSync | Terminal enrôlé + utilisateur |

**Règle fondamentale** : [P4](../00-vision/principes-directeurs.md#p4--un-droit-à-un-niveau-nen-accorde-jamais-un-autre) — un droit à un niveau n'en accorde jamais un autre. Les habilitations sont strictement cloisonnées.

### 1.2 Mécanismes de cloisonnement

#### Backend (API)

| Middleware | Rôle | Isolation |
|---|---|---|
| `ScopeToCurrentEstablishment` | Résout `establishment_id` depuis header ou pivot, pose `app.current_establishment_id` en session Postgres | I1, I3 |
| `EnsureGroupContext` | Résout `group_id` depuis header ou pivot, pose `app.current_group_id` en session Postgres | P4 |
| `EnsurePlatformAdmin` | Vérifie `isPlatformAdmin()`, pose `app.bypass_rls = true` après vérification | P5 |
| `RequirePermission` | Vérifie une permission granulaire sur le périmètre courant | A2, A6 |
| `CheckPermission` | Vérifie un slug de permission (legacy) | — |

#### Frontend (Next.js)

| Fichier | Rôle |
|---|---|
| `middleware.ts` | Lit le cookie signé `mh_ctx`, vérifie les claims `{uid, pa, gid, eid}` et redirige si le claim ne correspond pas au chemin demandé |
| `app/api/session/route.ts` | Pose le cookie après vérification serveur (source unique de vérité) |
| `(platform)/layout.tsx` | Plus de garde serveur (M-EX-16 corrigé) |
| `(group)/layout.tsx` | Plus de garde serveur (M-EX-16 corrigé) |

---

## 2. Écarts détectés

### 2.1 Écart A1 — `guests` (clients hébergés) global à la plateforme

**Gravité** : 🔴 **Critique**
**Statut** : ✅ **Corrigé** (21 août 2026)
**Règle violée** : [P1](../00-vision/principes-directeurs.md#p1--lestablissement-est-le-tenant), [I1](../02-architecture/multi-tenant.md#3-la-règle-disolation-fondamentale), [D-009](../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance)
**Fichier** : `hotel-erp-api/app/Domain/Guest/Models/Guest.php` + table `guests`

**Correction appliquée** :
1. ✅ Migration `2026_08_09_000001_isolate_guest_per_establishment.php` : `establishment_id` ajouté à `guests` + RLS PostgreSQL
2. ✅ `Guest` utilise `BelongsToTenant` (global scope par établissement) + `establishment()` relation
3. ✅ Routes sous `ScopeToCurrentEstablishment` (api.establishment.php prefix `/establishment/guests`)
4. ✅ Table `guest_correspondences` créée (migration `2026_08_21_103756_create_guest_correspondences_table.php`) + modèle `GuestCorrespondence`
5. ✅ Table `guest_blacklists` créée (migration `2026_08_21_103756_create_guest_blacklists_table.php`) + modèle `GuestBlacklist` + `BelongsToTenant`
6. ✅ `BlacklistGuestAction` mis à jour pour utiliser `GuestBlacklist::updateOrCreate()`
7. ✅ `GuestController.liftBlacklist()` mis à jour pour supprimer de `guest_blacklists`
8. ✅ `Guest::isBlacklisted()` mis à jour pour vérifier `guest_blacklists` table
9. ⚠️ Fiche [M24](../01-metier/modules/M24-client-heberge.md) non mise à jour (à faire séparément)

---

### 2.2 Écart A2 — Routes d'exploitation dans `api.php` sans scope

**Gravité** : 🔴 **Critique**
**Règle violée** : [P5](../00-vision/principes-directeurs.md#p5--trois-portails-trois-périmètres-cloisonnés), X2
**Fichier** : `hotel-erp-api/routes/api.php`

**Constat** : `api.php` contient encore ~22 groupes de routes d'exploitation (chambres, réservations, housekeeping, maintenance, etc.) sous le préfixe racine `/api/v1/` — sans `ScopeToCurrentEstablishment`. Ces routes sont en DOUBLON de `api.establishment.php` qui les porte sous `/api/v1/establishment/*` avec le bon middleware.

| Routes affectées | Middleware actuel | Problème |
|---|---|---|
| `/rooms-rack`, `/rooms-cleaning-board`, `/rooms-cartography` | `auth:sanctum` seul | Aucun scope |
| `/housekeeping-tasks/*` (9 routes) | `auth:sanctum` seul | Aucun scope |
| `/maintenance-tickets/*` (6 routes) | `auth:sanctum` seul | Aucun scope |
| `/users/*`, `/roles/*`, `/invitations/*`, `/sessions/*`, `/audit-logs` | `auth:sanctum` seul | Aucun scope |

**Dangers** :
- Un utilisateur connecté peut accéder à ces ressources sans établissement
- Les global scopes Eloquent ne s'appliquent pas car `establishment_id` n'est jamais résolu
- La RLS PostgreSQL ne peut pas filtrer car `app.current_establishment_id` n'est jamais posé

**Correction requise** :
1. Supprimer ces routes de `api.php` (la cible est `api.establishment.php`)
2. Vérifier que chaque route a un équivalent dans `api.establishment.php`
3. Si une route n'existe pas encore, la créer dans `api.establishment.php`
4. Migrer les tests Pest qui utilisent ces routes

**Note** : Cette duplication était connue (E-1 dans `api.php`, documenté lines 60-73). Le vidage est en cours mais pas terminé.

---

### 2.3 Écart A3 — Routes `groups`, `brands`, `establishments` sans vérification de niveau

**Gravité** : 🔴 **Critique**
**Règle violée** : [P4](../00-vision/principes-directeurs.md#p4--un-droit-à-un-niveau-nen-accorde-jamais-un-autre), [P5](../00-vision/principes-directeurs.md#p5--trois-portails-trois-périmètres-cloisonnés)
**Fichier** : `hotel-erp-api/routes/api.php:87-150`

**Constat** : Les routes `groups`, `brands`, `establishments` dans `api.php` (hors du groupe `auth:sanctum`) n'ont aucun middleware de vérification de niveau. ANY authenticated user peut理论上 y accéder.

```php
// api.php lines 87-150
Route::middleware(['auth:sanctum'])->group(function (): void {
    Route::get('groups', [GroupController::class, 'index']);   // Pas de platform.admin
    Route::post('groups', [GroupController::class, 'store']);   // Accessible à tout user
    Route::get('brands', [BrandController::class, 'index']);    // Vérification insuffisante
    Route::post('brands', [BrandController::class, 'store']);
    Route::get('establishments', [EstablishmentController::class, 'index']);
    // ...
});
```

**Correction requise** :
1. Ces routes doivent être supprimées de `api.php` (déplacées vers `api.platform.php` pour CRUD groupe et vers `api.group.php` pour brands)
2. `groups/*` sous `platform.admin` uniquement (plateforme)
3. `brands/*` sous `group.context` (groupe)
4. `establishments/*` — clarification : CRUD établissement géré par qui ?

---

### 2.4 Écart A4 — `CheckPermission` bypass pour platform admins

**Gravité** : 🟠 **Élevé**
**Règle violée** : [A11](../02-architecture/permissions.md#8-laccès-support-de-léditeur), [P5](../00-vision/principes-directeurs.md#p5--trois-portails-trois-périmètres-cloisonnés)
**Fichier** : `hotel-erp-api/app/Http/Middleware/CheckPermission.php:41`

**Constat** :
```php
if ($user->isPlatformAdmin()) {
    return $next($request);  // Bypass total, sans vérifier le périmètre
}
```

Ce middleware fait passer TOUT platform admin sans jamais appeler `resolvePerimeterId()`. Cela signifie qu'un compte éditeur peut bypasser toutes les vérifications de permission. Comparer avec `RequirePermission` qui vérifie correctement le périmètre.

**Correction requise** :
1. Analyser si `CheckPermission` est encore utilisé (la doc dit qu'il est "legacy" face à `RequirePermission`)
2. Si oui, corriger pour vérifier le périmètre avant le bypass
3. Sinon, supprimer et remplacer par `RequirePermission` partout

---

### 2.5 Écart A5 — Double modèle d'habilitation

**Gravité** : 🟠 **Élevé**
**Règle violée** : [P-É2](../02-architecture/permissions.md#11-écarts-identifiés-avec-le-code-actuel), [P13](../00-vision/principes-directeurs.md#p13--le-vocabulaire-est-figé)
**Fichier** : `user_establishment` table + `user_roles` table

**Constat** : Deux sources de vérité coexistent :
1. `user_establishment.role` — texte libre, NOT NULL (legacy)
2. `user_roles` table — modèle structuré avec `role_id` FK

**Correction requise** :
1. Décider lequel garder (le structuré, `user_roles`)
2. Migrer les données de la colonne texte vers `user_roles`
3. Supprimer la colonne `user_establishment.role`
4. Vérifier que tous les contrôleurs utilisent `PermissionChecker` et non la colonne texte

---

### 2.6 Écart A6 — `subscription` mutations accessibles à tout authenticated user

**Gravité** : 🟠 **Élevé** (corrigé depuis 11 août)
**Règle violée** : [P-É3](../02-architecture/permissions.md#11-écarts-identifiés-avec-le-code-actuel)
**Fichier** : `hotel-erp-api/routes/api.php:314-320`

**Historique** : Ces routes étaient sous `auth:sanctum` seul, sans `platform.admin`. Corrigé depuis.

**À vérifier** : Que `platform.admin` est bien appliqué sur toutes les mutations de subscription.

---

### 2.7 Écart A7 — Accès support éditeur non implémenté

**Gravité** : 🟡 **Moyen**
**Règle violée** : [S1-S4, A11-A15](../02-architecture/permissions.md#8-laccès-support-de-léditeur)
**Fichier** : Manquant (pas encore implémenté)

**Constat** : L'accès support de l'éditeur est documenté ([D-008](../00-vision/journal-decisions.md#d-008--laccès-de-léditeur-aux-données-dexploitation-est-limité-au-support-tracé)) mais pas encore implémenté comme habilitation temporaire. Le contournement transversal a été retiré (S-É2), mais le mécanisme légitime n'existe pas encore.

**Correction requise** :
1. Créer la table `support_access_grants` (motivation, expiration, visibilité client)
2. Créer le mécanisme d'octroi et révocation
3. Brancher sur `ScopeToCurrentEstablishment` pour que l'éditeur voie l'établissement comme temporairement habilité
4. Vérifier que le journal d'audit capture ces accès

---

### 2.8 Écart A8 — `audit-logs` sans `platform.admin`

**Gravité** : 🟡 **Moyen**
**Règle violée** : [P8](../00-vision/principes-directeurs.md#p8--rien-ne-disparaît), [A3](../02-architecture/permissions.md#3-anatomie-dune-habilitation)
**Fichier** : `hotel-erp-api/routes/api.php:235-237`

**Constat** :
```php
Route::prefix('audit-logs')->group(function (): void {
    Route::get('/', [AuditLogController::class, 'index']);
});
```
 Accessible à tout `auth:sanctum`.

**Correction requise** :
1. Restreindre à `platform.admin` pour la plateforme (auditLogs globaux)
2. Pour les auditLogs établissement : restriction `establishment.active` (déjà sur `api.establishment.php`)

---

### 2.9 Écart A9 — Catalogue des rôles incomplet

**Gravité** : 🟡 **Moyen**
**Règle violée** : [§4 catalogue](../02-architecture/permissions.md#4-catalogue-des-rôles), [P-É7](../02-architecture/permissions.md#11-écarts-identifiés-avec-le-code-actuel)
**Fichier** : `hotel-erp-api/app/Domain/Identity/Enums/`

**Constat** : Il manque des rôles documentés :
- Périmètre groupe : `Contrôleur de gestion groupe`, `Revenue manager groupe`, `Responsable RH groupe`, `Lecteur consolidé`
- Périmètre établissement : `Chef de réception`, `Night auditor`, `Responsable de point de vente`, `Directeur financier`, `Responsable qualité`

**Correction requise** :
1. Ajouter les enums manquantes dans `EstablishmentRole` et `GroupRole`
2. Mapper les permissions dans `RoleAndPermissionCatalogSeeder`
3. Vérifier que la matrice de permissions est complète

---

### 2.10 Écart A10 — Seuils de validation non implémentés

**Gravité** : 🟡 **Moyen**
**Règle violée** : [A8, A9, A10](../02-architecture/permissions.md#6-seuils-de-validation-managériale)
**Fichier** : Manquant

**Constat** : Les seuils de validation managériale (limite de geste commercial, remise, écart de caisse) ne sont pas implémentés. Aucune action sensible ne passe par un circuit d'approbation.

**Correction requise** :
1. Concevoir le modèle de données pour les seuils
2. Créer le middleware ou le service de validation
3. Intégrer dans les actions concernées (geste commercial, remise, facture, etc.)

---

### 2.11 Écart A11 — Terminal non croisé avec utilisateur (T3)

**Gravité** : 🟡 **Moyen**
**Règle violée** : [T3](../02-architecture/permissions.md#7-le-terminal-porteur-de-droits-distincts)
**Fichier** : `hotel-erp-api/app/Http/Middleware/EnsureTerminalActive.php`

**Constat** : Le terminal est utilisé pour l'authentification et la synchronisation, mais les droits de l'utilisateur et du terminal ne sont pas croisés. Un réceptionniste sur une tablette de bar peut理论上 accéder à des actions qui devraient lui être refusées.

**Correction requise** :
1. Créer une matrice de permissions par terminal
2. Dans `RequirePermission`, vérifier l'intersection des droits utilisateur × terminal

---

### 2.12 Écart A12 — Groupe incomplet (7 écrans manquants)

**Gravité** : 🟢 **Faible**
**Fichier** : `hotel-erp-web/apps/app/app/group/`

**Constat** : 6 écrans fonctionnels (dashboard, établissements, marques, membres, souscription, notifications), 7 absents (décisionnel, contrats-cadres, RH, directeurs).

**Correction** : Chantier séparé — pas un écart de cloisonnement mais de complétude.

---

### 2.13 Écart A13 — `DemoDataSeeder` non idempotent

**Gravité** : 🟢 **Faible**
**Fichier** : `hotel-erp-api/database/seeders/DemoDataSeeder.php`

**Constat** : Second `php artisan db:seed` échoue sur contrainte unique.

**Correction** : Utiliser `firstOrCreate` ou `updateOrCreate` au lieu de `create`.

---

### 2.14 Écart A14 — `BrandPolicy::create()` codé sur `is_platform_admin`

**Gravité** : 🟢 **Faible**
**Fichier** : `hotel-erp-api/app/Policies/BrandPolicy.php`

**Constat** : Bloque `group_admin` malgré RBAC accordant `group.brand.create`.

**Correction** : Remplacer par une vérification via `PermissionChecker`.

---

## 3. État de conformité par portail

| Portail | Routes | Middleware | Isolation | Permissions | Note |
|---|---|---|---|---|---|
| **Platform** | ✅ `api.platform.php` | ✅ `platform.admin` | ✅ `bypass_rls` après check | ⚠️ `CheckPermission` bypass | A4 |
| **Group** | ✅ `api.group.php` | ✅ `group.context` | ✅ `current_group_id` RLS | ✅ `RequirePermission` | — |
| **Établissement** | ⚠️ doublon `api.php` | ⚠️ routes sans scope | 🔴 22 routes exposées | ✅ `RequirePermission` | A2 |
| **Terminal** | ✅ `api.establishment.php` + sync | ✅ `ScopeToCurrentEstablishment` + `terminal` | ✅ | ✅ | — |

---

## 4. Plan de correction

### Phase 1 — Sécurisation immédiate (blocante)

| # | Action | Fichier | Écart |
|---|---|---|---|
| 1.1 | Supprimer les routes d'exploitation de `api.php` (rooms-rack, housekeeping-tasks, maintenance-tickets, users, roles, invitations, sessions, audit-logs) | `routes/api.php` | A2 |
| 1.2 | Supprimer les routes groups/brands/establishments de `api.php` sans vérification | `routes/api.php` | A3 |
| 1.3 | Vérifier que toutes les routes supprimées existent dans `api.establishment.php` ou `api.platform.php` | — | A2, A3 |
| 1.4 | Corriger ou supprimer `CheckPermission` middleware | `app/Http/Middleware/CheckPermission.php` | A4 |

### Phase 2 — Multi-tenant guests (critique)

| # | Action | Fichier | Écart |
|---|---|---|---|
| 2.1 | Ajouter `establishment_id` à `guests` | migration | A1 |
| 2.2 | Ajouter `BelongsToEstablishment` sur `Guest` | `Guest.php` | A1 |
| 2.3 | Mettre à jour `GuestController` pour utiliser le scope établissement | `GuestController.php` | A1 |
| 2.4 | Créer table `guest_correspondences` pour annuaire groupe | migration | A1 |
| 2.5 | Remplacer `blacklisted` global par `guest_blacklist` par établissement | migration | A1 |
| 2.6 | Mettre à jour fiche M24 | `docs/01-metier/modules/M24-client-heberge.md` | A1 |

### Phase 3 — Dette technique RBAC

| # | Action | Fichier | Écart |
|---|---|---|---|
| 3.1 | Migrer `user_establishment.role` vers `user_roles` | migration + seeders | A5 |
| 3.2 | Vérifier `subscription` mutations sous `platform.admin` | `routes/api.php` | A6 |
| 3.3 | Restreindre `audit-logs` à `platform.admin` | `routes/api.php` | A8 |
| 3.4 | Ajouter rôles manquants aux enums | `EstablishmentRole.php`, `GroupRole.php` | A9 |

### Phase 4 — Fonctionnalités manquantes

| # | Action | Fichier | Écart |
|---|---|---|---|
| 4.1 | Implémenter l'accès support éditeur | nouveau | A7 |
| 4.2 | Implémenter les seuils de validation | nouveau | A10 |
| 4.3 | Croiser droits terminal × utilisateur | `EnsureTerminalActive.php` | A11 |
| 4.4 | Rendre `DemoDataSeeder` idempotent | `DemoDataSeeder.php` | A13 |
| 4.5 | Corriger `BrandPolicy` | `BrandPolicy.php` | A14 |

---

## 5. Tests de non-régression requis

Après chaque phase, exécuter :

```bash
# API - tests de cloisonnement
cd hotel-erp-api
vendor/bin/pest --filter="Portal"

# Frontend - typecheck
cd hotel-erp-web
npm run typecheck

# Integration
npm run test:unit
```

---

## 6. Références

- [Principes directeurs](../00-vision/principes-directeurs.md)
- [Permissions](../02-architecture/permissions.md)
- [Multi-tenant](../02-architecture/multi-tenant.md)
- [Séparation des portails](../02-architecture/separation-des-portails.md)
- [Synthèse parcours portails 09/08/2026](../05-execution/synthese-parcours-portails-2026-08-09.md)
- [ADR-0031 — Trois portails structurellement séparés](../decisions/)
- [ADR-0032 — RBAC granulaire](../decisions/)
- [ADR-0033 — Global Scopes](../decisions/)
- [ADR-0034 — Routing cookie](../decisions/)
