# M16 — Maintenance

> **Statut** : lot 11 — soumis à validation
> **Prérequis** : [M2](M02-chambres.md), [M15](M15-housekeeping.md), [hors-ligne](../../02-architecture/offline-powersync.md)

---

## Objectif

> Maintenir le bon état technique des chambres et des équipements, **en retirant de la vente ce qui ne doit pas être vendu** et en y remettant ce qui est réparé.

## Niveaux concernés

**Établissement uniquement.** Le groupe suit des indicateurs consolidés : nombre de chambres hors service, délai moyen de résolution, coût de maintenance.

---

## Règles métier

### Déclaration et priorisation

| # | Règle | Source |
|---|---|---|
| **M16-1** | Une panne est déclarable **depuis n'importe quel module** — chambre, restaurant, spa, espaces communs — et par n'importe quel utilisateur d'exploitation | Specs V1 M16, confirmé |
| **M16-2** | Une déclaration génère un **ticket priorisé** | Specs V1 M16, confirmé |
| **M16-3** | Une panne **critique** — sécurité, hygiène — **bloque automatiquement la chambre à la vente** jusqu'à résolution | Specs V1 M16, confirmé |
| **M16-4** | Deux signalements du même incident sont **deux faits**, pas un conflit. Le rapprochement est une décision humaine | Tranché — [classe A](../../02-architecture/offline-powersync.md#classe-a--fait-local) |

### Cycle d'intervention

| # | Règle | Source |
|---|---|---|
| **M16-5** | Cycle : **ouvert → en cours → résolu → clos**, avec possibilité d'annulation | Déduit du code, confirmé conforme aux usages |
| **M16-6** | Le responsable technique **affecte** l'intervention à un agent disponible | Specs V1 M16, confirmé |
| **M16-7** | L'agent clôture en renseignant **la nature de l'intervention, le temps passé et les pièces utilisées** | Specs V1 M16, confirmé |
| **M16-8** | La chambre repasse en état disponible **une fois l'intervention validée**, jamais automatiquement à la résolution déclarée | Specs V1 M16, confirmé — voir Q1 |
| **M16-9** | Une chambre débloquée après réparation reste soumise au cycle de nettoyage avant remise en vente | Déduit de [M2-15](M02-chambres.md#statuts), à valider |

### Préventif et historique

| # | Règle | Source |
|---|---|---|
| **M16-10** | La maintenance **préventive** est planifiée par contrôles périodiques, indépendamment de toute panne | Specs V1 M16, confirmé |
| **M16-11** | Une maintenance préventive planifiée **ne peut être reportée indéfiniment** sans validation managériale | Specs V1 M16, confirmé |
| **M16-12** | L'historique des interventions est conservé **par équipement et par chambre** | Specs V1 M16, confirmé |
| **M16-13** | Les **pièces détachées** et les **coûts d'intervention** sont suivis | Specs V1 M16, confirmé |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Ticket** | Déclaration : objet concerné, priorité, état, déclarant, agent affecté |
| **Intervention** | Ce qui a été fait : nature, temps passé, pièces utilisées, coût |
| **Équipement** | Objet technique suivi, avec son historique |
| **Plan préventif** | Contrôles périodiques programmés |
| **Pièce détachée** | Élément consommé lors d'une intervention |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M16 ↔ M2 | Chambres | Blocage automatique sur panne critique · déblocage après validation |
| M16 ← M15 | Housekeeping | Anomalies signalées en tournée |
| M16 ← M19, M21, M22 | Points de vente et services | Pannes d'équipement |
| M16 → M34 | Stocks | Consommation de pièces détachées |
| M16 → M33 | Achats | Réapprovisionnement en pièces |
| M16 → M39 | Documents | Photographies d'incidents |
| M16 → M41 | Notifications | Ticket ouvert · panne critique · maintenance programmée |
| M16 → M40 | BI | Délai de résolution, coût, taux de panne par équipement |
| M16 → M28 | Réclamations | Une panne subie par un client peut générer une réclamation |

---

## Comportement hors-ligne

**Hors-ligne complet — classe A** ([offline §5.1](../../02-architecture/offline-powersync.md#51-modules-hors-ligne-complet)).

**Justification** : un technicien intervient dans un local technique, un sous-sol, une gaine, un toit-terrasse — les endroits les moins couverts d'un bâtiment. Et un signalement de panne est un **fait local** : il ne conflicte avec rien.

**Autonomie illimitée** : un ticket ouvert il y a une semaine hors-ligne reste un ticket valide. Aucune revalidation nécessaire.

| Fonction | Mode |
|---|---|
| Déclarer une panne | **Hors-ligne** |
| Consulter ses tickets affectés | **Hors-ligne** |
| Démarrer, résoudre, clore une intervention | **Hors-ligne** |
| Renseigner temps passé et pièces utilisées | **Hors-ligne** |
| Photographier un incident | **Hors-ligne** — file d'attente ([M39-17](M39-gestion-documentaire.md#hors-ligne)) |
| Bloquer une chambre pour panne critique | **Hors-ligne** — l'indisponibilité prime toujours ([M2](M02-chambres.md#comportement-hors-ligne)) |
| Affecter un agent | **Hors-ligne** si l'agent est connu localement |

**Point important** : le blocage d'une chambre pour panne critique doit fonctionner hors-ligne **et primer à la remontée**. Une chambre déclarée libre par ailleurs ne doit jamais écraser un blocage pour sécurité ou hygiène.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Déclarer une panne | **Tout utilisateur d'exploitation** |
| Prioriser et affecter | Responsable technique |
| Intervenir et clore | Agent de maintenance |
| Valider la remise en service | Responsable technique |
| Reporter une maintenance préventive | Responsable technique, au-delà : directeur |
| Consulter l'historique d'un équipement | Responsable technique, direction |

---

## Écarts avec le code actuel

Le module est **bien construit sur son cycle**, incomplet sur le reste.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M16-É1** | ~~Le **blocage automatique** d'une chambre sur panne critique n'est pas établi. Une chambre dangereuse peut rester vendable~~ | **Élevée** | ✅ **Fermé 17 août 2026 — chantier 16 Vague 2 (M16-3 / M2-14)**, **complété le 19 août 2026 — chantier 5, Lot 5**. La sémantique (`is_critical` → blocage) était posée mais **le blocage lui-même n'avait jamais fonctionné une seule fois en pratique** : `OpenMaintenanceTicketAction` n'a jamais fourni la date de retour prévisionnelle qu'exige `BlockRoomAction` pour le motif MAINTENANCE (`OutOfOrderReasonRequiredException` systématique), et le `lamport_seq` transmis retombait sur `0` (toujours perçu comme périmé face au compteur réel de la chambre, `RoomStatusStaleConflictException` systématique). Aucun test HTTP n'existait jusqu'ici pour l'exercer — `MaintenanceTicketApiTest` appelait les Actions directement en contournant ces deux échecs. Corrigés : `expected_return_date` ajouté (exigé côté validation quand `is_critical` est vrai, y compris dans `open-ticket-dialog.tsx`) ; le lamport transmis à `BlockRoomAction`/`UnblockRoomAction` part désormais de la valeur courante de la chambre. |
| **M16-É2** | Aucune **maintenance préventive** : ni plan, ni contrôle périodique, ni règle de report | **Élevée** | Tranché — M16-10, M16-11 |
| ~~**M16-É3**~~ | ~~Aucun suivi des pièces détachées ni des coûts d'intervention~~ — **fermé (Chantier 9, 22 août 2026)**. Nouvelle table `maintenance_ticket_parts` (une ligne par pièce consommée, jamais un total réécrit — même principe que M34) ; `ResolveMaintenanceTicketAction` accepte désormais une liste de pièces (`stock_item_id`, `quantité`), chacune devient un fait avant l'émission de `MaintenanceTicketResolved`, qui déclenche à son tour le décrément de stock (`DecrementStockFromMaintenanceListener`, cible l'entrepôt `TECHNIQUE`) — voir [M34-É1](M34-stocks.md#écarts-avec-le-code-actuel). Le **coût** de l'intervention est dérivable (`unit_cost_snapshot` figé par pièce à la résolution, `Σ quantité × coût`) mais aucun total n'est encore agrégé ni affiché sur le ticket — reste ouvert, plus proche d'un sujet de restitution (BI/M40) que de raccordement | ~~Moyenne~~ | Fermé (pièces) — M16-13. Coût d'intervention : partiel, voir Zones ouvertes |
| **M16-É4** | Aucun référentiel d'**équipements** hors chambre, donc pas d'historique par équipement | **Moyenne** | Tranché — M16-12 |
| **M16-É5** | Le hors-ligne n'est pas opérationnel, alors que c'est un des modules où il se justifie le plus | **Élevée** | **Résolu le 19 août 2026** (chantier 5, Lot 5). `PowerSyncMaintenanceRepository`/`MaintenanceClient` ciblaient `/maintenance-tickets/*` — une route legacy que `routes/api.php` documente lui-même comme sans `ScopeToCurrentEstablishment` ; `TenantScope` refusait alors toute lecture/écriture (échec systématique, jamais une fuite, mais le module entier inopérant — en ligne comme hors-ligne, y compris le back-office réel). Migré vers `establishment/maintenance-tickets/*`. Verbe de création (`create()`) ajouté au contrat, avec idempotence réelle (id client + `idempotency_key`) — M16-4 (« deux signalements sont deux faits ») reste respecté : seul un **rejeu** de la même tentative est dédupliqué, jamais deux déclarations distinctes |
| **M16-É6** | Plusieurs opérations du cycle exposées côté client applicatif renvoient une erreur « non implémenté » : démarrer, résoudre, annuler, synchroniser | **Élevée** | **Résolu le 19 août 2026** (chantier 5, Lot 5). Les transitions étaient déjà câblées vers `pending_mutations` (contrairement à ce que cette ligne laissait penser) mais visaient la même route legacy inopérante que M16-É5 — corrigées avec elle. Rejeu idempotent ajouté sur les quatre transitions (`start`/`resolve`/`cancel`/`close`) : `MaintenanceTicketStatus::canTransitionTo()` autorisait déjà une transition vers le même état, mais les Actions écrasaient quand même `closed_at`/`resolution_note` et ré-émettaient l'événement à chaque rejeu — corrigé pour un succès idempotent sans effet de bord répété |
| **M16-É7** | Aucune capture de photographie d'incident | **Moyenne** | Tranché — dépend de [M39](M39-gestion-documentaire.md) |

**Ce qui est conforme** : cycle complet avec transitions contrôlées et exception dédiée · priorité de ticket · ouverture, démarrage, résolution, clôture, annulation · **anomalie de housekeeping générant un ticket** · événements émis à chaque étape.

---

## Zones ouvertes

**Q1 — Qui valide la remise en service d'une chambre ?** M16-8 pose que la chambre ne redevient pas disponible automatiquement à la résolution déclarée. Faut-il une validation du responsable technique, une inspection de la gouvernante, ou les deux ? *Ma recommandation : validation technique pour lever le blocage, puis cycle de nettoyage normal avant remise en vente (M16-9). Deux étapes, deux responsables — c'est ce qui évite qu'une chambre réparée mais sale soit vendue.*

**Q2 — La maintenance préventive est-elle par équipement ou par chambre ?** Un climatiseur se révise par équipement ; une repeinte se planifie par chambre. *Ma recommandation : supporter les deux, l'objet du plan étant polymorphe.*

**Q3 — Une panne critique bloque-t-elle une chambre occupée ?** Cas réel : fuite de gaz détectée dans une chambre où dort un client. Le blocage à la vente ne suffit pas — il faut un **relogement immédiat**. *Ma recommandation : une panne critique sur chambre occupée déclenche une alerte prioritaire à la réception et à la direction, distincte du simple blocage.* À trancher, c'est un sujet de sécurité des personnes.

**Q4 — Une rupture de pièce détachée doit-elle bloquer la résolution du ticket ?** (Chantier 9, 22 août 2026) Depuis que la résolution décrémente réellement le stock technique, une pièce absente fait échouer `RecordStockMovementAction` (`InsufficientStockException`) et annule la résolution — alors que M34-18 pose qu'« une rupture ne bloque jamais un service, elle alerte ». Détail complet et options en [M34 — Q4](M34-stocks.md#zones-ouvertes). Non tranché.
