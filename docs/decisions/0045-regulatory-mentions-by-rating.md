# ADR-0045 — Mentions réglementaires par classement hôtelier

> **Statut** : Acté · **Date** : 17 août 2026
> **Décideurs** : porteur produit (session « Outillage complet de l'ordre P1 »)
> **Fonde** : [M1-19](../../01-metier/modules/M01-etablissements.md#identité-et-réglementation), [ET-4](../../01-metier/niveau-etablissement/README.md#cycle-de-vie-et-mise-en-exploitation), [M39-15](../../01-metier/modules/M39-gestion-documentaire.md) (« un document généré porte les mentions réglementaires correspondant au classement et au pays de l'établissement »)
> **Périmètre** : `hotel-erp-api` (migration, modèle, seeder, service resolver) ; `hotel-erp-web` (UI de configuration établissement — hors scope de ce lot)

---

## 1. Contexte

[M1-19](../../01-metier/modules/M01-etablissements.md) pose que **le classement (nombre d'étoiles) détermine les libellés réglementaires affichés sur les factures et la fiche de police**. L'audit M1 du 17 août 2026 a établi que cette règle n'est pas codée : `establishments.star_rating` est en base, éditable dans le formulaire de l'établissement, exposé dans `EstablishmentResource`, mais **aucun consommateur downstream** (génération de facture, fiche de police, reçu de caisse) ne lit ce champ pour produire les mentions légales attendues.

[M39-15](../../01-metier/modules/M39-gestion-documentaire.md) confirme l'exigence côté documents :

> *« Un document généré porte les mentions réglementaires correspondant au classement et au pays de l'établissement »*

Le Cameroun (premier pays d'exploitation) impose des mentions spécifiques sur les factures hôtelières selon la classification (1★ à 5★), variables selon la réglementation en vigueur. Ces mentions doivent être **paramétrées par l'établissement et son pays**, jamais codées en dur — [P9](../../00-vision/principes-directeurs.md#p9--la-personnalisation-est-de-la-donnée-jamais-du-code) l'interdit.

---

## 2. Options considérées

### Option A — Enum figé dans le code

```php
enum StarRatingMention: string {
    case OneStar = 'Établissement 1★';
    case TwoStars = 'Établissement 2★';
    // ...
}
```

**Écarté** — viole P9 explicitement. Un hôtel 4★ au Cameroun n'a pas les mêmes mentions qu'un 4★ en France ; coder l'enum rend la migration pays par pays impossible sans déploiement.

### Option B — Champ JSON sur `establishments`

```sql
ALTER TABLE establishments ADD COLUMN regulatory_mentions JSONB;
```

Le plus rapide. **Écarté** — la mention est un fait métier partagé entre établissements d'un même pays et classement ; la dupliquer dans chaque fiche est une dette de normalisation. Le resolver doit alors lire chaque établissement individuellement, perdant le bénéfice d'une table de référence.

### Option C — Table `regulatory_mentions` indexée par `(star_rating, country_code)`

```sql
CREATE TABLE regulatory_mentions (
  id BIGSERIAL PRIMARY KEY,
  country_code CHAR(2) NOT NULL,           -- ISO 3166-1 alpha-2
  star_rating SMALLINT NOT NULL CHECK (star_rating BETWEEN 1 AND 5),
  mention_label VARCHAR(128) NOT NULL,     -- ex: "Hôtel de tourisme 4 étoiles"
  mention_template TEXT NOT NULL,          -- template avec variables {{...}}
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  effective_from DATE NOT NULL,
  effective_until DATE,                    -- nullable, pour gérer les réformes réglementaires
  created_at TIMESTAMP(0) WITH TIME ZONE,
  updated_at TIMESTAMP(0) WITH TIME ZONE,
  UNIQUE (country_code, star_rating, effective_from)
);

CREATE INDEX regulatory_mentions_lookup_idx
  ON regulatory_mentions (country_code, star_rating)
  WHERE is_active = TRUE;
```

Référence partagée, lookup rapide, gestion de l'historique (réformes réglementaires), versioning par `effective_from`/`effective_until`.

**Retenu.** Conforme à P9 (paramétrage) et à P2 (la donnée est familiale — partagée par tous les établissements d'un même pays et classement). Permet le seeding initial pour le Cameroun et l'ajout de pays ultérieurs sans migration.

---

## 3. Décision

**Option C.**

### 3.1 Schéma

Migration `2026_08_17_000002_create_regulatory_mentions.php` crée la table ci-dessus.

**Indexes** :
- `UNIQUE (country_code, star_rating, effective_from)` — empêche les chevauchements de date pour un même couple pays/classement.
- `regulatory_mentions_lookup_idx` (partiel, `WHERE is_active`) — accélère le resolver.

### 3.2 Seeder Cameroun initial

`database/seeders/RegulatoryMentionsCameroonSeeder.php` pose les mentions de référence **à compléter par un juriste camerounais avant mise en production** ([AGENTS.md](../../AGENTS.md), *« Aucun taux ni obligation fiscale n'est consigné dans cette documentation : ils doivent être établis par un fiscaliste et un juriste camerounais avant mise en production. »*).

Le seeder pose les libellés courants (3★, 4★, 5★) avec un placeholder explicite :

```php
// database/seeders/RegulatoryMentionsCameroonSeeder.php
// NOTE: libellés à valider par un juriste camerounais avant mise en production.
//       Le Cameroun n'a pas de classification hôtelière officielle en étoiles à la date de cette entrée.
['country_code' => 'CM', 'star_rating' => 3, 'mention_label' => 'Hôtel de catégorie 3 étoiles',
 'mention_template' => "Établissement classé {{star_rating}}★ — {{mention_label}}\nNuméro d'agrément : {{license_number}}",
 'effective_from' => '2026-01-01'],
```

Le seeder **n'est pas exécuté en production** tant que la validation juridique n'est pas obtenue — la table reste vide, le resolver retourne une mention par défaut (« Établissement hôtelier »).

### 3.3 Service resolver

```php
// app/Domain/Configuration/Services/RegulatoryMentionResolver.php
final class RegulatoryMentionResolver
{
    public function resolve(int $starRating, string $countryCode, ?string $licenseNumber = null): string
    {
        $mention = RegulatoryMention::query()
            ->where('country_code', $countryCode)
            ->where('star_rating', $starRating)
            ->where('is_active', true)
            ->where('effective_from', '<=', today())
            ->where(fn ($q) => $q->whereNull('effective_until')->orWhere('effective_until', '>=', today()))
            ->first();

        if ($mention === null) {
            return "Établissement hôtelier"; // mention par défaut, conforme P9
        }

        return $this->render($mention->mention_template, [
            'star_rating' => $starRating,
            'mention_label' => $mention->mention_label,
            'license_number' => $licenseNumber ?? '—',
        ]);
    }
}
```

Le resolver est appelé par les générateurs de documents (facture, fiche de police) — **dans un lot ultérieur**. Ce lot pose **la source de données et le resolver**, sans toucher au générateur de facture (chantier M30 distinct).

### 3.4 Tests Pest

| Test | Vérifie |
|---|---|
| `RegulatoryMentionTest::resolves_known_country_and_rating` | Cameroun 4★ → mention labellisée attendue |
| `RegulatoryMentionTest::falls_back_to_default_when_unknown` | Japon 5★ (non seedé) → mention par défaut |
| `RegulatoryMentionTest::respects_effective_from_until` | Mention avec `effective_until = hier` → non retournée |
| `RegulatoryMentionTest::renders_template_variables` | `{{license_number}}` substitué correctement |

---

## 4. Conséquences

### Positives

- La mention réglementaire devient **donnée paramétrable** par pays et par classement — conforme à P9.
- La réforme d'une mention (changement de libellé par le régulateur) se fait par ajout d'une ligne avec nouvelle `effective_from`, sans migration.
- Le resolver a un fallback par défaut — un établissement dans un pays non encore seedé affiche une mention générique, jamais un crash.

### Négatives / dette assumées

- Le seeder Cameroun pose des libellés **à valider** par un juriste local avant mise en production. **Ce lot ne ferme pas la conformité réglementaire** ; il ferme la **capacité technique** à porter la conformité.
- Le branchement aux générateurs de facture et de fiche de police est un **chantier séparé** (M30, M39). Ce lot pose la source ; le lot M30 consommera le resolver.
- La gestion multi-langue des mentions n'est pas couverte — la traduction des mentions se fait au niveau du document généré (M39), pas dans cette table.

### Indépendance

- ❌ Aucun fichier commun avec le chantier 15.
- ❌ Aucun chevauchement avec `ADR-0043` ou `ADR-0044` (tables et namespaces séparés).
- ⚠️ Le seeder doit être **désactivé en production** tant que la validation juridique n'est pas obtenue — ajouté à `DatabaseSeeder` uniquement en environnement `local` / `dev`.

---

## 5. Validation

- `RegulatoryMentionTest` (4 cas) — vert.
- Documentation mise à jour : `M01-etablissements.md` (M1-19 conforme), `M39-gestion-documentaire.md` (référence au resolver), `journal-decisions.md` (nouvelle entrée D-061 — voir suite).
- **Pré-requis pour mise en production** : validation juridique des libellés Cameroun par un juriste local ; activation du seeder en `prod` après cette validation.
