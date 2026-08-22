# M34 — Stocks

> **Statut** : lot 14 — soumis à validation
> **Prérequis** : [M33](M33-achats.md), [M17](M17-minibar.md), [M19](M19-point-de-vente.md), [hors-ligne](../../02-architecture/offline-powersync.md)

---

## Objectif

> Savoir ce qu'on a, où c'est, et ce que ça vaut — **sans qu'un solde puisse devenir faux à cause d'une écriture concurrente**.

## Niveaux concernés

**Établissement uniquement.** Le groupe consolide la valorisation et les écarts d'inventaire comme indicateurs de contrôle interne.

---

## Règles métier

### Magasins et articles

| # | Règle | Source |
|---|---|---|
| **M34-1** | La gestion est **multi-magasins** : cuisine, bar, housekeeping, technique, minibar | Specs V1 M34, confirmé |
| **M34-2** | Un article appartient à une famille et porte une **unité de gestion** | Déduit du code, confirmé |
| **M34-3** | Un **seuil bas** et un seuil de rupture sont définis par article et par magasin | Specs V1 M34, confirmé |
| **M34-4** | Les **transferts entre magasins** sont tracés comme des mouvements | Specs V1 M34, confirmé |

### Le principe fondateur — solde recalculé, jamais décrémenté

| # | Règle | Source |
|---|---|---|
| **M34-5** | Une consommation s'enregistre comme un **événement ajouté**, jamais comme une soustraction directe sur un solde | Tranché — [classe B](../../02-architecture/offline-powersync.md#classe-b--ressource-partagée) |
| **M34-6** | Le **solde est recalculé côté serveur** à partir des mouvements. Il n'est jamais écrit directement | Tranché — specs V3 §8.3, confirmé |
| **M34-7** | Cette construction rend **tout solde négatif impossible** par écritures concurrentes, et supprime le besoin de résolution de conflit | Tranché — offline §6 |
| **M34-8** | Le journal des mouvements est **append-only** | Tranché — [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |

### Inventaire

| # | Règle | Source |
|---|---|---|
| **M34-9** | Des **inventaires périodiques** recalent le stock théorique sur le stock réel constaté | Specs V1 M34, confirmé |
| **M34-10** | Un **écart d'inventaire** au-delà d'un seuil paramétré doit être **justifié avant validation** | Specs V1 M34, confirmé |
| **M34-11** | Un inventaire validé est **immuable** | Déduit du code, confirmé |
| **M34-12** | L'écart d'inventaire génère un **mouvement d'ajustement** tracé, jamais une réécriture du solde | Tranché — M34-6, M34-8 |

### Valorisation

| # | Règle | Source |
|---|---|---|
| **M34-13** | Le stock est **valorisé** selon une méthode définie | Specs V1 M34, confirmé |
| **M34-14** | La méthode de valorisation est un **paramètre**, cohérent avec le référentiel comptable applicable | Déduit du code, confirmé |
| **M34-15** | La valorisation alimente la comptabilité | Specs V1 M32, confirmé |
| **M34-16** | Les montants respectent le nombre de décimales et l'arrondi de la devise | Tranché — [D-032](../../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |

### Alertes

| # | Règle | Source |
|---|---|---|
| **M34-17** | Le franchissement d'un seuil bas déclenche une **alerte de réapprovisionnement** vers les achats | Specs V1 M34, confirmé |
| **M34-18** | Une rupture ne bloque **jamais** une vente ou un service : elle alerte. C'est le service qui décide | Tranché — [P6](../../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais), [M19-15](M19-point-de-vente.md#stock) |

---

## Pourquoi ce module est le mieux conçu du système

Il applique, seul et complètement, un principe que les autres modules devraient suivre :

> **Ne jamais écrire un solde. Écrire des faits, et calculer le solde.**

Conséquences directes, toutes vérifiables :

- deux terminaux ne peuvent pas produire un solde négatif ;
- aucune stratégie de résolution de conflit n'est nécessaire ;
- l'historique est complet par construction, pas par effort ;
- un écart d'inventaire devient un **fait supplémentaire**, pas une correction destructrice.

C'est le modèle à reprendre partout où une ressource partagée est consommée.

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Magasin** | Lieu de stockage, avec sa nature |
| **Article** | Produit géré, avec sa famille et son unité |
| **Niveau de stock** | Solde calculé par article et par magasin |
| **Mouvement** | Fait ajouté : entrée, sortie, transfert, ajustement |
| **Lot** | Suivi par lot lorsque la traçabilité l'exige |
| **Transfert** | Déplacement entre magasins |
| **Inventaire** | Comptage périodique avec ses lignes et son écart |
| **Valorisation** | Évaluation financière du stock détenu |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M34 ← M33 | Achats | Entrée en stock à la réception validée |
| M34 → M33 | Achats | Alerte de seuil bas |
| M34 ← M19, M20 | Points de vente | Consommation d'ingrédients et de boissons |
| M34 ← M17 | Minibar | Consommation constatée en chambre |
| M34 ← M15 | Housekeeping | Consommation de produits d'entretien |
| M34 ← M16 | Maintenance | Consommation de pièces détachées |
| M34 ↔ M18 | Blanchisserie | Rotation du linge hôtel |
| M34 → M32 | Comptabilité | Valorisation, écarts d'inventaire |
| M34 → M41 | Notifications | Seuil bas · rupture · écart à justifier |
| M34 → M40 | BI | Valeur de stock, rotation, taux de perte |

**Mécanisme des liaisons entrantes** : jamais une écriture directe dans les tables du domaine. Un module consommateur publie un événement (ex. `PosSaleSettled`) écouté par `Inventory`, ou invoque `RecordStockMovementAction` — jamais l'inverse. Le bounded context (`app/Domain/Inventory/`, isolation multi-magasins, décrémentation par station) est posé par [ADR-0027](../../decisions/0027-inventory-bounded-context.md) ; le moment de la décrémentation (à l'encaissement, pas à la création de la ligne ni à l'envoi en cuisine) par [ADR-0029](../../decisions/0029-stock-coupling-pos-minibar-maintenance.md).

---

## Comportement hors-ligne

**Dégradé — classe B** ([offline §5.2](../../02-architecture/offline-powersync.md#52-modules-en-écriture-hors-ligne-avec-revalidation)).

**Ce que « dégradé » signifie exactement ici** : les **consommations s'enregistrent** hors-ligne, mais le **solde n'est pas connu** localement — il est recalculé au serveur.

| Fonction | Mode |
|---|---|
| Enregistrer une consommation | **Hors-ligne** — événement ajouté |
| Consulter le solde | **Hors-ligne**, mais **potentiellement périmé** |
| Alerter sur seuil bas | **En ligne** — le solde n'est fiable qu'au serveur |
| Effectuer un transfert | **En ligne** — engage deux magasins |
| Réaliser un inventaire | **Hors-ligne** pour le comptage, **en ligne** pour la validation |

**Pourquoi c'est acceptable** : une consommation non comptabilisée immédiatement ne fausse rien — elle est ajoutée à la reconnexion et le solde se recale. Le seul effet est un **retard d'alerte** sur un seuil bas, dont la conséquence est bornée : on commande un peu plus tard, on ne perd rien.

**Le comptage d'inventaire hors-ligne** mérite une attention particulière : il se fait en réserve, en cave, en chambre froide — des lieux structurellement mal couverts. Le comptage doit fonctionner hors-ligne ; seule sa validation exige le réseau.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Consulter les stocks | Économe, chefs de service, direction |
| Enregistrer une consommation | Automatique, ou chef de service |
| Effectuer un transfert | Économe, chefs de service |
| Réaliser un comptage d'inventaire | Économe, chef de service |
| **Valider un inventaire avec écart** | Directeur ou responsable financier, selon le seuil |
| Définir articles, magasins et seuils | Économe, administrateur |
| Paramétrer la méthode de valorisation | Directeur financier — **action sensible** |

---

## Écarts avec le code actuel

**Le module est le mieux conçu du système.** Les écarts portent sur ses raccordements, pas sur sa conception.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| ~~**M34-É1**~~ | ~~Aucun module consommateur ne l'alimente réellement~~ — **fermé (Chantier 9, 22 août 2026)**. État réel constaté en creusant, très différent de l'écart tel que rédigé : POS et minibar avaient déjà chacun un listener (`DecrementStockFromPosSaleListener`/`DecrementStockFromMinibarListener`), enregistrés sur `PosSaleSettled`/`MinibarConsumptionDeclared` — mais **jamais fonctionnels en pratique**, pour trois raisons cumulées, aucune visible sans lire le code en détail : (1) les deux `implements ShouldQueue` sur un déploiement `QUEUE_CONNECTION=redis`, rendant le décrément réellement asynchrone — contraire à [ADR-0029 §7](../../decisions/0029-stock-coupling-pos-minibar-maintenance.md) qui exige une exécution synchrone avec la transaction d'origine (sinon une rupture de stock ne peut plus annuler la vente qui l'a causée, et un job perdu laisse une vente réglée sans jamais décrémenter) ; (2) `DecrementStockFromPosSaleListener` lisait `$event->actorUserId`, une propriété inexistante sur `PosSaleSettled` (la vraie propriété est `actorId`) — chaque mouvement POS perdait silencieusement son auteur ; (3) le listener minibar résolvait toujours vers l'entrepôt `OTHER` au lieu de `MINIBAR_STOCK` (`WarehouseKind::fromStation('MINIBAR')` n'était pas mappé), et aucun établissement ne recevait d'entrepôt `MINIBAR_STOCK` par défaut — chaque décrément minibar échouait avec `StockWarehouseNotConfiguredException`, capturée et journalisée sans jamais remonter. Housekeeping et maintenance, eux, n'avaient **aucun raccordement**, pas seulement un raccordement cassé : `products_used` (JSONB) existait sur `housekeeping_tasks` depuis toujours mais n'était ni écrit ni lu ; aucune structure ne portait les « pièces détachées » de M16-7/M16-13 (voir M16-É3). Les quatre corrigés dans ce lot : `ShouldQueue` retiré des deux listeners existants, `actorId` corrigé, `WarehouseKind::fromStation()` complété (`MINIBAR`→`MINIBAR_STOCK`, `TECHNIQUE`→`TECHNIQUE`, `HOUSEKEEPING`→nouveau cas `HOUSEKEEPING`), `DefaultWarehouseSeeder` provisionne désormais aussi `MINIBAR_STOCK` et `HOUSEKEEPING` (implémente littéralement M34-1 : « cuisine, bar, housekeeping, technique, minibar » — le cas `HOUSEKEEPING` manquait à l'énumération `WarehouseKind` elle-même). Nouvelle table `maintenance_ticket_parts` (une ligne par pièce consommée, jamais un total — même principe que `stock_movements`) alimentée par `ResolveMaintenanceTicketAction`, nouveau champ `products_used` réellement écrit par `CompleteHousekeepingTaskAction`. Deux nouveaux listeners `DecrementStockFromMaintenanceListener`/`DecrementStockFromHousekeepingListener`, non queued par construction, enregistrés sur `MaintenanceTicketResolved`/`HousekeepingTaskCompleted` | ~~Élevée~~ | Fermé — §Liaisons |
| **M34-É2** | La **valorisation n'alimente pas la comptabilité** | **Élevée** | Tranché — M34-15 |
| **M34-É3** | Le comptage d'inventaire ne fonctionne pas **hors-ligne**, alors qu'il se fait en réserve et en chambre froide. | **Élevée** | **Résolu le 20 août 2026** (chantier 5, Lot 6). `PowerSyncInventoryRepository.recordMovement()` écrit réellement en local puis met en file (`pending_mutations`) vers `establishment/inventory/movements`, l'endpoint en ligne déjà correctement préfixé. Les tables `stock_warehouses`/`stock_items`/`stock_levels`/`stock_movements`/`stock_transfers`/`stock_inventory_counts` sont déclarées dans `packages/offline/src/schema.ts`. **Découverte en vérifiant** : `POST establishment/inventory/movements` n'avait **jamais fonctionné une seule fois**, en ligne comme hors-ligne — `RecordStockMovementInput` (`readonly`) recevait une affectation post-construction (`Error` fatale systématique), les deux garde-fous RBAC (`RecordStockMovementRequest`, `StockItemPolicy::recordMovement`) référençaient des rôles absents de tout catalogue (rejet systématique), `StockLevel::$fillable` omettait `id` (`MassAssignmentException` au tout premier mouvement d'un article), et `$this->authorize(...)` n'existait même pas sur le contrôleur de base — tous corrigés. `LamportCounter` (Postgres pur) migrée vers `LamportClock` (Redis + repli Postgres, D-065), unifiant l'horloge Lamport sur un seul service dans tout le dépôt |
| **M34-É4** | Le seuil d'écart d'inventaire n'est relié à **aucun circuit de validation** | **Moyenne** | Tranché — M34-10 |
| **M34-É5** | Le linge hôtel n'est pas géré comme un magasin | **Faible** | Tranché — [M18-Q1](M18-blanchisserie.md#zones-ouvertes) |
| **M34-É6** | Les montants sont en deux décimales figées, sans arrondi de devise | **Moyenne** | Tranché — M34-16 |

**Ce qui est conforme, et exemplaire** : **mouvements append-only avec solde recalculé** — le principe fondateur est respecté · multi-magasins avec natures typées · suivi par lot · transferts avec états et contrôle de cohérence entre natures de magasin · **inventaires avec immutabilité garantie par une exception dédiée** · méthodes de valorisation paramétrables · service de valorisation et service de consommation isolés · exceptions métier nommées pour chaque cas d'erreur · événements de seuil bas et de rupture émis · compteur logique pour l'ordonnancement des écritures hors-ligne.

---

## Zones ouvertes

**Q1 — La gestion par lot est-elle nécessaire partout ?** Elle est indispensable sur les denrées périssables — dates de péremption, traçabilité sanitaire — et superflue sur les consommables d'entretien. *Ma recommandation : activable par famille d'articles.*

**Q2 — Les dates de péremption sont-elles suivies ?** Elles ne figurent pas dans les specs, mais en restauration c'est une obligation sanitaire autant qu'un enjeu de perte. *Ma recommandation : les ajouter au suivi par lot, avec une alerte à l'approche de la péremption.* **Extension au-delà des specs, à valider.**

**Q3 — Comment traiter les recettes et les fiches techniques ?** Vendre un plat consomme plusieurs ingrédients en quantités définies. Sans fiche technique, la consommation de stock reste manuelle et la marge par plat inconnue. *Ma recommandation : c'est le chaînon manquant entre M19 et M34, et il mérite d'être documenté — soit comme extension de M34, soit comme composant de M19.* **À trancher** : c'est un vrai sujet de rentabilité en restauration.

**Q4 — Rupture de stock housekeeping/maintenance : bloquer ou alerter ?** (Chantier 9, 22 août 2026) M34-18 pose que « une rupture ne bloque jamais une vente ou un service : elle alerte » — mais [ADR-0029](../../decisions/0029-stock-coupling-pos-minibar-maintenance.md) §5 ne documente un mode dégradé (`allow_negative`, décrément accepté malgré un solde négatif) que pour le POS, explicitement « V1=POS uniquement ». `RecordStockMovementAction` — le point d'entrée unique désormais utilisé par les quatre flux — lève par défaut `InsufficientStockException` pour toute sortie qui dépasserait le solde, ce qui fait **rollback la transaction appelante**. Ce lot a raccordé maintenance et housekeeping à ce même comportement par défaut, sans étendre `allow_negative` à leur cas (extension hors du périmètre déjà tranché par l'ADR — pas à moi de la décider). Conséquence concrète non arbitrée : un économat en rupture de produit d'entretien peut aujourd'hui **bloquer la clôture d'une tâche de ménage**, et une pièce détachée en rupture peut **bloquer la résolution d'un ticket de maintenance** — ce qui contredit M34-18 littéralement. *Signalé, pas tranché : soit étendre `allow_negative` à ces deux flux (cohérent avec M34-18), soit documenter une exception explicite à M34-18 pour ces ressources physiques (une pièce détachée absente ne se substitue pas par une écriture négative, contrairement à une ligne de vente).*
