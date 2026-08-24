# M39 — Stockage documentaire

> **Statut** : Chantier 6 engagé le 19 août 2026 — Lots 0, 1, 2, 3 livrés
> **Module socle** — entièrement absent du code avant ce chantier
> **Prérequis** : [M4](M04-administration-securite.md), [M6](M06-configuration.md), [M14](M14-check-in-check-out.md), [hors-ligne](../../02-architecture/offline-powersync.md)

---

## 1. Objet

> Conserver les **documents importés par les utilisateurs** d'un établissement (pièce d'identité scannée, photo d'incident, contrat signé, facture fournisseur reçue, document RH scanné, justificatif de certification) **avec intégrité, traçabilité d'accès et capacité d'anonymisation à la demande**.
>
> **M39 ne stocke pas les documents générés par le système.** La facture M30, la fiche de police M14, un bon de commande M33 sont des **rendus** de données déjà présentes en base — ils sont produits à la volée par `RenderDocumentTemplateAction` (M39 Lot 2) et un Blade view, jamais persistés dans M39. Stocker un PDF de facture reviendrait à dupliquer la donnée `invoices` sur S3 — une seconde source de vérité qui peut dériver.
>
> **M39 ↔ génération** : M39 expose la primitive `RenderDocumentTemplateAction` (PDF via Browsershot) consommée par M14 (fiche de police), M30 (facture pour download), M13 (contrat signé), etc. La primitive utilise les `DocumentTemplate` M6 dans la langue applicable.
>
> **La fiche de police n'est pas un document M39.** C'est une vue exportable des données M14 + M24 + ID scannée. Le registre de police (agrégat sur une période) est une opération d'export de M14, jamais un dépôt M39 — voir [D-069](../../00-vision/journal-decisions.md#d-069--transmission-du-registre-de-police-par-dépôt-physique-formats-pdf--excel-sur-la-base-des-arrivées-effectives).

## 2. Niveaux concernés

| Niveau | Rôle |
|---|---|
| **Établissement** | Tout : dépose, consultation, anonymisation, suivi du quota local |
| **Groupe** | Aucun contenu d'exploitation ([L2](..//01-metier/niveau-groupe/README.md)) — uniquement la **publication** de modèles de documents via M6 |
| **Super Admin** | Suivi de la consommation du quota de stockage par établissement (M7) — **aucun accès au contenu** |

## 3. Règles métier

### Classement et rattachement

| # | Règle | Source |
|---|---|---|
| **M39-1** | Tout document est rattaché à **une entité** de la plateforme via un enum fermé : `guest`, `stay`, `invoice`, `employee`, `vendor`, `contract`, `establishment` | Specs V1 M39, confirmé — fermé pour éviter les fuites cross-tables |
| **M39-2** | Tout document appartient à un établissement et à lui seul — RLS + `BelongsToTenant` ([ADR-0033](../../decisions/0033-tenant-global-scopes.md)) | [P1](../../00-vision/principes-directeurs.md#p1--létablissement-est-le-tenant) |
| **M39-3** | Tout document porte une **catégorie** déterminant sa durée de conservation (informative, voir §5), ses droits d'accès, son mode de chiffrement | Specs V1 M39, confirmé |
| **M39-4** | Le classement est proposé automatiquement selon la catégorie et l'entité concernée, modifiable par rôle autorisé | Specs V2 M39, confirmé |

### Conservation et cycle de vie

| # | Règle | Source |
|---|---|---|
| **M39-5** | **Aucune suppression automatique.** Documents conservés indéfiniment par défaut. Une catégorie peut porter une durée indicative (`retention_days`), purement informative — aucun code ne la lit | [D-068](../../00-vision/journal-decisions.md#d-068--les-documents-stockés-par-m39-sont-gardés-indéfiniment-sans-purge-automatique) — supersède M39-5 specs V1 |
| **M39-6** | Une demande RGPD (M4-25) déclenche l'**anonymisation** des documents identifiants. Contenu remplacé par `[REDACTÉ]`, traçabilité préservée ([P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît)) | Déduit de M4-25, M4-26, [ADR-0052](../../decisions/0052-retention-indefinie-anonymisation-rgpd.md) |
| **M39-7** | Un document n'est **jamais supprimé physiquement** sans décision tracée. Aucune exception — pas de purge automatique, pas de TTL | [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **M39-8** | Les documents d'identité suivent les **mêmes règles** que les autres données personnelles sensibles : chiffrement, journalisation, anonymisation sur demande RGPD | Specs V1 M39, confirmé |
| **M39-9** | Une demande de droit à l'oubli peut être refusée pour une catégorie **non anonymisable** (factures comptables, litige en cours) — l'anonymisation vérifie l'absence d'obligation légale de conservation ([M4-26](M04-administration-securite.md)) | Tranché — M4-26 |

### Intégrité et valeur probante

| # | Règle | Source |
|---|---|---|
| **M39-10** | Un document déposé n'est **jamais modifié**. Une correction produit une nouvelle version, l'ancienne est conservée. `document_versions` est append-only au niveau PostgreSQL ([REVOKE UPDATE, DELETE](../../decisions/0054-immutabilite-et-revocation.md)) | [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît), [ADR-0054](../../decisions/0054-immutabilite-et-revocation.md) |
| **M39-11** | Toute dépose, consultation et action est journalisée — auteur, terminal d'origine, horodatage, motif (le cas échéant) | [M4-20](M04-administration-securite.md), confirmé |
| **M39-12** | Les documents contenant des PII sensibles sont chiffrés au repos : SSE-S3 côté bucket + cast `encrypted` Laravel sur les colonnes PII ([ADR-0051 §3.3](../../decisions/0051-stockage-chiffrement-repos.md), [ADR-0055](../../decisions/0055-chiffrement-pii-pattern.md)) | Specs V3 §12.2, confirmé |
| **M39-13** | Un document déposé n'est **jamais modifié physiquement** sur S3 — toute correction crée une nouvelle version. La version précédente reste accessible par son ID | [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |

### Génération et primitive partagée

| # | Règle | Source |
|---|---|---|
| **M39-14** | M39 expose une primitive `RenderDocumentTemplateAction` (PDF via Browsershot + fallback texte) consommée par M14, M30 et tout module producteur. La primitive utilise un `DocumentTemplate` (M6) dans la langue applicable | Specs V1 M6, confirmé — partage obligatoire, pas de duplication |
| **M39-15** | Un document généré porte les mentions réglementaires du pays de l'établissement et le classement (D-061 : données paramétrables M6, jamais en dur) | Specs V1 M1, [D-061](../../00-vision/journal-decisions.md#d-061--les-mentions-réglementaires-sont-des-données-paramétrables-pas-du-code) |
| **M39-16** | La signature électronique est une capacité fournie par M5, jamais implémentée ici — `signature_block` est un champ stub sur `document_versions` | Specs V1 M39 + M5, confirmé |

### Hors-ligne

| # | Règle | Source |
|---|---|---|
| **M39-17** | La **capture** d'un document (pièce d'identité au check-in) est possible hors-ligne. Document conservé localement, chiffré AES-GCM, déposé à la reconnexion via la file `pending_mutations` | [O12](../../02-architecture/offline-powersync.md#72-les-documents-capturés-hors-ligne) — design dans [ADR-0053](../../decisions/0053-capture-document-hors-ligne.md), implémentation au Lot 6 |
| **M39-18** | Un document capturé hors-ligne relève de la **file d'attente** — jamais purgé, jamais perdu, chiffré localement. Alerte à 48 h sans dépôt (aligné O4) | [O1](../../02-architecture/offline-powersync.md#2-les-deux-flux-à-ne-jamais-confondre), O12, [ADR-0053 §3.5](../../decisions/0053-capture-document-hors-ligne.md) |
| **M39-19** | La révocation d'un terminal **détruit** ses documents capturés non déposés, avec le reste de ses données locales | [ET-18](../niveau-etablissement/README.md#terminaux), [ADR-0053 §3.7](../../decisions/0053-capture-document-hors-ligne.md) |

## 4. Catégories livrées au Chantier 6

**Strict minimum** : une seule catégorie livrée pour le Chantier 6, parce qu'une seule est consommatrice au périmètre actuel (M14).

| Catégorie | Module producteur | Chiffrement | Anonymisable RGPD | Particularité |
|---|---|---|---|---|
| `identity_document` | M14 (au check-in) | Oui (PII, [ADR-0055](../../decisions/0055-chiffrement-pii-pattern.md)) | Oui (par défaut) | Capture hors-ligne au Lot 6 |

**La catégorie `invoice` est retirée du périmètre M39** : la facture M30 est un *rendu* d'une donnée structurée (table `invoices`), pas un document importé. Le PDF est produit à la volée par `RenderDocumentTemplateAction` + Blade view `pdf.invoice` pour le download. Stocker le PDF de facture dans M39 créerait une seconde source de vérité qui peut dériver.

**Catégories différées** (naissent avec leur module consommateur quand il s'engage) :

| Catégorie différée | Module consommateur | Statut |
|---|---|---|
| `contract` | M13 (Sales CRM) | Différé — M13 hors périmètre actuel |
| `purchase_order` / `supplier_invoice` | M33 (Achats) | Différé |
| `accounting_document` | M32 (Comptabilité) | Différé |
| `hr_document` | M35 (RH — périmètre réduit) | Différé |
| `rse_certificate` | M37 (RSE — hors périmètre) | Hors périmètre |
| `incident_photo` | M16 / M28 / M36 | Différé |

Chaque catégorie différée naîtra avec son module : à l'engagement de M33, par exemple, `StoreDocumentAction(category: supplier_invoice, owner_type: vendor, owner_id: $supplierId)` est appelé depuis le flux d'achat. Le schéma `owner_type` enum fermé est déjà prêt (M39-1) et le code de chaque module utilise la même primitive.

**Aucune durée chiffrée par défaut n'est posée** — `document_categories.retention_days` reste à `NULL` par défaut, marqué « à valider » dans la documentation interne. D-068 acte l'indéfini comme règle. Si une obligation légale future impose une durée finie, c'est une décision D-NNN séparée.

## 5. Données manipulées

| Entité | Rôle |
|---|---|
| **Document** | Méta-enregistrement : catégorie, entité rattachée, statut, version courante, `is_anonymised`, `anonymised_at`, `anonymisation_reason` |
| **DocumentVersion** | Contenu append-only ([ADR-0054](../../decisions/0054-immutabilite-et-revocation.md)) : clé S3, checksum SHA-256, MIME, taille, chiffrement, `is_anonymised`, `pii_payload_encrypted` (optionnel) |
| **DocumentCategory** | Catalogue par établissement : code, libellé FR/EN, `retention_days` (informatif), droits d'accès, `is_anonymisable`, `requires_signature` |
| **DocumentAccessLog** | Journal append-only : qui, quand, quoi (vue / download / anonymisation / signature), pourquoi |

**Tables supprimées du périmètre Chantier 6** par rapport au plan initial : `document_retention_alerts` (D-068 — pas de moteur de rétention).

## 6. Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M14 → M39 | Check-in | `StoreDocumentAction(category: identity_document)` — pièce scannée, chiffrée (cf. M39-1) |
| M14 ↔ M39 | Check-in | `RenderDocumentTemplateAction` (primitive partagée) — M14 génère la fiche individuelle de police à la volée, **sans persistance M39** (cf. §1) |
| M30 ↔ M39 | Facturation | `RenderDocumentTemplateAction` (primitive partagée) — M30 génère le PDF de facture à la volée pour download, **sans persistance M39** (la donnée vit dans `invoices`) |
| M13 → M39 | Sales CRM | `StoreDocumentAction(category: contract, owner_type: contract)` — contrat signé scanné par le commercial, **quand M13 s'engage** |
| M33 → M39 | Achats | `StoreDocumentAction(category: purchase_order \| supplier_invoice, owner_type: vendor)` — bon de commande reçu, facture fournisseur scannée, **quand M33 s'engage** |
| M32 → M39 | Comptabilité | `StoreDocumentAction(category: accounting_document)` — pièce comptable scannée, **quand M32 s'engage** |
| M35 → M39 | RH | `StoreDocumentAction(category: hr_document, owner_type: employee)` — contrat de travail, bulletin scanné, **quand M35 s'engage** |
| M16/M28/M36 → M39 | Terrain | `StoreDocumentAction(category: incident_photo, owner_type: stay)` — photo d'incident / dégât / objet trouvé, **quand ces modules s'engagent** |
| M39 → M4 | Sécurité | `AnonymiseDocumentAction` déclenché par demande RGPD ; journal d'accès sensible |
| M39 → M7 | Abonnements | Événement `DocumentStored` → compteur de quota (**informatif, jamais bloquant**, [ADR-0051 §3.7](../../decisions/0051-stockage-chiffrement-repos.md)) |
| M39 → M41 | Notifications | Information au DPO après anonymisation (chantier 11, hors Lot 6) |
| M39 ↔ M6 | Configuration | Modèles de documents (gabarits), catégories paramétrables |

**Règle d'or** : tout module producteur qui doit **importer** un document (M14 ID, M33 bon de commande reçu, M16 photo incident, etc.) appelle `StoreDocumentAction` avec le bon `category_code` et le bon `owner_type`. Tout module qui doit **générer** un PDF à partir de données structurées (M14 fiche police, M30 facture download, M13 contrat) appelle `RenderDocumentTemplateAction` — sans persistance M39.

## 7. Comportement hors-ligne

| Fonction | Mode |
|---|---|
| Capturer une pièce d'identité au check-in | **Hors-ligne** (chiffré AES-GCM local, file `pending_mutations`) — Lot 6, post-Chantier 5 |
| Déposer, consulter, classer, anonymiser | **En ligne** |
| Quota de stockage | **Calcul en ligne, consultable en ligne**, non bloquant |

## 8. Rôles et permissions

| Action | Qui |
|---|---|
| Déposer un document | Selon la catégorie : réception (ID), comptabilité (factures), RH (RH), technique (incidents) |
| Consulter un document | Selon la catégorie et le rattachement — un document RH n'est pas visible de la réception |
| Consulter une pièce d'identité client | Rôle habilité uniquement — **action sensible journalisée** (M39-11) |
| Anonymiser (demande RGPD) | **DPO / Responsable conformité** — motif obligatoire, action sensible journalisée |
| Supprimer un document (rare, distinct de l'anonymisation) | **Personne** par défaut ; action manuelle réservée à un super-rôle, tracée, jamais automatique |
| Consulter le quota de stockage | Responsable de groupe, éditeur |

**Permissions catalogue** ([ADR-0055](../../decisions/0055-chiffrement-pii-pattern.md), `Permission.php`) :

| Slug | `isSensitive` | Rôle typique |
|---|---|---|
| `establishment.document.read` | non | Selon catégorie |
| `establishment.document.list` | non | Selon catégorie |
| `establishment.document.create` | non | Selon catégorie |
| `establishment.document.archive` | non | Conformité |
| `establishment.document.download` | non | Selon catégorie |
| `establishment.document.view-sensitive` | **oui** | Rôle habilité (ID, IBAN) |
| `establishment.document.anonymise` | **oui** | DPO / Responsable conformité |

## 9. Stockage et chiffrement (résumé)

| Aspect | Choix | Référence |
|---|---|---|
| Disque | `s3_documents` (S3 / MinIO local) — **aucun fallback local, même en dev** | [ADR-0051 §3.1](../../decisions/0051-stockage-chiffrement-repos.md) |
| Chemin | `documents/{establishment_id}/{document_id}/{version_id}/{filename}` | ADR-0051 §3.2 |
| Chiffrement au repos | SSE-S3 + cast `encrypted` Laravel sur colonnes PII | ADR-0051 §3.3, [ADR-0055](../../decisions/0055-chiffrement-pii-pattern.md) |
| Download | URL S3 **stable**, fournie par l'API après contrôle RBAC + RLS — **pas d'URL signée, pas d'expiration** | ADR-0051 §3.4 |
| Intégrité | SHA-256 vérifié à la lecture, `REVOKE UPDATE, DELETE` sur `document_versions` | ADR-0051 §3.5, [ADR-0054](../../decisions/0054-immutabilite-et-revocation.md) |

> ⚠️ **Ce tableau décrit l'intention de l'ADR-0051, pas l'état du code.** Le chiffrement au repos du contenu binaire (ligne « Chiffrement au repos ») n'est pas implémenté et l'URL stable s'appuie sur un bucket en lecture publique : voir **M39-É8** et **M39-É9** en section 10 avant de considérer ces lignes comme acquises.

## 10. Écarts avec le code actuel

> Historique (avant Lot 1, 19 août 2026) : M39 était entièrement absent du code. Depuis, le socle existe et est **réellement exercé de bout en bout** (Chantier 6, 23 août 2026) — voir M39-É14 à M39-É19 : la plupart des écarts trouvés n'étaient pas dans le code métier lui-même mais dans son raccordement (permissions, seeding, dépendance manquante, provisioning MinIO).

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M39-É1** | Aucun stockage documentaire — ni dépose, ni classement, ni consultation | **Élevée** | Tranché — Lot 1 |
| **M39-É2** | La fiche de police n'a pas de format (M14/M6, **pas M39** — D-069) | **Élevée** | Tranché — dépendance M14 |
| **M39-É3** | Aucune génération de facture archivée (M30 + M39) | **Élevée** | Tranché — Lot 4 |
| **M39-É4** | Aucune notion de durée de conservation (D-068 : indéfinie par défaut) | Élevée | Tranché — [D-068](../../00-vision/journal-decisions.md#d-068--les-documents-stockés-par-m39-sont-gardés-indéfiniment-sans-purge-automatique) |
| **M39-É5** | Aucune capture de document hors-ligne | Moyenne | Tranché — Lot 6, post-Chantier 5 |
| **M39-É6** | Aucune consommation du quota de stockage (événement émis, compteur = chantier 7) | Moyenne | Tranché — Lot 1 (événement seul), compteur M7 hors Lot 6 |
| **M39-É7** | Aucune trace des consultations de documents sensibles | Moyenne | Tranché — Lot 1, M39-11 |
| **M39-É8** | Le chiffrement au repos promis par M39-12 / [ADR-0051 §3.3](../../decisions/0051-stockage-chiffrement-repos.md) n'est pas implémenté — le blob est écrit en clair sur S3 | **Critique** | Constaté par audit |
| **M39-É9** | Bucket S3 en lecture publique, URLs non expirantes — l'isolation ne repose que sur la non-devinabilité de l'UUID | **Critique** | Trade-off assumé par [ADR-0051 §3.4](../../decisions/0051-stockage-chiffrement-repos.md), à réexaminer |
| **M39-É10** | Fuite d'isolation tenant dans le service central lui-même — l'établissement d'un dépôt est déduit de l'appartenance de l'utilisateur, pas du contexte de la requête | **Critique** | ✅ **Fermé (20 août 2026, Chantier 19)** — `MediaAttachmentService::resolveEstablishmentId()` lit désormais l'établissement depuis `TenancyContext::currentEstablishmentId()` (cf. `app/Support/Tenancy/Contracts/TenancyContext.php`), posée au début de chaque requête par `ScopeToCurrentEstablishment`. Politique d'échec : `fail-closed` — un dépôt sans contexte de requête lève `RuntimeException`, plus de fallback « premier actif du pivot `user_establishment` » qui masquait silencieusement l'absence de contexte. Le `$actorId` reste passé pour la traçabilité (colonne `media_attachments.created_by`) mais n'est plus utilisé pour dériver l'établissement. Preuve : `tests/Feature/Media/MediaAttachmentTest.php` — le test `Chantier 19 — M39-É10` attache un utilisateur à deux établissements (A rejoint en premier, B ensuite — l'ancien comportement aurait toujours choisi A), pose le contexte sur B, vérifie que `media.establishment_id == B`, `storage_key` préfixé par `media/B/...` et jamais `media/A/...`. Inverse ensuite (contexte A → média pour A) et lève sur dépôt sans contexte (`TenancyContext::reset()`). Voir aussi le test pré-existant « RLS isole les médias entre établissements » qui reçoit une ligne explicite : il testait silencieusement la mauvaise chose — la pose du contexte à `$f1` avant `$svc->attach(actorId: $f1['user']->id)` est désormais explicite. |
| **M39-É11** | Deux flux de fichiers bypassent le stockage central — PDF de factures écrits sur disque local, code legacy `RoomCategoryPhoto` résiduel | Moyenne | Constaté par audit |
| **M39-É12** | Le quota de stockage sous-compte la consommation réelle — les médias du même bucket ne sont pas agrégés | Faible | Constaté par audit |
| **M39-É13** | Aucune whitelist MIME côté serveur, aucun antivirus — la restriction de type n'existe que côté front | Moyenne | Constaté par audit |
| **M39-É14** | **Aucune des sept permissions M39 n'était assignée à aucun rôle du catalogue** — le module était inatteignable par tout utilisateur réel, malgré 21 tests Pest verts (qui contournent le RBAC HTTP) | **Critique** | ✅ **Fermé (23 août 2026, Chantier 6)** — `establishment.document.{create,read,list,download,view-sensitive}` accordées à `RECEPTIONIST`/`HEAD_RECEPTIONIST` (M39 §8 : « réception (ID) »). `archive`/`anonymise` restent sans rôle assigné — DPO/Responsable conformité n'existe pas au catalogue, signalé, non tranché seul |
| **M39-É15** | **`document_categories` n'a jamais été semée pour aucun établissement** — `DocumentCategoryCode::seedable()` existait déjà (Lot 0), manifestement écrit pour un seeder qui n'a jamais été créé. Tout dépôt échouait (`No query results for model [DocumentCategory]`) | **Critique** | ✅ **Fermé (23 août 2026)** — `DocumentCategorySeeder` (nouveau), patron `DefaultWarehouseSeeder`, exécuté sur la base de dev |
| **M39-É16** | **`league/flysystem-aws-s3-v3` n'était pas installé** — le disque `s3_documents` (driver `s3`) plantait à la première utilisation (`Class "League\Flysystem\AwsS3V3\PortableVisibilityConverter" not found`) | **Critique** | ✅ **Fermé (23 août 2026)** — `composer require league/flysystem-aws-s3-v3:^3.25.1` |
| **M39-É17** | **`DocumentVersion` déclare `use BelongsToTenant` alors que `document_versions` n'a jamais eu de colonne `establishment_id`** — la migration pose délibérément l'isolation via une policy RLS qui rejoint `documents.establishment_id` (pour ne pas dénormaliser une colonne redondante sur la table enfant), mais le trait injecte quand même `establishment_id` dans tout `create()` et l'ajoute au `WHERE` de toute lecture. **Toute écriture et toute lecture réelles échouaient** (`column "establishment_id" does not exist`) | **Critique** | ✅ **Fermé (23 août 2026)** — trait retiré ; l'isolation reste garantie par la policy RLS et par le fait qu'aucune lecture ne se fait hors du contexte d'un `Document` déjà scopé |
| **M39-É18** | **Provisioning MinIO jamais fait, sur trois plans distincts** : (a) identifiants root du conteneur MinIO jamais alignés sur `AWS_ACCESS_KEY_ID`/`AWS_SECRET_ACCESS_KEY` (MinIO retombait sur ses identifiants intégrés) ; (b) buckets `hotel-erp-documents`/`hotel-erp-images` jamais créés ; (c) policy de lecture publique sur `documents/*` (exigée par [ADR-0051 §3.4](../../decisions/0051-stockage-chiffrement-repos.md)) jamais posée | **Critique** | ✅ **Fermé (23 août 2026)** — `MINIO_ROOT_USER`/`MINIO_ROOT_PASSWORD` ajoutés à `.env.local(.example)` ; nouveau service `minio-init` (one-shot, idempotent, `docker-compose.local.yml`) crée les buckets et pose la policy à chaque démarrage |
| **M39-É19** | **`s3_documents`/`s3_images` n'avaient pas de clé `url` distincte de `endpoint`** — contrairement au disque générique `s3` qui l'a déjà. Toute URL de document retournée par l'API pointait vers le nom DNS Docker interne (`hotel-erp-local-minio:9000`), injoignable depuis un navigateur | **Critique** | ✅ **Fermé (23 août 2026)** — `'url' => env('AWS_URL_DOCUMENTS', env('AWS_URL'))` (et `_IMAGES`), variables ajoutées à `.env.local(.example)` |

| **M39-É20** *(nouveau, clarification)* | **« Aucun écran ne liste tous les documents de l'établissement » a été signalé comme un écart possible (audit Chantier 27, lot rapide) — ce n'en est pas un.** M39-1 rattache délibérément chaque document à **une seule entité fermée** (« pour éviter les fuites cross-tables ») ; M39 §8 exige que la visibilité dépende de la catégorie et du rattachement (« un document RH n'est pas visible de la réception »). Une liste globale toutes catégories confondues inventerait une capacité que la conception documentée ne prévoit pas, et risquerait de mélanger dans un même écran des catégories qui ne doivent pas être visibles des mêmes rôles — d'autant que le chiffrement au repos promis (M39-É8) et l'isolation du bucket (M39-É9) restent des failles critiques ouvertes à ce jour, ce qui aggraverait le risque d'une vue transverse mal cloisonnée | — | ✅ **Clos par clarification (24 août 2026, Chantier 27)** — arbitrage direct du porteur produit après présentation du risque. L'accès aux documents reste **contextuel**, depuis la fiche du propriétaire — déjà fonctionnel pour `identity_document` via `guests/[id]/page.tsx` (Chantier 6). Aucun écran supplémentaire construit. Si une vue transverse devient un besoin réel plus tard, elle exigera une décision D-NNN séparée sur les règles de visibilité par catégorie, pas une extrapolation du modèle actuel. |

### Détail des écarts M39-É8 à M39-É13

Ces six écarts ont été relevés par un **audit de fondation indépendant** conduit après la livraison des Lots 0 à 3bis, sur lecture du code réel. Ce ne sont **pas des régressions** du travail livré : les tests des lots concernés passent toujours — ils ne couvraient simplement pas ces axes. Ce sont des **trous de couverture de la preuve du Lot 1**, à traiter dans un lot de suite du même chantier. Le statut ✅ des lots déjà livrés n'est pas remis en cause.

**M39-É8 — Chiffrement au repos non implémenté.** `app/Domain/Document/Services/DocumentStorageService.php::create()` (~ligne 67-77) écrit le blob **en clair** sur S3 : aucune option `ServerSideEncryption`, aucun chiffrement applicatif du contenu du fichier. Le champ `is_encrypted` (~ligne 87) n'est qu'un booléen recopié depuis `$category->contains_pii` (`StoreDocumentAction.php:60`, `AppendDocumentVersionAction.php:49`) — il ne déclenche aucun chiffrement réel. Seul `pii_payload_encrypted` (métadonnées structurées, **pas** le fichier) est effectivement chiffré, via le cast Eloquent `'encrypted:array'` sur `DocumentVersion.php:70`. M39-12 et ADR-0051 §3.3 restent donc des engagements non tenus pour le contenu binaire des documents.

**M39-É9 — Bucket public, URL permanente.** `DocumentStorageService::url()` (~ligne 101-104) retourne une URL stable sans expiration ; le bucket `documents/*` est configuré en lecture publique (ADR-0051 §3.4). L'isolation entre établissements repose donc **uniquement** sur la non-devinabilité de l'UUID présent dans le chemin — ce qui contredit `.claude/rules/service.md`, qui exige une isolation à deux niveaux indépendants (applicatif **et** stockage). Une URL qui fuite — journal, historique de navigateur, en-tête `Referer` — donne un accès permanent et sans authentification à un document d'un établissement quelconque.

**M39-É10 — Établissement déduit au lieu d'être lu du contexte.** `app/Domain/Media/Services/MediaAttachmentService.php::resolveEstablishmentId()` (~ligne 280-299) résout l'établissement d'un dépôt en prenant « le premier établissement actif de l'utilisateur trié par `joined_at` », et **non** le contexte réel de la requête (`TenancyContext`). Pour un utilisateur rattaché à plusieurs établissements — un directeur, par exemple — un dépôt effectué depuis l'établissement B peut s'écrire sous le préfixe S3 et la métadonnée `establishment_id` de l'établissement A. C'est une fuite d'isolation sur le **chemin nominal** du module central lui-même, donc plus grave qu'un contournement externe : elle touche l'infrastructure censée garantir l'isolation à tous les modules qui l'utilisent.

**M39-É11 — Flux de fichiers hors stockage central.** (a) Les PDF de factures — hôtelières **et** SaaS — sont écrits sur disque local hors du module M39 : `app/Domain/Billing/Actions/GenerateInvoicePdfAction.php:40-63` et `app/Domain/Subscription/Actions/GenerateSubscriptionInvoicePdfAction.php` utilisent `storage_path('app/pdfs/...')`, sans `establishment_id` dans le chemin (sharding sur 2 caractères de l'UUID de facture), sans checksum, sans journal d'accès, et de façon éphémère en environnement conteneurisé. Cela contredit la **Règle d'or** de la section 6 : la génération passe bien par la primitive partagée `RenderDocumentTemplateAction`, mais le **résultat n'est ensuite ni stocké ni servi via M39** — il l'est par un chemin disque parallèle. (b) Le code legacy `RoomCategoryPhoto` subsiste alors que sa table a été supprimée par une migration récente et sa route débranchée : `app/Domain/RoomCategory/Actions/UploadPhotoAction.php` écrit sur le disque `s3` (et non `s3_documents`), à la suite d'un paramètre `options: 's3'` que Laravel interprète comme un nom de disque ; `RoomCategoryPhotoController::destroy` supprime une clé S3 mal dérivée, et échoue silencieusement. Code mort, mais rebranchable par erreur — à retirer explicitement : modèle, contrôleur, Resource, les deux factories dupliquées, et l'import résiduel dans `routes/api.php`.

**M39-É12 — Quota sous-évalué.** `app/Domain/Document/Services/StorageQuotaService.php` (~ligne 31-48) n'agrège que `document_versions`. Or les médias — photos de chambre, de catégorie — écrivent dans le **même bucket** sous `media/…` (`MediaAttachmentService.php`) sans être comptés. Non bloquant aujourd'hui (M39-6 / M39-É6 : le quota reste informatif), mais le chiffre affiché au groupe est faux.

**M39-É13 — Aucun contrôle de type ni de contenu côté serveur.** Le dépôt d'un document (`DocumentsController::store`, `appendVersion`) ne valide que `['required','file','max:10240']` — aucune règle `mimes:`. N'importe quel type de fichier peut donc être déposé côté API, la restriction `accept="image/jpeg,image/png,image/webp,application/pdf"` du front (`identity-document-upload.tsx`) étant purement côté client, donc contournable. Aucun scan de contenu (antivirus / malware) n'existe nulle part dans le dépôt.

### Chantier 6 (23 août 2026) — M39-É14 à M39-É19 : le module n'avait jamais été réellement exercé

Sur demande explicite du porteur produit (« pas de chiffrement ou autre, juste l'upload et la lecture »), le lot suivant a délibérément laissé de côté M39-É8/É9 (chiffrement applicatif, URL publique — des choix déjà tranchés par ADR-0051/0055, pas des bugs) pour se concentrer sur une question plus simple : **le dépôt et la consultation fonctionnent-ils réellement, pour un utilisateur réel, dans ce dépôt ?** Réponse : non, sur six points indépendants, chacun suffisant à lui seul à tout bloquer (M39-É14 à É19 ci-dessus) — permissions jamais assignées, catégories jamais semées, dépendance Composer manquante, identifiants/bucket/policy MinIO jamais provisionnés, incohérence modèle/schéma sur `DocumentVersion`, URL publique mal construite. Les 21 tests Pest des Lots 1/3/3bis ne détectaient aucun de ces six points : ils appellent les Actions directement ou contournent le RBAC/le vrai stockage S3.

**Côté front** : `IdentityDocumentUpload`/`IdentityDocumentViewer` (Lot 3, 19 août 2026) étaient complets mais **orphelins** — aucun écran ne les important. Ajout du chaînon manquant : `GET establishment/documents?owner_type=&owner_id=` (nouveau, aucun endpoint de liste par propriétaire n'existait), hook `useDocumentsForOwner`, section « Pièces d'identité » sur la fiche client (`guests/[id]/page.tsx`) — dépôt et consultation d'une pièce d'identité sont désormais atteignables depuis un écran réel.

Vérifié de bout en bout par exécution réelle : dépôt d'un document test → apparition dans la liste → consultation avec motif obligatoire → URL retournée effectivement lisible (contenu du fichier confirmé).

## 11. Zones ouvertes

**Q1 — Catégories et durées** ([D-068](../../00-vision/journal-decisions.md#d-068--les-documents-stockés-par-m39-sont-gardés-indéfiniment-sans-purge-automatique)). Aucune durée chiffrée n'est posée par défaut. **À vérifier auprès d'un juriste camerounais** avant d'introduire la moindre durée indicative sur une catégorie.

**Q2 — Cadence du registre de police** ([D-069](../../00-vision/journal-decisions.md#d-069--transmission-du-registre-de-police-par-dépôt-physique-formats-pdf--excel-sur-la-base-des-arrivées-effectives)). Transmission par dépôt physique, format PDF + Excel, sur les arrivées effectives. La cadence (mensuelle, hebdomadaire, à la demande) est au choix de l'établissement — décision M14, pas M39.

**Q3 — Valeur probante.** Empreinte d'intégrité (SHA-256) et journal d'accès sont en place dès le Lot 1. Archivage qualifié (horodatage tiers, scellement) — à n'introduire que si une obligation légale l'impose (juriste camerounais).

**Q4 — Durée de séjour d'un document capturé hors-ligne** ([ADR-0053 §3.5](../../decisions/0053-capture-document-hors-ligne.md)). M39-18 dit « jusqu'à dépôt ». Recommandation : alerte à l'établissement dès 48 h sans dépôt, sans purge (aligné O4).

**Q5 — Quota de stockage** ([ADR-0051 §3.7](../../decisions/0051-stockage-chiffrement-repos.md)). Informatif, jamais bloquant. Toute la chaîne (événement, compteur, dashboard) doit être en place pour que l'établissement puisse anticiper — chantier 7 (M7) dépend.

## 12. Documents liés

- [ADR-0051](../../decisions/0051-stockage-chiffrement-repos.md) · [ADR-0052](../../decisions/0052-retention-indefinie-anonymisation-rgpd.md) · [ADR-0053](../../decisions/0053-capture-document-hors-ligne.md) · [ADR-0054](../../decisions/0054-immutabilite-et-revocation.md) · [ADR-0055](../../decisions/0055-chiffrement-pii-pattern.md)
- [D-068](../../00-vision/journal-decisions.md#d-068--les-documents-stockés-par-m39-sont-gardés-indéfiniment-sans-purge-automatique) · [D-069](../../00-vision/journal-decisions.md#d-069--transmission-du-registre-de-police-par-dépôt-physique-formats-pdf--excel-sur-la-base-des-arrivées-effectives)
- [Plan d'exécution § Chantier 6](../../05-execution/plan.md#chantier-6--gestion-documentaire-m39-)
- [M6 Configuration](M06-configuration.md) · [M14 Check-in](M14-check-in-check-out.md) · [M30 Facturation](M30-facturation.md) · [M4 Sécurité](M04-administration-securite.md)
- [Liaisons-modules §7 X14](../../01-metier/liaisons-modules.md#7-les-liaisons-manquantes-dans-le-code)