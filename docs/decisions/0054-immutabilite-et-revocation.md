# ADR-0054 — Immuabilité des versions de document

- **Statut** : Proposé — Chantier 6, Lot 0
- **Date** : 19 août 2026
- **Décideurs** : ingénierie (technique, traduction de M39-10 et M39-13)
- **Fonde** : [P8](../00-vision/principes-directeurs.md#p8--rien-ne-disparaît), [M39-10](../01-metier/modules/M39-gestion-documentaire.md), [M39-11](../01-metier/modules/M39-gestion-documentaire.md), [M39-13](../01-metier/modules/M39-gestion-documentaire.md), [D-068](../00-vision/journal-decisions.md#d-068--les-documents-stockés-par-m39-sont-gardés-indéfiniment-sans-purge-automatique)
- **Périmètre** : `hotel-erp-api/database/migrations/*_create_document_versions_table.php`, `hotel-erp-api/database/migrations/*_revoke_update_delete_on_document_versions.php`

---

## 1. Contexte

M39-10 et M39-13 imposent qu'un document déposé **n'est jamais modifié**. Une correction produit une nouvelle version, l'ancienne est conservée. L'invariant doit être **garanti par la base** (pas seulement par du code applicatif), conformément au principe « une règle vit dans une unité testable sans interface et sans réseau » (AGENTS.md règle 6) et à la pratique déjà appliquée pour `audit_logs` (cf. exploration du 19 août 2026 : `REVOKE UPDATE, DELETE ON audit_logs FROM app_user`).

M39-1 (rattachement à une entité) impose que le contenu de la version **ne change jamais**, mais les métadonnées de la ligne `documents` (statut, `current_version_id`, `is_anonymised`, etc.) peuvent évoluer — c'est le méta-enregistrement, pas le contenu.

## 2. Options considérées

### Option A — Trigger `BEFORE UPDATE` qui lève une exception

Un trigger PL/pgSQL qui intercepte toute tentative de modification et lève une exception `IMMUTABLE_DOCUMENT_VERSION`.

- **Pour** : simple à écrire, lisible dans la migration, fonctionne avec n'importe quel client (PHP, psql, psqlAdmin).
- **Contre** : nécessite `SUPERUSER` pour créer le trigger — l'utilisateur `app_user` créé par les migrations standards n'a pas ce droit. Il faudrait soit élever temporairement les privilèges dans la migration, soit faire la création depuis le rôle postgres — complique le bootstrap.

### Option B — `REVOKE UPDATE, DELETE` sur la table pour le rôle applicatif (retenue)

Même pattern que `audit_logs` : la migration fait `REVOKE UPDATE, DELETE ON document_versions FROM app_user`. Toute tentative applicative échoue avec une erreur PostgreSQL `permission denied`.

- **Pour** : alignement parfait avec le patron existant (`audit_logs`) ; aucun trigger, donc aucune logique à dériver ; le rôle `app_user` est déjà celui utilisé par le bootstrap, donc aucun privilège à élever.
- **Contre** : moins parlant qu'un trigger (le message d'erreur est générique). Mitigé par l'ORM qui traduit en `DocumentVersionImmutableException` côté Laravel (voir §3.3).

### Option C — Append-only logique (colonne `updated_at` absente, code applicatif seul)

Aucun mécanisme au niveau DB, seulement une convention applicative : aucun service ne fait `UPDATE document_versions`, seulement `INSERT`. Plus aucune migration spéciale.

- **Pour** : le plus simple en surface.
- **Contre** : **pas une garantie** — un script de maintenance, un futur dev, un psql Admin peuvent casser l'invariant. Une règle non vérifiée mécaniquement redevient une intention en quelques semaines.

**Écartée.**

## 3. Décision

### 3.1 Table `document_versions` en mode append-only

La migration `create_document_versions_table` inclut immédiatement après la création :

```sql
REVOKE UPDATE, DELETE ON document_versions FROM app_user;
```

Les colonnes de la table :

| Colonne | Type | Notes |
|---|---|---|
| `id` | UUID PK | UUIDv7 (cf. ADR-0003) |
| `document_id` | UUID NOT NULL FK → `documents.id` | ON DELETE RESTRICT — la suppression d'un document est interdite au niveau DB |
| `version_number` | INTEGER NOT NULL | 1-indexed, monotone par document |
| `storage_key` | TEXT NOT NULL UNIQUE | Chemin S3 (`documents/{est}/{doc}/{ver}/{filename}`) |
| `checksum_sha256` | CHAR(64) NOT NULL | SHA-256 hex du blob **avant** chiffrement |
| `mime_type` | TEXT NOT NULL | RFC 6838 |
| `size_bytes` | BIGINT NOT NULL | Taille du blob original |
| `encryption_key_id` | TEXT NULL | Réservé pour envelope encryption future ; NULL = SSE-S3 seul |
| `is_encrypted` | BOOLEAN NOT NULL | TRUE si la colonne PII est chiffrée (cast `encrypted`) |
| `is_anonymised` | BOOLEAN NOT NULL DEFAULT FALSE | Posé par `AnonymiseDocumentAction` (cf. ADR-0052) |
| `created_by` | UUID NOT NULL | FK → `users.id` |
| `created_at` | TIMESTAMPTZ NOT NULL | **Pas de `updated_at`, pas de `deleted_at`** |

Contraintes :

- `UNIQUE (document_id, version_number)` — pas de doublon de version pour un document.
- `CHECK (version_number > 0)` — pas de version 0.
- `CHECK (size_bytes >= 0)` — pas de taille négative.

### 3.2 Trigger de defense-in-depth (complément au REVOKE)

Pour qu'un `psql` connecté en `app_user` voie une erreur lisible plutôt qu'un `permission denied` muet, un trigger `BEFORE UPDATE OR DELETE ON document_versions` est ajouté. **Ce trigger appartient au rôle postgres**, créé lors d'une migration séparée `add_document_version_immutability_trigger.php` exécutée par le bootstrap postgres (et non par `app_user`).

```sql
CREATE OR REPLACE FUNCTION document_version_immutable() RETURNS trigger AS $$
BEGIN
  RAISE EXCEPTION 'document_versions is append-only (operation %) — D-068', TG
    USING ERRCODE = 'insufficient_privilege';
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER document_version_immutability
BEFORE UPDATE OR DELETE ON document_versions
FOR EACH ROW EXECUTE FUNCTION document_version_immutable();
```

**Pourquoi les deux** (REVOKE + trigger) : le REVOKE protège contre le code applicatif (le cas majoritaire), le trigger protège contre tout client SQL qui se connecterait avec un rôle de moindre privilège mais pourrait quand même tenter l'opération — defense-in-depth.

### 3.3 Traduction côté Laravel

Une exception PHP `App\Domain\Document\Exceptions\DocumentVersionImmutableException` est levée par le modèle Eloquent `DocumentVersion` quand l'ORM détecte l'erreur PostgreSQL. Une couche de traduction dans `DatabaseBaseService::translate()` mappe le code SQLSTATE `42501` (insufficient_privilege) à cette exception.

### 3.4 Table `documents` — append-only partiel

La table `documents` (méta-enregistrement, **pas** le contenu) **n'est pas** en REVOKE UPDATE/DELETE. Ses colonnes évoluent légitimement :

| Colonne | Évolue ? |
|---|---|
| `current_version_id` | Oui — pointe vers la dernière version créée |
| `is_anonymised`, `anonymised_at`, `anonymisation_reason` | Oui — posés par `AnonymiseDocumentAction` |
| `status` | Oui — `active` → `archived` (jamais supprimé) |
| `retention_until` | Oui — informatif, jamais lu par du code (cf. ADR-0052) |

La contrainte `ON DELETE RESTRICT` sur `document_versions.document_id` empêche toute suppression de la ligne parente `documents`. La cohérence de la chaîne est garantie par la base.

### 3.5 Pas de séquenceur documentaire M39

M39 n'utilise pas `DocumentSequence` ni `NextDocumentNumberAction`. Les documents sont identifiés par UUID, pas par un numéro séquentiel. **TYPE_REGISTRATION_CARD reste utilisé par M14** pour numéroter les fiches individuelles de police — mais les fiches ne sont pas stockées par M39 (cf. D-069 et fiche M39 §Données).

Si un jour une catégorie a besoin d'un numéro visible (ex. « Bon de commande n° BC-2026-0001 »), elle utilise **le séquenceur de M6 via son module producteur** (M33 pour les bons de commande). M39 n'introduit pas son propre séquenceur — c'est cohérent avec le principe « un même mécanisme partagé, jamais dupliqué ».

### 3.6 Pas de `Document` immutable global

À la différence de `document_versions`, `documents` autorise `UPDATE` et `DELETE` (avec `RESTRICT` sur les versions). Le seul `DELETE` légitime est **la suppression complète d'un document par un administrateur autorisé** — couverte par `DeleteDocumentAction`, action rare et journalisée, distincte de l'anonymisation. Par défaut, aucun écran ne propose cette action.

## 4. Conséquences

### Positives

- L'invariant « un document ne se modifie pas » est garanti au niveau DB — aucune façon de le casser par erreur applicative.
- Le pattern `audit_logs` est réutilisé tel quel : un développeur qui connaît l'un connaît l'autre.
- Les métadonnées de `documents` restent mutables (sinon l'anonymisation et le changement de version courante seraient impossibles), tout le est le contenu strictement immuable.

### Négatives / dette assumée

- La migration `add_document_version_immutability_trigger.php` doit être exécutée par le rôle postgres — dépendance au bootstrap existant (cf. migrations 2026_07_14_150000_force_rls_on_12_tables.php qui fait déjà `SET LOCAL row_security = ...` depuis le rôle postgres). Si le bootstrap change, cette migration doit être revue. À noter dans la documentation d'infra (chantier 18, ADR-0047).
- Aucune façon de corriger un blob corrompu sans passer par l'ajout d'une nouvelle version — c'est l'objectif. Mais cela signifie qu'un blob chiffré avec une clé compromise n'est **pas ré-encryptable**. Acceptable au regard de ADR-0051 §4 (SSE-S3 + cast `encrypted` couvrent la menace).

## 5. Indépendance

| Chantier | Collision ? |
|---|---|
| Chantier 5 | ❌ |
| Chantier 7 | ❌ |
| Chantier 18 (infra) | Convergence mineure — le bootstrap postgres est documenté dans ADR-0047. Aucun changement de bootstrap nécessaire pour cette ADR ; la migration du trigger est exécutée dans le même flux que les autres migrations du bootstrap. |

## 6. Validation

| Test | Vérifie |
|---|---|
| `DocumentVersionImmutabilityTest::update_throws` | `DocumentVersion::find($id)->update([...])` lève `DocumentVersionImmutableException` |
| `DocumentVersionImmutabilityTest::delete_throws` | `DocumentVersion::find($id)->delete()` lève `DocumentVersionImmutableException` |
| `DocumentVersionImmutabilityTest::raw_sql_update_throws` | Un `DB::update('UPDATE document_versions SET ...')` lève l'exception |
| `DocumentVersionImmutabilityTest::append_works` | L'insertion d'une nouvelle version (numéro N+1) réussit ; la N-1 reste |
| `DocumentDeletionRestrictedTest::cannot_delete_document_with_versions` | La suppression d'un document qui a des versions lève une erreur PG (FK RESTRICT) |