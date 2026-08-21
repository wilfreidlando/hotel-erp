# ADR-0057 — Design des seuils de validation managériale (A10)

> **Statut** : Design proposé · **Date** : 21 août 2026
> **Écart de référence** : permissions.md §6, P-É5
> **Périmètre** : `hotel-erp-api` (modèle, moteur, API) + `hotel-erp-web` (UI config, UI validation)
> **Prérequis** : aucun — design autonome

---

## 1. Contexte

Certaines actions ne sont pas binaires : l'utilisateur a le droit d'agir **jusqu'à un montant ou une limite**, au-delà desquels une validation par un niveau supérieur est requise.

Trois règles non négociables (A8, A9, A10) :

| Règle | Énoncé |
|---|---|
| **A8** | Un seuil est du **paramétrage**, défini par établissement, jamais codé en dur |
| **A9** | Le dépassement ne bloque pas : il **déclenche un circuit de validation**. L'action reste en attente |
| **A10** | Le validateur ne peut **jamais** être le demandeur. Aucune auto-validation |

L'écart P-É5 (permissions.md §11) note que **aucun mécanisme de seuil n'est relié aux permissions sensibles**. Ce document propose le design complet.

---

## 2. Options considérées

### Option A — Seuil codé par permission, base de données

Chaque permission sensible porte son propre seuil dans une table de configuration. Avantage : simple, direct. Inconvénient : une nouvelle permission = une migration ; pas de composition multi-seuils.

### Option B — Seuil comme primitive métier, composition flexible

Une table `validation_thresholds` porte le seuil. Une `threshold_conditions` permet de composer : "si montant > X **et** département = Y". Les seuils s'appliquent via un middleware, pas dans chaque contrôleur.

**Retenu.** Sépare le seuil (donnée) de son application (moteur), permet la composition sans code, respecte A8 (paramétrage).

### Option C — Seuil porté par le rôle

Le rôle définit un montant maximum. Plus simple à implémenter, mais mélang e rôle et configuration — un même rôle peut avoir des seuils différents dans deux établissements.

---

## 3. Décision

**Option B.**

---

## 4. Design proposé

### 4.1 Schéma de base

```sql
-- Un seuil est défini pour un établissement, sur une permission, avec une condition optionnelle
CREATE TABLE validation_thresholds (
    id                  UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    establishment_id    UUID NOT NULL REFERENCES establishments(id),
    permission_slug     TEXT NOT NULL,          -- ex: 'facturation.avoir.emettre'
    threshold_type      TEXT NOT NULL,          -- 'amount' | 'quantity' | 'percentage'
    threshold_value     DECIMAL(15,4) NOT NULL,
    condition_field     TEXT,                   -- ex: 'department_id', 'pos_category_id'
    condition_operator  TEXT,                   -- 'in', '=', '>'
    condition_value     JSONB,                  -- [1, 2, 3] pour 'in', '1' pour '='
    created_at          TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at          TIMESTAMPTZ NOT NULL DEFAULT now(),

    UNIQUE (establishment_id, permission_slug, condition_field, condition_operator, condition_value)
);

-- Une demande de validation en attente
CREATE TABLE validation_requests (
    id                  UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    establishment_id    UUID NOT NULL REFERENCES establishments(id),
    requester_id        UUID NOT NULL REFERENCES users(id),
    permission_slug     TEXT NOT NULL,
    threshold_id        UUID REFERENCES validation_thresholds(id),
    context             JSONB NOT NULL,         -- { amount: 150000, department_id: 3, ... }
    status              TEXT NOT NULL DEFAULT 'pending',  -- pending | approved | rejected | expired
    created_at          TIMESTAMPTZ NOT NULL DEFAULT now(),
    expires_at          TIMESTAMPTZ NOT NULL DEFAULT (now() + INTERVAL '48 hours'),
    resolved_at         TIMESTAMPTZ,
    resolved_by         UUID REFERENCES users(id),
    resolution          TEXT,                   -- 'approved' | 'rejected'
    resolution_motif    TEXT
);

-- Index pour la lookup rapide
CREATE INDEX idx_validation_requests_status ON validation_requests(establishment_id, status);
CREATE INDEX idx_validation_thresholds_estab_perm ON validation_thresholds(establishment_id, permission_slug);
```

### 4.2 Moteur — Vérification d'un seuil

```
Function check_threshold(user, permission_slug, context):
  1. Récupérer le seuil applicable :
     SELECT * FROM validation_thresholds
     WHERE establishment_id = user.establishment_id
       AND permission_slug = permission_slug
       AND (condition_field IS NULL OR eval_condition(context, condition_field, condition_operator, condition_value))
     ORDER BY condition_field NULLS LAST  -- le plus spécifique primero
     LIMIT 1

  2. Si aucun seuil → action autorisée (pas de validation)

  3. Si seuil trouvé :
     si context.amount > seuil.threshold_value:
         → Créer validation_request (status = pending)
         → L'action n'est PAS exécutée (A9 : en attente, pas bloquée)
         → Retourner 202 Accepted avec { validation_request_id, status: 'pending' }
     sinon:
         → Exécuter l'action normalement
```

### 4.3 Moteur — Résolution d'une demande

```
Function resolve_validation(request_id, resolution, motif, resolver):
  1. Vérifier que resolver ≠ request.requester_id  (A10)
  2. Vérifier que resolver a la permission de valider (ex: 'validation.approve')
  3. Si resolution = 'approved':
      → Marquer request.status = 'approved', resolved_at = now()
      → Rejouer l'action originale avec le contexte validé
  4. Si resolution = 'rejected':
      → Marquer request.status = 'rejected', resolved_at = now()
      → L'action n'est jamais exécutée

  Tout est journalisé (AuditLog).
```

### 4.4 Points d'intégration

| Composant | Modification nécessaire |
|---|---|
| `RequirePermission` middleware | Après vérification RBAC, appeler `check_threshold()` pour les permissions seuils |
| `PermissionChecker` | Ajouter une méthode `thresholdsFor(user, permission)` utilisée par le middleware |
| Chaque contrôleur d'action sensible | **Aucun changement** — le middleware intercepte avant |
| `ValidationRequest` model | Événements `ValidationRequested`, `ValidationResolved` pour notifications |
| UI config seuil | Nouvelle route `/establishment/settings/validation-thresholds` |
| UI validateur | Route `/establishment/validations/pending` pour le validateur |

### 4.5 Configuration des seuils par établissement (A8)

L'administrateur d'établissement configure les seuils via l'écran de configuration. Chaque seuil porte :

| Champ | Description |
|---|---|
| Permission | Liste déroulante des permissions sensibles (catalogue filtré) |
| Type | Montant (amount), Quantité (quantity), Pourcentage (percentage) |
| Valeur | Seuil numeric |
| Condition (optionnel) | "Si département = X" — permet un seuil différent par département |
| Actif | Booléen |

**A8 respecté** : aucun seuil n'est codé en dur — tout vient de cette table.

### 4.6 Notifications

| Événement | Destinataire | Canl |
|---|---|---|
| `ValidationRequested` | Validateur du département | Notification (M41) |
| `ValidationApproved` | Demandeur initial | Notification |
| `ValidationRejected` | Demandeur initial + motif | Notification |

Le validateur par défaut est le Chef de réception pour les montants opérationnels, le Directeur financier pour les montants financiers. Configurable dans la table de seuils.

### 4.7 Exemples concrets

**Geste commercial** : `facturation.avoir.emettre` > 50 000 XAF → validation directeur
```
threshold_type: 'amount', threshold_value: 50000
condition_field: null → s'applique à tous les avoirs
```

**Remise** : `pos.order.apply_discount` > 10 % → validation responsable POS
```
threshold_type: 'percentage', threshold_value: 10
```

**Écart de caisse** : `caisse.declare_ecart` > 5 000 XAF → validation directeur
```
threshold_type: 'amount', threshold_value: 5000
```

**Demande d'achat** : `purchasing.request.create` > 200 000 XAF → validation responsable achats
```
threshold_type: 'amount', threshold_value: 200000
```

### 4.8 UI

**Écran de configuration** (`/establishment/settings/validation-thresholds`) :
- Liste des seuils configurés
- Bouton "Ajouter un seuil"
- Formulaire : permission → type → valeur → condition → actif
- Seul un rôle avec `validation_threshold.manage` peut modifier

**Écran de validation** (`/establishment/validations/pending`) :
- Liste des demandes en attente (status = pending)
- Filtres : permission, demandeur, date
- Pour chaque demande : contexte (montant, département...), lien vers l'action en cause
- Actions : Approuver / Refuser (avec motif obligatoire pour refus)
- Le validateur voit UNIQUEMENT les demandes où il est le validateur applicable

---

## 5. Conséquences

**Ce qui change** :
- Toute permission sensible peut être soumise à un seuil sans modification du code
- L'administrateur configure les seuils comme toute autre configuration (A8)
- Le dépassement d'un seuil ne bloque plus l'action — elle attend une approbation (A9)
- Le validateur ne peut jamais s'auto-valider (A10)

**Ce qui est résolu** :
- P-É5 : le mécanisme de seuil est relié aux permissions sensibles

**Dette assumée** :
- Les permissions sensibles sans seuil explicite restent accessibles sans validation — le premier établissement à vouloir un seuil doit le déclarer explicitement
- La gestion des validateurs multiples (circuit à deux niveaux) n'est pas couverte par ce design V1 — une future extension peut ajouter `level` sur `validation_requests`

---

## 6. Documents liés

- [permissions.md §6](../02-architecture/permissions.md#6-seuils-de-validation-managériale) — Règles A8, A9, A10
- [ADR-0033](../decisions/0033-tenant-global-scopes.md) — `BelongsToEstablishment` pour les nouveaux modèles
- [M41 — Notifications](../01-metier/modules/M41-notifications.md) — canal de notification pour le validateur
