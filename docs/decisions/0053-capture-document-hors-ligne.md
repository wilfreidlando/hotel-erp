# ADR-0053 — Capture de documents hors-ligne

- **Statut** : Proposé — Chantier 6, Lot 0 (design uniquement, implémentation au Lot 6)
- **Date** : 19 août 2026
- **Décideurs** : ingénierie (design seul, l'implémentation attend la clôture du Chantier 5)
- **Fonde** : [O1](../02-architecture/offline-powersync.md#2-les-deux-flux-à-ne-jamais-confondre), [O12](../02-architecture/offline-powersync.md#72-les-documents-capturés-hors-ligne), [O14](../02-architecture/offline-powersync.md#81-la-règle-de-non-régression), [O18](../02-architecture/offline-powersync.md), [M39-17](../01-metier/modules/M39-gestion-documentaire.md), [M39-18](../01-metier/modules/M39-gestion-documentaire.md), [M39-19](../01-metier/modules/M39-gestion-documentaire.md), [ADR-0017](../decisions/0017-powersync-offline-architecture.md), [ADR-0050](../decisions/0050-contrat-remontee-offline.md), [D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé)
- **Périmètre** : `hotel-erp-web/packages/offline/src/schema.ts` (ajout d'une table), `hotel-erp-web/packages/repositories/src/documents/*` (nouveau repository), `hotel-erp-api/app/Http/Controllers/Api/V1/Sync/SyncDocumentsController.php` (nouvelle route de remontée)

---

## 1. Contexte

La réception d'un hôtel peut capturer une pièce d'identité pendant une coupure réseau (M14-1 — vérification d'identité, M39-17 — capture possible hors-ligne). Le document doit :

1. être **conservé localement** sur la tablette pendant toute la durée de la coupure ;
2. être **chiffré au repos** (PII sensible, M39-12) ;
3. relever de la **file d'attente** (O1) — jamais purgé, jamais perdu ;
4. être **déposé** au serveur à la reconnexion, via le canal de remontée (ADR-0050) ;
5. être **détruit** avec le reste des données locales à la révocation du terminal (M39-19).

Le code actuel du dépôt (hors ligne) ne sait rien faire de tel — il n'existe aucune table `documents` dans `packages/offline/src/schema.ts` (cf. exploration du 19 août 2026), aucun repository `PowerSyncDocumentsRepository`, aucune route `POST establishment/sync/documents`. M39 n'a pas le droit d'ouvrir l'écriture locale tant que le circuit de remontée correspondant n'existe pas et n'est pas prouvé (O14, règle de non-régression).

Le Chantier 5 occupe `packages/offline`, `packages/repositories`, `routes/api.establishment.php` (sections Folio/Billing/Sync). L'agent Chantier 5 a accepté l'engagement sur la base que **ces paquets ne sont pas touchés** par les chantiers parallèles tant qu'il n'a pas clos ses lots.

## 2. Options considérées

### Option A — Implémenter maintenant en touchant `packages/offline`

Ajouter la table `documents` et `document_capture_pending` dans `packages/offline/src/schema.ts`, créer `PowerSyncDocumentsRepository`, créer la route de remontée — tout dans le Lot 6 du Chantier 6.

- **Pour** : pas de dépendance inter-chantiers.
- **Contre** : viole la règle de conduite explicite du Chantier 5 (« ne pas toucher à ces paquets »). Risque de conflit de merge sur `schema.ts` (qui est un point chaud — la table `pending_mutations` y est définie et en cours de modification par Chantier 5 Lot 2). Aucune coordination n'a été faite.

**Écartée pour le Lot 0.**

### Option B — Design seul dans Lot 0, implémentation reportée au Lot 6 après clôture Chantier 5 (retenue)

Cette ADR-0053 consigne le design — schéma, contrat de remontée, chiffrement, alertes. Aucune ligne de code n'est écrite dans `packages/offline` ou `packages/repositories`. Au Lot 6, après que Chantier 5 ait clos (au moins les Lots 0 à 3), l'agent Chantier 6 reprend la coordination explicite et implémente.

- **Pour** : respecte la règle de conduite ; le design est écrit, donc l'implémentation est déterministe et non bloquée par une décision à prendre plus tard ; le risque de conflit sur `schema.ts` est nul ; l'ADR est revue comme n'importe quel autre ADR, dans le bon ordre de gouvernance.
- **Contre** : le Lot 6 ne s'ouvre qu'après le Chantier 5 — le décalage peut être de plusieurs jours. Acceptable : la capture hors-ligne n'est pas dans les preuves de clôture du Chantier 6.

### Option C — Extraire un paquet indépendant `packages/document-offline/`

Paquet à part avec son propre `schema.ts`, son propre repository, son propre canal de remontée.

- **Pour** : aucun contact avec `packages/offline`.
- **Contre** : **duplique le pipeline de remontée** (file, drainer, format de réponse, taxonomie de rejet) — la dette que ADR-0050 a précisément proscrite. Deux files locales, deux harnais de remontée, deux jeux de tests.

**Écartée**.

## 3. Décision (design)

### 3.1 Table locale `documents`

Ajout à `packages/offline/src/schema.ts` :

```ts
table({
  name: 'documents',
  columns: [
    { name: 'id', type: column.text },                       // UUIDv7 côté client
    { name: 'category_code', type: column.text },            // 'identity_document' (seule catégorie hors-ligne livrée au Lot 6)
    { name: 'owner_type', type: column.text },               // enum fermé : 'guest' | 'stay'
    { name: 'owner_id', type: column.text },                 // UUID
    { name: 'mime_type', type: column.text },
    { name: 'size_bytes', type: column.integer },
    { name: 'checksum_sha256', type: column.text },          // calculé avant chiffrement
    { name: 'encrypted_blob_b64', type: column.text },       // blob chiffré AES-GCM (cf. §3.6)
    { name: 'encryption_iv_b64', type: column.text },        // IV 12 octets
    { name: 'encryption_salt_b64', type: column.text },      // sel PBKDF2
    { name: 'captured_at', type: column.text },              // ISO 8601
    { name: 'captured_by_user_id', type: column.text },
    { name: 'captured_by_terminal_id', type: column.text },
    { name: 'upload_status', type: column.text },           // 'pending' | 'uploaded' | 'failed'
    { name: 'attempts', type: column.integer },
    { name: 'last_error', type: column.text },
    { name: 'idempotency_key', type: column.text },          // ADR-0049
  ],
})
```

**Seule catégorie concernée** : `identity_document`. Les autres catégories (facture, contrat, etc.) ne sont pas capturées sur le terrain et n'ont pas de raison d'être dans la table locale.

### 3.2 Repository `PowerSyncDocumentsRepository`

Suit le patron existant (`PowerSyncRoomsRepository`, `PowerSyncReservationsRepository`) :

- Lecture : `db.getAll('SELECT * FROM documents WHERE upload_status = ?', 'pending')` puis `ORDER BY captured_at ASC` (O19 — opérations remontées dans l'ordre).
- Écriture : `INSERT INTO documents ...` **avec** `upload_status = 'pending'` dans la même transaction applicative qu'une ligne dans `pending_mutations` (endpoint + méthode + clé d'idempotence + payload JSON `{ document_id, ... }`).
- Tant que la route de remontée n'est pas prouvée (O14), le repository lève `OfflineWriteNotYetSupportedError('documents')` sur toute écriture — comme `PowerSyncPosRepository` et `PowerSyncInventoryRepository` après le Chantier 5 Lot 1.

### 3.3 Route de remontée `POST /establishment/sync/documents`

`routes/api.establishment.php`, groupe `establishment/sync` existant. Le contrôleur `SyncDocumentsController` reçoit un lot (≤ 50 documents par appel) :

- Pour chaque ligne : `idempotency_key` en header (`Idempotency-Key`), corps multipart (`document_id`, `category_code`, `owner_type`, `owner_id`, `mime_type`, `size_bytes`, `checksum_sha256`, `encrypted_blob_b64`, `iv_b64`, `salt_b64`).
- Côté serveur, déchiffre le blob avec la clé du terminal (cf. §3.6), vérifie le checksum, chiffre à nouveau côté serveur (`Laravel encrypted` cast ou SSE-S3), appelle `StoreDocumentAction` (Lot 1 du Chantier 6).
- Réponse : `{ synced, entities: [...], rejected: [{ document_id, reason_code, message }] }` — contrat ADR-0050 §2.3, avec `IDEMPOTENCY_CONFLICT` déjà géré (ADR-0049).

### 3.4 Test de bout en bout (les 5 preuves de `offline-powersync.md §8.4`)

| # | Preuve | Test |
|---|---|---|
| 1 | Écriture produite hors réseau arrive côté serveur après reconnexion | `PortalJourneyTest::sync_documents_round_trip` |
| 2 | Coupure pendant la remontée : ni perte ni doublon | `PortalJourneyTest::sync_documents_idempotency_under_failure` |
| 3 | Rejet métier (catégorie non anonymisable côté serveur) présenté à l'utilisateur | `PortalJourneyTest::sync_documents_rejects_oversized` |
| 4 | Déconnexion longue (plusieurs jours) remonte l'intégralité | `PortalJourneyTest::sync_documents_long_offline_drain` |
| 5 | Compteur d'opérations en attente revient à zéro | Intégré dans `useOfflineState` (Chantier 5 Lot 2) |

### 3.5 Alerte 48 h sans dépôt

Si un terminal connu de l'établissement a des `documents` `upload_status = 'pending'` depuis plus de 48 h, une alerte est émise. Le canal est le même que l'indicateur de synchronisation dégradée (`useOfflineState().degraded = true`) — ajouté dans un lot ultérieur si non couvert par le Chantier 5 Lot 2.

**Aucune purge** : un document capturé localement n'est jamais purgé, conformément à O1.

### 3.6 Chiffrement local AES-GCM

Réutilisation stricte du patron `packages/auth/src/session-store.ts` :

- Algorithme : AES-GCM 256.
- Dérivation de clé : PBKDF2-SHA256, 100 000 itérations.
- Sel : 16 octets aléatoires par document (`crypto.getRandomValues`).
- IV : 12 octets aléatoires par document.
- Source de la clé : `app_secret + establishment_id` (le `app_secret` est un build-time constant, défait l'accès passif par devtools mais ne substitue pas le hardening serveur).
- Format envelope : `v1.{salt,iv,ct}` base64, identique à `session-store.ts`.

La clé est **dérivée à la capture** et **non stockée** — elle est recalculée à chaque lecture (côté client pour vérifications éventuelles, côté serveur pour déchiffrement à la remontée en utilisant l'identifiant d'établissement du JWT).

### 3.7 Révocation du terminal

À la révocation (cf. O11), `PowerSyncDocumentsRepository::destroyLocalData()` supprime **toutes les lignes** `documents` locales, sans condition sur `upload_status`. Si des documents n'ont pas été déposés, ils sont perdus — c'est conforme à [M39-19](../01-metier/modules/M39-gestion-documentaire.md) et à l'esprit d'O12 (le sort des captures locales est lié au sort du terminal).

Cette perte est **visible** : avant `destroyLocalData()`, le contrôleur de révocation appelle `CountUnuploadedDocumentsAction` ; si > 0, l'opérateur voit une confirmation explicite.

## 4. Conséquences

### Positives

- Le design est complet : le Lot 6 du Chantier 6 sera une implémentation mécanique, pas une reconception.
- Aucune dépendance à un provider de chiffrement managé — réutilisation du patron local éprouvé.
- La règle de non-régression O14 est respectée : pas d'écriture locale ouverte avant la preuve de bout en bout.

### Négatives / dette assumée

- Le Lot 6 ne s'ouvre qu'après le Chantier 5. La capture hors-ligne n'est pas dans les preuves de clôture du Chantier 6.
- Le chiffrement local dépend du `app_secret` build-time. Un secret tourné impose une ré-authentification du terminal (mitigé par ADR-0016 sur le flow d'auth session, hors périmètre).
- L'alerte 48 h sans dépôt et la confirmation avant destruction à la révocation sont **designé ici mais pas implémentées** au Lot 6 — deux écrans UI à créer, ce qui justifie le report du Lot 6 lui-même.

## 5. Indépendance

| Chantier | Collision ? |
|---|---|
| Chantier 5 | ❌ **au Lot 0** — aucune écriture. ✅ **au Lot 6** — coordination explicite avant ouverture, agent Chantier 5 clos ou presque |
| Chantier 7 | ❌ |
| Chantier 11 (M41) | Convergence — l'alerte 48 h pourrait passer par M41 (chantier non engagé). Décision future. |

## 6. Validation (au Lot 6)

Les cinq tests de bout en bout listés en §3.4 doivent passer avant que le repository passe de `OfflineWriteNotYetSupportedError` à un comportement d'écriture normal. La migration `LocalOnlyError → write enabled` est **atomique** : un commit qui supprime l'erreur ouvre l'écriture, un commit qui ne le fait pas la garde — pas d'état intermédiaire.