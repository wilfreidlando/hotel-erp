# M19 — Restaurant / Bar (point de vente)

> **Statut** : lot 12 — soumis à validation
> **Le module offline le plus exigeant après le check-in**
> **Prérequis** : [M30](M30-facturation.md) *(lot 14)*, [M34](M34-stocks.md) *(lot 14)*, [hors-ligne](../../02-architecture/offline-powersync.md)

---

## Objectif

> Prendre une commande, l'envoyer en production, l'encaisser ou l'imputer sur un folio — **en salle, en terrasse, au bar, sans jamais attendre le réseau**.

## Niveaux concernés

**Établissement uniquement.** Le groupe consolide le chiffre d'affaires de restauration, jamais les ventes.

---

## Règles métier

### Multivente

| # | Règle | Source |
|---|---|---|
| **M19-1** | Plusieurs ventes peuvent rester **ouvertes simultanément** sur un même point de vente — tables, comptoirs, tickets à emporter | Specs V1 M19, confirmé |
| **M19-2** | Chaque vente conserve un **identifiant et un total indépendants** jusqu'à son encaissement | Specs V1 M19, confirmé |
| **M19-3** | Deux ventes ouvertes ne peuvent **jamais partager les mêmes lignes de commande** | Specs V1 M19, confirmé |
| **M19-4** | Le serveur bascule librement d'une vente à l'autre, sans clôturer | Specs V1 M19, confirmé |
| **M19-5** | Une vente peut être **transférée d'une table à une autre**, **scindée** entre plusieurs additions, ou **fusionnée** avec une autre | Déduit du code, confirmé conforme aux usages |

### Commande et production

| # | Règle | Source |
|---|---|---|
| **M19-6** | Les commandes sont **transmises en cuisine et au bar** dès leur envoi | Specs V1 M19, confirmé |
| **M19-7** | Une ligne envoyée en production suit son propre cycle et **ne peut plus être supprimée silencieusement** : elle s'annule, avec motif | Déduit de [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît), à valider |
| **M19-8** | Les menus, cartes et offres spéciales sont paramétrables — petit-déjeuner inclus, forfaits demi-pension | Specs V1 M19, confirmé |

### Règlement

| # | Règle | Source |
|---|---|---|
| **M19-9** | Chaque vente est réglée **indépendamment** : encaissement direct, ou imputation sur le folio si le client est résident | Specs V1 M19, confirmé |
| **M19-10** | Un **report sur folio n'est possible que pour un client résident avec une garantie active** | Specs V1 M19, confirmé |
| **M19-11** | Les repas inclus dans un forfait **ne génèrent pas de facturation supplémentaire**, sauf dépassement du forfait | Specs V1 M19, confirmé |
| **M19-12** | Une remise, un geste commercial ou une gratuité au-delà du seuil exige une **validation managériale tracée** | Tranché — [M4-16](M04-administration-securite.md#seuils-de-validation) |
| **M19-13** | Le total à payer est **arrondi au multiple de 25** en franc CFA, avec une ligne d'arrondi explicite | Tranché — [D-032](../../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |

### Stock

| # | Règle | Source |
|---|---|---|
| **M19-14** | Une vente **décrémente le stock** par un événement de consommation ajouté, jamais par soustraction directe | Tranché — [classe B](../../02-architecture/offline-powersync.md#classe-b--ressource-partagée) |
| **M19-15** | Une rupture de stock ne bloque pas la vente : elle **alerte**. C'est le service qui décide | Déduit de [P6](../../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais), à valider |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Point de vente** | Restaurant, bar, terrasse, service en chambre |
| **Table** | Emplacement physique recevant une vente |
| **Vente** | Addition ouverte : numéro, table, serveur, couverts, totaux, état |
| **Ligne de vente** | Article commandé, quantité, prix, état de production |
| **Article** | Produit de la carte, avec prix et rattachement au stock |
| **Ajustement** | Remise, gratuité, service, pourboire |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M19 → M30 | Facturation | Imputation sur le folio d'un résident |
| M19 → M31 | Caisse | Encaissement direct |
| M19 → M34 | Stocks | Consommation d'ingrédients et de boissons |
| M19 ← M14 | Check-in/out | Statut de résident et garantie active |
| M19 ← M9 | Réservations | Forfaits incluant des repas |
| M19 ← M20 | Room service | Commandes en chambre préparées en cuisine |
| M19 → M16 | Maintenance | Panne d'équipement de production |
| M19 → M40 | BI | Chiffre d'affaires, ticket moyen, rotation |
| M19 → M41 | Notifications | Commande prête · rupture de stock |

---

## Comportement hors-ligne

**Hors-ligne complet — classe C** ([offline §5.1](../../02-architecture/offline-powersync.md#51-modules-hors-ligne-complet)).

**Justification** : terrasse, cave à vin, salle éloignée des bornes. **Une prise de commande qui attend le réseau est une prise de commande perdue** — le serveur repasse au papier, et la vente sort du système.

| Fonction | Mode | Classe |
|---|---|---|
| Ouvrir une vente, ajouter des lignes | **Hors-ligne** | A |
| Envoyer en cuisine | **Hors-ligne** si l'écran de production est sur le même réseau local ; sinon différé | A |
| Scinder, fusionner, transférer une vente | **Hors-ligne** | A |
| Encaisser en espèces | **Hors-ligne** | **C** |
| Encaisser par voie électronique | **En ligne** — bascule sur espèces sinon | C |
| Imputer sur un folio | **Hors-ligne** | **C** |
| Décrémenter le stock | **Hors-ligne** en événement ajouté | B |

**Résolution de conflit** : chaque vente est créée par **un seul terminal**. Le risque réel n'est pas le conflit mais le **doublon après nouvelle tentative réseau** — d'où l'idempotence obligatoire sur l'identifiant.

**Le point non résolu** : la **numérotation du ticket**. Un ticket imprimé et remis au client pendant une coupure ne peut pas connaître le prochain numéro global. Voir Q1.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Ouvrir une vente, commander, envoyer en production | Serveur, barman |
| Encaisser | Serveur, caissier |
| Imputer sur folio | Serveur — sous condition de résidence et garantie |
| Annuler une ligne envoyée en production | Responsable de point de vente — motif obligatoire |
| Accorder une remise ou une gratuité | Responsable de point de vente, au-delà du seuil : directeur |
| Modifier la carte et les prix | Responsable de point de vente, administrateur |

---

## Écarts avec le code actuel

Le module est **remarquablement complet** — le plus abouti des modules d'exploitation.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M19-É1** | **Le hors-ligne n'est pas opérationnel**, alors que le point de vente était désigné comme le périmètre de validation de l'architecture hors-ligne. **Rouvert le 19 août 2026** (chantier 5, Lot 4, ADR-0050 §2.6-2.7) pour les cinq opérations exposées par le contrat `PosRepository` (`openSale`, `voidLine`, `sendLineToKitchen`, `markLineServed`, `settleSale`) : `PowerSyncPosRepository` écrit désormais réellement en local puis met en file (`pending_mutations`), vers les endpoints en ligne existants, idempotents (14 tests Pest côté serveur + 5 tests vitest côté client). `openSale` utilise un id UUIDv7 généré côté terminal (première création d'entité entièrement nouvelle hors-ligne de ce chantier). **Ce que cette preuve ne couvre pas** : aucun écran Terminal n'existe encore pour le point de vente (les écrans POS actuels sont tous back-office, en ligne) — la preuve est donc serveur + repository, pas un parcours navigateur réseau coupé/reconnecté. Les règles de synchronisation PowerSync (`sync-rules.yaml`) ne répliquent aujourd'hui que `rooms` (preuve de concept délibérée, chantier séparé) : un terminal qui n'a jamais rien écrit lui-même ne verrait pas encore les ventes des autres terminaux descendre. `addLine`, `applyAdjustment`, `splitSale`, `transferTable`, `mergeSales`, `cancel` restent hors périmètre offline (non exposés par le contrat, pas une régression) | **Élevée** | Tranché — §Hors-ligne |
| **M19-É2** | Montants en **deux décimales figées**, devise par défaut européenne, et aucun arrondi au multiple de 25 | **Élevée** | Tranché — M19-13 |
| **M19-É13** | Le **chemin d'encaissement** (`SettlePosSaleAction`) n'utilise pas `Currency::resolveFor()` et contient un fallback `'EUR'` codé en dur qui viole D-027 sur les établissements XAF. | **Élevée** | ✅ Fermé — [ADR-0062](../../decisions/0062-settlement-service-unique.md) §6, [D-080](../00-vision/journal-decisions.md#d-080--le-câblage-des-éléments-m6-devise-taxes-paiements-seuils-arrondi-est-obligatoire-dans-tout-module-exploitation-fb). La devise est désormais résolue par `App\Domain\Settlement\Services\CurrencyResolver` injecté en constructor, sans fallback `'EUR'`. |
| **M19-É3** | La condition de **résidence et de garantie active** avant report sur folio n'est pas vérifiée | **Élevée** | Tranché — M19-10 |
| **M19-É4** | Les **forfaits incluant des repas** ne sont pas traités : rien ne distingue un repas inclus d'un repas facturable | **Moyenne** | Tranché — M19-11 |
| **M19-É5** | Les remises et gratuités ne sont **reliées à aucun seuil de validation** | **Moyenne** | ✅ **Fermé (Chantier Settlement, 25 août 2026)** — `AdjustmentThresholdGuard` (PR #5.2, [ADR-0062](../../decisions/0062-settlement-service-unique.md) §2.6) consulte `RoleThreshold` pour `DISCOUNT` (pourcentage + montant absolu) et `COMP` (montant absolu). Au-delà du seuil, l'action exige un validateur portant le rôle `approval_required_above` (`pos_lead` par défaut, configurable par l'opérateur). Trois seuils seedés par `DefaultConfigurationSeeder` (D-081) : remise > 10 %, COMP > 25 000 XAF → `pos_lead`. Aucune branche « pas de seuil = autorisé » — le code refuse explicitement. |
| ~~**M19-É6**~~ | ~~La consommation de stock n'est pas déclenchée par la vente~~ — **fermé (Chantier 9, 22 août 2026)**. Nuance importante : le raccordement (`DecrementStockFromPosSaleListener` sur `PosSaleSettled`) **existait déjà** avant ce chantier — l'écart tel que rédigé était trompeur. Il était cassé pour trois raisons non visibles sans lire le code : `implements ShouldQueue` sur un déploiement `QUEUE_CONNECTION=redis` rendait le décrément asynchrone, contraire à [ADR-0029 §7](../../decisions/0029-stock-coupling-pos-minibar-maintenance.md) (le décrément doit être synchronisé avec le règlement — une rupture de stock ne pouvait plus annuler la vente qui l'a causée) ; le listener lisait `$event->actorUserId`, propriété inexistante sur `PosSaleSettled` (la vraie propriété est `actorId`) — chaque mouvement perdait son auteur. Les deux corrigés dans ce lot. Voir [M34-É1](M34-stocks.md#écarts-avec-le-code-actuel) pour le détail complet, commun aux quatre flux de consommation | ~~Moyenne~~ | Fermé — M19-14 |
| **M19-É7** | Plusieurs opérations exposées côté client applicatif sont en erreur de contrat : envoi en cuisine et marquage de ligne servie | **Élevée** | Tranché — M19-6 |
| **M19-É8** | L'écran terminal `/kds` plantait au chargement : `(tickets.data ?? []).map is not a function` (écart F5 audit portail 2026-08-21 — M-EX-31) — la réponse `listKitchenTickets` est l'enveloppe paginée ADR-0005 et le client API la retournait comme un tableau brut. **Fermé** : le type `KitchenTicket` reflète la ligne de production réelle (une carte par ligne, pas par vente agrégée), `listKitchenTickets` rend `PaginatedResult<KitchenTicket>`, l'écran lit `tickets.data?.data ?? []`, les statuts wire-format (`sent_to_kitchen` / `in_preparation` / `ready` / `served`) sont alignés. Tests Pest `PosContractTest` + vitest `api-client/pos.test.ts` verrouillent la non-régression. **Reste hors périmètre** : intégration PowerSync des `pos_sale_lines` (KDS reste 100 % en ligne, point à reprendre dans le chantier hors-ligne M19-É1) | **Élevée** | ✅ Fermé (sprint F5) |

**Ce qui est conforme, et bien fait** : **multivente réelle** — plusieurs ventes ouvertes simultanément, chacune indépendante · ouverture, ajout de lignes, envoi en production, ajustements, encaissement, annulation · **scission, fusion et transfert de table**, qui sont les opérations difficiles d'un point de vente · transfert vers folio · numérotation de vente · gestion des couverts · pourboire et service distincts · écran de production côté terminal.

> **Audit UX du 25 août 2026** : voir [`audit-ux-fb-service-2026-08-25.md` §2 / §12.1](../audit-ux-fb-service-2026-08-25.md#12-décisions-arbitrées-25-août-2026) pour les détails UI (mini-cards article, etc.) et le walk-in sans séjour. Le canal `WALK_IN` (`Payment::KIND_STANDALONE_CASH`) est opérationnel ; aucune fiche `Guest` n'est créée pour un walk-in POS — chantier à reporter. Le Z-report ne filtre pas `STANDALONE_CASH` (approximation documentée).

---

## Zones ouvertes

**Q1 — Quelle numérotation pour un ticket émis hors-ligne ?** La règle d'absence de trou (M6-10) s'oppose frontalement à l'émission hors-ligne. *Ma recommandation : réserver des plages de numéros par terminal* — cohérent avec [M6-Q2](M06-configuration.md#zones-ouvertes) et [M14-Q2](M14-check-in-check-out.md#zones-ouvertes). Un numéro provisoire modifié après remise au client n'est pas acceptable.

**Q2 — Le pourboire est-il un revenu ou une collecte pour le personnel ?** Le traitement comptable et social diffère radicalement. *Ma recommandation : le traiter comme une collecte reversée, distincte du chiffre d'affaires* — à confirmer avec un comptable local.

**Q3 — Comment gérer un repas inclus dans un forfait ?** Décrémenter un droit à consommation attaché au séjour, ou imputer puis annuler ? *Ma recommandation : un **droit à consommation** porté par le séjour, décrémenté à chaque usage, le dépassement devenant facturable.* C'est ce qui rend le contrôle possible sans intervention manuelle.
