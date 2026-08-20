# ADR-0055 — Chiffrement PII : cast `encrypted` Laravel, sans KMS à ce stade

- **Statut** : Proposé — Chantier 6, Lot 0
- **Date** : 19 août 2026
- **Décideurs** : ingénierie (technique, contrainte produit actée)
- **Fonde** : [M4-30](../01-metier/modules/M04-administration-securite.md), [M39-8](../01-metier/modules/M39-gestion-documentaire.md), [M39-12](../01-metier/modules/M39-gestion-documentaire.md), [ADR-0051 §3.3](../decisions/0051-stockage-chiffrement-repos.md), [D-027](../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun)
- **Périmètre** : `hotel-erp-api/app/Domain/Document/Models/DocumentVersion.php` (casts), `hotel-erp-api/app/Domain/Document/Models/Document.php` (casts)

---

## 1. Contexte

Une pièce d'identité scannée (M39, catégorie `identity_document`) contient de la donnée personnelle sensible : nom, prénom, date de naissance, numéro, photo. M39-12 exige qu'elle soit chiffrée au repos ; M4-30 exige la même chose pour les champs particulièrement sensibles. La pratique existante dans le projet :

| Constat | Détail |
|---|---|
| Cast `encrypted` déjà utilisé | `Guest::$casts['id_document_encrypted'] = 'encrypted'` ; `Guest::$casts['bank_details_encrypted'] = 'encrypted'` — prouvé par `tests/Feature/GuestPiiEncryptionTest.php` |
| `Crypt::encryptString` utilisé hors cast | `IntegrationApiCredential::$encrypted_value` via mutateur/acceceur manuel |
| Aucune enveloppe KMS | Aucun service `App\Support\Encryption\*` ; aucune dépendance à AWS KMS ou Vault dans `composer.json` |
| APP_KEY comme clé | Le chiffrement repose sur `config('app.key')`, chargé depuis `APP_KEY` dans `.env` |

## 2. Options considérées

### Option A — Cast `encrypted` Laravel sur les colonnes PII (retenue)

Pose `protected $casts = ['encrypted_pii_field' => 'encrypted']` sur les modèles `Document` et `DocumentVersion`. Le chiffrement utilise `Illuminate\Encryption\Encrypter` (AES-256-CBC + HMAC-SHA256), la clé étant `APP_KEY` après décode base64.

- **Pour** : alignement parfait avec `Guest::id_document_encrypted` — le développeur qui connaît l'un connaît l'autre ; aucune dépendance nouvelle ; aucun code à maintenir ; le chiffrement est **transparent pour le code applicatif** (l'ORM chiffre à l'écriture, déchiffre à la lecture).
- **Contre** : la clé (`APP_KEY`) est globale à l'application — sa rotation casse toutes les valeurs chiffrées existantes (elles deviennent indéchiffrables). Le coût d'une rotation forcée est élevé (ré-chiffrement complet en mode maintenance).

### Option B — Envelope encryption (DEK + KEK) avec KMS

Chaque document (ou chaque version) reçoit une Data Encryption Key (DEK) aléatoire ; la DEK est chiffrée par une Key Encryption Key (KEK) fournie par AWS KMS (ou HashiCorp Vault en auto-hébergé). Seule la DEK chiffrée est stockée.

- **Pour** : rotation de la KEK triviale ; audit natif des accès aux clés ; conformité réglementaire forte (RGPD, PCI-DSS).
- **Contre** : dépendance provider forte (KMS ou Vault) — non installée dans le projet ; MinIO en dev ne supporte pas nativement KMS managé ; complexité opérationnelle significative (gestion des DEK, chiffrement côté serveur à chaque écriture) ; sur-investissement au regard de D-068 (garder indéfiniment) qui rend la rotation de clé peu probable.

### Option C — Hybride : PII chiffrées par DEK par établissement, DEK stockée chiffrée par APP_KEY

Chaque établissement a une DEK propre, stockée dans une table `establishment_keys`, chiffrée par APP_KEY. Les colonnes PII sont chiffrées par la DEK de l'établissement.

- **Pour** : compromis intéressant — la rotation de APP_KEY n'affecte que les DEK, pas les millions de colonnes PII ; permet à terme une vraie isolation par établissement de la clé.
- **Contre** : ajoute une table, un modèle, un service (`EstablishmentKeyService`), une cérémonie de chiffrement à chaque écriture ; la rotation d'une DEK d'établissement reste complexe (ré-chiffrement de toute la donnée) ; aucun précédent dans le code.

**Écartée pour ce Lot 0** — l'option C est une trajectoire, pas un point de départ. Si la rotation de APP_KEY devient un blocage opérationnel, l'option C sera considérée dans un ADR futur.

## 3. Décision

### 3.1 Cast `encrypted` sur les colonnes PII

Les colonnes PII sensibles du domaine `Document` portent le cast `encrypted` :

| Modèle | Colonne | Type logique | Cast |
|---|---|---|---|
| `Document` | `title_anonymised_holder` | nom du porteur anonymisé (champ indexable, jamais le nom réel) | `encrypted` |
| `DocumentVersion` | `pii_payload_encrypted` | JSON contenant `{ document_number, issuer, expiry_date, holder_name }` pour les pièces d'identité | `encrypted` |
| `DocumentVersion` | `metadata_anonymisation_marker` | texte posé lors de l'anonymisation | `encrypted` |

Toutes les autres colonnes PII « naturelles » (numéro de pièce, nom du porteur) ne sont **pas stockées en clair** dans la table — elles sont stockées **dans le blob S3** (cf. ADR-0051 §3.3 sur l'ordre de chiffrement). La colonne `pii_payload_encrypted` n'existe que pour permettre une **recherche restreinte** (par numéro de pièce hashé, par exemple) sans avoir à déchiffrer le blob entier — usage rare, justifiable uniquement par une demande de la direction.

### 3.2 Pas de chiffrement applicatif du blob lui-même

Le **contenu binaire** (le PDF scanné, la photo de la pièce) n'est **pas** chiffré côté applicatif. Il l'est par SSE-S3 côté provider (cf. ADR-0051 §3.3). Une seconde couche de chiffrement applicatif sur le blob serait du sur-chiffrement sans valeur — la menace (accès illégitime au bucket) est déjà couverte par SSE-S3.

### 3.3 Pourquoi ne pas aller plus loin maintenant

| Critère | Cast `encrypted` | Envelope KMS |
|---|---|---|
| Coût d'implémentation | Faible | Élevé |
| Dépendance provider | Aucune (algo dans Laravel) | AWS KMS ou Vault |
| Couverture de la menace « accès au bucket » | ✅ via SSE-S3 | ✅ via SSE-KMS |
| Couverture de la menace « dump SQL » | ✅ via cast | ✅ via DEK/KEK |
| Rotation de clé | Très coûteux | Triviale |
| Audit d'accès aux clés | ❌ | ✅ |
| Conformité PCI-DSS / RGPD renforcé | ⚠️ suffisant pour RGPD standard | ✅ pour les deux |

D-068 (garder indéfiniment) rend la rotation peu probable à court terme. La conformité RGPD est tenue par le chiffrement au repos (couche SSE-S3 + cast sur les rares colonnes PII en clair). KMS serait un sur-investissement à ce stade.

### 3.4 Limites documentées

`README.md` du domaine `Document` mentionne explicitement :

> **Limitation du chiffrement PII.** Le cast `encrypted` de Laravel utilise la clé `APP_KEY` globale à l'application. La rotation de `APP_KEY` rend illisibles toutes les colonnes chiffrées existantes. Une rotation ne doit être entreprise qu'avec un plan de ré-chiffrement complet — voir ADR-0055 pour le contexte. Pour une conformité renforcée (rotation triviale, audit des clés), enveloper les colonnes PII dans une DEK par établissement est une trajectoire documentée, non implémentée à ce jour.

### 3.5 Pas de chiffrement des index

Aucun index n'est posé sur les colonnes PII chiffrées — le chiffrement rend l'index inutile (chaque valeur est différente même pour deux valeurs identiques en clair). Pour les recherches par numéro de pièce, on ajoute une colonne `pii_payload_hash` non chiffrée, calculée en SHA-256 avec un sel par établissement (cf. `establishment_keys` si jamais mis en place — hors Lot 0).

## 4. Conséquences

### Positives

- Une seule méthode de chiffrement PII (`encrypted` cast) dans tout le projet — connue, documentée, testée. Cohérence maximale.
- Aucune dépendance provider — le projet reste portable et déployable sur n'importe quel cloud.
- Migration triviale : ajouter une colonne `pii_payload_encrypted` avec `text` puis poser le cast — l'ORM fait le reste.

### Négatives / dette assumée

- La rotation de `APP_KEY` reste un chantier lourd (ré-chiffrement complet de toutes les colonnes `encrypted`). Acceptable tant qu'elle n'est pas demandée.
- Aucun audit d'accès aux clés — un opérateur ayant accès à la base peut techniquement déchiffrer. La mitigation est structurelle (accès DB restreint, séparation des rôles, monitoring — tous déjà en place hors M39).
- Si un client « grands comptes » exige un jour une clé par tenant (DEK par établissement), une migration vers l'option C est nécessaire. Estimée à 1-2 jours de Lot si elle devient exigence.

## 5. Indépendance

| Chantier | Collision ? |
|---|---|
| Chantier 5 | ❌ |
| Chantier 7 | ❌ |
| Chantier M4 (RGPD) | Convergence — l'export RGPD de M4 déchiffre les colonnes `encrypted` pour les inclure dans l'export. Aucun changement à M4 nécessaire. |

## 6. Validation

| Test | Vérifie |
|---|---|
| `DocumentPiiEncryptionTest::encrypted_cast_works` | Écriture puis lecture d'une valeur PII retourne la valeur en clair |
| `DocumentPiiEncryptionTest::db_dump_does_not_contain_cleartext` | Un `pg_dump` de la table ne contient pas la valeur en clair |
| `DocumentPiiEncryptionTest::rotation_re_encryption_procedure_documented` | Le README du domaine `Document` mentionne la procédure de ré-chiffrement |