# ADR-0051 — Stockage et chiffrement au repos des documents M39

- **Statut** : Proposé — Chantier 6, Lot 0
- **Date** : 19 août 2026
- **Décideurs** : ingénierie (décision technique, arbitrage métier déjà acté par D-068)
- **Fonde** : [P1](../00-vision/principes-directeurs.md#p1--létablissement-est-le-tenant), [P8](../00-vision/principes-directeurs.md#p8--rien-ne-disparaît), [M39-2](../01-metier/modules/M39-gestion-documentaire.md), [M39-8](../01-metier/modules/M39-gestion-documentaire.md), [M39-12](../01-metier/modules/M39-gestion-documentaire.md), [ADR-0002](../decisions/0002-multi-tenant-isolation.md)
- **Périmètre** : `hotel-erp-api/config/filesystems.php`, `hotel-erp-api/app/Domain/Document/Services/DocumentStorageService.php`, `hotel-erp-api/app/Domain/Document/Actions/StoreDocumentAction.php`, `hotel-erp-api/app/Domain/Document/Actions/RetrieveDocumentAction.php`

---

## 1. Contexte

M39 doit stocker des documents (pièces d'identité scannées, factures émises, photos d'incident, etc.) en garantissant trois choses : (a) l'isolation par établissement — un document de l'établissement A ne doit jamais être lisible par l'établissement B ; (b) la confidentialité des PII — la pièce d'identité d'un client ne doit pas être lisible par quiconque dispose d'un accès au bucket ; (c) la disponibilité — un document archivé doit être récupérable pendant toute la durée de vie de l'établissement (D-068 : indéfiniment).

L'état du code avant cette décision :

| Constat | Détail |
|---|---|
| Bucket déjà réservé | `config/filesystems.php` déclare `s3_documents` (`hotel-erp-documents`, `throw=true, report=true`) — personne ne l'utilise encore |
| Aucun service de stockage abstrait | Seul `Storage::disk('s3')->url($path)` est utilisé (URL non signée, publique si la policy du bucket le permet) — `RoomCategoryPhoto` |
| Aucun usage de signed URL | Aucune route ne signe une URL temporaire pour download — le contrôle d'accès se fait à l'API (cf. §3.4 révisé par décision porteur produit du 19 août 2026) |
| Pas de chiffrement local | Aucune routine de chiffrement applicatif côté upload — `LocalStorage` aurait été trivial à introduire ; le risque est réel |
| Chiffrement PII dispersé | `Guest::$casts['id_document_encrypted'] = 'encrypted'` est le seul précédent du cast Laravel `encrypted` (APP_KEY) |

Le porteur produit tranche explicitement le 19 août 2026 : **aucun document ne doit être stocké localement, tout passe par S3, y compris en développement** (où MinIO local joue le rôle de S3).

## 2. Options considérées

### Option A — Stockage local avec abstraction `Storage::`

Un disque `documents` (driver `local`, chemin `storage/app/private/documents/{establishment_id}/{document_id}/{version_id}`) aurait été le plus rapide à poser, sans dépendance AWS.

- **Pour** : zéro configuration, lisible en console, debuggable trivialement.
- **Contre** : viole la décision explicite du porteur produit ; un document PII sur disque local est un risque RGPD matériel ; la réplication entre environnements n'existe pas ; aucune compatibilité avec la haute disponibilité visée.

**Écartée** par décision directe.

### Option B — S3 avec SSE-S3 + URL stable via API + cast Laravel `encrypted` pour PII (retenue, révisée 19 août 2026)

Bucket S3 (MinIO en local) avec chiffrement côté serveur (SSE-S3, clés gérées par le provider). Toute lecture passe par une **URL S3 stable** retournée par l'API — pas de signature, pas d'expiration. Le contrôle d'accès est exercé à l'appel de l'API (RBAC + RLS) ; l'URL ne porte pas de capability, elle porte un identifiant non devinable (UUIDv7). Les champs PII (numéro de pièce, nom scanné si jamais stocké en clair) sont chiffrés une seconde fois par le cast `encrypted` de Laravel (clé = APP_KEY).

- **Pour** : conforme à la décision du porteur produit (« on stocke, après c'est accessible ») ; SSE-S3 est gratuit sur S3 et trivialement activable sur MinIO ; le cast `encrypted` est déjà éprouvé sur `Guest::id_document_encrypted` ; la combinaison des deux chiffre le document deux fois (à des couches différentes), chacune avec son propre modèle de menace ; pas de complication côté client (pas de renouvellement d'URL, pas d'expiration à gérer).
- **Contre** : deux chiffrements superposés complexifient la lecture (il faut se souvenir de l'ordre) ; SSE-S3 n'est pas un KMS managé (le client n'a pas le contrôle de la clé) ; le cast `encrypted` casse à la rotation de `APP_KEY` (cf. ADR-0055) ; une URL qui fuit donne accès au document (mitigation : UUIDv7 non devinable, journalisation, chiffrement PII).

### Option C — Envelope encryption avec KMS pour tous les documents

Chaque document est chiffré côté client avec une Data Encryption Key (DEK), elle-même chiffrée par une Key Encryption Key (KEK) stockée dans AWS KMS (ou HashiCorp Vault en auto-hébergé). L'application ne manipule jamais la clé en clair.

- **Pour** : gold standard de chiffrement au repos ; la rotation de la clé maître est triviale ; support natif de l'audit d'accès aux clés.
- **Contre** : introduit une dépendance provider forte (KMS ou Vault) qui n'existe pas dans le projet ; complexité opérationnelle disproportionnée à ce stade ; MinIO ne supporte pas nativement KMS managé, il faudrait émettre ses propres clés ; la décision D-068 (garder indéfiniment) rend la rotation de clé peu probable — le sur-investissement ne se justifie pas.

**Écartée**.

## 3. Décision

### 3.1 Disque unique : `s3_documents`

Toute écriture / lecture de blob M39 passe par `Storage::disk('s3_documents')`. Aucun fallback `local` n'est défini, ni en prod, ni en staging, ni en dev, ni en local. Le bucket de développement est MinIO (`AWS_ENDPOINT=http://minio:9000`, `AWS_USE_PATH_STYLE_ENDPOINT=true`) — déjà câblé par ADR-0047 (chantier 18).

### 3.2 Chemin de stockage

Convention : `documents/{establishment_id}/{document_id}/{version_id}/{filename}`

- Préfixe `establishment_id` : permet de révoquer l'accès d'un établissement entier par suppression de son préfixe (admin plateforme).
- Préfixe `document_id` : isole les versions d'un même document.
- `version_id` (UUIDv7) : identifiant unique de la version immuable (cf. ADR-0054).
- `filename` : nom original du fichier, sanitisé (`basename`, suppression des séparateurs).

### 3.3 Chiffrement au repos : deux couches

| Couche | Outil | Cible | Qui casse quoi |
|---|---|---|---|
| **SSE-S3** | S3 / MinIO | Tous les blobs, en transit au repos | Un accès au bucket sans droit S3 ne lit rien |
| **Cast `encrypted`** | Laravel `Crypt::encryptString` | Colonnes PII sensibles de la table `document_versions` (numéro de pièce si jamais stocké en clair, hash biométrique si un jour ajouté) | Un dump SQL complet ne lit pas les colonnes PII |

Le chiffrement côté client du **contenu du blob** n'est **pas** ajouté : SSE-S3 suffit pour la menace « accès illégitime au bucket ». Une colonne PII stockée **dans la table** en clair serait doublement chiffrée par le cast `encrypted` (cf. ADR-0055).

### 3.4 URL stable, fournie par l'API

Toute consultation d'un blob (humain ou programme) passe par une **URL S3 stable**, retournée par `RetrieveDocumentAction` après vérification des permissions (RBAC) et de l'isolation (RLS, ADR-0033). Le contrôle d'accès se fait **à l'appel de l'API**, pas au téléchargement.

```php
// HotelErpClient side
$url = $this->retrieveDocument($versionId);  // GET /establishment/documents/{version}
// Returns: { url: 'https://s3.hotel-erp.com/documents/est-uuid/doc-uuid/ver-uuid/...' }
```

Le bucket `s3_documents` est configuré pour autoriser la lecture publique du chemin `documents/*` (policy bucket). Le contrôle d'accès réel repose sur :

1. **UUIDv7 dans le path** (`establishment_id`, `document_id`, `version_id`) — non devinable, longueur 128 bits.
2. **API gatekeeper** — toute demande d'URL passe par `RetrieveDocumentAction`, qui vérifie la permission `establishment.document.read` (ou `view-sensitive`), le périmètre (`establishment_id` du contexte), et la catégorie du document. Sans permission ou hors périmètre, **aucune URL n'est retournée** (404, jamais 403, pour ne pas révéler l'existence).
3. **Chiffrement de la donnée PII** (cf. ADR-0055) — même si une URL fuit, le contenu reste chiffré pour les catégories `is_anonymisable = true` (pièce d'identité).
4. **Journalisation** (M39-11) — chaque consultation est tracée dans `document_access_logs`.

**Pas de signature temporelle, pas d'expiration, pas de `temporaryUrl`.** La règle est posée par le porteur produit le 19 août 2026 : « on stocke le document, et après il est accessible ». La simplicité du modèle est l'argument retenu : pas de renouvellement d'URL côté client, pas de course contre la montre, pas de cas où une URL signée expire pendant qu'un opérateur consulte un dossier.

**Trade-off accepté** : une URL qui fuite équivaut à un document qui fuite. Mitigation :
- UUIDv7 non devinable ;
- journalisation de chaque consultation (`document_access_logs.action = 'viewed'`) ;
- traçabilité côté S3 (logs d'accès au bucket, activés hors périmètre de cette ADR) ;
- pour les documents très sensibles (pièce d'identité), le contenu est chiffré (cf. ADR-0055) — l'URL seule ne suffit pas à reconstituer la donnée.

**Méthode du service** : `DocumentStorageService::url(DocumentVersion $version): string` retourne `Storage::disk('s3_documents')->url($version->storage_key)`. Aucune signature. La méthode `temporaryUrl` n'est jamais appelée par M39.

### 3.5 Checksum d'intégrité

Chaque version porte un `checksum_sha256` calculé à l'écriture (`hash_file('sha256', $localTmpPath)`), stocké en colonne. À la lecture, le checksum est recalculé côté serveur **avant** de servir l'URL signée — un mismatch lève `DocumentIntegrityException` (cf. ADR-0054, signe d'altération ou de corruption). La vérification est faite **côté serveur uniquement** pour cette version ; aucune vérification côté client n'est imposée.

### 3.6 Métadonnées S3

À chaque `put`, les métadonnées suivantes sont posées sur l'objet S3 :

| Métadonnée | Valeur |
|---|---|
| `x-amz-meta-establishment-id` | UUID de l'établissement |
| `x-amz-meta-document-id` | UUID du document |
| `x-amz-meta-version-id` | UUID de la version |
| `x-amz-meta-mime-type` | ex. `application/pdf`, `image/jpeg` |
| `x-amz-meta-uploaded-by` | UUID de l'utilisateur |
| `x-amz-meta-uploaded-at` | ISO 8601 |

Ces métadonnées sont posées pour permettre un audit S3 indépendant en cas d'incident (un opérateur peut lister le bucket et reconstruire l'historique sans accès à la base).

### 3.7 Service d'abstraction

Un seul service abstrait l'I/O : `App\Domain\Document\Services\DocumentStorageService`. Aucun code en dehors de ce service ne touche `Storage::disk('s3_documents')` directement. Méthodes :

| Méthode | Rôle |
|---|---|
| `put(DocumentVersion $version, UploadedFile $file): void` | Calcule le checksum, pose les métadonnées S3, écrit le blob |
| `url(DocumentVersion $version): string` | Retourne l'URL S3 **stable** (sans signature, sans expiration). Le contrôle d'accès est assuré en amont par `RetrieveDocumentAction` (RBAC + RLS) — cf. §3.4 |
| `verifyIntegrity(DocumentVersion $version): void` | Recalcule le checksum côté serveur ; un mismatch lève `DocumentIntegrityException` |
| `delete(DocumentVersion $version): void` | Supprime le blob — méthode volontairement **non exposée** publiquement ; seul le seeder d'anonymisation peut l'invoquer (cf. ADR-0052) |

Toute évolution future (changement de provider, ajout d'un cache, multi-région) ne touche que ce service.

## 4. Conséquences

### Positives

- Une seule abstraction pour tout le stockage documentaire — la moitié des évolutions futures (cache, CDN, multi-région) ne touche qu'un fichier.
- Aucune dépendance à un filesystem local : un conteneur stateless peut être redémarré sans perte (cohérent avec l'ADR-0047 sur l'infra multi-environnements).
- Chiffrement à deux couches couvre les deux menaces (accès bucket illégitime, dump SQL).
- MinIO local reproduit le contrat S3 à l'identique — pas de dette de test entre dev et prod.

### Négatives / dette assumé

- L'ordre de chiffrement (SSE-S3 puis cast `encrypted`) doit être documenté pour qu'un développeur qui ajoute une nouvelle colonne PII ne se trompe pas. Mitigé par ADR-0055 qui définit le pattern.
- SSE-S3 ne couvre pas le scénario « un attaquant lit le bucket via credentials AWS volés » — pour cela il faudrait SSE-KMS + policy IAM stricte (en dehors du périmètre de cette décision). À reconsidérer si l'arbitrage D-045 sur l'accès support évolue.
- Le checksum est vérifié au download mais pas en continu (pas de job de vérification d'intégrité en arrière-plan) — une corruption silencieuse du blob passerait inaperçue jusqu'à la prochaine lecture. Acceptable au regard de la menace (S3 stocke déjà avec redondance) et de la complexité évitée.

## 5. Indépendance

| Chantier | Collision ? |
|---|---|
| Chantier 5 (offline) | ❌ aucun fichier commun — ADR-0051 ne touche ni `packages/offline` ni `packages/repositories` |
| Chantier 7 (groupe) | ❌ |
| Chantier 16 (outillage M1) | ❌ |

## 6. Validation

| Test | Vérifie |
|---|---|
| `DocumentStorageServiceTest::put_writes_to_s3_documents_disk` | Aucune trace sur disque local ; le bucket reçoit l'objet avec les métadonnées |
| `DocumentStorageServiceTest::url_returns_stable_path` | `url($version)` retourne une URL stable, identique entre deux appels successifs, sans signature |
| `DocumentStorageServiceTest::checksum_mismatch_throws` | Un blob altéré hors API lève `DocumentIntegrityException` à la vérification |
| `DocumentIsolationTest::establishment_b_cannot_get_url_for_establishment_a_document` | L'action `RetrieveDocumentAction` retourne 404 pour un utilisateur B qui demande un document de A (jamais 403, pour ne pas révéler l'existence) |