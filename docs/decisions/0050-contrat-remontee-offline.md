# ADR-0050 — Contrat générique de remontée hors-ligne

> **Statut** : Acté · **Date** : 18 août 2026
> **Décideurs** : ingénierie (traduction technique des règles déjà normatives O14-O24, `offline-powersync.md §8`)
> **Fonde** : [ADR-0017](0017-powersync-offline-architecture.md), [ADR-0004](0004-lamport-clock.md), [ADR-0049](0049-idempotency-service.md), [D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé), [D-065](../00-vision/journal-decisions.md#d-065--horloge-de-lamport-unifiée-sur-redis-avec-repli-postgres)
> **Périmètre** : `hotel-erp-web/apps/app/src/application/offline/offline-provider.tsx`, `hotel-erp-web/packages/offline/src/schema.ts`, `hotel-erp-web/packages/repositories/src/{rooms,reservations}/*`, `hotel-erp-api/app/Http/Controllers/Api/V1/Sync/*`, `hotel-erp-api/routes/api.establishment.php`

---

## 1. Contexte

`docs/02-architecture/offline-powersync.md §8` (règles O14-O24) est déjà la spécification normative du contrat de remontée : ordonnée, transactionnelle, idempotente, revalidée pour la classe B, traçable. Cette spécification n'a jamais été traduite en un contrat technique unique — chaque domaine risquait de réinventer sa propre forme de réponse, sa propre granularité de transaction, sa propre façon de signaler un rejet.

Audit du code existant (les deux seuls domaines câblés aujourd'hui) :

| Constat | Détail |
|---|---|
| `HttpBackend.uploadData()` vide | `offline-provider.tsx:40-42` — la fonction censée drainer la file locale ne fait rien ; commentaire faux affirmant que le SDK PowerSync rejoue les écritures automatiquement |
| **Trois** mécanismes de remontée concurrents côté client, pas deux | (1) la file native PowerSync (`AbstractPowerSyncDatabase.getCrudBatch()`/`getNextCrudTransaction()`), jamais appelée nulle part dans le dépôt, mais implicitement alimentée par `powersync-rooms.repository.ts` (`UPDATE rooms` brut, sans passer par la file applicative) ; (2) la file applicative `pending_mutations`, alimentée par Folio et Maintenance (jamais drainée), et par Réservations en **double** avec (1) ; (3) un shim `apps/app/components/offline/hooks.ts` (localStorage, `fetch` de rejeu), sans appelant réel hors de lui-même |
| `pending_mutations` non déclarée `localOnly` | `schema.ts:322-344` — la table n'a aucune contrepartie serveur synchronisée, mais par défaut (`DEFAULT_TABLE_OPTIONS` de `@powersync/common`) elle serait candidate à un suivi natif absurde dès qu'un `uploadData()` appellerait `getCrudBatch()` |
| Silent-drop sur conflit | `SyncRoomsController::syncRoom` retourne la ligne existante sans aucun signal au client en cas de conflit — l'écriture locale est perdue sans que l'utilisateur le sache (violation directe d'O17) |
| Transaction trop large | `SyncRoomsController::upsert`/`SyncReservationsController::upsert` enveloppent tout un lot hétérogène (jusqu'à 500 lignes non liées) dans un seul `DB::transaction` — une ligne poison fait échouer des lignes sans lien entre elles, contraire à l'esprit d'O20 (« un ensemble d'opérations **liées** remonte ensemble ») |
| Aucun test de bout en bout | `tests/Feature/Api/V1/Sync/` ne contient que `IssuePowerSyncTokenTest.php` — aucune preuve automatisée du contrat, y compris pour les deux domaines déjà câblés |

---

## 2. Décision

### 2.1 Un seul mécanisme de file amont

Toute écriture offline passe par la file applicative `pending_mutations` (RPC métier explicite), jamais par le suivi natif PowerSync.

**Spike réalisé le 18 août 2026** (`@powersync/common@1.57.2`/`@powersync/web@1.39.0`, sources lues directement — `AbstractPowerSyncDatabase.ts`, `Table.d.ts`, `CrudBatch.ts`) : `localOnly: true` désactive la synchronisation dans **les deux sens** (plus de flux descendant non plus) — inutilisable sur `rooms`/`reservations`, qui doivent continuer à recevoir la fenêtre de travail depuis le serveur (O2). Aucune option de table ne permet de garder le flux descendant tout en désactivant le seul suivi ascendant natif.

**Mécanisme retenu** : les tables métier restent normalement synchronisées (pas de `localOnly`). Toute écriture locale continue donc d'alimenter la file interne native de PowerSync (`ps_crud`) en plus de `pending_mutations` — c'est sans conséquence tant que cette file native n'est **jamais utilisée pour l'upload** et **est purgée régulièrement pour ne pas grossir indéfiniment sur l'appareil**. `uploadData()` (§Lot 2) appelle donc systématiquement `db.getCrudBatch()` → `batch.complete()` **sans jamais lire ni transmettre son contenu** avant de traiter `pending_mutations` — un simple vidage, pas un envoi. Seule `pending_mutations` passe en `localOnly: true` (voir correctifs ci-dessous), puisqu'elle n'a aucune contrepartie serveur synchronisée dans un sens comme dans l'autre.

Correctifs immédiats de cohérence :
- `pending_mutations` passe en `localOnly: true` (aucune contrepartie serveur synced).
- `powersync-rooms.repository.ts` est corrigé pour insérer dans `pending_mutations` comme les autres repositories, au lieu de compter sur un suivi natif jamais drainé.
- `powersync-reservations.repository.ts` : l'`UPDATE reservations` local devient un patch d'affichage optimiste uniquement ; la remontée réelle passe exclusivement par la ligne `pending_mutations`.
- Le shim `apps/app/components/offline/hooks.ts` est supprimé (Lot 1) — aucun appelant réel, seule une ligne de tolérance dans `tests/arch/architecture.test.ts` le référence.

### 2.2 Granularité de l'upload : deux formes, selon le domaine

`pending_mutations` stocke déjà, par ligne, l'`endpoint` et la `method` cibles — chaque ligne représente **une opération métier unique** (poster une charge de folio, régler une vente, ouvrir un ticket), pas un diff de ligne générique. Deux formes de contrat coexistent, chacune justifiée par la nature de son domaine :

**Bulk, par lot d'un même type** (`Chambres`, `Réservations`) — un terminal accumule des dizaines de changements de statut de chambre ; les regrouper en un seul `POST establishment/sync/rooms` reste pertinent. Patron existant (`SyncRoomsController`/`SyncReservationsController`), à corriger (silent-drop, transaction trop large — voir ci-dessous), pas à abandonner.

**Par ligne, vers l'endpoint déjà connu** (Folio, POS, Caisse, Maintenance, Réservations-création) — chaque ligne de `pending_mutations` porte déjà sa cible (`endpoint`/`method`), copiée de l'appel qu'aurait fait le repository s'il avait été en ligne. Le drainer générique (`uploadData()`, §Lot 2) poste donc **une ligne à la fois**, dans l'ordre (O19), avec l'en-tête `Idempotency-Key`, vers l'endpoint que ce champ désigne — **agnostique de ce que cet endpoint est réellement**, ce qui rend le drainer lui-même indépendant de l'état de chaque domaine.

**Vérifié le 18 août 2026, en préparant le Lot 3** : cette forme ne présume PAS qu'un endpoint en ligne existant est toujours réutilisable tel quel — à vérifier domaine par domaine, jamais supposé. Exemple concret trouvé : `PowerSyncFoliosRepository` stocke `/folios/{id}/charges` et `/folios/{id}/payments` — **aucune route de ce nom n'existe**, en ligne ou hors-ligne. `PostChargeAction`/`OpenFolioAction`/`CloseFolioAction` ne sont aujourd'hui invoquées que depuis `CheckInOutController` (embarquées dans le parcours check-in/check-out), jamais exposées en endpoint autonome. Seul `RecordPaymentAction` a une route réelle (`POST establishment/billing/payments`, `BillingController::recordPayment`) — sous une forme différente de celle stockée côté client (`folio_id` dans le corps, pas dans l'URL). **Conséquence pour le Lot 3** : `postCharge`/`close` exigent une route réellement nouvelle (le domaine n'a jamais eu de point d'entrée autonome, en ligne ou non) ; `recordPayment` peut réutiliser `BillingController::recordPayment` à condition de corriger l'URL stockée côté client pour matcher la route réelle. Un nouveau contrôleur `Sync/*` n'est donc justifié ni systématiquement ni jamais par principe — seulement quand la vérification du domaine montre qu'aucun point d'entrée exploitable n'existe (Folio postCharge/close ; Réservations-création avec revalidation, Lot 7).

### 2.3 Forme de réponse standard (bulk) et taxonomie de rejet (les deux formes)

Pour les endpoints bulk, chaque ligne d'un lot remonté apparaît **exactement une fois** dans la réponse serveur, jamais absente des deux :

```
{
  "data": {
    "synced": <n>,
    "entities": [ ...lignes acceptées, ressource complète... ],
    "rejected": [
      { "id": "<id-client>", "reason_code": "<CODE_STABLE>", "message": "<langage métier>", "alternative": <optionnel, classe B> }
    ]
  }
}
```

Corrige le silent-drop de `SyncRoomsController`. Pour les endpoints par ligne, le rejet emprunte le contrat d'erreur déjà en place (`app/Http/Errors/ErrorCode.php`) — un statut HTTP + `reason_code` stable, jamais un message d'exception brut. Taxonomie minimale, commune aux deux formes : `LWW_STALE` (classe A), `LAMPORT_CONFLICT` (classe C, patron `ReservationConflictException`), `BUSINESS_REJECTION` (classe B, patron `ReservationUnavailableException` — existe déjà côté `TransferRoomAction.php:62`, jamais câblé dans le chemin offline avant ce chantier), `IDEMPOTENCY_CONFLICT` (ADR-0049).

### 2.4 Granularité de la transaction (endpoints bulk)

La transaction est **par Action**, garantie par `BaseAction::transaction()` — jamais une méta-transaction enveloppant un lot hétérogène. Le contrôleur de remontée agrège les résultats individuels (succès ou rejet) sans transaction de son cru. Une ligne poison ne bloque jamais les lignes saines du même lot.

### 2.5 En-tête d'idempotence bout en bout

Le drainer (`uploadData()`, Lot 2) envoie la clé stockée en colonne `pending_mutations.idempotency_key` dans l'en-tête HTTP `Idempotency-Key` — déjà spécifié par ADR-0021, jamais câblé jusqu'ici, pour les deux formes (bulk et par ligne). Le serveur la transmet à `IdempotencyService::execute()` (ADR-0049).

### 2.6 Emplacement des routes

`routes/api.establishment.php`, groupe `establishment/sync` existant (`auth:sanctum, ScopeToCurrentEstablishment, establishment.active`) pour les domaines **bulk** (Chambres, Réservations) et pour tout domaine nécessitant une logique de remontée distincte de son équivalent en ligne (ex. Réservations-création, Lot 7 — revalidation de disponibilité). Les domaines **par ligne** (Folio, POS, Caisse, Maintenance) n'ajoutent aucune route : `pending_mutations.endpoint` pointe directement vers la route en ligne existante, désormais idempotente (ADR-0049).

**Vérifié le 19 août 2026, en construisant le Lot 4** : POS/Caisse confirment le patron « par ligne » — `PosController` exposait déjà les cinq endpoints du contrat `PosRepository` offline (`sales`, `.../settle`, `.../lines/{id}/void|send-to-kitchen|serve`) et les deux endpoints Caisse (`cash-session/open`, `cash-session/{id}/close`) ; aucun n'exigeait de route nouvelle, seulement l'idempotence (§2.5) et, pour la Caisse, l'élimination du doublon (§2.7 ci-dessous). Confirme aussi qu'un domaine par ligne peut malgré tout avoir besoin d'un **id généré côté client** quand l'écriture crée une entité entièrement nouvelle plutôt que de muter une ligne existante.

### 2.7 Id généré côté client pour une création hors-ligne

Rooms/Réservations (avant le Lot 7) et Folio/Maintenance ne mutent que des lignes déjà connues du serveur — jamais ce problème. **POS `openSale` est la première écriture de ce chantier à créer une entité entièrement nouvelle hors-ligne** : le terminal doit l'afficher immédiatement (retour immédiat sans attente réseau, `.claude/rules/interfaces.md`), donc l'écrire en local avant toute confirmation serveur — avec un id qui ne changera plus une fois la remontée synchronisée.

**Décision** : l'id est un UUIDv7 généré côté client via `mintIdempotencyKey()` (`@hotel-erp/offline` — déjà conçu pour cet usage, voir `withIdempotencyKey()` dans le même fichier), porté à la fois par la ligne locale optimiste et par le corps de la remontée (`{ ...input, id }`). Le serveur (`OpenPosSaleAction`) accepte cet id optionnel : s'il est fourni, `PosSale::create(['id' => $input->id, ...])` — Eloquent (`HasUuids`) ne génère un id que si la colonne est encore vide, donc un id client fourni est conservé tel quel. Une remontée rejouée avec le même id retrouve la même vente (`PosSale::find($input->id)`) plutôt que d'en créer une seconde.

**Portée de cette décision** : générale, pas spécifique à POS — tout domaine qui ouvrira une création hors-ligne plus tard (Réservations, Lot 7) suit le même patron : id UUIDv7 côté client, colonne `id` acceptée en entrée d'Action, dédoublonnage par id avant tout autre critère.

### 2.8 Un domaine par ligne peut porter plusieurs entrées mortes en doublon

**Trouvé le 19 août 2026 (M31-É1)** : la Caisse avait **trois** points d'entrée client concurrents pour la même paire d'opérations (`PosClient`, `BillingClient`, `CheckInClient`), chacun visant une route différente — une seule réellement appelée par un écran (`PosClient` → `establishment/pos/cash-session/*`, depuis `cash-session-page.tsx`). Les deux autres n'avaient aucun appelant réel, vérifié par recherche exhaustive. Supprimés plutôt que conservés « au cas où » : un doublon mort n'est pas neutre, il invite un futur écran à s'y raccorder par erreur et à réintroduire la duplication. Un domaine « par ligne » où plusieurs équipes/sprints ont chacun ajouté leur propre client pour la même route est un signal à vérifier systématiquement avant d'ouvrir l'écriture hors-ligne d'un domaine — pas seulement côté serveur (§2.2), aussi côté client.

---

## 3. Ce que cette décision NE fait PAS

- Ne construit aucun endpoint de domaine (Lots 3 à 7 du chantier 5).
- Ne conçoit pas l'UX de rejet classe B pour les réservations (relogement) — sujet produit distinct, non technique (fiche M9 §7.1).
- Ne modifie pas le contrat `IssuePowerSyncTokenController`/JWKS (ADR-0048, déjà stable).

---

## 4. Conséquences

### Positives
- Une seule file, une seule forme de réponse, une seule taxonomie de rejet — chaque nouveau domaine du chantier 5 s'insère dans un contrat déjà stable au lieu d'en inventer un.
- Le bug de silent-drop des chambres est corrigé au passage, pas laissé en dette.

### Négatives / dette assumée
- Le spike de neutralisation du suivi natif PowerSync (§2.1) est un préalable bloquant du Lot 2 — sa durée réelle dépend de ce que permet la version installée du SDK, non mesurée à ce jour.
- Réservations perd temporairement son double mécanisme de suivi pendant la migration — à couvrir par un test de non-régression avant bascule (aucune perte d'écriture pendant la transition).
