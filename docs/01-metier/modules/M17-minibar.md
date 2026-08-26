# M17 — Gestion du minibar

> **Statut** : lot 11 — soumis à validation
> **Prérequis** : [M2](M02-chambres.md), [M15](M15-housekeeping.md), [M30](M30-facturation.md) *(lot 14)*, [M34](M34-stocks.md) *(lot 14)*

---

## Objectif

> Constater ce que le client a consommé en chambre, **le lui facturer sans litige**, et réapprovisionner sans rupture.

Le point délicat n'est pas technique : c'est que la consommation est **constatée après coup, sans témoin**. Toute la conception doit viser à rendre le constat incontestable.

## Niveaux concernés

**Établissement uniquement.**

---

## Règles métier

### Constat et facturation

| # | Règle | Source |
|---|---|---|
| **M17-1** | Chaque chambre porte un **inventaire de référence** des produits attendus | Specs V1 M17, confirmé |
| **M17-2** | La consommation est constatée **par différence** entre l'inventaire de référence et le constat de tournée | Specs V1 M17, confirmé |
| **M17-3** | Le relevé s'effectue **pendant le contrôle de chambre**, dans la tournée de nettoyage | Specs V1 M17, confirmé |
| **M17-4** | Les articles consommés sont imputés **automatiquement sur le folio** du client occupant | Specs V1 M17, confirmé |
| **M17-5** | Le constat porte l'**identité de l'agent** et son **horodatage**. Il est immuable une fois enregistré | Déduit de [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît), à valider |
| **M17-6** | Une consommation contestée par le client se corrige par un **avoir ou une annulation de ligne tracée**, jamais par suppression du constat | Tranché — P8 |
| **M17-7** | Une consommation constatée **après le départ** peut être facturée a posteriori **si une garantie est encore active** | Specs V1 M17, confirmé |

### Stock et réapprovisionnement

| # | Règle | Source |
|---|---|---|
| **M17-8** | Toute consommation constatée **décrémente le stock** de l'établissement | Specs V1 M17, confirmé |
| **M17-9** | Le décrément passe par un **événement de consommation ajouté**, jamais par une soustraction directe. Le solde est recalculé côté serveur | Tranché — [classe B](../../02-architecture/offline-powersync.md#classe-b--ressource-partagée) |
| **M17-10** | Le franchissement d'un **seuil bas** déclenche une alerte de réapprovisionnement | Specs V1 M17, confirmé |
| **M17-11** | Le réapprovisionnement d'une chambre remet son inventaire au niveau de référence | Déduit de M17-1, à valider |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Inventaire de référence** | Composition attendue du minibar d'une chambre ou d'une catégorie |
| **Article de minibar** | Produit vendu en chambre, avec son prix |
| **Constat de consommation** | Relevé daté et signé : chambre, agent, articles manquants |
| **Ligne de consommation** | Article et quantité constatés |
| **Réapprovisionnement** | Remise à niveau de l'inventaire d'une chambre |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M17 ← M2 | Chambres | Chambre concernée et son occupant |
| M17 ← M15 | Housekeeping | Relevé effectué pendant la tournée |
| M17 → M30 | Facturation | Imputation sur le folio |
| M17 → M34 | Stocks | Événement de consommation |
| M17 → M33 | Achats | Réapprovisionnement déclenché par seuil bas |
| M17 → M14 | Check-out | Contrôle avant clôture du séjour |
| M17 → M41 | Notifications | Seuil bas · consommation après départ |
| M17 → M28 | Réclamations | Une consommation contestée peut devenir une réclamation |

---

## Comportement hors-ligne

**Hors-ligne complet — classe A pour le constat, classe B pour l'effet sur le stock.**

**Justification** : le relevé se fait en chambre, pendant la tournée, dans les mêmes zones mal couvertes que le housekeeping. Un agent ne peut pas attendre le réseau pour noter trois bouteilles manquantes.

| Fonction | Mode | Classe |
|---|---|---|
| Consulter l'inventaire de référence | **Hors-ligne** | — |
| Constater une consommation | **Hors-ligne** | **A** — c'est un fait local, personne ne peut le contredire |
| Imputer sur le folio | **Hors-ligne** | **C** — idempotence obligatoire |
| Décrémenter le stock | **Hors-ligne** en écriture d'événement | **B** — solde recalculé serveur ([M17-9](#stock-et-réapprovisionnement)) |
| Alerter sur seuil bas | **En ligne** — le solde n'est connu qu'au serveur | — |

**Le point qui fait la valeur du module hors-ligne** : sans lui, une consommation constatée pendant une coupure est notée sur un papier, saisie plus tard, souvent oubliée. C'est une perte de revenu directe et récurrente.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Consulter l'inventaire de référence | Agent d'étage, gouvernante, réception |
| Constater une consommation | Agent d'étage, gouvernante |
| Corriger un constat | **Personne** — on ajoute une correction tracée |
| Annuler une ligne facturée | Chef de réception — tracé, selon seuil |
| Facturer après départ | Chef de réception — sous garantie active |
| Réapprovisionner | Agent d'étage, économe |
| Définir l'inventaire de référence et les prix | Administrateur d'établissement, économe |

---

## Écarts avec le code actuel

| # | Écart | Gravité | Statut |
|---|---|---|---|
| ~~**M17-É1**~~ | ~~Le seuil bas et l'alerte de réapprovisionnement ne sont pas reliés au minibar~~ — **fermé (Chantier 9, 22 août 2026), sans code dédié**. Le mécanisme d'alerte (`StockLevelLow`/`StockOutOfStock`, émis par `RecordStockMovementAction`, notifiés par `NotifyLowStockListener`/`NotifyOutOfStockListener` déjà enregistrés) est **générique à tout mouvement de stock**, quelle que soit son origine — il ne s'est jamais déclenché pour le minibar parce que le décrément minibar lui-même n'atteignait jamais `RecordStockMovementAction` : `WarehouseKind::fromStation('MINIBAR')` retombait sur `OTHER` (jamais provisionné), donc chaque tentative échouait en amont avec `StockWarehouseNotConfiguredException`, capturée et journalisée sans jamais remonter. Une fois le décrément minibar réellement fonctionnel (voir [M34-É1](M34-stocks.md#écarts-avec-le-code-actuel)), l'alerte de seuil se déclenche automatiquement, sans changement supplémentaire | ~~Moyenne~~ | Fermé — M17-10 |
| **M17-É2** | Le **réapprovisionnement** d'une chambre n'est pas traité : pas de remise à niveau de l'inventaire | **Moyenne** | Tranché — M17-11 |
| **M17-4b** | La consommation minibar n'était **pas imputée au folio** (le commentaire UI mentait : « automatiquement imputé »). **Fermé (Chantier Settlement, 25 août 2026)** — `PostServiceOrderToFolioListener` ([ADR-0062](../../decisions/0062-settlement-service-unique.md)) consomme `MinibarConsumptionDeclared` et crée une `FolioCharge` par ligne, idempotente sur `(consumption_id, line_id)`. Le listener skip silencieusement quand le séjour n'a pas de folio ouvert (log debug `settlement.folio.skip`) | **Élevée** | ✅ Fermé — M17-4 |
| **M17-É3** | La facturation **après départ** sous garantie active n'est pas traitée | **Moyenne** | Tranché — M17-7 |
| **M17-É4** | Le hors-ligne n'est pas opérationnel, alors que c'est là que le module évite une perte de revenu réelle | **Élevée** | Tranché — §Hors-ligne |
| **M17-É5** | L'immutabilité du constat et le circuit de correction par avoir ne sont pas établis | **Moyenne** | Tranché — M17-5, M17-6 |

**Ce qui est conforme** : inventaire de référence par chambre · déclaration de consommation avec lignes · imputation sur le folio · **source de charge minibar identifiée** dans le folio · événement de consommation émis.

> **Audit UX du 25 août 2026** : voir [`audit-ux-fb-service-2026-08-25.md` §6](../audit-ux-fb-service-2026-08-25.md#6-minibar--constats-ui--mtier) pour le diagnostic complet. Décision du porteur produit : **saisie libre** conservée pour la V1 (pas de comparaison avec un inventaire de référence). Le bouton « Nouvelle déclaration » de `minibar-page.tsx` reste mort (dette pré-existante, hors-scope audit). Le **réapprovisionnement** (M17-11) est traité côté stock (`ReplenishMinibarAction` créé mais non câblé UI) — chantier futur.

---

## Zones ouvertes

**Q1 — Le minibar est-il pertinent sur le marché cible ?** Le minibar en chambre est un standard du haut de gamme international, moins systématique ailleurs, et générateur de litiges. Un établissement peut préférer une vente au comptoir ou un service en chambre. *Ma recommandation : garder le module mais le rendre **activable par établissement**, et ne pas en faire une dépendance du cycle de check-out.* **À confirmer avec le terrain.**

**Q2 — Comment réduire les litiges de facturation minibar ?** C'est le premier motif de contestation au comptoir dans l'hôtellerie. Photographie du constat, contre-signature du client au check-out, délai de contestation ? *Ma recommandation : horodatage et identité de l'agent systématiques (M17-5), plus une présentation détaillée au check-out avant règlement — la transparence coûte moins cher que le litige.*

**Q3 — Que faire d'une consommation constatée sur une chambre libre ?** Cas fréquent : le constat arrive après le départ, la chambre est déjà réattribuée. À qui impute-t-on ? *Ma recommandation : à l'occupant de la période constatée, déterminé par l'historique d'occupation de la chambre — jamais à l'occupant courant.* C'est un cas réel de facturation erronée qu'il faut interdire explicitement.
