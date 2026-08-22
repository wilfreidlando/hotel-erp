# M14 — Check-in / Check-out

> **Statut** : lot 11 — soumis à validation
> **Le moment le plus critique de l'exploitation** — expérience client et sécurisation financière du séjour
> **Prérequis** : [M2](M02-chambres.md), [M9](M09-reservations.md), [M6](M06-configuration.md), [M39](M39-gestion-documentaire.md), [hors-ligne](../../02-architecture/offline-powersync.md)

---

## Objectif

> Encadrer l'arrivée et le départ du client de façon que **l'hôtel soit toujours payé, toujours en règle, et que le client attende le moins possible** — y compris sans réseau.

## Niveaux concernés

**Établissement uniquement.** Ni le groupe ni l'éditeur n'ont accès à un check-in.

---

## Règles métier

### Arrivée

| # | Règle | Source |
|---|---|---|
| **M14-1** | L'identité du client est vérifiée à l'arrivée. Le **check-in préalable en ligne ne dispenserait pas** de ce contrôle | Specs V1 M29, confirmé — sans objet tant que [D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système) s'applique |
| **M14-2** | La **fiche de police** est générée automatiquement, obligatoire, et conservée selon la réglementation locale | Specs V1 M14, confirmé |
| **M14-3** | Une **garantie valide** est prise **avant** remise des accès à la chambre | Specs V1 M14, confirmé |
| **M14-4** | Aucune chambre n'est remise sans garantie valide, **sauf dérogation managériale tracée** | Specs V1 M14, confirmé |
| **M14-5** | La garantie admet le **dépôt en espèces, le pré-paiement et la caution** comme alternatives de plein exercice à l'empreinte bancaire | Tranché — [D-026](../../00-vision/journal-decisions.md#d-026--marché-cible-africain--le-paiement-se-limite-à-poser-labstraction-sans-connecteur) |
| **M14-6** | Un **folio est ouvert** à l'arrivée. Il porte toutes les consommations du séjour | Specs V1 M14, confirmé |
| **M14-7** | Le check-in fait passer la chambre en **occupée** | Specs V1 M2, confirmé |
| **M14-8** | Une alerte **liste noire** est présentée avant validation. Le check-in d'un client signalé exige une validation managériale tracée | Specs V1 M24, confirmé |
| **M14-9** | Les **préférences du client** sont restituées à la réception dès son identification | Specs V1 M25, confirmé |
| **M14-10** | Un **check-in anticipé** applique le supplément prévu par la politique correspondante | Specs V1 M14, confirmé |

### Pendant le séjour

| # | Règle | Source |
|---|---|---|
| **M14-11** | Des suppléments et articles additionnels peuvent être imputés **à tout moment** sur le folio : lit supplémentaire, télévision, coffre-fort, location d'équipement | Specs V1 M14, confirmé |
| **M14-12** | La **main courante** consigne chronologiquement tous les événements et changements d'état : arrivée, changement de statut, incident, VIP, transaction | Specs V1 M14, confirmé |
| **M14-13** | La main courante est **en lecture seule une fois l'événement consigné**. Toute correction se fait par **ajout d'une nouvelle entrée**, jamais par modification | Specs V1 M14, confirmé |
| **M14-14** | La main courante est consultable **par shift et par client** | Specs V1 M14, confirmé |

### Départ

| # | Règle | Source |
|---|---|---|
| **M14-15** | Le contrôle du minibar, des consommations de restauration et de blanchisserie précède l'édition de la facture | Specs V1 M14, confirmé |
| **M14-16** | Le check-out **ne peut être finalisé tant qu'une consommation ou un supplément n'a pas été imputé** sur le folio | Specs V1 M14, confirmé |
| **M14-17** | Le règlement est encaissé et la **garantie résiduelle est libérée** après contrôle | Specs V1 M14, confirmé |
| **M14-18** | Un **check-out tardif** applique le supplément prévu par la politique correspondante | Specs V1 M14, confirmé |
| **M14-19** | Le check-out fait passer la chambre en **sale** | Specs V1 M2, confirmé |
| **M14-20** | Un solde impayé après le départ bascule en **créance** | Specs V1 M30, confirmé |
| **M14-21** | Une consommation constatée **après le départ** — minibar notamment — peut être facturée a posteriori si une garantie est encore active | Specs V1 M17, confirmé |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Séjour** | La réservation passée en état check-in, avec sa chambre attribuée |
| **Folio** | Compte du séjour, portant charges et règlements |
| **Garantie** | Type, montant, référence, date de prise, date de libération |
| **Fiche de police** | Document réglementaire généré à l'arrivée |
| **Pièce d'identité** | Document capturé, chiffré, à durée de conservation encadrée |
| **Entrée de main courante** | Événement consigné, immuable |
| **Supplément** | Article ou prestation imputé en cours de séjour |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M14 ← M9 | Réservations | Le séjour à ouvrir |
| M14 ↔ M2 | Chambres | Passage en occupée puis en sale |
| M14 ← M6 | Configuration | Politiques de garantie, caution, early / late |
| M14 ↔ M24, M25 | CRM, Préférences | Alerte liste noire · préférences restituées |
| M14 → M39 | Documents | Fiche de police · pièce d'identité |
| M14 ↔ M30 | Facturation | Ouverture et clôture du folio · facture finale |
| M14 → M31 | Caisse | Encaissement |
| M14 ← M17, M19, M18, M21 | Consommations | Minibar, restauration, blanchisserie, spa à consolider |
| M14 → M15 | Housekeeping | Départ effectué, chambre à nettoyer |
| M14 → M27 | Réputation | Déclenchement de l'enquête post-séjour |
| M14 → M41 | Notifications | Arrivée imminente · VIP attendu · départ en retard |

---

## Comportement hors-ligne

**Hors-ligne complet — classe C** ([offline §5.1](../../02-architecture/offline-powersync.md#51-modules-hors-ligne-complet)).

**Justification** : un client se présente à la réception, réseau ou non. Le moment le plus critique de l'expérience client ne peut pas dépendre de la connexion.

| Fonction | Hors-ligne | Contrainte |
|---|---|---|
| Vérifier l'identité, capturer la pièce | **Oui** | Document conservé localement, chiffré, déposé à la reconnexion ([M39-17](M39-gestion-documentaire.md#hors-ligne)) |
| Générer la fiche de police | **Oui** | Depuis le modèle local (M6) |
| Prendre une garantie en espèces | **Oui** | Classe C — idempotence obligatoire |
| Prendre une garantie électronique | **Non** | Le prestataire exige le réseau. Bascule sur espèces ou dépôt ([M5-3](M05-integrations.md#principe-disolation)) |
| Ouvrir le folio, imputer des charges | **Oui** | Classe C |
| Consigner la main courante | **Oui** | Ajout pur, jamais modifiable |
| Éditer et encaisser la facture finale | **Oui** | Classe C — voir Q2 sur la numérotation |
| Libérer une garantie électronique | **Non** | Régularisation à la reconnexion, signalée |

**Les deux invariants** : idempotence de toute écriture (ET-23) et intégrité absolue des opérations financières (ET-24). Un check-in rejoué après coupure ne crée jamais un second folio ni un second encaissement.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Effectuer un check-in ou un check-out | Réceptionniste |
| Déroger à l'obligation de garantie | Chef de réception, directeur — **tracé** |
| Valider malgré une liste noire | Chef de réception, directeur — **tracé** |
| Consulter une pièce d'identité | Rôle habilité — **action sensible journalisée** |
| Imputer un supplément | Réceptionniste |
| Consigner en main courante | Tout utilisateur d'exploitation |
| Modifier une entrée de main courante | **Personne** |
| Accorder un check-in anticipé ou un départ tardif gratuit | Chef de réception, selon seuil |

---

## Écarts avec le code actuel

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M14-É1** | **La main courante n'existe pas.** Ni journal chronologique, ni consultation par shift ou par client. C'est une exigence explicite des specs et l'outil de référence d'une réception | **Élevée** | Tranché — M14-12 à M14-14 |
| **M14-É2** | **La fiche de police n'est ni générée ni conservée.** Seul un modèle de document existe. Obligation réglementaire non satisfaite | **Élevée** | Tranché — M14-2, dépend de [M39](M39-gestion-documentaire.md) |
| **M14-É3** | Aucune capture de **pièce d'identité**, ni en ligne ni hors-ligne | **Élevée** | Tranché — M14-1 |
| **M14-É4** | **Le check-in ne fonctionne pas hors-ligne** alors que c'est sa justification la plus forte | **Élevée** | Tranché — §Hors-ligne |
| **M14-É5** | La logique métier du check-in et du check-out vit dans un **contrôleur de plus de 300 lignes**, contre la convention du projet — contrôleurs fins, règles dans des actions testables isolément. La règle métier n'est pas vérifiable sans passer par l'interface | **Élevée** | **Trois règles extraites (Chantier 8, 22 août 2026)**, 354 → 315 lignes : (1) `AssignReservationLineOnCheckInAction` — au passage, ferme un bug vivant identique à [M2-É8](M02-chambres.md#écarts-avec-le-code-actuel) (chambre occupée sans ligne rattachée), jamais corrigé sur ce chemin car le contrôleur dupliquait la règle au lieu de réutiliser `AssignRoomToReservationAction` (violation C9) ; (2) `PostEarlyCheckInFeeAction` ; (3) `PostLateCheckOutFeeAction` (comportement D-071 préservé à l'identique — ne substitue pas `EarlyLatePolicy::computeLateCheckoutFeeCents()`, gardé hors service par cette même décision). **Non entièrement fermé** : le contrôleur reste à 315 lignes — orchestration légitime de 7-8 Actions par opération (validation, machine à états, délégation, événements), pas de règle métier supplémentaire identifiée à extraire. Le seuil « moins de 300 lignes » cité par l'écart n'est donc pas atteint littéralement ; la substance de C7/C8 (aucune décision métier non testable isolément) l'est |
| ~~**M14-É6**~~ | ~~Aucune vérification que toutes les consommations sont imputées avant clôture (M14-16)~~ — **fermé (Chantier 4, 22 août 2026)** : nouvelle `EnsureAllConsumptionImputedAction`, testable sans HTTP ni interface, appelée par `CheckInOutController::checkOut` avant la clôture du folio ; vérifie l'absence de `PosSale` en statut `open` et de `MinibarConsumption` en statut `pending` pour la réservation, lève `UnimputedConsumptionException` (→ `UNIMPUTED_CONSUMPTION`, 409) sinon. Applique **littéralement** M14-16 (blocage) — la recommandation Q1 (autoriser le départ à solde ouvert couvert par la garantie) reste une zone ouverte non arbitrée, non implémentée par ce lot | ~~Élevée~~ | Fermé — M14-16 |
| **M14-É7** | La **libération de la garantie** n'est pas traitée | **Moyenne** | Tranché — M14-17 |
| **M14-É8** | Les suppléments en cours de séjour n'ont pas de circuit dédié | **Moyenne** | Tranché — M14-11 |
| **M14-É9** | La facturation a posteriori d'une consommation constatée après le départ n'est pas traitée | **Moyenne** | Tranché — M14-21 |

**Ce qui est conforme** : les endpoints d'arrivée et de départ existent · la machine à états est respectée, les transitions impossibles sont refusées · le check-in est **idempotent** — un appel répété renvoie l'état sans dupliquer · le folio est ouvert de façon idempotente · le verrouillage de la réservation évite les écritures concurrentes · les événements d'arrivée et de départ sont émis.

---

## Zones ouvertes

**Q1 — Que fait-on d'un check-out bloqué par une consommation non imputée ?** M14-16 interdit de finaliser. Mais un client pressé à 6 h du matin, avec une consommation de bar non remontée, ne peut pas attendre. *Ma recommandation : autoriser le départ avec un **solde ouvert** — la garantie couvre —, et traiter l'imputation tardive par M14-21. Bloquer le client au comptoir n'est pas une option acceptable.*

**Q2 — Quelle numérotation pour une facture émise hors-ligne ?** La règle d'absence de trou (M6-10) et l'émission hors-ligne s'opposent frontalement. *Ma recommandation, reprise de [M6-Q2](M06-configuration.md#zones-ouvertes) : réserver des plages de numéros par terminal.* À trancher avec M30.

**Q3 — La fiche de police est-elle transmise à une autorité ?** Génération et conservation sont certaines. Une transmission éventuelle relève de M5 et change la nature de l'obligation. **À vérifier auprès d'un juriste camerounais.**

**Q4 — Quelle durée de conservation de la pièce d'identité ?** Donnée personnelle sensible, chiffrée, capturée systématiquement. Sa durée doit être fixée et **plus courte** que celle de la fiche de police si la réglementation le permet. À trancher avec M4 et M39.
