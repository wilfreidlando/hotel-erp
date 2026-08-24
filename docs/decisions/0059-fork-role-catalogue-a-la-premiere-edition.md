# ADR-0059 — Un rôle catalogue devient personnalisable par copie transparente à la première édition

> **Statut** : Acté · **Date** : 24 août 2026
> **Décideurs** : porteur produit (arbitrage direct, Chantier 26)
> **Fonde** : [D-076](../00-vision/journal-decisions.md#d-076--un-rôle-catalogue-devient-éditable-par-copie-transparente-sauf-le-rôle-admin-de-chaque-portail--supersède-partiellement-d-046)
> **Périmètre** : `hotel-erp-api` (modèle `Role`, `UpdateRolePermissionsAction`, `AssignRoleAction`) et `hotel-erp-web` (`RoleComposer`)

---

## 1. Contexte

D-046/ADR-0037 (17 août 2026) ont posé la composition libre de rôles **personnalisés**, aux trois périmètres, en laissant les rôles **catalogue** (`is_system = true`) strictement non modifiables — seule une copie personnalisée, créée explicitement via « Nouveau rôle », peut être composée. Le Chantier 26 a fermé M4-É23 sur cette base : désactiver la case à cocher sur un rôle catalogue plutôt que laisser échouer la sauvegarde en 422.

Le porteur produit a immédiatement redemandé l'arbitrage : il veut pouvoir éditer directement un rôle catalogue (ex. « Réceptionniste ») **sans** passer par un geste explicite de création, à l'exception du rôle qui a déjà tout (l'admin de chaque portail). Ce document fixe le design technique de ce geste, en préservant l'invariant qui a motivé le blocage initial : un rôle catalogue est une ligne **unique et partagée** entre tous les tenants d'un périmètre (`owner_establishment_id`/`owner_group_id` NULL) — le modifier en place changerait ce que « Réceptionniste » signifie pour **tous les autres établissements**, violation directe du cloisonnement (AGENTS.md, principe P1).

## 2. Options considérées

### Option A — Modification directe de la ligne catalogue

Écartée d'emblée : rompt le cloisonnement multi-tenant, un des interdits explicites du dépôt.

### Option B — Copie transparente à la première édition (« fork »)

À la première tentative de modification d'un rôle catalogue (hors rôle admin du périmètre), le serveur :
1. Résout ou crée une copie personnalisée liée au rôle catalogue d'origine (nouvelle colonne `roles.forked_from_role_id`), scopée au propriétaire de l'appelant (établissement/groupe — la plateforme n'a qu'un seul propriétaire global, donc un seul fork possible par rôle catalogue plateforme).
2. À la création du fork : clone l'ensemble des permissions actuelles du rôle catalogue, puis **rebascule tous les rattachements actifs** (`user_roles` non révoqués, du même propriétaire) du rôle catalogue vers le fork — sans quoi les porteurs actuels du rôle catalogue ne verraient jamais l'effet de la modification.
3. Applique ensuite le delta demandé (ajout/retrait) sur le fork.
4. Toute attribution **future** du rôle (même nom affiché) résout vers le fork existant s'il y en a un pour ce propriétaire, sinon vers le catalogue.

**Retenu.** Aucune ligne catalogue n'est jamais modifiée ; chaque établissement/groupe qui personnalise un rôle obtient sa propre copie, invisible des autres — exactement le modèle déjà validé pour les rôles personnalisés explicites (D-046), simplement déclenché implicitement plutôt qu'un geste de création à part.

## 3. Décision

**Option B.**

### 3.1 Modèle de données

`roles` gagne `forked_from_role_id` (UUID nullable, FK `roles.id`, `nullOnDelete`) — trace la ligne catalogue d'origine d'un fork. `NULL` pour un rôle catalogue ou un rôle personnalisé créé explicitement (pas un fork).

### 3.2 Rôles protégés (jamais forkables)

Le rôle qui détient déjà tout le catalogue de permissions du périmètre, par portail :

| Périmètre | Slug protégé |
|---|---|
| Établissement | `director`, `administrator` |
| Groupe | `group_admin` |
| Plateforme | `super_admin` |

Portés par une méthode `EstablishmentRole::isProtected()`/équivalent par enum plutôt qu'une liste éclatée dans l'Action — un seul point de vérité par catalogue.

### 3.3 Résolution du fork

`ForkOrEditSystemRoleAction` (nouveau) :
1. Rejette si le rôle ciblé est protégé (même message qu'aujourd'hui — inchangé pour l'admin).
2. Cherche un fork existant : `Role::where('forked_from_role_id', $catalogRoleId)->where('scope', $scope)->where($ownerColumn, $ownerId)->first()`.
3. Si absent : crée le fork (`is_custom = true`, `is_system = false`, `forked_from_role_id = $catalogRoleId`, permissions clonées du catalogue), puis `UserRole::where('role_id', $catalogRoleId)->where($ownerColumn, $ownerId)->whereNull('revoked_at')->update(['role_id' => $fork->id])` — une mise à jour en place, pas une révocation/recréation, pour ne pas perturber `granted_at`/`granted_by`.
4. Applique le delta `add`/`remove` sur le fork (réutilise `UpdateRolePermissionsAction` existante une fois le rôle résolu).
5. Invalide le cache `PermissionChecker` pour chaque porteur (patron M4-É15).

### 3.4 Résolution à l'attribution

`AssignRoleAction` (et la liste servie par `EstablishmentRoleController::index`/équivalents) : quand un rôle catalogue a un fork pour le propriétaire courant, c'est le fork qui doit apparaître comme cible d'attribution — jamais les deux en double dans la liste. Le nom affiché reste celui du catalogue (le fork hérite du même `name` à sa création) ; seul l'ID change en interne.

### 3.5 Écran

`RoleComposer` : la case à cocher reste désactivée uniquement pour un rôle protégé (nouveau champ `is_protected` porté par la réponse API, pas une liste de slugs recopiée côté front — la règle vit dans l'enum backend, jamais dans un écran, règle 6 de CLAUDE.md). Pour tout autre rôle système, la case redevient active ; la sauvegarde déclenche silencieusement le fork côté serveur — rien à changer dans le geste utilisateur.

## 4. Garde-fous

1. **Cloisonnement inchangé** : le fork est toujours scopé à un seul propriétaire (`owner_establishment_id` XOR `owner_group_id` XOR aucun des deux pour la plateforme) — jamais de fork visible d'un autre tenant.
2. **Rôle protégé jamais forkable**, y compris par un appel direct à l'Action (vérifié côté serveur, pas seulement la case désactivée côté écran).
3. **Un seul fork par (rôle catalogue, propriétaire)** — la résolution cherche avant de créer, idempotent.
4. **Aucune perte de rattachement** : le rebasculement des `user_roles` actifs est fait dans la même transaction que la création du fork.

## 5. Conséquences

**Positives** — Le geste utilisateur reste celui qu'il attend (cocher une case sur « Réceptionniste »), sans étape de création explicite ; le cloisonnement multi-tenant reste garanti par construction.

**Négatives / dette assumée** — Un rôle catalogue édité une fois par un établissement produit deux objets `Role` distincts en base (le catalogue inchangé + le fork) : le catalogue seul ne reflète plus fidèlement « ce que fait un Réceptionniste » pour les établissements qui l'ont personnalisé — cohérent avec ce que D-046 avait déjà assumé pour les rôles personnalisés explicites, juste plus difficile à repérer sans un marqueur visuel (« personnalisé depuis le catalogue ») que l'écran ne porte pas encore dans ce lot.

## 6. Documents liés

- [D-076](../00-vision/journal-decisions.md#d-076) — décision de cadrage
- [D-046](../00-vision/journal-decisions.md#d-046--composition-libre-de-rôles-personnalisés-ajout-et-retrait-aux-trois-périmètres--supersède-d-021) — composition libre, partiellement supersédée ici
- [ADR-0037](0037-rbac-dynamique-composable.md) — modèle RBAC dynamique dont ce document étend la composition
