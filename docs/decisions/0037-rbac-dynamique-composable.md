# ADR-0037 — RBAC dynamique et composable aux trois périmètres

> **Statut** : Acté · **Date** : 17 août 2026
> **Décideurs** : porteur produit (refonte du portail Super Admin, session du 17 août 2026)
> **Fonde** : [D-046](../00-vision/journal-decisions.md#d-046--composition-libre-de-rôles-personnalisés-ajout-et-retrait-aux-trois-périmètres--supersède-d-021)
> **Périmètre** : `hotel-erp-api` (modèle `Role`/`Permission`, actions RBAC, routes plateforme) et `hotel-erp-web` (écran « Rôles & permissions »)

---

## 1. Contexte

Le modèle RBAC granulaire (ADR-0032) distingue déjà trois périmètres
(`RoleScope::PLATFORM|GROUP|ESTABLISHMENT`) et un catalogue de permissions
figé dans l'enum `Permission`. La composition de rôle existante est
asymétrique et incomplète :

| Périmètre | Rôles catalogue | Rôle personnalisé | Composition |
|---|---|---|---|
| Établissement | Oui | Oui (`CreateCustomRoleAction`, max 50) | Retrait seul |
| Groupe | Oui | Oui (même action, `owner_group_id`) | Retrait seul |
| Plateforme | 5 rôles figés (`VendorRole` enum) | **Aucun** | **Aucune** — pas d'écran, pas d'API mutable |

Deux mécanismes séparés coexistent au périmètre plateforme : `VendorRole`
(enum PHP, colonne `users.vendor_role`, consommé par le middleware
`EnsureVendorRole` et par `platform-team-page.tsx`) et le modèle générique
`Role`/`Permission`/`RolePermission` (déjà utilisé par groupe/établissement,
exposé en lecture seule côté plateforme par `PlatformRbacController`). Un
rôle personnalisé plateforme composé via le second mécanisme n'aurait
aujourd'hui aucun effet sur les routes gardées par `vendor:role1,role2`.

D-046 tranche que la composition doit devenir libre (ajout et retrait) et
disponible aux trois périmètres avec un seul mécanisme. Ce document fixe le
design technique.

## 2. Options considérées

### Option A — Étendre `VendorRole` avec des rôles composés dynamiquement

Ajouter une table de rôles plateforme distincte, garder `VendorRole` comme
rôles système, brancher un second système en parallèle pour les rôles
personnalisés.

**Écarté.** Duplique ce qui existe déjà (le modèle `Role`/`Permission`) au
lieu de le réutiliser ; perpétue les deux mécanismes parallèles au lieu de
les faire converger, contraire à l'exigence de qualité sans dette technique.

### Option B — Généraliser le modèle `Role`/`Permission` existant aux trois périmètres, migrer `VendorRole` dessus

`CreateCustomRoleAction` et `UpdateRolePermissionsAction` étendus pour
accepter `RoleScope::PLATFORM` et une composition libre ; les routes
plateforme migrent du middleware `vendor:*` vers `require.permission:*` ;
les 5 rôles `VendorRole` deviennent des lignes `Role` système
(`is_system = true`, `scope = platform`) ; l'assignation d'un membre
d'équipe plateforme passe de `users.vendor_role` à `user_roles`.

**Retenu.** Un seul mécanisme, déjà éprouvé côté groupe/établissement, dont
l'extension au périmètre plateforme est un ajout de scope plutôt qu'une
réécriture. Élimine la duplication `VendorRole`/`Role` au lieu de
l'entériner.

## 3. Décision

**Option B.**

### 3.1 Modèle de données

Aucune migration de schéma nécessaire sur `roles`/`permissions`/`role_permissions` :
les colonnes `scope`, `is_system`, `is_custom`, `owner_group_id`,
`owner_establishment_id` existent déjà et couvrent le périmètre plateforme
(`scope = 'platform'`, `owner_group_id`/`owner_establishment_id` NULL — la
plateforme est un périmètre global, sans propriétaire multiple).

Migration de données (dans le même lot que le code) : pour chaque valeur de
`VendorRole`, une ligne `Role` système est créée si elle n'existe pas déjà
(seed idempotent) ; pour chaque utilisateur portant `users.vendor_role`, une
ligne `user_roles` pointant vers le rôle système correspondant est créée.
`users.vendor_role` est conservé en lecture pendant une période de
transition (source de vérité déplacée vers `user_roles`, pas de suppression
immédiate de colonne — réversibilité).

### 3.2 Composition libre

`CreateCustomRoleAction` : accepte `RoleScope::PLATFORM` en plus de
`GROUP`/`ESTABLISHMENT` (aucun `owner_*_id` requis pour ce scope). La limite
de 50 rôles custom par périmètre s'applique aussi à la plateforme (comptée
globalement, puisqu'il n'y a qu'un seul périmètre plateforme).

`UpdateRolePermissionsAction` : généralisé pour accepter un scope en
paramètre (au lieu de `RoleScope::ESTABLISHMENT` en dur), et pour recevoir
symétriquement `add: string[]` et `remove: string[]` (au lieu de `remove`
seul). Un rôle système (`is_system = true`) reste refusé en entrée — seule
la copie personnalisée est modifiable.

Toute permission passée dans `add`/`remove` est validée contre
`Permission::query()->where('scope', $scope)` : une tentative d'ajouter une
permission hors du scope du rôle échoue explicitement (test de
non-régression obligatoire, voir §5).

### 3.3 Application réelle des permissions composées

Trois occurrences du middleware `vendor:role1,role2` dans
`routes/api.platform.php` sont remplacées par `require.permission:platform.xxx`,
avec la permission correspondant au besoin réel de chaque route (déjà
listées dans l'enum `Permission`, périmètre `platform.*`). Sans cette
migration, un rôle personnalisé composé serait décoratif : l'accès resterait
gouverné par le nom de rôle figé, pas par les permissions cochées.

### 3.4 Contrôleur mutable

Nouveau `PlatformRoleController` (create/update/delete), à côté du
`PlatformRbacController` existant (lecture — matrice, catalogue, conservé
tel quel). Suit le pattern déjà en place pour `RoleController`
(groupe/établissement).

### 3.5 Écran partagé

Un composant « Rôles & permissions » (matrice de permissions par rôle,
formulaire de composition libre, suppression des rôles personnalisés
uniquement) est construit une fois côté frontend et monté séparément sur les
trois portails — chacun scopé à ses propres données via l'API, sans
paramètre de niveau dans le composant lui-même (règle U15, ui-ux.md).

## 4. Garde-fous (non négociables, chacun couvert par un test)

1. **Cloisonnement de scope** — une permission `group.*`/`establishment.*` ne
   peut jamais être ajoutée à un rôle `scope = platform`, et réciproquement.
2. **Rôles système intouchables** — `is_system = true` refuse toute
   modification/suppression directe ; seule une copie personnalisée est
   éditable.
3. **Dernier Super administrateur protégé** — une action qui viderait de
   permissions ou désassignerait le rôle du dernier compte capable
   d'administrer la plateforme est refusée (garde-fou déjà documenté,
   processus P7, à faire porter par le nouveau chemin de composition).
4. **Traçabilité intégrale** — toute création/modification/suppression de
   rôle émet un événement horodaté et journalisé (`CustomRoleCreated`,
   `RolePermissionsUpdated`, existants, étendus si besoin pour porter le
   détail ajout/retrait).
5. **Nettoyage** — `platform.support.grant_access`/`revoke_access` sont
   retirés du catalogue de permissions (obsolètes depuis D-045, aucun
   mécanisme fonctionnel ne les consomme plus).

## 5. Conséquences

**Positives**
- Un seul mécanisme RBAC, un seul écran, réutilisé aux trois périmètres —
  fin de la duplication `VendorRole`/`Role`.
- Le catalogue de permissions `platform.*` déjà écrit dans l'enum devient
  enfin actionnable dynamiquement, sans déploiement de code pour composer un
  nouveau rôle.

**Négatives / dette assumée**
- `users.vendor_role` devient une colonne de compatibilité transitoire — à
  planifier pour retrait une fois la migration de données confirmée stable
  en production (hors périmètre de ce lot, à ouvrir en tâche séparée).
- La migration des routes `vendor:*` → `require.permission:*` doit être
  exhaustive sur `routes/api.platform.php` : une route oubliée resterait
  gouvernée par l'ancien mécanisme, créant une incohérence silencieuse entre
  ce que l'écran affiche (rôle composé) et ce que l'API applique réellement.
  Couvert par un test qui énumère les routes plateforme et vérifie l'absence
  de middleware `vendor:*` résiduel.

## 6. Documents liés

- [D-046](../00-vision/journal-decisions.md#d-046--composition-libre-de-rôles-personnalisés-ajout-et-retrait-aux-trois-périmètres--supersède-d-021) — décision de cadrage
- [ADR-0032](0032-granular-rbac-three-perimeters.md) — RBAC granulaire, trois périmètres
- [permissions.md](../02-architecture/permissions.md) — cadre architectural des habilitations
