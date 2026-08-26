# M20 — Room service

> **Statut** : lot 12 — soumis à validation
> **Prérequis** : [M19](M19-point-de-vente.md), [M2](M02-chambres.md), [M30](M30-facturation.md) *(lot 14)*

---

## Objectif

> Permettre au client résident de commander depuis sa chambre et suivre la préparation jusqu'à la livraison, **en réutilisant la production et l'encaissement du point de vente**.

M20 n'est pas un module de restauration parallèle : c'est **un canal de commande** du point de vente, avec une livraison en chambre.

## Niveaux concernés

**Établissement uniquement.**

---

## Règles métier

### Commande

| # | Règle | Source |
|---|---|---|
| **M20-1** | La commande est passée par un canal accessible au client depuis sa chambre | Specs V1 M20, confirmé |
| **M20-2** | Les canaux prévus par les specs — téléviseur interactif, application mobile, code visuel — supposent un accès client. **Ils sont sans objet** tant que [D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système) s'applique | Tranché — D-029 |
| **M20-3** | Le canal opérationnel est donc le **téléphone**, la commande étant saisie par la réception ou le service d'étage | Tranché — D-029 |
| **M20-4** | Une commande hors des **horaires de service** est signalée comme indisponible au moment de la prise | Specs V1 M20, confirmé |
| **M20-5** | La commande est **transmise en cuisine** comme une vente de point de vente | Specs V1 M20, confirmé |

### Livraison et facturation

| # | Règle | Source |
|---|---|---|
| **M20-6** | La préparation et la livraison sont **suivies** jusqu'à confirmation de remise en chambre | Specs V1 M20, confirmé |
| **M20-7** | La commande est facturée **automatiquement sur le folio** après confirmation de livraison | Specs V1 M20, confirmé |
| **M20-8** | La facturation intervient **à la livraison**, jamais à la commande : une commande annulée avant livraison ne se facture pas | Déduit de [P7](../../00-vision/principes-directeurs.md#p7--largent-est-sacré), à valider |
| **M20-9** | Un supplément de service en chambre peut s'appliquer, selon le paramétrage | Déduit, à valider |
| **M20-10** | Le report sur folio suppose un **client résident avec garantie active** | Tranché — [M19-10](M19-point-de-vente.md#règlement) |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Commande de service en chambre** | Chambre, client, articles, état, horodatages de commande et de livraison |
| **Article de service en chambre** | Produit disponible, avec son prix et ses horaires de disponibilité |
| **Ligne de commande** | Article et quantité |

Toutes reprennent la structure d'une vente de point de vente, avec la chambre comme destination.

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M20 → M19 | Point de vente | Production en cuisine, encaissement |
| M20 ← M2 | Chambres | Chambre de destination et son occupant |
| M20 → M30 | Facturation | Imputation sur le folio à la livraison |
| M20 → M34 | Stocks | Consommation |
| M20 ← M14 | Check-in/out | Statut de résident et garantie |
| M20 → M41 | Notifications | Commande prête · livraison confirmée |
| M20 → M40 | BI | Chiffre d'affaires du service en chambre |

---

## Comportement hors-ligne

**Hors-ligne complet — classe C**, par héritage de M19 ([offline §5.1](../../02-architecture/offline-powersync.md#51-modules-hors-ligne-complet)).

**Justification** : c'est un prolongement du point de vente, avec les mêmes contraintes. La prise de commande et la livraison se font dans les étages, souvent moins bien couverts que la salle de restaurant.

| Fonction | Mode |
|---|---|
| Prendre une commande | **Hors-ligne** |
| Transmettre en cuisine | **Hors-ligne** si l'écran de production est sur le réseau local |
| Confirmer la livraison | **Hors-ligne** |
| Imputer sur le folio | **Hors-ligne** — classe C |
| Vérifier les horaires de service | **Hors-ligne** — paramétrage local |

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Prendre une commande | Réceptionniste, service d'étage |
| Transmettre en production | Automatique |
| Confirmer la livraison | Service d'étage |
| Annuler avant livraison | Service d'étage, réception |
| Définir le catalogue et les horaires | Responsable de point de vente, administrateur |

---

## Écarts avec le code actuel

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M20-É1** | Le **suivi de préparation et de livraison** n'existe pas : une commande est créée, rien ne trace son acheminement | **Élevée** | Tranché — M20-6 |
| **M20-É2** | La **facturation à la livraison** n'est pas établie. Le moment de l'imputation n'est pas défini | **Élevée** | ✅ Partiellement fermé (25 août 2026) — `PostServiceOrderToFolioListener` (PR #2.1 du chantier Settlement, [ADR-0062](../../decisions/0062-settlement-service-unique.md)) crée désormais une `FolioCharge` par ligne de commande dès `RoomServiceOrderCreated`. L'imputation se fait donc **à la création de la commande**, pas à la livraison — nuance : la fiche M20-7/M20-8 dit « à la livraison », pas à la prise de commande. À arbitrer : faut-il décaler l'imputation à la livraison (PR future) ? |
| **M20-É3** | Les **horaires de service** ne sont pas contrôlés | **Moyenne** | Tranché — M20-4 |
| **M20-É4** | La commande n'est **pas transmise en production** : M20 et M19 sont deux circuits séparés au lieu d'un seul | **Élevée** | ✅ **Partiellement fermé (Chantier Settlement, 25 août 2026)** — `DecrementStockFromRoomServiceListener` (PR #3.2) consomme `RoomServiceOrderCreated` et déclenche `RecordStockMovementAction` par ligne, routing par station via `StockConsumptionService` (BAR / KITCHEN / PASTRY / etc.). M20 et M19 partagent désormais le même mécanisme de décrément — la ségrégation BAR ↔ KITCHEN reste garantie. **Reste hors-périmètre** : le mirror `pos_sale_lines` pour visibilité KDS — câblé quand l'écran Terminal POS existera. |
| **M20-É5** | La condition de résidence et de garantie n'est pas vérifiée | **Moyenne** | Tranché — M20-10 |
| **M20-É6** | Le hors-ligne n'est pas opérationnel | **Moyenne** | Tranché — §Hors-ligne |

**Ce qui est conforme** : catalogue d'articles de service en chambre · création de commande avec lignes · événement de création émis · consultation des commandes.

> **Audit UX du 25 août 2026** : voir [`audit-ux-fb-service-2026-08-25.md` §5](../audit-ux-fb-service-2026-08-25.md#5-room-service--constats-ui) pour le diagnostic complet. Décision du porteur produit :
> - **Liaison folio** : `folio_id` sur l'order au moment de la création **si le client a un folio en cours** ; `Payment::KIND_STANDALONE_CASH` pour les services walk-in (facturation directe sans folio). Le code actuel — `PostServiceOrderToFolioListener` impute sur folio si présent, sinon l'order reste `folio_id = null` — satisfait déjà ce contrat.
> - **Horaires** : pas de filtrage. Aucun code touché.
> - **Permission** : `establishment.room_service.create` désormais portée par défaut par `SERVER` et `POS_LEAD` (cf. `RoleAndPermissionCatalogSeeder.php` lignes 632-637 et 619-631).
>
> **Dette UI** : le bouton « Rafraîchir » du workspace invalide le mauvais queryKey — cliquer ne déclenche rien (cf. diagnostic §5.7). Le `refetchInterval` à 30 s compense partiellement mais l'utilisateur peut voir des commandes déjà livrées pendant plusieurs secondes après `deliver`. Hors-scope audit.

---

## Zones ouvertes

**Q1 — M20 doit-il rester un module distinct de M19 ?** Les deux partagent la production, l'encaissement, le stock et la structure de vente. La seule différence est la destination — une chambre plutôt qu'une table. *Ma recommandation : traiter le service en chambre comme un **point de vente dont les tables sont les chambres**, et réduire M20 au suivi de livraison.* Cela supprime un circuit dupliqué et fait bénéficier le service en chambre de toutes les capacités du point de vente — scission, transfert, ajustements. **À confirmer.**

**Q2 — Que devient une commande livrée à un client qui refuse ?** Refacturation, perte, geste commercial ? *Ma recommandation : annulation avec motif obligatoire, la perte étant tracée comme telle en stock — c'est le seul moyen de la mesurer.*
