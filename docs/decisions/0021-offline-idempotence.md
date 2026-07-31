# ADR-0021 — Offline Idempotence (UUID v7 + Lamport + idempotency_keys)

- **Statut** : Accepté
- **Date** : 2026-07-30
- **Décideurs** : Tech Lead, Lead dev backend, Lead dev frontend
- **Supersède** : aucune (synthèse appliquée à PowerSync)

## Contexte

Les modules offline-first (POS, Réception, Housekeeping, Maintenance, Caisse) écrivent en local sur SQLite avant de sync avec le backend. Trois problèmes concrets :

1. **Conflit de génération d'ID** : deux terminaux offline pourraient générer le même UUIDv4 et tenter de sync → conflit en base.
2. **Retry sur erreur réseau** : l'utilisateur clique 3 fois sur "Valider le paiement" parce que rien ne s'affiche → 3 paiements créés.
3. **Conflit de version** : la femme de chambre A nettoie la chambre 201 (status: clean) puis la femme de chambre B la re-nettoie (status: clean) → quel write gagne ?

ADR-0003 documente le choix d'UUID v7 pour les PK. ADR-0004 documente le Lamport clock per-establishment. Cette ADR-0021 fait la **synthèse appliquée** aux écritures offline-first + ajoute la couche `idempotency_keys`.

## Décision

### 1. UUID v7 pour toutes les PK offline-writable

Toute table sync via PowerSync a sa PK en UUID v7 (cf. ADR-0003) :

- `id` est généré **côté client** au moment du write offline.
- Format v7 = timestamp 48 bits + version 4 bits + random 76 bits.
- Pas de conflit de génération entre terminaux.

```typescript
// packages/offline/idempotency.ts
export function mintIdempotencyKey(): string {
  // Rewrite crypto.randomUUID() (v4) to v7 by overwriting
  // the version nibble + first 48 bits with current timestamp.
  const uuid = crypto.randomUUID();
  const bytes = uuidToBytes(uuid);
  const timestamp = BigInt(Date.now());
  bytes[0] = Number((timestamp >> 40n) & 0xffn);
  bytes[1] = Number((timestamp >> 32n) & 0xffn);
  bytes[2] = Number((timestamp >> 24n) & 0xffn);
  bytes[3] = Number((timestamp >> 16n) & 0xffn);
  bytes[4] = Number((timestamp >> 8n) & 0xffn);
  bytes[5] = Number(timestamp & 0xffn);
  bytes[6] = (bytes[6] & 0x0f) | 0x70; // version = 7
  return bytesToUuid(bytes);
}
```

### 2. Lamport clock per-establishment

Toute table offline-writable a une colonne `lamport_seq BIGINT NOT NULL DEFAULT 0` :

- Le client incrémente localement avant chaque write.
- Le serveur garde la valeur max `(client_lamport, server_lamport)`.
- En cas de conflit : LWW sur le `lamport_seq` le plus élevé.

Cf. ADR-0004 + `app/Support/Lamport/LamportClock.php`.

### 3. Table `idempotency_keys` côté serveur

Migration : `2026_07_30_000004_create_idempotency_keys_table.php`

```sql
CREATE TABLE idempotency_keys (
  id UUID PRIMARY KEY,
  establishment_id UUID NOT NULL,
  idempotency_key VARCHAR(128) NOT NULL,
  request_hash VARCHAR(64) NOT NULL,    -- SHA-256 du body
  response_payload JSONB,
  expires_at TIMESTAMP NOT NULL,
  created_at TIMESTAMP NOT NULL,
  
  UNIQUE(establishment_id, idempotency_key)
);
```

Chaque Action écrivant une ressource critique (`CreateReservationAction`, `RecordPaymentAction`, `OpenFolioAction`, `RecordStockMovementAction`, etc.) :

1. Vérifie si `(establishment_id, idempotency_key)` existe.
2. Si oui : compare `request_hash`. Si match → retourne la réponse précédente (idempotent). Si mismatch → 409 Conflict.
3. Si non : exécute normalement puis stocke `(idempotency_key, request_hash, response)`.

### 4. Côté client

```typescript
// packages/offline/idempotency.ts
const idempotencyKey = `${establishmentId}:${terminalId}:${Date.now()}:${sequence++}`;
const headers = {
  'Idempotency-Key': idempotencyKey,
  'X-Establishment-Id': establishmentId,
  'X-Terminal-Id': terminalId,
};
```

Le client stocke localement `(idempotency_key, endpoint, body, response)` pour pouvoir rejouer en cas de retry sans dupliquer.

## Conséquences

### Positives

- ✅ Pas de duplicate création sur retry réseau (bouton cliqué 3 fois = 1 paiement).
- ✅ Pas de conflit entre terminaux offline (UUID v7 time-ordered).
- ✅ Conflits résolus déterministiquement (Lamport = ordre causal).
- ✅ API contractuelle : `Idempotency-Key` header standardisé, lisible par tous les consumers.

### Négatives (assumées)

- ⚠️ Table `idempotency_keys` grossit : politique de rétention (cf. ADR-0007 audit log pattern, 84 mois par défaut).
- ⚠️ Le client doit conserver les clés en local (PowerSync SQLite) → taille du bucket augmente.

## Alternatives considérées

- **Pas d'idempotency** (rejetée) : impossible en offline-first (réseau intermittent = retry obligatoire).
- **Conflict resolution manuelle** (rejetée) : trop coûteux en UX (le réceptionniste ne va pas merger 2 paiements à la main).
- **Event sourcing** (rejetée pour V1) : complexité disproportionée pour le besoin.

## Liens

- ADR-0003 (UUID v7)
- ADR-0004 (Lamport clock)
- ADR-0017 (PowerSync offline architecture)
- `packages/offline/idempotency.ts`
- `database/migrations/2026_07_30_000004_create_idempotency_keys_table.php`
- `app/Support/Lamport/LamportClock.php`
- `app/Domain/Reservation/Actions/CreateReservationAction.php` (référence d'usage)