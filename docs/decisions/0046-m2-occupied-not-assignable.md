# ADR-0046 — Chambre occupée non attribuable, état « en cours de nettoyage » et règle de transition O-O

> **Statut** : Acté · **Date** : 17 août 2026
> **Décideurs** : porteur produit (audit M1 du 17 août, plan M2)
> **Fonde** : [M2-10, M2-11, M2-3, M2-12, M2-13, M2-14, M2-15](../../01-metier/modules/M02-chambres.md), [M15-7](../../01-metier/modules/M15-housekeeping.md)
> **Périmètre** : `hotel-erp-api` (enum `RoomStatus`, Actions M2, listeners M15 → M2) + `hotel-erp-web` (Resources UI)

---

## 1. Contexte

L'audit M2 du 17 août 2026 a établi l'état du code :

| Constat | Localisation |
|---|---|
| `RoomStatus::isAssignable()` retourne `true` pour `OCCUPIED_CLEAN` | `app/Domain/Room/Models/RoomStatus.php:88` — la branche inclut explicitement `OCCUPIED_CLEAN` |
| Pas de statut « en cours de nettoyage » dans l'enum | `app/Domain/Room/Models/RoomStatus.php:23-32` |
| `Room::ensureAssignable()` est câblée correctement sur `AssignRoomToReservationAction::execute()` | `app/Domain/Room/Actions/AssignRoomToReservationAction.php:54-57` |
| `AssignRoomToReservationAction::execute()` mute `status` à `OCCUPIED_CLEAN` sans vérifier que la chambre n'était pas déjà occupée par un autre client | `app/Domain/Room/Actions/AssignRoomToReservationAction.php:60` |
| La migration `2026_07_12_000018_create_rooms_table` stocke `status` en `string` sans CHECK constraint en base — l'enum PHP est la seule source de vérité | `database/migrations/2026_07_12_000018_create_rooms_table.php:27` |
| `MarkHousekeepingDoneAction` bascule directement `status` à `VACANT_CLEAN` sans état intermédiaire | `app/Domain/Room/Actions/MarkHousekeepingDoneAction.php` (à vérifier précisément) |

**Risque opérationnel** : une chambre déclarée occupée peut être ré-attribuée à un autre client par un opérateur pressé, par un script de re-allocation, ou par un conflit hors-ligne à la remontée. La conséquence : deux clients dans la même chambre, ou un client dans une chambre qui n'est pas la sienne.

---

## 2. Options considérées

### Option A — Correctif pur enum PHP (Vague 1 seule)

Modifier `RoomStatus::isAssignable()` pour exclure `OCCUPIED_CLEAN` et `OCCUPIED_DIRTY`. Tests Pest qui prouvent le refus.

**Avantage** : correction immédiate, faible volume.
**Limite** : ne traite pas M2-É3 (état en cours de nettoyage), ni M9-É7 (transition O-O lors d'un changement de réservation).

### Option B — Option A + état CLEANING_IN_PROGRESS

Ajoute le statut manquant pour le cycle housekeeping (M15). Quand une tâche de ménage démarre, la chambre passe en `CLEANING_IN_PROGRESS` ; à la fin, en `VACANT_CLEAN` (ou `VACANT_INSPECTED` selon politique).

**Avantage** : couvre les deux écarts principaux du chantier 2.
**Limite** : la transition O-O reste non protégée.

### Option C — B + règle de transition O-O côté M9

Lors d'un changement de réservation (M9), refuser le re-targeting d'une chambre occupée par un autre client. Couvre le scénario « client A part ce matin → on tente de réaffecter la chambre à un client B qui arrive cet après-midi alors qu'on n'a pas encore basculé A en sale ».

**Avantage** : ferme tous les volets du chantier 2 originel.
**Limite** : couplage M2 ↔ M9 ; M9 n'est pas engagé à ce jour, donc chantier séparé (Vague 3).

### Retenu : Option B

L'Option C est nécessaire mais volumineuse — elle sera traitée en Vague 3 quand le chantier M9 sera engagé. L'Option B couvre les écarts critiques (M2-É1, M2-É3) avec un volume maîtrisé et prépare le terrain pour la Vague 3.

---

## 3. Décision

**Option B** avec un découpage en trois vagues.

### 3.1 Vague 1 — Correctif M2-É1 (XS)

**Fichier modifié** : `app/Domain/Room/Models/RoomStatus.php`

```php
public function isAssignable(): bool
{
    return match ($this) {
        // M2-É1 (chantier 17) — une chambre occupée n'est JAMAIS
        // attribuable. Ni OCCUPIED_CLEAN ni OCCUPIED_DIRTY.
        self::VACANT_CLEAN, self::VACANT_INSPECTED => true,
        default => false,
    };
}
```

**Effet** : tout appel à `Room::ensureAssignable()` sur une chambre `OCCUPIED_*` lève `RoomNotAssignableException`. `AssignRoomToReservationAction::execute()` propage l'exception.

**Mapping HTTP** : ajouter `RoomNotAssignableException` à la table `domainErrorMap` de `bootstrap/app.php` avec un code stable `ROOM_OCCUPIED` (sous-distinction de `ROOM_NOT_ASSIGNABLE` déjà existant, qui couvre les autres cas — sale, bloquée, hors service).

**Test Pest** : `RoomOccupiedNotAssignableTest` — crée une chambre, la bascule en `OCCUPIED_CLEAN`, tente l'attribution, vérifie la levée.

### 3.2 Vague 2 — État CLEANING_IN_PROGRESS (S)

**Fichiers modifiés** :
- `app/Domain/Room/Models/RoomStatus.php` — ajout du cas `CLEANING_IN_PROGRESS = 'cleaning_in_progress'`
- `database/migrations/2026_08_17_000007_add_cleaning_in_progress_status.php` — étend le CHECK constraint de `rooms.status`
- `app/Listeners/Housekeeping/TransitionRoomToCleaningOnTaskStart.php` (nouveau) — sur `HousekeepingTaskStarted`, bascule la chambre en `CLEANING_IN_PROGRESS`
- `app/Listeners/Housekeeping/TransitionRoomToVacantOnTaskComplete.php` (nouveau) — sur `HousekeepingTaskCompleted`, bascule en `VACANT_CLEAN` (ou `VACANT_INSPECTED` si politique d'inspection exige une inspection)
- `app/Providers/DomainServiceProvider.php` — enregistrement des deux listeners

**Effet** : le cycle housekeeping a un état intermédiaire visible. La gouvernante peut distinguer une chambre « en cours » d'une chambre « pas commencée ».

**Tests Pest** : `CleaningInProgressTransitionTest` — démarrage d'une tâche → CLEANING_IN_PROGRESS ; complétion → VACANT_CLEAN (ou VACANT_INSPECTED selon politique).

**Migration** :

```sql
ALTER TABLE rooms DROP CONSTRAINT IF EXISTS rooms_status_check;
ALTER TABLE rooms ADD CONSTRAINT rooms_status_check
CHECK (status IN (
    'vacant_clean', 'vacant_dirty',
    'occupied_clean', 'occupied_dirty',
    'inspected',
    'blocked', 'out_of_service', 'out_of_order',
    'cleaning_in_progress'
));
```

### 3.3 Vague 3 — Règle de transition O-O côté M9 (M)

**Statut** : **différé**, à engager quand le chantier M9 (réservation) sera démarré. Voir §4 — hors périmètre.

### 3.4 Cohérence avec l'UI

Le statut `cleaning_in_progress` est ajouté aux Resources UI :
- `RoomResource` — expose le nouveau statut
- `RoomStatusBadge` (composant front) — couleur distinctive (D-041 §3.2 : couleur saturée réservée à l'état d'information)
- Le plan des chambres affiche le nouveau statut avec une couleur intermédiaire entre `vacant_dirty` (sale non commencée) et `vacant_clean` (prête)

---

## 4. Hors périmètre

- **M2-É4** (règles de transition entre statuts non définies) : la fiche M2 recommande D-061bis (autoriser toutes les transitions, tracer les inhabituelles). Appliqué implicitement par Vague 1+2 — les transitions inhabituelles sont déjà tracées par `RoomStatusHistory`. Pas de code supplémentaire.
- **M9-É7** (transition O-O lors d'un changement de réservation) : Vague 3 — chantier M9 séparé.
- **M2-É6** (motif et date de retour obligatoires à la mise hors service) : vérifié dans le code actuel — `BlockRoomAction` lève `OutOfOrderReasonRequiredException` si le motif est manquant (à vérifier en Vague 1). Si manquant, traitement en Vague 2bis.

---

## 5. Conséquences

### Positives

- **Risque de double attribution d'une chambre occupée fermé** — règle d'or de l'exploitation hôtelière, écart M2-É1 critique résolu.
- **Cycle housekeeping complet** — l'état manquant est posé, M15 peut le produire.
- **Traçabilité** : toute transition inhabituelle (ex. `occupied_clean` → `vacant_clean` direct, sans passer par sale) reste dans `RoomStatusHistory` et est observable côté BI.

### Négatives / dette assumée

- Le CHECK constraint sur `rooms.status` est en base. Une migration de données préalable serait nécessaire pour les établissements qui ont des chambres avec un statut non listé — non applicable ici (la base actuelle utilise uniquement les 8 statuts existants), donc migration additive sans backfill.
- La transition O-O côté M9 reste ouverte. Le scénario « double attribution » est fermé côté M2 (Vague 1), mais le scénario « re-targeting d'une chambre occupée par un autre client lors d'un changement de réservation » reste possible jusqu'à la Vague 3.

### Indépendance avec les autres chantiers

- ❌ Aucun fichier commun avec le chantier 15 (portail plateforme).
- ❌ Aucun chevauchement avec le plan fondation portail groupe.
- ⚠️ `EnsureEstablishmentActive` est middleware central partagé avec le chantier 16. Le chantier 17 étend la logique M1-15 (réouverture) mais ne touche pas au middleware.
- ⚠️ `Room::ensureAssignable()` est appelée depuis `AssignRoomToReservationAction` (M9) et indirectement par `ChangeRoomStatusAction` (M2). Les deux callers doivent être conscients de l'évolution — l'auto-documentation du contrat est dans le test Pest `RoomOccupiedNotAssignableTest`.

---

## 6. Validation

- `RoomOccupiedNotAssignableTest` — 4 cas : refus en `OCCUPIED_CLEAN`, refus en `OCCUPIED_DIRTY`, acceptation en `VACANT_CLEAN`, acceptation en `VACANT_INSPECTED`.
- `CleaningInProgressTransitionTest` — 3 cas : start → `CLEANING_IN_PROGRESS`, complete sans inspection → `VACANT_CLEAN`, complete avec inspection → `VACANT_INSPECTED`.
- Parcours navigateur (Playwright) : un opérateur housekeeping crée une tâche de ménage → le statut de la chambre change visuellement sur le plan → la tâche est marquée terminée → le statut redevient vacant propre ou vacant inspecté.
- Documentation mise à jour dans le même lot : `M02-chambres.md` (Q2 tranchée : autoriser les transitions inhabituelles mais les tracer), `M15-housekeeping.md` (cycle d'une tâche : start → `CLEANING_IN_PROGRESS`, complete → `VACANT_*`), `plan.md` chantier 17 — vague parachevée.
