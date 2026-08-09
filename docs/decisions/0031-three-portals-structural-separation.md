# ADR-0031 — Trois portails structurellement séparés (Super Admin, Groupe, Établissement)

> **Statut** : Proposé · **Date** : 9 août 2026
> **Décideurs** : porteur produit
> **Fonde** : D-006, D-013, P5, P14
> **Refs** : `docs/02-architecture/separation-des-portails.md`, `docs/02-architecture/multi-tenant.md`

---

## Contexte

L'inspection du code (`git grep`) révèle que les trois niveaux
d'autorité ne sont **pas** structurellement séparés :

- **API** : un seul fichier `routes/api.php` (780 lignes) qui préfixe
  tout par `auth:sanctum` et place `groups`, `brands`,
  `establishments`, `rooms`, `reservations` au même niveau. Aucune
  séparation `platform.*` / `group.*` / `establishment.*`. Le bypass
  `is_platform_admin` est codé en dur dans `ScopeToCurrentEstablishment`.

- **Front** : Next.js expose deux groupes `(backoffice)` et
  `(terminal)`. Le niveau **groupe** et le niveau **plateforme** ne
  sont pas des surfaces distinctes — l'éditeur travaille « côté
  établissement » via une page greffée (cf. écart S-É1).

- **Marque** : `brands` est un concept de premier plan (table,
  CRUD, écran d'admin, thèmes graphiques) alors que D-006 lui
  dénie tout niveau d'autorité.

- **Auth** : un seul endpoint `/auth/login` et une seule page
  `/login` servent les trois populations, alors que la spec
  d'isolation (D-013, P5) exige des entrées séparées.

Conséquence : la règle de cloisonnement n'est **vérifiable que par
vigilance humaine**. Une frontière non structurelle finit toujours
par être contournée « juste cette fois » (D-013 §1).

---

## Décision

Les trois niveaux deviennent **trois surfaces distinctes**, sur les
deux couches (interface et service), avec ce qui suit.

### 1. Backend — trois fichiers de routes, trois middleware stacks

| Niveau | Préfixe | Middleware stack | Fichier |
|---|---|---|---|
| **Plateforme** (Super Admin) | `/api/v1/platform/*` | `auth.platform` → `EnsurePlatformAdmin` → throttle | `routes/api.platform.php` |
| **Groupe** (siège client) | `/api/v1/group/*` | `auth.group` → `EnsureGroupContext` → throttle | `routes/api.group.php` |
| **Établissement** (exploitation) | `/api/v1/establishment/*` | `auth.establishment` → `ScopeToCurrentEstablishment` → throttle | `routes/api.establishment.php` |

Trois endpoints d'authentification distincts :

| Endpoint | Population | Token |
|---|---|---|
| `POST /api/v1/auth/platform/login` | Éditeur (équipe plateforme) | `Sanctum` · rôle `platform_admin` |
| `POST /api/v1/auth/group/login` | Responsable de groupe | `Sanctum` · rôle `group_admin` + `group_id` |
| `POST /api/v1/auth/establishment/login` | Personnel d'exploitation | `Sanctum` · rôle établissement + `establishment_id` |

**Aucun endpoint transversal.** Un token émis pour un niveau ne peut
pas être utilisé sur un autre — séparation par middleware `auth.X`.

### 2. Frontend — trois Next.js route groups + trois logins

| Surface Next.js | URL racine | Login | Rôle requis |
|---|---|---|---|
| `(platform)` | `/admin` | `/admin/login` | plateforme |
| `(group)` | `/group` | `/group/login` | groupe |
| `(backoffice)` | `/app` | `/app/login` | établissement |
| `(terminal)` | `/t` | `/t/login` (épinglé tablette) | établissement (terminal enrôlé) |

**Aucune page commune.** Chaque surface a sa propre navigation,
son propre layout, son propre contexte de session. Les composants
visuels partagés (`packages/ui`) ne contiennent **aucune** référence
à un nom de niveau, conformément à S2.

### 3. Marque — attribut du groupe

`brands` est **réduit** à un attribut du groupe :

- une marque appartient à un et un seul groupe (`group_id` NOT NULL)
- les routes marque sont sous `/api/v1/group/brands/*`
- aucune route marque n'existe au niveau plateforme ou établissement
- la marque ne porte ni utilisateur, ni rôle, ni donnée d'exploitation

Migration sémantique : `brands` reste table mais perd son caractère
de « premier plan ». Le code CRUD actuel est conservé comme
read-only listing sous le portail groupe.

### 4. Catalogues de rôles séparés

Trois catalogues fermés (D-021), un par niveau :

| Niveau | Rôles types |
|---|---|
| Plateforme | `super_admin`, `support_platform`, `finance_editor`, `commercial_editor`, `engineering_platform` (cf. D-011) |
| Groupe | `group_admin`, `group_viewer` |
| Établissement | `director`, `manager`, `receptionist`, `housekeeping_lead`, `housekeeping_staff`, `pos_cashier`, `accountant`, `maintenance_lead`, `pos_waiter` |

Le niveau établissement conserve la même matrice que celle
existante (cf. `Role` seeder). Les niveaux plateforme et groupe
sont des catalogues fermés distincts, sans recouvrement.

### 5. Migration des utilisateurs existants

Le modèle actuel utilise `users` + `user_establishments` + `user_roles`.
La séparation structurelle ne change pas la **table** — un utilisateur
peut légitimement détenir un rattachement à plusieurs niveaux (cf. P4,
« un utilisateur peut légitimement cumuler un rôle groupe et un rôle
établissement »).

Ce qui change :
- l'attribution `is_platform_admin` reste mais ne débloque plus
  l'accès exploitation par bypass (cf. D-008). L'accès support est
  une habilitation temporaire à part.
- un nouveau `group_roles` pivot est introduit pour les rôles
  périmètre groupe (cf. chantier 7).

---

## Conséquences

### Bénéfices

1. **Le cloisonnement est vérifiable mécaniquement.** Un test
   d'architecture (V7) prouve qu'aucune route plateforme ne charge
   un modèle d'exploitation ; un test prouve qu'un token groupe
   échoue à 401 sur les routes plateforme.

2. **La porte support est triviale.** L'éditeur entre par la porte
   de l'établissement, avec un périmètre limité, sous sa propre
   identité — pas de flag `is_platform_admin` qui court-circuite
   le scope.

3. **Chaque population a sa propre UX.** Le réceptionniste ne voit
   jamais un écran plateforme, le responsable de groupe ne voit
   jamais le room rack d'un hôtel.

### Coûts assumés

1. **Trois fichiers de routes** au lieu d'un. Acceptable : c'est
   précisément ce qui rend la frontière visible et auditable.

2. **Quatre surfaces Next.js** (plateforme, groupe, back-office,
   terminal). Acceptable : Next.js route groups sont natifs, le
   coût est organisationnel (un layout par surface, pas une
   duplication de code).

3. **Trois endpoints de login.** Acceptable : c'est le prix d'un
   audit trail propre.

4. **Une partie du code actuel est à déplacer.** Les contrôleurs
   existants qui exposent de l'exploitation via le portail groupe
   (ex : page consolidation greffée) doivent être re-routés.

---

## Plan d'application

| # | Sous-lot | Statut | Dépend |
|---|---|---|---|
| 1 | Refactor routes/api.php → routes/api.platform.php + api.group.php + api.establishment.php | À faire | — |
| 2 | Auth distincte : trois endpoints `/auth/{platform,group,establishment}/login` | À faire | 1 |
| 3 | Middleware stacks séparés : `auth.platform` / `auth.group` / `auth.establishment` | À faire | 1, 2 |
| 4 | Front : trois route groups + trois pages de login | À faire | — |
| 5 | Marque : routes sous `/group/brands/*`, plus de CRUD plateforme | À faire | 1 |
| 6 | Catalogues de rôles : seeders platform + group | À faire | 1 |
| 7 | Vague 0.8 — vérifications d'architecture : aucun chemin transversal | À faire | 1-6 |

---

## Liens

- D-006 — Trois niveaux d'autorité ; la Marque est un attribut du Groupe
- D-008 — Accès éditeur limité au support tracé
- D-013 — Trois niveaux structurellement séparés
- D-021 — Catalogue de rôles fermé
- P5 — Trois portails, trois périmètres cloisonnés
- P14 — Séparation structurelle, pas seulement conceptuelle
