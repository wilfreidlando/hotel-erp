# M9 — Réservations

> **Statut** : lot 10 — soumis à validation
> **Le module le plus dense du produit** — il consomme presque tous les socles et alimente presque toute l'exploitation
> **Prérequis** : [M2](M02-chambres.md), [M3](M03-categories-chambres.md), [M6](M06-configuration.md), [M8](M08-tarification.md), [hors-ligne](../../02-architecture/offline-powersync.md)

---

## Objectif

> Centraliser la prise, la modification et le suivi de toute réservation, **quel que soit son canal d'origine**, en garantissant qu'on ne vend jamais deux fois la même nuit.

## Niveaux concernés

**Établissement uniquement.** Le groupe n'en voit que des agrégats. Un transfert vers un autre établissement du groupe n'est **pas** une lecture croisée mais une opération encadrée à deux consentements ([A17](../../02-architecture/permissions.md#9-consultation-inter-établissements)).

---

## Règles métier

### Cycle de vie

| # | Règle | Source |
|---|---|---|
| **M9-1** | États : brouillon · confirmée · garantie · check-in · check-out · annulée · **suspendue** · no-show | Specs V1 M9, confirmé |
| **M9-2** | Une réservation est créée depuis tout canal : réception, téléphone, courriel, site, agence en ligne, interface applicative, agence | Specs V1 M9, confirmé |
| **M9-3** | Une réservation porte une **catégorie**, pas nécessairement une chambre. L'attribution d'une chambre intervient plus tard | Tranché — [M3](M03-categories-chambres.md#le-point-à-ne-pas-confondre--catégorie-et-chambre) |
| **M9-4** | Une réservation **non garantie** peut être libérée automatiquement passé un délai paramétrable avant l'arrivée | Specs V1 M9, confirmé |
| **M9-5** | À la date d'arrivée, la réservation bascule en check-in ; en son absence, elle est requalifiée en **no-show** selon la politique applicable | Specs V1 M9, confirmé |

### Disponibilité et overbooking

| # | Règle | Source |
|---|---|---|
| **M9-6** | La disponibilité et le tarif sont vérifiés **en temps réel** à la demande de réservation | Specs V1 M9, confirmé |
| **M9-7** | La disponibilité affichée sur un canal ne dépasse **jamais** la disponibilité réelle | Specs V1 M10, confirmé |
| **M9-8** | Le taux d'**overbooking** maximal est défini par la politique de l'établissement et **ne peut être dépassé sans validation managériale** | Specs V1 M9, confirmé |
| **M9-9** | En cas de réservations simultanées sur des canaux différents, une règle de priorité définie s'applique automatiquement | Specs V1 M10, confirmé |
| **M9-10** | Une chambre sale, en cours de nettoyage, occupée, bloquée, hors service ou hors d'usage n'est **jamais** attribuable | Tranché — [M2-10, M2-11](M02-chambres.md#statuts) |

### Garantie

| # | Règle | Source |
|---|---|---|
| **M9-11** | La prise de garantie suit la **politique rattachée au tarif** : dépôt, empreinte, ou agence | Specs V1 M9, confirmé |
| **M9-12** | **L'empreinte bancaire n'est pas supposée disponible.** La politique de garantie doit admettre le dépôt en espèces, le pré-paiement et la caution comme alternatives de plein exercice | Tranché — [D-026](../../00-vision/journal-decisions.md#d-026--marché-cible-africain--le-paiement-se-limite-à-poser-labstraction-sans-connecteur) |
| **M9-13** | Aucune chambre n'est remise sans garantie valide, sauf dérogation managériale tracée | Specs V1 M14, confirmé |

### Modification, transfert, suspension

| # | Règle | Source |
|---|---|---|
| **M9-14** | Modification, prolongation, réduction de séjour et changement de chambre suivent la **politique de modification** | Specs V1 M9, confirmé |
| **M9-15** | Une **prolongation recalcule le prix** selon les tarifs applicables aux nuits ajoutées | Déduit de M8-1, à valider |
| **M9-16** | Un **transfert vers un autre établissement du groupe** suit la politique de transfert, conserve l'historique, et s'exécute **avec l'accord des deux établissements**, en laissant une trace dans les deux | Specs V1 M9 + tranché [A17](../../02-architecture/permissions.md#9-consultation-inter-établissements) |
| **M9-17** | Une **suspension temporaire** de séjour est possible dans la limite de durée définie par la politique. La chambre peut être libérée provisoirement à la vente **ou** bloquée, au choix. Le séjour reprend automatiquement à la date de retour | Specs V1 M9, confirmé |
| **M9-18** | Un transfert ou une suspension **conserve l'intégralité du folio et de l'historique** du séjour d'origine | Specs V1 M9, confirmé |

### Annulation et no-show

| # | Règle | Source |
|---|---|---|
| **M9-19** | Une annulation applique automatiquement la **politique d'annulation** rattachée au tarif | Specs V1 M9, confirmé |
| **M9-20** | Un no-show est requalifié selon la **politique de no-show** : délai de requalification, pénalité appliquée | Specs V1 M9, confirmé |
| **M9-21** | Une pénalité d'annulation ou de no-show est **imputée sur le folio**, jamais encaissée hors circuit | Déduit de [P7](../../00-vision/principes-directeurs.md#p7--largent-est-sacré), à valider |

### Groupes et allotements

| # | Règle | Source |
|---|---|---|
| **M9-22** | Un **allotement** est un quota de chambres réservé à l'avance pour une agence, un groupe ou un tour-opérateur | Specs V1 M9, confirmé |
| **M9-23** | Il est déclenché au-delà du seuil d'effectif défini par la **politique de groupe** | Specs V1 M9, confirmé |
| **M9-24** | Un allotement porte une **date de libération** au-delà de laquelle les chambres non confirmées redeviennent disponibles **sans intervention manuelle** | Specs V1 M9, confirmé |
| **M9-25** | Un allotement issu d'une vente commerciale ne peut être créé qu'**après signature effective du contrat** | Specs V1 M13, confirmé |

### Client et liste noire

| # | Règle | Source |
|---|---|---|
| **M9-26** | Le statut **liste noire** du client est vérifié automatiquement à la création de toute réservation | Specs V1 M9, confirmé |
| **M9-27** | Une alerte **bloquante** est présentée avant toute confirmation. La réservation d'un client en liste noire exige une **validation managériale explicite, tracée** | Specs V1 M9, confirmé |
| **M9-28** | Le périmètre d'application de la liste noire est **l'établissement**, jamais la plateforme | Tranché — [D-009](../../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance), voir écart M9-É1 |
| **M9-29** | La **libération tardive** au check-out est facturée **uniquement** sur la quantité d'heures supplémentaires saisie par l'opérateur (`late_checkout_hours`), au tarif horaire de la politique early/late active. **Sans quantité saisie, aucune charge n'est calculée ni créée** — même si l'heure de départ enregistrée (`actual_check_out_time`) dépasse l'heure de libération. Le supplément est posé sur le folio ouvert (clé d'idempotence par réservation) et suit le circuit d'encaissement normal : folio déséquilibré → paiement → clôture | Tranché — [D-071](../../00-vision/journal-decisions.md#d-071--la-libération-tardive-nest-facturée-que-sur-la-quantité-saisie-par-lopérateur) |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Réservation** | Engagement de séjour : référence, source, client, dates, occupants, catégorie, tarif, montant, état, garantie |
| **Ligne de réservation** | Détail par nuit ou par prestation |
| **Allotement** | Quota réservé pour un partenaire, avec date de libération |
| **Réservation de groupe** | Réservation mère et réservations filles |
| **Garantie** | Type, référence, date de prise |
| **Suspension** | Période d'interruption d'un séjour en cours |
| **Historique** | Trace de chaque changement d'état et de chaque modification |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M9 ← M3, M8 | Catégories, Tarification | Produit vendu et prix applicable |
| M9 ← M6 | Configuration | Politiques d'annulation, garantie, no-show, modification, transfert, overbooking, groupe |
| M9 ↔ M2 | Chambres | Attribution · disponibilité réelle |
| M9 ↔ M24 | CRM | Fiche client · **vérification liste noire** |
| M9 → M14 | Check-in/out | Bascule en séjour |
| M9 → M30 | Facturation | Ouverture du folio · pénalités |
| M9 ↔ M10 | Distribution | Réservations importées · disponibilité diffusée |
| M9 ← M12, M13 | Commercial | Allotements issus de contrats |
| M9 → M41 | Notifications | Confirmation · rappel · VIP attendu · no-show |
| M9 → M40 | BI | Volumétrie, ventes par canal, taux de conversion |

---

## Comportement hors-ligne

**Écriture hors-ligne avec revalidation — classe B** ([offline §5.2](../../02-architecture/offline-powersync.md#52-modules-en-écriture-hors-ligne-avec-revalidation)).

**Justification** : un client se présente au comptoir pendant une coupure. Refuser de le loger n'est pas acceptable.

**Le risque, énoncé sans détour** : une réservation prise hors-ligne **consomme une ressource partagée**. La chambre a pu être vendue entre-temps par un autre canal. C'est le cas le plus difficile de toute la stratégie hors-ligne.

| Étape | Comportement |
|---|---|
| Prise de réservation hors-ligne | Acceptée, sur la disponibilité connue localement |
| Remontée | **Revalidation obligatoire** de la disponibilité — implémentée (chantier 5, lot 7) |
| Conflit détecté | **Rejet possible** (`POST establishment/sync/reservations` → `reason_code: BUSINESS_REJECTION`), proposition de relogement **non construite** — `alternative` reste `null` dans la réponse |
| Au-delà de 48 h hors-ligne | Confirmation explicite de l'utilisateur, informé que la disponibilité est périmée ([O6](../../02-architecture/offline-powersync.md#ce-qui-se-passe-au-delà)) — **non construit** |

**Le sujet produit, pas technique** : le client est déjà dans l'hôtel quand le rejet arrive, parfois plusieurs heures après. L'interface doit savoir présenter ce rejet à un réceptionniste, et le processus de relogement — proposition automatique, escalade au chef de réception, geste commercial — doit être défini. Voir Q1. Le lot 7 s'est limité au contrat technique (revalidation + rejet typé) ; le relogement lui-même reste hors périmètre, explicitement.

**Pourquoi la preuve du chantier 5 s'arrête au serveur et au repository** : la prise de réservation hors-ligne est construite côté données, mais **aucun écran — back-office ou Terminal — ne permet de créer une réservation**. Aucun parcours navigateur de création ne peut donc être produit, ni en ligne ni hors-ligne. Voir écart M9-É12.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Créer, modifier une réservation | Réception, chef de réception |
| Attribuer une chambre | Réception |
| Prendre une garantie | Réception |
| Déroger à l'obligation de garantie | Chef de réception ou directeur — tracé |
| Annuler | Réception, selon la politique |
| Confirmer malgré une liste noire | Chef de réception ou directeur — tracé |
| Dépasser le taux d'overbooking | Directeur — tracé |
| Créer un allotement | Commercial, après signature du contrat |
| Transférer vers un autre établissement | Chef de réception des **deux** établissements |
| Suspendre un séjour | Chef de réception |

---

## Écarts avec le code actuel

Le module est **partiellement construit** — le cycle de base existe, les mécanismes commerciaux manquent.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M9-É1** | La vérification de liste noire s'appuie sur une fiche client **globale à toute la plateforme**. Un signalement dans un hôtel bloque le client **chez tous les autres clients du SaaS**, concurrents compris | **Critique** | Tranché — M9-28, [É1/É2](../../02-architecture/multi-tenant.md#10-écarts-identifiés-avec-le-code-actuel) |
| **M9-É2** | **Les allotements n'existent pas.** Ni quota, ni date de libération, ni libération automatique. Les réservations de groupe, les agences et les tours-opérateurs sont sans support. **Construits après M12** ([D-031](../../00-vision/journal-decisions.md#d-031--le-b2b-contractuel-passe-avant-les-allotements)) | **Élevée** | Tranché — M9-22 à M9-25 |
| **M9-É3** | **L'overbooking n'existe pas** : ni politique, ni taux, ni validation de dépassement | **Élevée** | Tranché — M9-8 |
| **M9-É4** | **La suspension de séjour n'existe pas** : ni état, ni politique, ni reprise automatique | **Élevée** | Tranché — M9-1, M9-17 |
| **M9-É5** | **Le transfert inter-établissements n'existe pas.** Seul le changement de chambre interne est implémenté | **Élevée** | Tranché — M9-16 |
| **M9-É6** | Les montants sont stockés avec **deux décimales figées** et une devise par défaut européenne — incompatible avec le franc CFA et son arrondi au multiple de 25 | **Élevée** | Tranché — [D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun), [D-032](../../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |
| **M9-É7** | Une chambre **occupée** est considérée comme attribuable par le module Chambres. Risque de double attribution — sur les **deux** points d'entrée qui attribuent une chambre : une nouvelle réservation (`AssignRoomToReservationAction`) et un changement de réservation (`TransferRoomAction`, rehousing) | **Critique** | ✅ **Fermé (chantier 17, Vague 3, 21 août 2026)** — le volet « nouvelle réservation » était déjà fermé (M2-É1, Vague 1, `Room::isAssignable()` exclut `OCCUPIED_*`). Le volet « changement de réservation » utilisait déjà la même source de vérité (`TransferRoomAction` appelle `$newRoom->isAssignable()`) mais n'avait **jamais été testé** ; en écrivant la preuve, un défaut réel et plus grave a été trouvé et corrigé dans le même lot : sans `lamport_seq` explicite, `ChangeRoomStatusAction` traitait l'appel de `TransferRoomAction` comme "pas plus récent" (LWW, `Room::isNewerThan()`) dès que la chambre avait déjà un `lamport_seq` positif — le cas normal — et **ignorait silencieusement l'écriture du statut**. Un transfert semblait réussir (la ligne de réservation pointait vers la nouvelle chambre) alors que l'ancienne chambre restait occupée et la nouvelle restait vacante en base, ouvrant exactement le risque de double attribution que cette règle doit fermer. Corrigé en faisant allouer par `TransferRoomAction` un `lamport_seq` frais (`LamportClock::next()`, même patron qu'`AssignRoomToReservationAction`) pour chacun des deux changements de statut qu'il déclenche. Verrou `lockForUpdate()` posé sur la chambre cible (anti-concurrence, même patron que M9-É18). Preuve : `TransferRoomActionTest` (4 cas : refus chambre occupée-propre, refus chambre occupée-sale, aucune mutation sur refus, transfert réussi vers une chambre vacante avec vérification des deux statuts de chambre) |
| ~~**M9-É8**~~ | ~~Aucune **revalidation métier à la remontée** d'une réservation prise hors-ligne. Elle serait acceptée sans vérification de disponibilité~~ — **corrigé** (chantier 5, lot 7, 2026-08-20) : `CheckReservationAvailabilityAction` (créneau = chambres de la catégorie − chambres bloquées/hors-service/hors-d'usage sur la période − réservations qui tiennent déjà le créneau) est appelée par `CreateReservationAction` et par `UpsertReservationAction` (remontée) avant toute création ou tout déplacement de séjour. Un rejet produit `reason_code: BUSINESS_REJECTION`, jamais une acceptation silencieuse | ~~Élevée~~ | Résolu — [O-É4](../../02-architecture/offline-powersync.md#8-écarts-identifiés-avec-le-code-actuel) |
| **M9-É11** | **M9-6/M9-7 n'étaient vérifiées nulle part, y compris en ligne** — découvert en corrigeant M9-É8 : aucune requête de disponibilité n'existait avant `CheckReservationAvailabilityAction`, offline ou online. Une réservation en ligne pouvait donc, elle aussi, être créée sur une catégorie déjà entièrement vendue. Corrigé dans le même lot : le guichet en ligne (`ReservationController::store` → `CreateReservationAction`) applique désormais le même contrôle que la remontée hors-ligne — une seule Action fait autorité | **Critique** | Résolu (chantier 5, lot 7, 2026-08-20) |
| **M9-É9** | La prolongation de séjour ne **recalcule pas le prix** | **Élevée** | Tranché — M9-15 |
| **M9-É10** | Aucune libération automatique d'une réservation non garantie passé le délai | **Moyenne** | Tranché — M9-4 |
| ~~**M9-É12**~~ | ~~Aucun écran ne permet de créer une réservation.~~ — **corrigé** (chantier 21, 2026-08-20) : `ReservationCreateSheet` (`hotel-erp-web/apps/app/src/features/reservations/presentation/reservation-create/`, 6 fichiers — orchestrateur + sections client/séjour/canal/plan tarifaire + étape garantie) appelle réellement `useCreateReservation()` depuis les deux boutons « Nouvelle réservation » de `reservation-list-page.tsx`. Couvre client (recherche d'un client existant via `GuestController::search` ou saisie directe walk-in), catégorie de chambre, dates, occupants, canal d'origine, plan tarifaire optionnel, et enchaîne une prise de garantie optionnelle (M9-11/M9-12) sur la réservation créée. Toujours **back-office uniquement** — le Terminal reste hors périmètre (défauts de raccordement offline documentés séparément, chantier 5) | ~~Critique~~ | Résolu (chantier 21, 2026-08-20) |
| ~~**M9-É13**~~ | ~~La vérification de liste noire à la création (M9-26/M9-27) n'est appliquée nulle part côté serveur~~ — **corrigé** (chantier M9, 2026-08-21) : `EnsureGuestNotBlacklistedAction` (nouvelle Action, appelée par `CreateReservationAction` avant toute écriture — ligne, compteur Lamport) vérifie `Guest::isBlacklisted()` sur le `guest_id` de la réservation ; sans `guest_id` ou pour un client non signalé, no-op. Client signalé sans raison de dérogation → lève `BlacklistedGuestException` (désormais réellement levée — elle était code mort depuis sa création), mappée en 422 `BLACKLISTED_GUEST` (nouveau code, même statut que `GUARANTEE_REQUIRED` pour le cas symétrique M9-13). Client signalé avec raison → la réservation est créée avec la dérogation tracée dès l'écriture (`blacklist_waived_by_user_id`/`blacklist_waiver_reason`/`blacklist_waived_at`, colonnes symétriques au triplet `guarantee_waived_*`), et `GuestBlacklistWaived` est émis une fois la ligne créée — contrairement au cas check-in, la réservation n'existe pas encore au moment du contrôle : l'Action reste pure (aucune écriture, aucun événement) et retourne la trace à `CreateReservationAction`, qui persiste puis émet. `CreateReservationRequest::authorize()` exige le rôle `head_receptionist` ou `director` dès qu'une `blacklist_waiver_reason` est fournie (même garde que `CheckInRequest` pour M9-13) — un rôle non autorisé qui fournit quand même une raison est refusé (403), jamais ignoré silencieusement. `Guest::find()` étant scopé établissement par `BelongsToTenant`, un `guest_id` d'un autre établissement résout en `null` et n'est jamais traité comme signalé (M9-28, vérifié par test). Preuve : `EnsureGuestNotBlacklistedActionTest` (6 cas, unitaire, dont l'isolation inter-établissement) + `ReservationBlacklistTest` (4 cas, HTTP bout en bout). **Complément frontend, régression corrigée** (chantier M9 suite, 2026-08-21) : ce blocage serveur désormais réel a rendu `POST establishment/reservations` systématiquement refusant (422 `BLACKLISTED_GUEST`) pour un client signalé, alors que `reservation-create-guest-section.tsx` n'affichait encore que l'ancienne alerte informative héritée du temps où M9-27 n'était pas appliquée — aucun moyen de fournir `blacklist_waiver_reason`. Corrigé : `GuestSection` affiche désormais un champ de motif (visible et actif uniquement pour `head_receptionist`/`director`, via le nouveau hook `useHasEstablishmentRole()` — `hotel-erp-web/apps/app/src/application/rbac/useHasEstablishmentRole.ts`, reflétant côté client la même garde que `CreateReservationRequest::authorize()` ; masqué avec message explicite pour tout autre rôle), `reservation-create-sheet.tsx` l'envoie uniquement quand le client sélectionné est signalé, et `use-api-error.ts` traduit `BLACKLISTED_GUEST` en langage métier (le 403 générique existant couvrait déjà le rôle non autorisé) | ~~Critique~~ | Résolu (chantier M9, 2026-08-21) |
| **M9-É18** | **Aucun verrou anti double-vente à la création de réservation.** `CheckReservationAvailabilityAction` (qui fait autorité, M9-É8/M9-É11) ne faisait que des `count()` simples, sans verrouillage — deux créations concurrentes sur la dernière chambre libre d'une catégorie pouvaient toutes deux lire « disponible » avant que l'une ne committe (race TOCTOU classique), malgré l'objectif explicite « garantir qu'on ne vend jamais deux fois la même nuit » déjà écrit dans le docblock de l'Action | **Critique** | ✅ **Fermé (chantier 24, 21 août 2026)** — verrou mutex posé par les deux appelants en écriture (`CreateReservationAction`, `UpsertReservationAction` pour le cas modification de séjour), pas dans l'Action de vérification elle-même (partagée avec l'écran de disponibilité en lecture seule, où un verrou coûterait de la contention pour rien) : `Room::where(établissement, catégorie)->lockForUpdate()->get()` avant l'appel à `isAvailable()`, même patron mutex que `AssignRoomToReservationAction` |
| **M09-É20** | **Front — l'échec de chargement de la liste des réservations retombait silencieusement sur l'état Vide** (« Aucune réservation »), indiscernable d'une liste réellement vide. En creusant ce point, constat plus large : **aucune route `establishment/reservations/*` (confirmer, annuler, check-in/out, garantie, transfert) ne porte de middleware `require.permission`, contrairement aux routes chambres** (`establishment/rooms/*`) qui, elles, sont gardées. Une garde de droit côté écran (`useHasPermission`) aurait donc masqué des actions sans qu'aucune permission réelle ne les protège côté serveur — sécurité en trompe-l'œil. Non construite pour cette raison | **Élevée (front) / à trancher (backend)** | **Front fermé (chantier 24, 21 août 2026)** — état Erreur dédié (`PageError`, remplace la confusion avec l'état Vide). **Absence de garde de permission côté backend : signalée, non tranchée dans ce chantier** — définir le périmètre de permissions sur les actions de réservation est une décision de conception (quels rôles, quelles actions) qui dépasse une correction de vue ; à traiter comme son propre chantier, sur le modèle de ce qui existe déjà pour les chambres |
| **M9-É19** | **Deux définitions divergentes de « chambre disponible ».** `ReservationController::availability()` (écran de disponibilité) et `CheckReservationAvailabilityAction` (qui fait autorité à la création) réimplémentaient chacune leur propre liste de statuts « occupant une chambre », incohérentes entre elles — alors qu'une méthode canonique `ReservationStatus::holdsRoom()` existait déjà dans le code sans être utilisée nulle part. Bug opérationnel réel : l'Action traitait `CHECKED_OUT` comme occupant toujours la catégorie, bloquant indéfiniment sa disponibilité après le départ du client ; l'écran, lui, oubliait `PENDING_REALLOCATION` | **Élevée** | ✅ **Fermé (chantier 24, 21 août 2026)** — les deux points remplacés par une source unique (`ReservationStatus::holdingRoomValues()` + scope `Reservation::scopeHoldingRoom()`), appliquant une règle déjà tranchée dans le code (pas une nouvelle décision) : depuis ce correctif, `availability()` n'affiche plus jamais une chambre vendable que la création refuserait |
| ~~**M9-É17**~~ | ~~Découvert en corrigeant M9-É13 : le circuit hors-ligne (`UpsertReservationAction` → `SyncReservationInput::fromPayload()`) ne porte aucun champ `blacklist_waiver_reason`.~~ — **corrigé** (chantier M9, 2026-08-21) : `SyncReservationsController::upsert()` valide désormais `reservations.*.blacklist_waiver_reason` (`nullable|string|max:200`, même limite que `CreateReservationRequest`) ; `SyncReservationInput` porte le champ et le transmet à `UpsertReservationAction`, qui le passe à `CreateReservationInput::blacklist_waiver_reason` exactement comme le fait la branche de création du guichet en ligne — aucun second mécanisme, même chemin jusqu'à `EnsureGuestNotBlacklistedAction`. Un rejet (client signalé, sans raison) produit `reason_code: BLACKLISTED_GUEST` dans `data.rejected[]`, au même format typé que `LAMPORT_CONFLICT`/`BUSINESS_REJECTION` déjà en place sur ce circuit — jamais une exception HTTP brute. En construisant le test de bout en bout, un second défaut est apparu et corrigé dans le même lot : `UpsertReservationAction` passait `created_by_user_id: null` pour toute création hors-ligne (pas seulement liste noire) ; `CreateReservationAction` en dérive `actorId` par `(string) null` = chaîne vide, que `EnsureGuestNotBlacklistedAction` aurait écrite telle quelle dans `blacklist_waived_by_user_id` (colonne UUID) — échec en base dès qu'une dérogation était réellement exercée hors-ligne. Corrigé en réutilisant le patron déjà posé par `SyncRoomsController::$actorId` (M-EX-13, 9 août 2026, même défaut sur `room_status_history.changed_by_user_id`) : `SyncReservationsController` résout l'utilisateur authentifié de la session de synchronisation (`$request->user()?->getAuthIdentifier()`) et le porte jusqu'à `created_by_user_id`. **Zone ouverte non tranchée ici** : le circuit hors-ligne (`SyncReservationsController`) n'a **historiquement aucun contrôle de rôle sur aucun de ses champs** — contrairement au guichet en ligne où `CreateReservationRequest::authorize()` exige `head_receptionist`/`director` pour fournir `blacklist_waiver_reason` (403 sinon). Vérifié : aucune trace de `RequiresEstablishmentRole` ni d'équivalent dans `SyncReservationsController` ou tout autre contrôleur du namespace `Api\V1\Sync`. Ajouter un contrôle de rôle isolément sur ce seul champ, sans base pour le reste du circuit hors-ligne, serait un mécanisme bancal et à sens unique — non fait. Preuve : `ReservationSyncTest` (2 cas ajoutés — refus sans raison, création tracée avec raison) | ~~**Moyenne**~~ | Résolu (chantier M9, 2026-08-21) — contrôle de rôle sur la remontée hors-ligne : zone ouverte, voir Q6 |
| **M9-É14** | Audit de cohérence en lecture seule côté `hotel-erp-web` (chantier 22, 2026-08-21) — plusieurs écarts entre l'écran Réservations et le reste du dépôt : (1) trois définitions concurrentes de `RESERVATION_STATUS_LABEL`/`_VARIANT` (`packages/domain-types`, `features/reservations/domain/reservation.ts`, registre canonique `status-registry.ts`) qui avaient divergé ; (2) le 9e statut backend `PENDING_REALLOCATION` (M1-14, [D-057](../../00-vision/journal-decisions.md)) était invisible côté écran — badge à `undefined`, aucune action disponible malgré `canTransitionTo()` qui autorise confirmer/garantir/check-in/annuler/no-show depuis cet état ; (3) `RoomMoveDialog` (`features/reservation-actions/`), fonctionnel et adossé à `TransferRoomAction`, n'était rendu par **aucun** écran ; (4) `useConfirmReservation`/`useCancelReservation`/`useTakeGuarantee` n'étaient appelés **nulle part** hors création — la cellule Actions de la liste ignorait silencieusement `confirm`/`cancel`/`guarantee` pourtant retournés par `availableReservationActions()` pour DRAFT/PENDING/CONFIRMED/GUARANTEED ; (5) `payment-dialog.tsx` affichait `p.method` brut (`CASH`, `BANK_TRANSFER`…) au lieu du libellé du registre ; (6) `folio/domain/folio.ts` portait un statut `SUSPENDED` fantôme (absent du backend, déjà signalé comme tel dans `status-labels.ts` mais jamais corrigé ici) ; (7) un hook `useMarkNoShow("")` instancié sans jamais être utilisé ; (8) repli sur `"EUR"` codé en dur à quatre endroits du parcours check-in/check-out/paiement (incompatible avec le marché cible Cameroun/XAF, [D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun)) ; (9) décimales monétaires figées à deux (`step="0.01"`, `.toFixed(2)`) alors que le nombre de décimales est une propriété de la devise (franc CFA : zéro). **Corrigé** : les trois définitions de statut convergent vers `status-registry.ts` (seule source encore consommée ; les deux autres n'exportent plus de doublon), `PENDING_REALLOCATION` y est ajouté avec libellé métier (« En attente de reclassement »), variante `warning` et les 5 actions correspondantes dans `availableReservationActions()` ; `RoomMoveDialog` est raccordé depuis `reservation-list-page.tsx` (bouton « Changer de chambre », visible sur une réservation CHECKED_IN avec chambre assignée) ; confirmer/annuler/garantir sont câblés dans la liste — confirmer en appel direct (action non destructive), annuler via une modale dédiée à motif obligatoire (`CancelReservationDialog`, même patron que le no-show), garantir en réutilisant la modale de la création (`GuaranteeStep`, désormais paramétrable en titre/description pour ne pas afficher « réservation créée » hors contexte de création) ; le libellé de paiement utilise désormais `PAYMENT_MODE_LABEL` ; `SUSPENDED` est retiré de `folio/domain/folio.ts` ; le hook mort est supprimé ; les replis `"EUR"` sont remplacés par la devise réelle (devise du folio, puis devise de base de l'établissement via `useCurrencyConversion()` — même mécanisme que `billing-page.tsx` — et, côté PowerSync hors-ligne, la devise de l'établissement lue en local, comme le fait déjà `PowerSyncPosRepository`) ; les décimales figées sont remplacées par un nouvel utilitaire `getCurrencyDecimals`/`getCurrencyStep` (`presentation/formatters.ts`) dérivé d'`Intl.NumberFormat`, réutilisant le même principe que `formatCurrency`. **Point résiduel tranché depuis** (arbitrage porteur produit, 2026-08-21) : `ARCHIVED` et son action `archive` — invention pure côté front, aucun statut backend, aucun endpoint, aucun bouton ne l'appelait — ont été **retirés** de `features/reservations/domain/reservation.ts` plutôt que construits, faute de toute règle M9 numérotée les justifiant | **Moyenne** (aucune perte de donnée ni risque financier — incohérences d'affichage et actions manquantes à l'écran) | Résolu (chantier 22, 2026-08-21) |

| **M9-É15** | **M9-13 n'était appliquée nulle part** — `CheckInOutController::checkIn()` n'appelait jamais `Reservation::isGuaranteed()` avant d'ouvrir le folio et de remettre la chambre : `GuaranteeRequiredException` existait, mappée en 422 `GUARANTEE_REQUIRED`, mais n'était levée nulle part dans le dépôt. **Corrigé** (chantier M9, 2026-08-21) : `EnsureCheckInGuaranteeAction` (nouvelle Action dédiée, appelée avant tout effet de bord du check-in) lève l'exception si la réservation n'est pas garantie et qu'aucune raison de dérogation n'est fournie ; sinon trace la dérogation (`guarantee_waived_by_user_id`/`guarantee_waiver_reason`/`guarantee_waived_at`, nouvelles colonnes symétriques à `guarantee_taken_at`) et émet `GuaranteeWaived`. `CheckInRequest::authorize()` exige le rôle `head_receptionist` ou `director` (« Chef de réception ou directeur », §Rôles et permissions) dès qu'une raison de dérogation est fournie — un rôle non autorisé qui fournit quand même une raison est refusé (403), jamais ignoré silencieusement. Preuve : `EnsureCheckInGuaranteeActionTest` (4 cas, unitaire) + `CheckInGuaranteeTest` (4 cas, HTTP bout en bout) | **Critique** | Résolu (chantier M9, 2026-08-21) |
| **M9-É16** | **Le circuit M1-14 (signalement des réservations existantes à la mise en pause) n'a jamais fonctionné**, en contradiction avec le statut « Tranché » affiché jusqu'ici sur M1-É7 côté fiche M1 : (1) `NotifyExistingReservationsOnPause` étendait `App\Domain\Support\BaseListener`, une classe absente du dépôt — fatal PHP dès l'événement `EstablishmentPaused` ; (2) le listener référençait des constantes `Reservation::STATUS_*` inexistantes et une colonne `arrival_date` absente de `reservations` (la vraie colonne est `check_in_date`) ; (3) la migration censée autoriser le statut `PENDING_REALLOCATION` (`2026_08_17_000006_add_pending_reallocation_status.php`) supprimait une contrainte CHECK sous un nom (`reservations_status_check`) qui ne correspondait à AUCUNE contrainte réelle (la contrainte posée à la création s'appelle `reservations_status_chk`) — le `DROP` était un no-op silencieux, les deux contraintes coexistaient, et l'ancienne (sans `PENDING_REALLOCATION`) bloquait systématiquement l'écriture ; (4) `ReservationAffectedByEstablishmentPause` redéclarait `establishmentId` comme sa propre propriété promue `readonly` en plus de celle héritée de `DomainEvent` — `Error: Cannot modify readonly property` à CHAQUE instanciation, sans exception. **Corrigé** (chantier M9, 2026-08-20/21) : `BaseListener` créé (socle minimal) ; constantes/colonne corrigées ; nouvelle migration `2026_08_22_000003_drop_stale_reservations_status_chk.php` supprime la contrainte fantôme sous son vrai nom ; l'événement ne redéclare plus `establishmentId`. Preuve : `NotifyExistingReservationsOnPauseTest` (3 cas — transition réelle, événement par réservation affectée, réservations non concernées non touchées — via `PauseEstablishmentAction` réel, pas un appel direct à `handle()`) | **Critique** | Résolu (chantier M9, 2026-08-20/21) — corrige la fiche M1 (§M1-É7, ligne « Écarts fermés le 17 août 2026 ») qui affirmait à tort le circuit fonctionnel |

**Constat non tranché, hors périmètre de ce chantier** : en vérifiant M9-É15/M9-É16 par des tests HTTP bout en bout (jusqu'ici absents), plusieurs bugs supplémentaires sont apparus, sans lien avec la garantie ou la mise en pause, chacun bloquant à sa façon le parcours check-in/check-out réel : `PostChargeInput` (Folio, M14/M30) a un paramètre `tax_id` déclaré avec valeur par défaut mais qui lève `ArgumentCountError` s'il n'est pas passé explicitement (quirk PHP 8.3 documenté sur la classe elle-même) — corrigé uniquement sur l'appelant M9-19 (`CancelReservationAction`), les 3 autres appelants (`MarkNoShowAction`, `PostNightlyRoomChargeAction`, `CheckInOutController` early/late fee) restent potentiellement affectés ; le listener de fidélité (Sprint C5, M26 — `CreditLoyaltyPointsAction`) était enregistré sans méthode explicite (Laravel appelait `__invoke()` sur une Action qui n'expose que `execute()`) — fatal sur CHAQUE check-in réussi, corrigé dans `DomainServiceProvider` car bloquant pour vérifier M9-É15 en HTTP ; `guests.establishment_id` NOT NULL depuis le 9 août 2026 (M9-É1) jamais répercuté sur la fixture `CheckInOutContractTest` ; `EnsureEstablishmentActive` refuse 402 sans abonnement de groupe actif et aucune fixture de test n'en crée un (aucune `SubscriptionFactory`/`PlanFactory` n'existe dans ce dépôt) ; `ChangeRoomStatusAction` applique un garde LWW et le check-in ne passe jamais `lamport_seq` dans `ChangeRoomStatusInput` (contrairement au check-out) — la mise à jour du statut de la chambre peut être silencieusement ignorée ; `EarlyLatePolicy::create([...'id' => ...])` lève `MassAssignmentException` (`id` absent de `$fillable`) ; le check-out lève `Call to a member function all() on array` sur un folio soldé, cause non creusée. Voir `tests/Feature/Api/V1/Reservation/CheckInOutContractTest.php`, docblock de la classe.

**Ce qui est conforme** : cycle d'états avec transitions contrôlées · réservation mère et filles pour les groupes · devis, confirmation, annulation, no-show, prolongation, changement de chambre, prise de garantie (M9-11/M9-12, écran chantier 21) · exception de garantie requise, **désormais réellement levée au check-in (M9-13, M9-É15)** · **vérification liste noire à la création, avec dérogation managériale tracée, désormais réellement appliquée (M9-26/M9-27, M9-É13)** · détection de dérive de prix · champs hors-ligne et horloge logique · imputation de la nuitée · **disponibilité vérifiée en temps réel, en ligne et hors-ligne (M9-6/M9-7)** · **création de réservation depuis l'écran, walk-in inclus (M9-É12)** · **statuts, actions et devise cohérents entre l'écran, le registre canonique et le backend, y compris le 9e statut `PENDING_REALLOCATION` (M9-É14)** · **signalement des réservations à la mise en pause, réellement fonctionnel de bout en bout (M1-14, M9-É16)** · **dérogation liste noire disponible dès la remontée hors-ligne, même champ et même Action qu'en ligne (M9-É17)**.

---

## Zones ouvertes

**Q1 — Que se passe-t-il quand une réservation hors-ligne est rejetée ?** Le client est déjà présent. Proposition automatique de relogement dans une catégorie disponible, escalade au chef de réception, geste commercial paramétré ? *Ma recommandation : relogement automatique proposé dans une catégorie égale ou supérieure sans surcoût, avec escalade si aucune n'est disponible.* C'est un sujet de satisfaction client, à trancher avec le terrain.

**Q2 — La liste noire est-elle établissement ou groupe ?** M9-28 pose l'établissement. Mais un client indésirable dans un hôtel du groupe l'est souvent dans les autres. *Ma recommandation : signalement au niveau établissement, avec une **alerte informative** — non bloquante — dans les autres établissements du groupe via l'annuaire de correspondance. Le caractère bloquant reste une décision de chaque établissement.* À trancher en M24.

**Q3 — Quelle règle de priorité entre canaux simultanés ?** M9-9 l'exige sans la définir. Premier arrivé, canal direct prioritaire, ou tarif le plus élevé ? *Ma recommandation : premier arrivé, sans exception — toute autre règle est invérifiable par le client et source de litige.*

**Q4 — Une réservation prise hors-ligne peut-elle être garantie ?** La garantie suppose souvent un encaissement, donc le réseau. Faut-il autoriser une réservation hors-ligne non garantie avec régularisation à la reconnexion ? *Ma recommandation : oui, avec garantie en espèces acceptée hors-ligne et régularisation obligatoire signalée.*

**Q5 — Une pénalité d'annulation en pourcentage (M9-19, `CancellationPolicy.penalty_type = 'percent'`) porte-t-elle sur une nuit ou sur le montant total du séjour ?** `CancelReservationAction` (implémentation actuelle) prend `reservation.total_amount` — le séjour entier — par analogie avec le sens usuel d'« pénalité de 50 % » côté hôtelier. `NoShowPolicy` (M9-20), pour comparaison, applique son pourcentage à `nightly_rate` — une seule nuit —, ce qui est cohérent avec la nature d'un no-show (défaut sur le premier soir seulement). Les deux politiques ont des colonnes `penalty_value`/`penalty_type` indépendantes et rien n'impose qu'elles partagent la même base de calcul, mais l'écart de sémantique entre les deux n'est tranché par aucune règle M9 numérotée. *Ma recommandation : garder le montant total du séjour pour l'annulation (l'usage hôtelier courant d'« pénalité de X % » porte sur la réservation, pas sur une nuit) — mais c'est un arbitrage produit, pas une déduction technique.*

**Q6 — Le circuit de synchronisation hors-ligne doit-il porter un contrôle de rôle ?** Constaté en corrigeant M9-É17 (2026-08-21) : `SyncReservationsController` (et, plus largement, tout contrôleur du namespace `Api\V1\Sync` — vérifié sur `SyncRoomsController`) n'a **jamais** porté de contrôle de rôle sur aucun de ses champs, y compris sur des champs déjà sensibles côté guichet en ligne (ex. `guest_id`, changement de statut). `blacklist_waiver_reason` est désormais transmis par ce circuit (M9-É17), mais **sans** l'équivalent de la garde `CreateReservationRequest::authorize()` (rôle `head_receptionist`/`director` requis pour fournir une raison) : un rôle quelconque avec un accès de synchronisation valide peut aujourd'hui faire passer une dérogation liste noire hors-ligne. Non tranché ici — le circuit `Request::validate()` d'un contrôleur de sync n'a pas d'équivalent `FormRequest::authorize()`, et fabriquer un contrôle isolé sur ce seul champ, sans base pour le reste du circuit, serait un mécanisme à sens unique et bancal plutôt qu'une réponse au problème réel. *Sujet à trancher au niveau du circuit hors-ligne dans son ensemble, pas réservation par réservation — hors périmètre de ce constat.*
