# ADR-0044 — Publication d'un tarif conditionnée par les politiques d'annulation et de garantie

> **Statut** : Acté · **Date** : 17 août 2026
> **Décideurs** : porteur produit (session « Outillage complet de l'ordre P1 »)
> **Fonde** : [P1-6 niveau Établissement](../../01-metier/niveau-etablissement/processus.md#p1--mise-en-exploitation-dun-établissement), specs V1 M6 (confirmé), [M8-tarification](../../01-metier/modules/M08-tarification.md) (à vérifier)
> **Périmètre** : `hotel-erp-api` (migration `rate_plans`, actions `CreateRatePlanAction`, `UpdateRatePlanAction`)

---

## 1. Contexte

Le processus P1 étape 6 est sans ambiguïté :

> *« ⚠ un tarif ne se publie pas sans politique d'annulation ET politique de garantie rattachées »*

— [`niveau-etablissement/processus.md`](../../01-metier/niveau-etablissement/processus.md#p1--mise-en-exploitation-dun-établissement)

L'audit M1 du 17 août 2026 a établi que cette règle n'est pas codée : `rate_plans` ne porte aucune colonne `cancellation_policy_id` ni `guarantee_policy_id` ; `RatePlanController::store` valide uniquement les champs du plan ; `CreateRatePlanAction` ne contient aucune garde. Conséquence concrète : un établissement peut publier un tarif sans politique d'annulation, et la première annulation client se retrouve **sans règle applicable**.

Cette dépendance est l'une des trois dépendances dures du processus P1 (les deux autres — structure avant chambres, devise+taxes avant exploitation — sont traitées dans [ADR-0043](./0043-m1-p1-order-tooling.md)).

---

## 2. Options considérées

### Option A — Colonnes FK NOT NULL sur `rate_plans`

```sql
ALTER TABLE rate_plans
  ADD COLUMN cancellation_policy_id BIGINT NOT NULL REFERENCES cancellation_policies(id),
  ADD COLUMN guarantee_policy_id     BIGINT NOT NULL REFERENCES guarantee_policies(id);
```

Migration simple, garde backend simple (`WHERE cancellation_policy_id IS NULL OR guarantee_policy_id IS NULL` à la publication), UI triviale (deux `<Select>` obligatoires dans le formulaire de tarif).

**Limite** : ne gère pas les politiques multiples par tarif (no-show, modification, children, pets). Si demain le métier exige qu'un tarif porte trois politiques, la migration devra être revue.

### Option B — Table pivot `rate_plan_policies`

```sql
CREATE TABLE rate_plan_policies (
  rate_plan_id BIGINT NOT NULL REFERENCES rate_plans(id) ON DELETE CASCADE,
  policy_id BIGINT NOT NULL REFERENCES cancellation_policies(id),  -- ou guarantee_policies
  policy_type VARCHAR(32) NOT NULL,  -- cancellation | guarantee | no_show | ...
  is_required BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (rate_plan_id, policy_id)
);
```

Plus souple — accepte N politiques par tarif. Permet de gérer no-show, modification, children, pets au-delà des deux obligatoires.

**Coût** : migration plus lourde, modèle Eloquent supplémentaire, validateur plus complexe (il faut garantir que **au moins une** `cancellation` et **au moins une** `guarantee` sont marquées `is_required`).

### Option C — Champ JSON `required_policies` (jsonb)

```sql
ALTER TABLE rate_plans ADD COLUMN required_policies JSONB;
```

Le plus rapide à poser. **Le moins typé** — impossible de garantir par contrainte DB qu'une politique référencée existe, impossible de requêter pour vérifier « un tarif sans annulation » sans parser le JSON.

**Écarté.** La règle argent ([AGENTS.md](../../AGENTS.md), P7) exige une intégrité référentielle forte sur les données qui conditionnent l'argent — un JSON libre est incompatible.

---

## 3. Décision

**Option A** — colonnes FK NOT NULL sur `rate_plans`.

**Justification du choix** : la règle P1-6 est explicite sur **deux** politiques (annulation et garantie). Élargir aux autres types de politiques (no-show, modification, children, pets) est un chantier séparé, qui peut s'appuyer sur la même table pivot si le besoin émerge. Poser une table pivot maintenant serait un investissement sur un besoin non formulé.

### 3.1 Schéma

Migration `2026_08_17_000003_add_policies_to_rate_plans.php` :

```php
Schema::table('rate_plans', function (Blueprint $table) {
    $table->foreignId('cancellation_policy_id')
        ->nullable()  // nullable pendant la transition, NOT NULL après migration des données
        ->constrained('cancellation_policies')
        ->cascadeOnUpdate()
        ->restrictOnDelete();

    $table->foreignId('guarantee_policy_id')
        ->nullable()
        ->constrained('guarantee_policies')
        ->cascadeOnUpdate()
        ->restrictOnDelete();
});
```

**Transition des données** : la migration inclut un `down()` réversible et un script de données qui pose les deux FK à partir des politiques existantes de l'établissement si elles existent (sinon `null`). Le passage à `NOT NULL` se fait dans une seconde migration après vérification qu'aucun tarif actif n'est orphelin — **trancher cette transition avec un fiscaliste/comptable avant de la poser** ([AGENTS.md](../../AGENTS.md), règle 2 : « ne pas trancher une règle métier par déduction »).

### 3.2 Garde backend

```php
// app/Domain/Rate/Actions/PublishRatePlanAction.php
final class PublishRatePlanAction
{
    public function execute(int $ratePlanId): RatePlan
    {
        $plan = RatePlan::findOrFail($ratePlanId);

        if ($plan->cancellation_policy_id === null || $plan->guarantee_policy_id === null) {
            throw new RatePlanMissingPoliciesException(
                "Le tarif {$plan->code} ne peut pas être publié sans politique d'annulation ET de garantie."
            );
        }

        if (! $plan->is_published) {
            $plan->is_published = true;
            $plan->published_at = now();
            $plan->save();
            event(new RatePlanPublished($plan));
        }

        return $plan;
    }
}
```

`CreateRatePlanAction` est alignée : si la requête de création inclut `is_published = true`, la même garde s'applique. `UpdateRatePlanAction` refuse la transition vers `is_published = true` sans les deux FK.

### 3.3 UI

Le formulaire `RatePlanSheet` (front, dans `apps/app/src/features/pricing/`) ajoute deux `<Select>` obligatoires en en-tête, populés par les politiques d'annulation et de garantie **actives** de l'établissement :

```tsx
<Select
  label="Politique d'annulation"
  value={form.cancellation_policy_id}
  options={cancellationPolicies.filter(p => p.is_active).map(p => ({
    value: p.id,
    label: p.name,
  }))}
  required
  error={errors.cancellation_policy_id}
/>
```

Si les deux politiques ne sont pas configurées, l'écran affiche un état vide explicite :

> *« Pour publier un tarif, l'établissement doit disposer d'au moins une politique d'annulation et une politique de garantie actives. Configurez-les dans l'écran Politiques de séjour, puis revenez ici. »*

— conforme à `ui-ux.md §2` (état vide = pourquoi vide + quelle action suivante).

### 3.4 Tests Pest

| Test | Vérifie |
|---|---|
| `RatePlanRequiresPoliciesTest::cannot_publish_without_cancellation` | `PublishRatePlanAction` lève `RatePlanMissingPoliciesException` si `cancellation_policy_id` est null |
| `RatePlanRequiresPoliciesTest::cannot_publish_without_guarantee` | idem pour `guarantee_policy_id` |
| `RatePlanRequiresPoliciesTest::can_publish_with_both` | publication réussie si les deux FK sont posées |
| `RatePlanRequiresPoliciesTest::cannot_create_published_without_policies` | `CreateRatePlanAction` refuse une création avec `is_published = true` sans les deux FK |

---

## 4. Conséquences

### Positives

- Une règle argent est garantie par construction : aucun tarif publié sans politique d'annulation ni de garantie. La première annulation client trouve toujours une règle applicable.
- Le bridge avec P1 étape 5 (politiques de séjour) devient visible dans l'UI : la configuration des politiques précède naturellement la publication des tarifs.

### Négatives / dette assumées

- La transition `nullable → NOT NULL` exige une migration de données. Tant qu'elle n'est pas faite, un tarif peut exister en base sans politiques. **À trancher et exécuter après ce lot** (voir §3.1).
- Pas de garde sur les **politiques multiples** (no-show, modification, children, pets). Si le métier évolue vers « un tarif porte trois politiques », table pivot ou nouvelles colonnes — chantier séparé.
- `PublishRatePlanAction` est une nouvelle action, distincte de `CreateRatePlanAction`. Si le code appelant (UI ou API) continue d'utiliser directement `RatePlan::create([...is_published => true])`, la garde est contournée. À recenser et migrer dans le même lot.

### Indépendance

- ❌ Aucun fichier commun avec le chantier 15.
- ❌ Aucun chevauchement avec `ADR-0043` sauf la dépendance logique (`CreateRatePlanAction` est alignée sur la même garde que `PublishRatePlanAction` — code dans le même PR pour éviter une incohérence transitoire).
- ❌ Aucun chevauchement avec le plan fondation portail groupe.

---

## 5. Validation

- `RatePlanRequiresPoliciesTest` (4 cas) — vert.
- Parcours navigateur (Playwright) : créer un tarif avec seulement une politique d'annulation → tentative de publication → erreur en langage métier (« Pour publier ce tarif, indiquez une politique de garantie. ») ; ajouter la politique → publication effective.
- Documentation mise à jour : `M06-configuration.md` (section « Publication d'un tarif »), `M08-tarification.md` si la fiche existe, `M01-etablissements.md` (référence à P1-6 outillé).
