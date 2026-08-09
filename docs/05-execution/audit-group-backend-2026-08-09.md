# Audit backend — surface Groupe (9 août 2026)

> **Statut** : constat à froid, effectué avant le lancement de la Vague A.2.
> **But** : repérer les duplications et les ruptures de contrat avant que
> des écrans du portail groupe n'aient à s'y frotter. Ne déclenche aucun
> chantier de remédiation — l'inventaire suffit à protéger la Vague A.2.

## Périmètre audité

| Élément | Source |
|---|---|
| Routes | `hotel-erp-api/routes/api.group.php` |
| Contrôleurs | `Api/V1/Group/`, `Api/V1/Auth/GroupAuthController`, `Api/V1/Establishment/GroupController` |
| Resources | `Resources/Group/`, `Resources/Establishment/GroupResource`, `Resources/Platform/PlatformGroupResource` |
| Modèles | `Domain/Establishment/Models/Group` |
| Middleware | `Http/Middleware/EnsureGroupContext` |
| Routes transverses | `Api/V1/Subscription/SubscriptionController` (utilisé par `/group/subscription`) |
| Endpoint audit | `Api/V1/Identity/AuditLogController` |

## Constats — gravité décroissante

### 🔴 Critique

#### C-1 — `/group/subscription` câble un contrôleur hors périmètre

`api.group.php` lignes 95-100 appelle `SubscriptionController` (namespace
`Api\V1\Subscription`). Or, ce contrôleur lit `X-Establishment-Id` côté
header pour résoudre l'abonnement (`SubscriptionController::show`,
lignes 36-44) — une dépendance que le portail groupe n'émet pas par
construction (il émet `X-Group-Id`, ADR-0031).

Conséquence : `GET /group/subscription` ne retourne pas l'abonnement
du groupe, mais tente de résoudre l'établissement actif à partir d'un
header que le portail groupe ne pose pas. Comportement : `firstOrFail`
ou `null` selon la version exacte — incohérence certaine.

**Effet sur la Vague A.2** : l'écran « Souscription » du portail
groupe ne peut pas fonctionner avec ce câblage. La page ne pourra
afficher qu'un état vide motivé.

#### C-2 — `/group/audit-logs` n'existe pas

Le journal d'audit transversal (`AuditLogController`) ne connaît que
le filtre `establishment_id` (et `actor_id`, etc.). Il n'existe pas
de route `/group/audit-logs` qui agrège les journaux de tous les
établissements du groupe.

**Effet sur la Vague A.2** : l'écran « Journal d'audit » du portail
groupe est **hors-périmètre** tant que cette route n'est pas ajoutée.
À mentionner explicitement à l'agent si on lui confie cette écran.

### 🟠 Élevée

#### E-1 — Logique métier dans des closures inline (`api.group.php`)

Trois blocs de routes embarquent une **logique métier complète** dans
des fermetures au lieu d'un contrôleur fin :

| Lignes | Bloc | Viole |
|---|---|---|
| 67-84 | `Route::get('me', function () {…})` + `Route::patch('me', …)` | S12 — le point d'entrée doit valider, déléguer, restituer |
| 113-152 | `Route::post('establishments/{id}/designate-director', …)` | S12 + aucune vérification de permission (cf. E-3) |
| 182-195 | `Route::get('terminals', …)` | S12 + aucun `paginate`, aucune vérification de statut |

**Risque** : la Vague A.2 appelle ces endpoints. Si on les remplace par
des contrôleurs propres, le contrat côté front ne change pas
(réponses `{data, errors}` identiques). La migration est silencieuse
si on la fait AVANT la Vague A.2.

#### E-2 — Le modèle `Group` vit dans `Domain/Establishment/Models`

`App\Domain\Establishment\Models\Group` — le groupe est le **parent**
hiérarchique de l'établissement, pas un sous-type d'établissement.
Le placer dans le domaine `Establishment` est un contresens DDD qui
contamine tous les nouveaux écrans du portail groupe.

Suggestion de remédiation : déplacer vers `App\Domain\Group\Models\Group`
(ne touche pas la table, juste le namespace et les imports — un
chantier de refactor mécanique, hors Vague A.2).

#### E-3 — `designate-director` n'a aucun contrôle d'autorisation

Le closure aux lignes 113-152 ne consulte ni `Gate::authorize`, ni
middleware `require.permission:`. N'importe quel utilisateur ayant un
`current_group_id` valide peut désigner un directeur d'établissement.

S12 enfreint (logique dans la route) ET un trou de sécurité (pas
d'autorisation). Le contrôleur équivalent `EstablishmentController`
n'a pas ce problème — il utilise `Gate::authorize`.

### 🟡 Moyenne

#### M-1 — Deux `Resource` pour le même modèle `Group`

| Resource | Périmètre | Champs distinctifs |
|---|---|---|
| `Establishment/GroupResource` | Vue éditeur (utilisée par `Establishment/GroupController`) | `brands_count`, `establishments_count`, `brands` |
| `Platform/PlatformGroupResource` | Vue plate-forme (listing agrégé) | `mrr_eur`, `primary_plan_*` |

Les deux sérialisent `Group` mais avec des shapes différentes. **Ce
n'est pas une duplication vraie** — c'est légitime d'avoir plusieurs
shapes par périmètre. Mais le placement est mauvais : `GroupResource`
ne devrait pas vivre dans `Resources/Establishment/` alors qu'il
sérialise `Group` ; il devrait vivre dans `Resources/Group/`.

#### M-2 — Résolution du `current_group_id` dupliquée trois fois

Le motif `$groupId = $request->attributes->get('current_group_id'); if (!$groupId) return … 403 GROUP_CONTEXT_MISSING` revient dans :

- `GroupMemberController::index` (lignes 39-47)
- `GroupMemberController::attach` (lignes 65-82)
- `GroupMemberController::detach` (lignes 124-132)

`GroupRoleController` extrait la même logique dans une méthode privée
`resolveGroupId()` (ligne 148). Pas de factorisation partagée.

À factoriser dans un trait ou une injection via middleware.

#### M-3 — `/group/brands` vit dans un bloc `Route::middleware` séparé

`api.group.php` lignes 207-215 définissent `/group/brands` dans un
deuxième bloc `Route::middleware(['auth:sanctum', 'group.context'])`
distinct du premier (lignes 62-199). Aucun impact fonctionnel, mais
la lecture est plus difficile et l'invariant « un seul groupe
`Route::middleware` par surface » est rompu.

#### M-4 — `UserResource::toArray` inclut `group_id`

Le champ `group_id` est ajouté à `UserResource` (cf. commit GR-É2).
Correct mais pose une question : pour les utilisateurs sans
rattachement groupe, la valeur est `null` côté API. Bonne tenue — pas
d'action requise.

### 🟢 Mineure

#### m-1 — `SubscriptionController::suspend/reactivate/cancel` attendent `subscription_id` dans le body

Le contrôleur attend un `subscription_id` (UUID) dans le payload.
Pour le portail groupe, l'identifiant du groupe ne suffit pas —
l'abonnement est par établissement. **Conjugué à C-1**, ces routes
sont inutilisables telles quelles.

#### m-2 — `GetGroupDashboardAction::rooms_total = 0` (écart résiduel connu)

Déjà tracé au plan. Pas nouveau. Le portail groupe affiche la valeur
0 avec un libellé *« donnée en cours de calcul »*.

## Synthèse

| Gravité | Nombre |
|---|---|
| Critique | 2 |
| Élevée | 3 |
| Moyenne | 4 |
| Mineure | 2 |

**Décisions de la Vague A.2, à la lumière de l'audit** :

| Écran | Statut | Conséquence |
|---|---|---|
| Établissements | ✅ Livrable | Endpoints CRUD `/group/establishments` corrects |
| Membres (Rattachements) | ✅ Livrable | `GroupMemberController` propre |
| Marques | ✅ Livrable | `BrandController` réutilisé (déjà CRUD complet) |
| Rôles | ✅ Livrable | `GroupRoleController` propre |
| Souscription | ⚠️ Livrable avec état vide | Voir C-1 — l'écran affiche un état vide motivé et un lien vers la fiche établissement |
| Désignation de directeur | ⚠️ Différé | Voir E-3 — backend à corriger d'abord |
| Journal d'audit | ❌ Différé | Voir C-2 — route backend à ajouter |
| Structure des établissements | ✅ Livrable (sous-écran d'un établissement) | Endpoints présents |

**Recommandation** : la Vague A.2 livre 5 écrans (Établissements,
Membres, Marques, Rôles, Souscription avec état vide). Les 3 autres
(Directeur, Journal, …) restent au backlog. Chaque écran est livré
par un agent dédié, avec un contrat front-end aligné sur le backend
réel — pas sur le backend souhaité.

## Suite

- L'audit ne déclenche pas de chantier de remédiation maintenant.
- Chaque agent de la Vague A.2 reçoit une note explicite quand
  l'endpoint qu'il consomme a un défaut (C-1, E-3, C-2).
- Un ADR de remédiation peut être inscrit au journal après la
  Vague A.2 — décision séparée du porteur produit.
