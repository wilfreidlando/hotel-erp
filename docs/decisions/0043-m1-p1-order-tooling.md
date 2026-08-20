# ADR-0043 — Outillage de l'ordre P1 : gardes backend et dashboard de mise en exploitation

> **Statut** : Acté · **Date** : 17 août 2026
> **Décideurs** : porteur produit (session « Outillage complet de l'ordre P1 »)
> **Fonde** : [M1-7, M1-12, M1-14, M1-15, M1-19](../../01-metier/modules/M01-etablissements.md), [P1 niveau Établissement](../../01-metier/niveau-etablissement/processus.md#p1--mise-en-exploitation-dun-établissement), [ET-2 à ET-5](../../01-metier/niveau-etablissement/README.md)
> **Périmètre** : `hotel-erp-api` (Actions du domaine Établissement, RatePlan, listener `EstablishmentPaused`, commande planifiée) + `hotel-erp-web` (dashboard `Mise en exploitation`)

---

## 1. Contexte

Le processus P1 du niveau Établissement décrit une mise en exploitation en **huit étapes ordonnées** : structure physique → référentiels d'hébergement → configuration réglementaire → politiques de séjour → numérotation et documents → tarification → organisation interne → exploitation. Trois dépendances sont **dures** (P1 §52) :

- la structure physique précède les chambres (ET-3, M1-7) ;
- la devise et les taxes précèdent toute mise en exploitation (ET-2, M1-12) ;
- les politiques précèdent la publication d'un tarif (specs V1 M6 confirmé, M6 du processus).

L'audit M1 du 17 août 2026 a établi l'écart :

| Règle | Constat code |
|---|---|
| **M1-7** | `CreateRoomAction` accepte `floor_id` null — une chambre peut exister avant toute structure |
| **M1-12** | `ActivateEstablishmentAction` refuse un établissement sans devise+taxes, mais `CreateEstablishmentAction` (et `SignupAction` ligne 119) crée directement en `STATUS_ACTIVE` — la règle n'est garantie qu'à l'activation manuelle |
| **M1-14** | `PauseEstablishmentAction` bascule le statut, émet `EstablishmentPaused`, mais ne signale pas les réservations existantes ; `EnsureEstablishmentActive` n'inclut pas l'état `paused` dans ses rejets |
| **M1-15** | Pas de colonne `reopen_at` sur `establishments`, aucun scheduler, aucune réouverture automatique |
| **M1-19** | `star_rating` est en base et éditable, mais aucun consommateur downstream (mentions facture, fiche de police) |
| **P1-6** | `rate_plans` n'a pas de FK vers `cancellation_policies` ni `guarantee_policies` ; un tarif peut être publié sans politiques |

À cela s'ajoute le **bug runtime** : `POST /api/v1/establishments/add-hotel` n'est routé dans aucun fichier `routes/*.php` alors que `EstablishmentController::addHotel`, `AddHotelToGroupRequest`, `AddHotelToGroupAction` et le client API existent tous — l'UI appelle, le serveur répond **404**.

---

## 2. Options considérées

### Option A — Garde-fous backend uniquement

Ajouter des exceptions dans chaque Action sans accompagnement UI. Les pré-requis deviennent respectés par construction, mais **un opérateur ne sait toujours pas ce qu'il doit faire pour passer un établissement en `active`** : il édite la table de faits sans guidage, le `draft` reste un cul-de-sac opérationnel.

**Écarté.** Conforme à l'esprit métier, mais inopérant en pratique — l'ordre P1 reste invisible à l'utilisateur.

### Option B — Gardes UI uniquement

Désactiver les boutons tant que les pré-requis ne sont pas saisis, sans rien changer côté backend. **Inopérant en API directe** (l'isolation par middleware ne suffit pas : un script peut frapper n'importe quel endpoint).

**Écarté.** Insuffisant pour un produit dont l'intégrité multi-tenant est non négociable (P1, [AGENTS.md](../../AGENTS.md)).

### Option C — Outillage mixte : gardes backend dures + dashboard de mise en exploitation côté UI

- **Backend** : `CreateRoomAction` lève `RoomWithoutStructureException` si `floor_id` null ; `CreateEstablishmentAction` force `draft` + émet `EstablishmentIncomplete` si devise OU taxes manquent ; listener `EstablishmentPaused` signale les réservations existantes ; `EnsureEstablishmentActive` inclut `paused` ; `CreateRatePlanAction` et `UpdateRatePlanAction` refusent `is_published = true` sans les deux FK ; commande planifiée quotidienne réouvre les établissements `paused` dont `reopen_at <= today`.
- **UI** : nouvelle page `/establishments/[id]/setup` listant les six pré-requis cochés/non-cochés, désactivation du bouton « Activer » tant qu'ils ne le sont pas, liens directs vers chaque écran de configuration.
- **Tests Pest** : un test par règle numérotée, plus un test runtime pour la route `add-hotel`.

**Retenu.** Conforme à la règle 6 d'AGENTS.md (« une règle métier vit dans une unité testable sans interface et sans réseau ») — les gardes sont dans les Actions, le dashboard n'est qu'un miroir de leur état. Conforme à P9 (« la personnalisation est de la donnée, jamais du code ») — l'ordre est outillé en tant que paramétrage, pas en dur dans le parcours.

---

## 3. Décision

**Option C.**

### 3.1 Backend — gardes dans les Actions

| Règle | Action concrète | Référence |
|---|---|---|
| **M1-7** | `CreateRoomAction::execute()` lève `RoomWithoutStructureException` si `floor_id` est null. Les chambres requièrent un étage ; les étages requièrent un bâtiment (déjà garanti en cascade par les FK de la migration `2026_07_31_000013_create_buildings_wings_floors.php` après cette mise à jour — `floor_id` deviendra `NOT NULL` dans une migration séparée, hors scope si la donnée legacy ne le permet pas, à arbitrer dans le lot). | `app/Domain/Establishment/Actions/CreateRoomAction.php:21-35` |
| **M1-12** | `CreateEstablishmentAction::execute()` : si `currency` OU `tax_id` manquent, force `status = STATUS_DRAFT` et émet `EstablishmentIncomplete($id, $reason)` (informatif, non bloquant — la création reste possible, l'opérateur corrige ensuite). `SignupAction` est alignée sur le même comportement — le premier établissement d'un nouveau groupe n'est plus jamais `STATUS_ACTIVE` par défaut. | `app/Domain/Establishment/Actions/CreateEstablishmentAction.php:65-67`, `SignupAction.php:119` |
| **M1-14** | Listener `NotifyExistingReservationsOnPause` sur `EstablishmentPaused` : itère `Reservation` confirmées dont `arrival_date >= now`, marque chacune `pending_reallocation` et émet `ReservationAffectedByEstablishmentPause` par ligne (notifications établissement + groupe). `EnsureEstablishmentActive` middleware ajoute `paused` aux états rejetant l'écriture d'exploitation. | nouveau `app/Domain/Establishment/Listeners/NotifyExistingReservationsOnPause.php`, `app/Http/Middleware/EnsureEstablishmentActive.php:31-90` |
| **M1-15** | Colonne `reopen_at` (timestamp nullable) sur `establishments`. Nouvelle commande `establishments:reactivate-paused` (quotidien via scheduler) qui appelle `ReactivateEstablishmentAction` sur tout `paused` avec `reopen_at <= today`. | nouvelle migration `2026_08_17_000001_add_reopen_at_to_establishments.php`, `app/Console/Commands/ReactivatePausedEstablishmentsCommand.php` |
| **M1-19** | Table `regulatory_mentions` (id, star_rating, country_code, mention_label, mention_template, is_active). Seeder Cameroun (3★/4★/5★). Service `RegulatoryMentionResolver::resolve(int $starRating, string $countryCode): string` consommé par la facturation et la fiche de police. | nouvelle migration `2026_08_17_000002_create_regulatory_mentions.php`, `app/Domain/Configuration/Services/RegulatoryMentionResolver.php` |
| **P1-6** | Migration `add_policies_to_rate_plans` : `cancellation_policy_id` (FK NOT NULL) + `guarantee_policy_id` (FK NOT NULL) sur `rate_plans`. `CreateRatePlanAction` et `UpdateRatePlanAction` refusent la publication (`is_published = true`) si l'un manque. | nouvelle migration `2026_08_17_000003_add_policies_to_rate_plans.php` |

### 3.2 Bug runtime — route `add-hotel`

Ajout d'**une ligne** dans `routes/api.establishment.php` :

```php
Route::post('add-hotel', [EstablishmentController::class, 'addHotel'])
    ->middleware(['auth:sanctum', 'group.context', 'require.permission:group.establishment.create']);
```

L'action est conçue pour un appelant de niveau groupe (création d'un établissement au sein du quota de la souscription) — d'où `group.context`. La méthode `EstablishmentController::addHotel`, `AddHotelToGroupRequest` et `AddHotelToGroupAction` existent déjà, ils n'ont jamais été branchés à une URL.

### 3.3 UI — dashboard de mise en exploitation

Nouvelle page `apps/app/app/(backoffice)/establishments/[id]/setup/page.tsx` :

- Header : nom de l'établissement, statut courant (`draft` / `active` / `paused` / `archived`), raison sociale.
- Composant `EstablishmentSetupChecklist` (réutilisable) : six lignes, chacune un pré-requis :
  1. **Structure physique** — `establishments.structure_complete` (compte bâtiments + étages > 0)
  2. **Devise et taxes** — `establishments.currency` ET `tax_id` non null
  3. **Politiques d'annulation et de garantie** — `cancellation_policies` ET `guarantee_policies` existent et sont actives
  4. **Séquences de numérotation** — `document_sequences` configurées pour `INVOICE`, `CREDIT_NOTE`, `REGISTRATION_CARD`
  5. **Tarification** — au moins un `rate_plan.is_published = true`
  6. **Organisation interne** — au moins un utilisateur avec un rôle d'administration d'établissement
- Chaque ligne : état coché/non-coché (icône et couleur de statut D-041), libellé en langage métier, lien direct vers l'écran de configuration.
- Bouton « Activer l'établissement » : désactivé tant que les six ne sont pas cochés ; activé, déclenche `ActivateEstablishmentAction` et confirme par toast.
- Bouton « Mettre en pause » (si `active`) : ouvre dialogue avec champ motif obligatoire (M1-14 traçabilité) + champ date de réouverture optionnelle (M1-15).

**Direction visuelle** : conforme à [D-044](../../00-vision/journal-decisions.md#d-044--direction-visuelle-ember--supersède-d-043) (Geist Sans + Geist Mono, palette Ember), à [direction-visuelle.md §4](../../03-developpement/direction-visuelle.md) (chasse fixe pour tous les chiffres porteurs de sens — la checklist utilise Geist Mono pour les compteurs « 3/6 bâtiments déclarés »), et aux six états d'écran obligatoires ([ui-ux.md §2](../../03-developpement/ui-ux.md#2-traiter-les-six-états--obligatoire)).

### 3.4 Permissions

Aucune permission catalogue nouvelle. Toutes les actions utilisent des permissions existantes :

- `ESTABLISHMENT_SETUP_VIEW` (à vérifier — sinon `group.establishment.read`)
- `ESTABLISHMENT_ACTIVATE` (existante)
- `ESTABLISHMENT_PAUSE` (existante)
- `ESTABLISHMENT_RESUME` (à vérifier — sinon `ESTABLISHMENT_ACTIVATE`)

Cohérent avec [ADR-0037](../decisions/0037-rbac-dynamique-composable.md) : aucun rôle catalogue n'est modifié, la composition libre (D-046) reste disponible à l'utilisateur qui compose ses rôles custom à partir de ces permissions.

---

## 4. Conséquences

### Positives

- L'ordre P1 devient un **fait observable** : un établissement qui passe en `active` a, par construction, ses six pré-requis remplis.
- Les opérations d'exploitation (réservation, encaissement, facturation) cessent de pouvoir viser un établissement `paused` sans signalement explicite.
- Le bug runtime `add-hotel` est corrigé, restaurant le contrat entre `AddHotelSheet` (front) et `EstablishmentController::addHotel` (back).
- La réouverture automatique évite les忘记 de remise en service manuels, point documenté comme source d'incidents en hôtellerie saisonnière.

### Négatives / dette assumée

- La règle M1-12 (devise+taxes) ne devient pas **bloquante** : un établissement reste créable en `draft`, l'opérateur corrige ensuite. Une règle dure aurait nécessité de rebrancher tout le flux d'invitation éditeur (D-024) — chantier dédié, hors scope.
- `EstablishmentIncomplete` est un événement informatif ; il sera routé côté UI par le dashboard, pas par une notification push.
- Le listener `NotifyExistingReservationsOnPause` est mis en pause (`pending_reallocation`) au sens « à traiter », pas « à annuler » — le sort final (relogement, annulation, confirmation) reste à la main de l'opérateur conformément à [Q2 M1](../../01-metier/modules/M01-etablissements.md#zones-ouvertes).
- Les mentions réglementaires (M1-19) ne sont pas reliées automatiquement au modèle de facture — la consommation downstream reste à faire au chantier M30 (folio → facture). Ce lot pose la **source de données** et le **service de résolution** ; le branchement à la génération de facture est un livrable séparé.

### Indépendance

- ❌ Aucun fichier commun avec le chantier 15 (portail plateforme).
- ⚠️ `BrandController` est partagé avec le portail groupe (BrandController est dans le namespace `Api\V1\Establishment` mais répond aux routes `group/brands` côté `routes/api.group.php`) — **ne pas toucher** dans ce lot.
- ❌ Aucun chevauchement avec les chantiers 1 (isolation fiche client) et 8 (règles hors points d'entrée).
- ⚠️ `EnsureEstablishmentActive` est middleware central : son extension à `paused` est vérifiée par `tests/Feature/MultiTenant/CloisonnementOfflineTest.php` (Vague 0.4) qui touche déjà cette middleware — risque de merge si le chantier 1 est en cours sur le même fichier. À coordonner dans le PR.

---

## 5. Validation

- Tests Pest : `RoomRequiresStructureTest`, `EstablishmentRequiresCurrencyAndTaxesTest`, `PauseBlocksNewReservationsTest`, `ReopenAtScheduledTest`, `RegulatoryMentionTest`, `RatePlanRequiresPoliciesTest`, `EstablishmentAddHotelRoutingTest`.
- Parcours navigateur (Playwright) :
  1. Création d'un nouvel établissement → dashboard `Mise en exploitation` 0/6 → configuration pas à pas → activation effective au 6/6.
  2. Mise en pause avec date de réouverture au surlendemain → simulation scheduler (`Carbon::setTestNow`) → établissement repassé `active` sans intervention.
  3. Mise en pause sans date → tentative de nouvelle réservation sur l'API → refus 409 + signalement des réservations existantes consultable côté UI.
- Documentation mise à jour dans le même lot : `M01-etablissements.md` (M1-7/12/14/15/18/19 conformes, écarts fermés), `niveau-etablissement/processus.md` (P1 outillé), `M06-configuration.md` (politiques obligatoires sur `rate_plans`), `plan.md` (nouveau chantier M1-outillage-P1).
