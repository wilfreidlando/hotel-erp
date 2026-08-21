# ADR-0058 — Croisement terminal × utilisateur pour les droits effectifs (A11)

> **Statut** : Design proposé · **Date** : 21 août 2026
> **Écart de référence** : permissions.md §7 (T3), P-É6
> **Périmètre** : `hotel-erp-api` (middleware `RequirePermission`, `PermissionChecker`, modèles) + `hotel-erp-web` (UI config terminal)
> **Prérequis** : `EnsureTerminalActive` (déjà en place), `BelongsToEstablishment` (ADR-0033)

---

## 1. Contexte

La règle T3 (permissions.md §7) définit que les droits effectifs d'une action sont **l'intersection** des droits de l'utilisateur et de ceux du terminal :

> Un réceptionniste sur une tablette de bar n'y encaisse pas une facture d'hébergement.

L'écart P-É6 note que les droits du terminal ne sont pas croisés avec ceux de l'utilisateur : le terminal sert à l'authentification et à la synchronisation, pas à restreindre l'action.

Le middleware `EnsureTerminalActive` vérifie uniquement que le terminal n'est pas révoqué — il ne croise pas les droits.

---

## 2. Règles de la règle T3

| T1 | Un terminal est rattaché à **un** établissement |
|---|---|
| **T2** | Un terminal porte ses propres droits de synchronisation |
| **T3** | Les droits effectifs = intersection des droits utilisateur ET terminal |
| **T4** | L'enrôlement est une action sensible (second facteur possible) |
| **T5** | La révocation est immédiate et totale, y compris sur les données locales |
| **T6** | Toute action hors-ligne porte terminal + utilisateur, et les conserve après sync |

---

## 3. Options considérées

### Option A — Terminal comme scope de permission (droits terminaux = permissions)

Attribuer un rôle au terminal, comme pour un utilisateur. Les droits effectifs sont l'intersection du rôle utilisateur × rôle terminal. Similaire au RBAC existant, appliqué deux fois.

**Avantages** :
- Mécanisme cohérent avec le RBAC existant — même pattern, Applied deux fois
- Les droits terminaux sont des données structurées, consultables et configurables

**Inconvénients** :
- Complexité double : chaque terminal a son propre rôle à configurer
- Un terminal peut avoir besoin de droits différents selon l'utilisateur (ici : intersection simple résout)

### Option B — Liste de permissions denies/allows par terminal

Un terminal porte une liste de permissions qu'il Autorise ou Interdit, indépendamment du rôle utilisateur. L'intersection est calculée : l'utilisateur a la permission SI (`user l'a` **ET** `terminal l'autorise`).

**Avantages** :
- Plus simple à configurer — un ensemble de restrictions, pas un rôle complet
- Permet le deny explicite (cette permission est interdite sur ce terminal même si l'utilisateur y a droit)

**Inconvénients** :
- Pas de hiérarchie (rôle terminal vs deny/allow)
- Complexité de lecture pour le validateur

### Option C — Intersection simple par filtre de permissions sur le terminal

Le terminal porte un sous-ensemble des permissions qu'il Autorise. L'API calcule l'intersection à chaque action. Simplification de T3 : le terminal restreint, il n'ajoute jamais de droit.

**Retenu.** T3 parle d'**intersection**, pas d'union ou de composition. Le terminal **restrict** always — il ne donne jamais plus de droits que l'utilisateur n'en a.

---

## 4. Décision

**Option C.**

---

## 5. Design proposé

### 5.1 Schéma de base

```sql
-- Un terminal porte une liste de permissions qu'il autorise
-- S'il n'y a aucune entrée pour une permission, le terminal l'ignore (droit vient uniquement de l'utilisateur)
-- S'il y a une entrée avec allowed = true, la permission est soumise à intersection
-- Note : denied = true n'est pas implémenté en V1 (Option B pour plus tard)

CREATE TABLE terminal_permissions (
    id            UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    terminal_id   UUID NOT NULL REFERENCES terminals(id),
    permission_slug TEXT NOT NULL,    -- ex: 'facturation.folio.consulter'
    allowed       BOOLEAN NOT NULL DEFAULT true,
    created_at    TIMESTAMPTZ NOT NULL DEFAULT now(),

    UNIQUE (terminal_id, permission_slug)
);

-- Index pour lookup rapide
CREATE INDEX idx_terminal_permissions_terminal ON terminal_permissions(terminal_id);
```

### 5.2 Modèle de données existant — ce qui existe déjà

Le modèle `Terminal` existe déjà (`terminals` table). L'enrôlement est décrit par T4 : une action sensible. Le terminal porte `establishment_id` (T1).

Ce qui manque : la colonne de configuration des droits terminaux. Vérifier si `terminals` a déjà une colonne de configuration :

```sql
-- Vérifier le schéma existant (à adapter selon migration réelle)
-- La table terminals existe-t-elle ? Quelle est sa structure ?
-- Rôle : vérifier docs/01-metier/modules/M04-administration-securite.md §Terminal
```

### 5.3 Calcul de l'intersection

```
Function effectivePermissions(user_id, terminal_id):
  user_perms = PermissionChecker::forUser(user_id)  -- existant

  IF terminal_id IS NULL:
    RETURN user_perms  -- pas de terminal, pas de restriction

  terminal_perms = TerminalPermission::where('terminal_id', terminal_id)
                                  ->where('allowed', true)
                                  ->pluck('permission_slug')
                                  ->toArray()

  IF terminal_perms est vide:
    RETURN user_perms  -- terminal sans restrictions

  RETURN array_intersect(user_perms, terminal_perms)
```

### 5.4 Modification de `RequirePermission`

Le middleware `RequirePermission` (ADR-0032) vérifie actuellement :

```
PermissionChecker::hasPermission(user, permission_slug)
```

Il doit devenir :

```
PermissionChecker::hasPermission(user, permission_slug, terminal_id)
```

Qui internally calcule l'intersection si terminal_id est fourni.

```php
// Dans PermissionChecker
public static function hasPermission(User $user, string $permission, ?UUID $terminalId = null): bool
{
    $userPerms = self::effectivePermissions($user);

    if ($terminalId !== null) {
        $terminalPerms = TerminalPermission::where('terminal_id', $terminalId)
            ->where('allowed', true)
            ->pluck('permission_slug')
            ->toArray();

        if (!empty($terminalPerms)) {
            $userPerms = array_intersect($userPerms, $terminalPerms);
        }
    }

    return in_array($permission, $userPerms, true);
}
```

### 5.5 Pass-through du terminal_id

Le `terminal_id` vient du token d'authentification Sanctum du terminal. Dans `EnsureTerminalActive`, le terminal est déjà résolu :

```php
// EnsureTerminalActive — terminal_id disponible après ce middleware
$terminal = $request->attributes->get('terminal');  // à确认: comment le terminal est-il résolu
```

Le `terminal_id` doit être transmis au `PermissionChecker` via un container request attribute.

### 5.6 UI de configuration des droits terminaux

**Écran** : `/establishment/settings/terminals/{id}/permissions`

| Élément | Description |
|---|---|
| Terminal | Nom + numéro de série (T1 : un seul établissement) |
| Liste des permissions | Toutes les permissions de scope `establishment.*` |
| État | Autorisé / Non autorisé / Non configuré |
| Action | Toggle sur chaque permission |

**Règles** :
- Seuls les utilisateurs avec `terminal.permission.manage` peuvent modifier
- La configuration est propre au terminal — pas d'héritage
- Un terminal sans configuration (table vide) n'applique aucune restriction

### 5.7 Cas d'usage concrets

**Tablette de bar (POS only)** :
```
terminal_permissions pour 'tablet-bar':
  - 'pos.order.create': true
  - 'pos.order.close': true
  - 'facturation.folio.consulter': false
  - 'réservation.create': false
  - 'housekeeping.task.assign': false
```

**Réception desktop (full)** :
```
terminal_permissions vide → pas de restriction
```

**Terminal de nuit (lecture seule)** :
```
terminal_permissions pour 'terminal-nuit':
  - 'facturation.folio.consulter': true
  - 'facturation.folio.modifier': false
  - 'caisse.ouverture': false
  - 'réservation.create': false
```

---

## 6. Points d'intégration

| Composant | Modification nécessaire |
|---|---|
| `RequirePermission` middleware | Ajouter paramètre terminal_id, appeler `effectivePermissions()` |
| `PermissionChecker` | Nouvelle méthode `effectivePermissions(User, ?terminalId)` |
| `EnsureTerminalActive` | S'assurer que terminal_id est resolvable et passed dans request attributes |
| `AuthController::me()` | Retourner les permissions effectives (intersection appliquée) pour que le front affiche les bons boutons |
| Route `/auth/me` | Vérifier le terminal_id depuis le token Sanctum et hydrate `Session.permissions` avec les permissions effectives |
| Écran config terminal | Nouvelle route + controller + vue |

---

## 7. Conséquences

**Ce qui change** :
- T3 devient fonctionnel — les droits d'un utilisateur dépendent maintenant aussi du terminal utilisé
- Un réceptionniste sur une tablette de bar ne peut pas consulter un folio d'hébergement
- La configuration des droits terminaux est du paramétrage (A8) — aucun droit n'est codé en dur

**Ce qui est résolu** :
- P-É6 : les droits du terminal sont désormais croisés avec ceux de l'utilisateur

**Limitations V1** :
- Un terminal sans configuration (`terminal_permissions` vide) n'applique aucune restriction — il faut explicitly deny les permissions qu'on veut restreindre
- La configuration est **additive only** (allowed = true) — on ne peut pas deny une permission que l'utilisateur a si le terminal ne la mentionne pas (Option B permettrait le deny explicite)
- T2 (droits de synchronisation) n'est pas implémenté dans ce design — les droits de sync sont un sujet distinct

**À arbitrer** :
- Le passage de terminal_id dans les requests nécessite de s'assurer que le token Sanctum porte bien l'information du terminal. Si le terminal n'est pas encore implémenté en tant que concept dans Sanctum, il faut d'abord implémenter T1 (terminal enrôlé, token Sanctum par terminal).

---

## 8. Documents liés

- [permissions.md §7](../02-architecture/permissions.md#7-le-terminal-porteur-de-droits-distincts) — T1 à T6
- [ADR-0032](../decisions/0032-granular-rbac-three-perimeters.md) — `RequirePermission` middleware
- [ADR-0033](../decisions/0033-tenant-global-scopes.md) — `BelongsToEstablishment` pour le modèle `Terminal`
- [M04 — Administration sécurité](../01-metier/modules/M04-administration-securite.md) — ModuleTerminal (M4.4)
