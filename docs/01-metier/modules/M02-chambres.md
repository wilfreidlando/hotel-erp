# M2 — Gestion des chambres

> **Statut** : lot 9 — soumis à validation
> **« C'est le cœur du système »** (`specs/01-fonctionnel-volume-1.md` §Module 2)
> **Prérequis** : [M1](M01-etablissements.md), [M3](M03-categories-chambres.md), [hors-ligne](../../02-architecture/offline-powersync.md)

---

## Objectif

> Tenir le référentiel physique des chambres et **refléter à tout instant leur état réel**, de façon que personne ne vende, ne nettoie ou n'attribue une chambre sur une information périmée.

## Niveaux concernés

**Établissement uniquement.** Une chambre appartient à un établissement et n'est jamais visible d'un autre. Le groupe n'en voit que des agrégats — taux d'occupation, nombre de chambres hors service — jamais le plan des chambres ([I-GR1](../niveau-groupe/README.md#5-interdits-explicites)).

---

## Règles métier

### Référentiel

| # | Règle | Source |
|---|---|---|
| **M2-1** | Une chambre porte : numéro, catégorie, position physique (bâtiment, aile, étage), superficie, capacité, type et nombre de lits | Specs V1 M2, confirmé |
| **M2-2** | La position physique référence la structure déclarée en M1. Elle n'est **jamais** une saisie libre | Tranché — [M1-6, M1-7](M01-etablissements.md#structure) |
| **M2-3** | Une chambre appartient à **une seule catégorie** à un instant donné | Specs V1 M3, confirmé |
| **M2-4** | Les équipements sont associés à la chambre : wifi, télévision, climatisation, coffre-fort, vue, balcon, kitchenette | Specs V1 M2, confirmé |
| **M2-5** | L'accessibilité PMR est une caractéristique **filtrable à la recherche**, pas une simple note | Specs V1 M2, confirmé |
| **M2-6** | Les chambres communicantes sont déclarées comme telles. Une chambre ne peut pas communiquer avec elle-même | Specs V1 M1, confirmé |
| **M2-7** | L'historique d'une chambre — occupations, incidents, interventions, revenus générés — est conservé **pour toute la durée de vie de l'établissement** | Specs V1 M2, confirmé |

### Statuts

| # | Règle | Source |
|---|---|---|
| **M2-8** | Le statut d'une chambre combine deux dimensions : son **occupation** (libre / occupée) et sa **propreté** (propre / sale / inspectée) | Tranché — voir §Modèle de statut |
| **M2-9** | Trois états d'indisponibilité s'ajoutent : **bloquée** (raison commerciale, VIP, rénovation), **hors service**, **hors d'usage** | Specs V1 M2, confirmé |
| **M2-10** | Une chambre **sale**, **en cours de nettoyage**, **bloquée**, **hors service** ou **hors d'usage** ne peut pas être attribuée à une nouvelle réservation | Specs V1 M2, confirmé |
| **M2-11** | Une chambre **occupée** ne peut pas être attribuée à une autre réservation. Aucune exception | Tranché — voir écart M2-É1 |
| **M2-12** | Le passage en **hors service** exige un **motif obligatoire** et une **date de retour prévisionnelle** | Specs V1 M2, confirmé |
| **M2-13** | Toute mise hors service **retire automatiquement la chambre du stock vendable** | Specs V1 M2, confirmé |
| **M2-14** | Une chambre en panne critique — sécurité, hygiène — est **automatiquement bloquée** à la vente jusqu'à résolution | Specs V1 M16, confirmé |
| **M2-15** | Une chambre ne repasse en **libre** qu'après validation de l'inspection, lorsque celle-ci est requise | Specs V1 M15, confirmé |
| **M2-16** | Chaque changement de statut est **historisé** avec son auteur, son origine, son horodatage et le terminal le cas échéant | Specs V3 §6.2, confirmé |
| **M2-17** | Un changement d'état **déclenche une notification** vers le service concerné | Specs V1 M2, confirmé |

### Vues opérationnelles

| # | Règle | Source |
|---|---|---|
| **M2-18** | Le **plan des chambres** présente l'état de toutes les chambres avec un code couleur par statut | Specs V1 M2, confirmé |
| **M2-19** | La **cartographie interactive** présente un plan par bâtiment et par étage, cliquable vers la fiche chambre ou la réservation en cours | Specs V1 M2, confirmé |
| **M2-20** | La **room list** est une liste consolidée et imprimable de l'état de toutes les chambres à un instant T — numéro, statut, client, VIP, remarques | Specs V1 M2, confirmé |
| **M2-21** | La room list du jour est générée et distribuée aux équipes à heure fixe ou à la demande | Specs V1 M2, confirmé |
| **M2-22** | Ces trois vues reflètent le statut réel **sans délai perceptible** par l'utilisateur | Specs V1 M2, confirmé |

---

## Modèle de statut retenu

Les cahiers des charges listent huit statuts à plat : *Libre, Occupée, Sale, En nettoyage, En maintenance, Hors service, Réservée, Bloquée*. Cette liste mélange trois notions différentes et produit des états impossibles à combiner — une chambre occupée est-elle « occupée » ou « sale » quand elle est les deux ?

**Le modèle retenu sépare les dimensions**, conformément à l'usage hôtelier :

```
        PROPRETÉ →     Sale        En nettoyage    Propre      Inspectée
OCCUPATION ↓
   Libre               ✗ vendable   ✗ vendable     ✓ vendable  ✓ vendable
   Occupée             ✗            ✗              ✗           ✗

   ────────────────────────────────────────────────────────────────────
   États d'indisponibilité, indépendants de la grille :
   Bloquée · Hors service · Hors d'usage        ✗ jamais vendable
```

**Ce qui disparaît de la liste des specs, et pourquoi :**

| Statut des specs | Traitement retenu |
|---|---|
| **Réservée** | **N'est pas un statut de chambre.** Une chambre attribuée à une réservation future reste libre et propre. L'attribution est une information de la réservation (M9), pas de la chambre. Confondre les deux rend impossible de savoir si la chambre est prête |
| **En maintenance** | Couvert par **hors service** et **hors d'usage** — voir Q1 |

**Ce qui doit être ajouté** : l'état **en cours de nettoyage**. Sans lui, la gouvernante ne peut pas distinguer une chambre non commencée d'une chambre en cours, et le module Housekeeping (M15) n'a pas de cycle complet.

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Chambre** | Unité d'hébergement physique : numéro, position, capacité, lits, équipements, accessibilité, vue, politique fumeur, chambre communicante, coordonnées sur le plan |
| **Statut de chambre** | État courant, combinant occupation et propreté, ou état d'indisponibilité |
| **Historique de statut** | Trace de chaque changement : ancien état, nouvel état, auteur, origine, terminal, horodatage |
| **Blocage** | Indisponibilité déclarée : motif obligatoire, date de retour prévisionnelle |
| **Équipement** | Élément associé à une chambre ou à une catégorie |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M2 ← M1 | Établissements | Structure physique : bâtiment, aile, étage |
| M2 ↔ M3 | Catégories | La catégorie commerciale de la chambre |
| M2 ↔ M9 | Réservations | Attribution d'une chambre · disponibilité réelle |
| M2 ↔ M14 | Check-in/out | Passage en occupée à l'arrivée, en sale au départ |
| M2 ↔ M15 | Housekeeping | Cycle de nettoyage et d'inspection |
| M2 ↔ M16 | Maintenance | Blocage automatique sur panne critique, déblocage à résolution |
| M2 → M17 | Minibar | Chambre concernée par le relevé |
| M2 → M41 | Notifications | Chambre prête · chambre sale · chambre bloquée |
| M2 → M40 | BI | Taux d'occupation, revenu par chambre |
| M2 → M5 | Intégrations | Serrures connectées |

---

## Comportement hors-ligne

**Hors-ligne complet — classe A** ([offline §5.1](../../02-architecture/offline-powersync.md#51-modules-hors-ligne-complet)).

**Justification** : le statut d'une chambre est **constaté sur place**, par une personne qui la regarde. C'est le socle de lecture de tous les terminaux terrain — sans lui, ni le housekeeping, ni la maintenance, ni la réception ne fonctionnent hors réseau.

| Fonction | Mode |
|---|---|
| Consulter le plan des chambres et la room list | **Hors-ligne** |
| Changer un statut | **Hors-ligne** |
| Bloquer ou débloquer | **Hors-ligne** |
| Créer ou modifier une fiche chambre | **En ligne** — acte de configuration |

**Résolution de conflit** : dernier constat gagne, l'horodatage serveur faisant foi. L'enjeu est faible, le conflit rare, et l'historique conserve les deux constats. Un agent d'étage et un réceptionniste qui déclarent le même changement produisent le même état final.

**Le cas qui mérite attention** : une chambre déclarée libre et propre hors-ligne, alors qu'elle a été mise hors service côté serveur pour une fuite d'eau. À la remontée, l'état serveur le plus contraignant doit l'emporter — **une indisponibilité prime toujours sur une disponibilité**. Voir Q3.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Consulter le plan et la room list | Réception, gouvernante, direction, technique |
| Changer un statut de propreté | Agent d'étage, gouvernante |
| Valider une inspection | Gouvernante |
| Bloquer une chambre | Chef de réception, directeur, responsable technique |
| Mettre hors service | Responsable technique, directeur — motif obligatoire |
| Créer ou modifier une fiche chambre | Administrateur d'établissement |
| Attribuer une chambre à une réservation | Réception |

---

## Écarts avec le code actuel

Le module est **le mieux implémenté du système**. Les écarts n'en sont que plus significatifs.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M2-É1** | **Une chambre occupée est considérée comme attribuable.** La règle d'attribution accepte l'état *occupée-propre*, et l'attribution écrase le statut sans vérifier qu'un client s'y trouve déjà. **Risque de double attribution d'une chambre occupée** | **Critique** | Tranché — M2-11 |
| **M2-É2** | La position physique est stockée en **texte libre** — bâtiment et aile en chaînes, étage en nombre — alors que les tables de structure existent en M1. La structure déclarée et la position réelle des chambres ne sont pas reliées | **Élevée** | Tranché — M2-2 |
| **M2-É3** | L'état **en cours de nettoyage** n'existe pas. Le cycle de housekeeping ne peut pas distinguer une chambre non commencée d'une chambre en cours | **Élevée** | Tranché — §Modèle de statut |
| **M2-É4** | Aucune règle de transition entre statuts n'est définie : n'importe quel état peut succéder à n'importe quel autre | **Moyenne** | À trancher — voir Q2 |
| **M2-É5** | La distinction entre **hors service** et **hors d'usage** n'est documentée nulle part, alors que les deux existent | **Moyenne** | À trancher — voir Q1 |
| **M2-É6** | Le motif et la date de retour prévisionnelle ne sont pas rendus obligatoires à la mise hors service | **Moyenne** | Tranché — M2-12 |
| **M2-É7** | La room list n'est ni générée à heure fixe, ni distribuable | **Faible** | Tranché — M2-21 |
| **M2-É8** | **`AssignRoomToReservationAction` pouvait faire passer une chambre en occupée sans lien réel vers une réservation.** L'action verrouille la chambre et vérifie son statut, mais ne vérifiait jamais si la réservation cible avait une ligne libre à laquelle l'attacher : si toutes les lignes étaient déjà assignées (rappel accidentel de l'action, tentative de changement de chambre par ce point d'entrée), la chambre passait quand même en `OCCUPIED_CLEAN` et l'événement `RoomAssignedToReservation` était émis, sans qu'aucune ligne ne la rattache — une chambre « fantôme » occupée sans séjour associé | **Critique** | ✅ **Fermé (chantier 24, 21 août 2026)** — la ligne libre est cherchée AVANT toute mutation de la chambre ; `NoAssignableReservationLineException` (422 `ROOM_ASSIGNMENT_LINE_UNAVAILABLE`) est levée sans écriture si aucune ligne n'est disponible. **Trouvé le 22 août 2026 (Chantier 8) : le correctif ne couvrait pas le flux réel de check-in**, qui n'appelle jamais `AssignRoomToReservationAction` — `CheckInOutController::checkIn()` porte sa propre logique d'attribution, dupliquée (violation C9) et jamais corrigée : elle mutait la chambre en occupée AVANT de chercher la ligne libre, et ne levait aucune exception si aucune n'était disponible — le même défaut, vivant, sur le chemin qui compte le plus. Fermé dans le même lot : nouvelle `AssignReservationLineOnCheckInAction` (garde avant mutation, même exception), voir [M14-É5](M14-check-in-check-out.md#écarts-avec-le-code-actuel) |

| ~~**M2-É9**~~ | ~~`establishment/rooms/{id}` (générique) était déclaré avant `establishment/rooms/rack`/`cleaning-board`/`cartography` dans `routes/api.establishment.php`~~ — **fermé (Chantier 2, 22 août 2026)**. Laravel résout les routes par ordre d'enregistrement : toute requête vers ces trois routes statiques était capturée par `{id}` en premier, `id = "rack"` (ou `"cleaning-board"`/`"cartography"`) transmis tel quel jusqu'à une requête SQL attendant un UUID — `500 invalid input syntax for type uuid`. **Le plan des chambres était inatteignable à 100 %** depuis toujours, jamais révélé faute d'un test HTTP sur ces routes ni d'une vérification navigateur réelle du Chantier 2 avant aujourd'hui. Réordonné : les trois routes statiques précèdent désormais `{id}` | **Critique** | Fermé |

**Ce qui est conforme, et bien fait** : modèle de statut à deux dimensions, plus juste que la liste des specs · historique de statut complet avec origine et terminal · accessibilité PMR, malentendants et malvoyants · politique fumeur · type de vue · chambres communicantes avec garde-fou contre l'auto-référence · configuration des lits · **coordonnées sur le plan d'étage**, qui rendent la cartographie réalisable · plan des chambres, tableau de ménage et cartographie exposés · champs hors-ligne présents · résolution de conflit outillée · **transfert de chambre en cours de séjour, vérifié de bout en bout par un geste navigateur réel (Chantier 2, 22 août 2026) : chambre source libérée et signalée au ménage, chambre cible occupée, chambre déjà occupée exclue du choix**.

**Écarts fermés** :

| Écart | Date | Chantier | Correctif |
|---|---|---|---|
| **M2-É1** | 17 août 2026 | chantier 17 Vague 1 | `RoomStatus::isAssignable()` corrigé pour retourner `false` sur `OCCUPIED_CLEAN` / `OCCUPIED_DIRTY`. Toute attribution sur une chambre occupée lève `RoomNotAssignableException`. Voir [ADR-0046](../decisions/0046-m2-occupied-not-assignable.md) §3.1 et D-061bis. |
| **M2-É3** | 17 août 2026 | chantier 17 Vague 2 | Nouveau statut `CLEANING_IN_PROGRESS` ajouté à l'enum (`RoomStatus::CLEANING_IN_PROGRESS = 'cleaning_in_progress'`) et au CHECK constraint (`2026_08_17_000007_add_cleaning_in_progress_status.php`). Démarrer une tâche de ménage (M15) bascule la chambre via le listener `TransitionRoomToCleaningOnTaskStart`. La terminer la bascule en `VACANT_CLEAN` (via `MarkHousekeepingDoneAction` étendu pour accepter `cleaning_in_progress` comme état de départ). Voir [ADR-0046](../decisions/0046-m2-occupied-not-assignable.md) §3.2. |
| **M2-17 (chaîne de notification M2)** | 17 août 2026 | chantier 16 Vague 1 | 5 listeners (`NotifyOnRoomBlocked`, `NotifyOnRoomUnblocked`, `NotifyOnRoomStatusChanged`, `NotifyOnRoomAssigned`, `NotifyOnHousekeepingCompleted`) branchés sur les 5 events M2 émis. 5 cas ajoutés à `NotificationType` (`ROOM_BLOCKED`, `ROOM_UNBLOCKED`, `ROOM_STATUS_CHANGED`, `ROOM_ASSIGNED`, `HOUSEKEEPING_COMPLETED`). Résolution par rôle (écart M41-É5 fermé au passage : fini le « broadcast à tous les utilisateurs »). Listener `NotifyOnRoomStatusChanged` filtre les transitions internes pour éviter le spam. |
| **M2-14 (blocage automatique sur panne critique)** | 17 août 2026 | chantier 16 Vague 2 | `MaintenanceTicket::is_critical` (booléen) posé. `OpenMaintenanceTicketAction` ne bloque la chambre QUE si `is_critical = true`. `CloseMaintenanceTicketAction` débloque uniquement si la chambre est `BLOCKED` (pas `OUT_OF_SERVICE`/`OUT_OF_ORDER` — validation technique séparée) ET non occupée (un client présent n'est jamais écrasé). M16-É1 fermé. |

---

## Zones ouvertes

**Q1 — Quelle différence entre « hors service » et « hors d'usage » ?** Les deux existent dans le code sans définition. L'usage hôtelier distingue généralement une chambre **retirée de l'inventaire vendable** (travaux longs, hors des statistiques d'occupation) d'une chambre **temporairement inutilisable mais toujours comptée** (panne courte). La distinction a un effet direct sur le calcul du taux d'occupation et du RevPAR. **À trancher, c'est un choix métier.**

**Q2 — Faut-il des règles de transition entre statuts ?** Interdire les transitions absurdes — d'occupée à libre-propre sans passer par sale — protège la cohérence, mais rigidifie les cas réels (un client part sans prévenir, une chambre inoccupée est nettoyée). *Ma recommandation : autoriser toutes les transitions, mais tracer et signaler les transitions inhabituelles plutôt que les bloquer.* Sur le terrain, un blocage produit des contournements.

**Q3 — Quelle priorité en cas de conflit entre disponibilité et indisponibilité ?** J'ai posé qu'une indisponibilité prime toujours. Le cas inverse existe : une chambre débloquée hors-ligne par le technicien après réparation, alors que la réception l'a bloquée entre-temps. *Ma recommandation : conserver la règle — la disponibilité se reconquiert par une action explicite, jamais par une synchronisation.*

**Q4 — Le plan d'étage est-il une image ou une grille ?** Les coordonnées existent en base. Reste à définir si la cartographie s'appuie sur un plan téléversé par l'établissement ou sur une grille générée. *Impacte M1 (structure) et la charge de mise en service.*
