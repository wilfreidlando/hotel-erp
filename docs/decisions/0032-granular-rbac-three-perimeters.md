# ADR-0032 — RBAC granulaire à trois périmètres avec rôles configurables

> **Statut** : Proposé · **Date** : 9 août 2026
> **Décideurs** : porteur produit
> **Fonde** : D-021, P4, A4–A6, ADR-0031
> **Refs** : `permissions.md`, ADR-0031

---

## 1. Problème

Le RBAC actuel (Role + Permission + RolePermission + UserRole) est
**squelettique** :

- 11 rôles seedés en dur (`director`, `manager`, …), non scopés.
- Aucun mécanisme de **scope** entre les trois niveaux — un rôle
  établissement peut porter des permissions plateforme, et
  inversement.
- Aucune granularité fine : les rôles sont des noms sans contrat
  de droits. Une permission nouvelle doit être ajoutée « à la
  main » dans `role_permissions`, sans validation de cohérence.
- **Pas de custom roles par niveau** : un établissement qui a
  besoin d'un rôle « Réceptionniste soir » ne peut pas le créer.
  Il faut demander à l'éditeur, qui doit toucher le code.
- **Pas de refinement par utilisateur** : D-021 autorise un
  « affinage par retrait » mais ne l'implémente pas. Impossible
  aujourd'hui de dire « ce directeur n'a pas le droit d'accorder
  une remise au-dessus de 50 000 FCFA » sans créer un nouveau rôle.

**Conséquence** : le produit ne scale pas sur la personnalisation.
Chaque cas client particulier devient un ticket éditeur.

---

## 2. Décision

Un RBAC à **trois couches** avec scope obligatoire, granularité
maximale, et création de rôles clients dans la limite de leur
périmètre.

### 2.1 Les trois périmètres de rôle

| Périmètre | Source | Visible dans le portail | Custom ? |
|---|---|---|---|
| **Plateforme** | Catalogue éditeur, versionné | `/admin` | ❌ fermé |
| **Groupe** | Catalogue éditeur + création client | `/group` | ✅ oui, dans la limite du groupe |
| **Établissement** | Catalogue éditeur + création client | `/app` | ✅ oui, dans la limite de l'établissement |

**Règle** : un rôle ne peut s'exprimer que dans **son** périmètre.
Un rôle plateforme ne peut pas accorder de droits d'exploitation.
Un rôle groupe ne peut pas définir une permission de scope
établissement.

### 2.2 Nomenclature des permissions

> `périmètre · module · objet · action`

Chaque permission est :

| Champ | Description |
|---|---|
| **slug** | `périmètre.module.objet.action` — stable à vie |
| **scope** | `platform` \| `group` \| `establishment` (dérivé du préfixe) |
| **group** | Regroupement UI (`Établissement › Réservations`) |
| **description** | Phrase métier |
| **is_sensitive** | Si `true` : journalisation renforcée, MFA possible, seuil |
| **default_roles** | Rôles catalogue dans lesquels cette permission est incluse par défaut |

**Exemple** : `establishment.reservation.cancel`
- scope = establishment
- group = "Établissement › Séjour"
- is_sensitive = true (annulation = engagement commercial)
- default_roles = [director, administrator, head_receptionist]

### 2.3 Architecture des tables

| Table | Rôle |
|---|---|
| `permissions` (existe) + colonne `scope` | Catalogue global des permissions |
| `roles` (existe) + colonnes `scope`, `is_custom`, `created_by` | Catalogue + rôles custom par client |
| `role_permissions` (existe) | Mapping rôle ↔ permissions |
| `user_roles` (existe) | Mapping utilisateur ↔ rôle, scopé |
| `user_role_permission_overrides` (nouveau) | Retraits par utilisateur (D-021) |
| `permission_groups` (nouveau, facultatif) | Regroupement UI |

### 2.4 Custom roles — règles

| Niveau | Création de rôle custom | Limite | Validation |
|---|---|---|---|
| Plateforme | ❌ catalogue fermé | — | — |
| Groupe | ✅ par le responsable de groupe | max 50 par groupe | scope = group |
| Établissement | ✅ par le directeur / admin | max 50 par établissement | scope = establishment |

**Règle** : un rôle custom **hérite** d'un rôle catalogue à la
création. Il peut ensuite retirer des permissions, jamais en
ajouter. Si un besoin ne rentre dans aucun rôle catalogue, c'est
le catalogue qui évolue pour tous (D-021).

### 2.5 Permission override par utilisateur (D-021)

Pour un `(user_id, role_id, permission_id)` donné, on peut
positionner une ligne `user_role_permission_overrides` qui **retire**
la permission au sein de ce rôle.

| Action | Effet |
|---|---|
| Ajouter une permission au-delà du rôle | ❌ refusé (D-021, A6) |
| Retirer une permission du rôle | ✅ autorisé |
| Lister les retraits actifs | via `audit_log` + table override |

### 2.6 Algorithme de vérification effective

```text
can(user, permission_slug):
  1. Récupérer les `user_roles` actifs de l'utilisateur.
  2. Pour chaque rôle, récupérer les permissions du rôle.
  3. Soustraire les `user_role_permission_overrides` actifs
     (granted_by IS NULL OU revoked_at IS NULL).
  4. Vérifier que `permission_slug` est dans l'union résultante.
  5. Vérifier que le scope de la permission matche le scope
     du rôle qui l'a apportée.
  6. Journaliser si `is_sensitive`.
```

### 2.7 Outil de gestion (UI)

Une **matrice des permissions** dans chaque portail :

- Lignes : rôles du périmètre (catalogue + customs)
- Colonnes : permissions du périmètre, groupées par module
- Cellules cochées : la permission est dans le rôle
- Click sur une cellule : retire la permission (D-021)
- Bouton « + Nouveau rôle » : crée un rôle custom à partir d'un
  rôle catalogue existant

**Côté front** : écran `/admin/permissions`, `/group/permissions`,
`/app/permissions` selon le portail, accessible uniquement aux rôles
qui peuvent administrer le catalogue.

---

## 3. Plan d'application

| # | Sous-lot | Livrable | Risque |
|---|---|---|---|
| 1 | Modèle de données | Migration `scope` sur permissions/roles + override table | Faible |
| 2 | Enums | `RoleScope`, `Permission` (≈ 200 entrées), `PermissionGroup` | Nul |
| 3 | Seeder piloté par enums | `RoleAndPermissionCatalogSeeder` | Faible |
| 4 | Service | `PermissionChecker` + cache | Faible |
| 5 | Middleware | `RequirePermission` réutilisable | Faible |
| 6 | API admin | CRUD rôle custom + override (par périmètre) | Moyen |
| 7 | UI matrice | Écran permissions par portail | Élevé |
| 8 | Tests vague 0.9 | RBAC granulaire, scope respecté, override retrait-only | Faible |

---

## 4. Conséquences

### Bénéfices

1. **Personnalisation client** : un hôtel peut affiner ses rôles
   sans intervention éditeur.
2. **Auditabilité** : chaque retrait est tracé, chaque rôle custom
   a un auteur.
3. **Scalabilité** : le catalogue grossit par module, pas par cas.
4. **Conformité P4** : un rôle groupe ne peut jamais contenir
   une permission établissement — l'enum l'interdit.

### Coûts

1. **Catalogue volumineux** : ~200 permissions au lancement.
   Gérable : regroupement par module.
2. **Custom roles limités à 50 / périmètre** : choix délibéré,
   pour éviter l'explosion du catalogue client.
3. **Migration de l'existant** : 11 rôles en dur doivent être
   migrés vers le nouveau schéma. Lot à part.

---

## 5. Hors périmètre

- Permissions « cross-portal » (un rôle groupe avec une permission
  établissement) : interdit par construction (l'enum l'interdit).
- Délégation de droits : à traiter dans un ADR ultérieur si le
  besoin émerge (D-021 §2 le mentionne sans le trancher).
