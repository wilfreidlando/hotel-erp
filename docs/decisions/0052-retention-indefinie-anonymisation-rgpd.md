# ADR-0052 — Rétention indéfinie et anonymisation RGPD

- **Statut** : Proposé — Chantier 6, Lot 0
- **Date** : 19 août 2026
- **Décideurs** : ingénierie (traduction technique de D-068)
- **Fonde** : [P8](../00-vision/principes-directeurs.md#p8--rien-ne-disparaît), [M39-5](../01-metier/modules/M39-gestion-documentaire.md), [M39-6](../01-metier/modules/M39-gestion-documentaire.md), [M39-7](../01-metier/modules/M39-gestion-documentaire.md), [M39-9](../01-metier/modules/M39-gestion-documentaire.md), [D-068](../00-vision/journal-decisions.md#d-068--les-documents-stockés-par-m39-sont-gardés-indéfiniment-sans-purge-automatique), [M4-25](../01-metier/modules/M04-administration-securite.md), [M4-26](../01-metier/modules/M04-administration-securite.md)
- **Périmètre** : `hotel-erp-api/app/Domain/Document/Actions/AnonymiseDocumentAction.php`, `hotel-erp-api/app/Domain/Document/Services/RetentionEvaluator.php` (absent — voir §3.4), `hotel-erp-api/app/Domain/Document/Events/DocumentAnonymised.php`

---

## 1. Contexte

D-068 tranche : les documents stockés par M39 sont gardés **indéfiniment**, sans purge automatique. La colonne `retention_days` existe dans `document_categories` mais n'est jamais utilisée par un moteur automatique.

Trois questions techniques en découlent :

| Question | Cette décision tranche |
|---|---|
| Comment une demande RGPD (M4-25, droit à l'oubli) retire-t-elle l'identification d'un document ? | §3.1 — anonymisation, pas suppression |
| Qui déclenche cette anonymisation et avec quelles gardes ? | §3.2 — action dédiée, motif obligatoire, journalisée |
| La colonne `retention_days` est-elle supprimée du schéma ? | §3.3 — conservée, purement informative, jamais lue par du code |
| Faut-il un `RetentionEvaluator` (cron) ? | §3.4 — non, suppression du moteur et de la table `document_retention_alerts` initialement prévus |

## 2. Options considérées

### Option A — Suppression physique du blob + conservation de la ligne `documents`

Sur demande RGPD, `DELETE FROM storage WHERE document_id = ?` puis conservation d'une ligne factice dans `documents` pour la traçabilité.

- **Pour** : libère l'espace de stockage immédiatement.
- **Contre** : viole [P8](../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) (« rien ne disparaît »). Une suppression physique laisse une ligne qui prétend qu'un document existe mais ne peut plus le montrer — incohérence qui dérouterait toute investigation ultérieure.

### Option B — Anonymisation : remplacement du contenu par `[REDACTÉ]`, conservation de la ligne et de la trace (retenue)

Sur demande RGPD, le contenu du blob est écrasé par un fichier sentinel de 1 Ko contenant la chaîne `[REDACTED — document anonymised on YYYY-MM-DD per RGPD request]`. La ligne `document_versions` est conservée, sa colonne `is_anonymised` passe à `true`, le checksum est recalculé. La trace d'accès (qui a vu le document avant l'anonymisation, qui l'a déposé) est préservée — P8.

- **Pour** : respecte P8 ; le document existe toujours (« il a existé, il a été anonymisé ») ; la trace RGPD est elle-même immuable ; pas de « trou » dans l'historique de l'établissement.
- **Contre** : l'espace n'est pas libéré (1 Ko par version, négligeable) ; l'opération est irréversible — aucune façon de « réouvrir » le document, ce qui est l'objectif.

### Option C — Marquage seul, contenu intact

Une colonne `is_anonymised` passe à `true` sans toucher au blob. À la lecture, le service refuse de servir le contenu.

- **Pour** : trivial à implémenter.
- **Contre** : la donnée PII reste physiquement présente sur S3 — un dump du bucket la révèle. Non conforme RGPD.

**Écartée**.

## 3. Décision

### 3.1 Mécanisme d'anonymisation

L'action `App\Domain\Document\Actions\AnonymiseDocumentAction` :

1. Reçoit un `Document $document` et un motif obligatoire (chaîne non vide, max 500 caractères — validé `AnonymisationReasonRequired`).
2. Pour chaque `DocumentVersion` du document :
   - **Si** le document est dans une catégorie **anonymisable** (`document_categories.is_anonymisable = true`, défaut `true` pour `identity_document`, configurable par catégorie) :
     - calcule un checksum du sentinel `[REDACTED — document anonymised on YYYY-MM-DD per RGPD request #<anonymisation_id>]`,
     - appelle `DocumentStorageService::put($version, $sentinelFile)` (le blob est écrasé),
     - pose `$version->is_anonymised = true`, `$version->checksum_sha256 = <nouveau>`, `$version->mime_type = 'text/plain'`, `$version->size_bytes = <taille du sentinel>`,
     - conserve `$version->storage_key` (le path S3 reste pour la traçabilité — le contenu n'est plus PII).
   - **Si** la catégorie n'est **pas** anonymisable (ex. facture, jugée obligatoire à la conservation comptable par défaut — `is_anonymisable = false`) : l'anonymisation est **refusée** avec `DocumentNotAnonymisableException`, conformément à M4-26 (l'anonymisation n'est exécutée qu'après vérification de l'absence d'obligation légale de conservation).
3. Pose `$document->is_anonymised = true`, `$document->anonymised_at`, `$document->anonymisation_reason`.
5. Émet `DocumentAnonymised` (audité via `ObservesAuditable`).
6. Journalise dans `document_access_logs` une entrée `action = 'anonymised'` avec le motif.

L'opération est **idempotente** : un second appel sur un document déjà anonymisé est un no-op tracé (pas d'erreur, juste un `audit_log` avec `action = 'anonymised_already'`).

### 3.2 Permissions et gardes

L'action exige la permission `establishment.document.anonymise` (marquée `isSensitive` dans le catalogue des permissions). Cette permission n'est attribuable qu'au rôle « Responsable conformité » ou équivalent, défini par établissement.

Aucune auto-anonymisation. L'utilisateur qui demande l'anonymisation ne peut pas être celui qui l'exécute si une validation managériale est configurée (M4-17 transposé).

### 3.3 Colonne `retention_days` — conservée, jamais lue

`document_categories.retention_days` reste une colonne du schéma. Elle peut être saisie par l'administrateur de l'établissement comme **mémo interne pour le DPO**. Aucun code ne la lit : aucun cron, aucune action, aucune politique. Une analyse statique (`tests/Architecture/RetentionDaysNeverReadTest.php`) garantit qu'aucun fichier hors `database/migrations/*` et `database/seeders/*` ne référence `retention_days`. Si la colonne est référencée ailleurs, le test échoue.

### 3.4 Pas de `RetentionEvaluator`, pas de table `document_retention_alerts`

Initialement le Chantier 6 prévoyait un `DocumentRetentionEvaluator` (cron quotidien) et une table `document_retention_alerts`. D-068 les supprime :

- **Pas de `RetentionEvaluator`** — aucune évaluation quotidienne n'a de raison d'être sans moteur de purge.
- **Pas de table `document_retention_alerts`** — aucune alerte à émettre. Si une obligation légale future impose une durée finie (ex. conservation des pièces d'identité plafonnée), une décision D-NNN séparée réintroduira la table et le moteur — au moment où la contrainte existe, pas avant.

### 3.5 Pas de job de vérification d'intégrité périodique

Aucune vérification planifiée du checksum. La vérification a lieu **uniquement à la lecture** (cf. ADR-0051 §3.5). Une corruption silencieuse du blob est détectée au prochain download. Acceptable au regard de la redondance S3 et de la complexité évitée.

## 4. Conséquences

### Positives

- Une seule façon de retirer l'identification d'un document (anonymisation tracée), quel que soit le canal — interface web, API, batch RGPD. Pas de divergence possible entre les chemins.
- Le test d'architecture `RetentionDaysNeverReadTest` rend la décision **vérifiable par la machine** — un futur chantier qui réintroduirait subrepticement un moteur de rétention casserait le test au rouge.
- Aucune dépendance à un scheduler (Laravel scheduler, cron Kubernetes, etc.) — réduit la surface d'exploitation.

### Négatives / dette assumée

- L'espace de stockage n'est jamais libéré par M39 (seul le quota M7, en cours de chantier 7, pourrait déclencher une action externe — mais hors périmètre).
- Le format du sentinel `[REDACTED — …]` est en anglais. Un document anonymisé destiné à un établissement francophone portera un texte anglais. Acceptable (le DPO et l'audit comprennent l'anglais) mais à reconsidérer si la loi locale exige la langue du pays. À acter dans une D-NNN si le juriste le demande.
- La décision D-068 est **non négociable** sauf évolution réglementaire. Toute réintroduction d'un moteur de rétention devra passer par une décision D-NNN et modifier cette ADR-0052.

## 5. Indépendance

| Chantier | Collision ? |
|---|---|
| Chantier 5 | ❌ |
| Chantier 7 | ❌ (le quota est lu mais non bloquant, voir ADR-0051) |
| Chantier M4 (RGPD) | **Convergence** — `AnonymiseDocumentAction` est appelée par le flux RGPD de M4 quand il est construit. Aucun code M4 n'est touché par cette décision ; le point d'intégration est documenté pour le chantier M4 futur. |

## 6. Validation

| Test | Vérifie |
|---|---|
| `AnonymiseDocumentActionTest::anonymises_identity_document` | Le blob est remplacé, `is_anonymised = true`, trace créée |
| `AnonymiseDocumentActionTest::refuses_non_anonymisable_category` | Une `invoice` (par défaut `is_anonymisable = false`) lève `DocumentNotAnonymisableException` |
| `AnonymiseDocumentActionTest::reason_required` | Motif vide → exception ; motif > 500 caractères → exception |
| `AnonymiseDocumentActionTest::idempotent_second_call` | Deuxième appel = no-op tracé, pas d'erreur |
| `RetentionDaysNeverReadTest` | Aucun fichier hors migrations/seeders ne référence `retention_days` |