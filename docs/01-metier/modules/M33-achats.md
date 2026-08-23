# M33 — Achats

> **Statut** : lot 14 — soumis à validation
> **Prérequis** : [M6](M06-configuration.md), [M32](M32-comptabilite.md), [M34](M34-stocks.md)

---

## Objectif

> Garantir qu'**aucun fournisseur n'est payé pour une marchandise qui n'a pas été commandée, ou qui n'a pas été reçue**.

C'est un module de **contrôle interne** avant d'être un module d'approvisionnement.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Établissement** | Tout : demandes, commandes, réceptions, factures, règlements |
| **Groupe** | Contrats-cadres fournisseurs négociés pour plusieurs établissements ([M12](M12-gestion-commerciale.md)) · consolidation des dépenses |

---

## Règles métier

### Circuit

| # | Règle | Source |
|---|---|---|
| **M33-1** | Un service émet une **demande d'achat**, validée selon un **circuit d'approbation** paramétré | Specs V1 M33, confirmé |
| **M33-2** | Le circuit d'approbation et ses seuils sont du **paramétrage** (M6), jamais codés en dur | Specs V1 M6, confirmé |
| **M33-3** | Une demande approuvée devient un **bon de commande** transmis au fournisseur retenu | Specs V1 M33, confirmé |
| **M33-4** | Un bon de commande **envoyé devient immuable** : toute modification passe par un avenant ou une annulation | Déduit du code, confirmé conforme aux usages |
| **M33-5** | La **réception** des marchandises est contrôlée par rapport au bon de commande | Specs V1 M33, confirmé |
| **M33-6** | Une réception peut être **partielle** : le bon de commande reste ouvert sur le reliquat | Déduit du métier, à valider |

### Contrôle des trois voies

| # | Règle | Source |
|---|---|---|
| **M33-7** | **Aucun règlement fournisseur ne peut être déclenché sans rapprochement conforme entre commande, réception et facture** | Specs V1 M33, confirmé |
| **M33-8** | Un écart de quantité, de prix ou de nature met la facture en **litige**, jamais en règlement | Déduit de M33-7, confirmé par le code |
| **M33-9** | Une tolérance d'écart peut être paramétrée, au-delà de laquelle une validation est requise | Déduit, à valider — voir Q1 |
| **M33-10** | Le rapprochement est **tracé** : qui l'a validé, quand, sur quelles pièces | Tranché — [M4-20](M04-administration-securite.md#traçabilité) |

### Fournisseurs et règlement

| # | Règle | Source |
|---|---|---|
| **M33-11** | Un fournisseur est unique dans l'établissement : les doublons sont détectés | Déduit du code, confirmé |
| **M33-12** | La facture fournisseur est rapprochée **avant** mise en règlement | Specs V1 M33, confirmé |
| **M33-13** | Le règlement génère une écriture comptable | Specs V1 M32, confirmé |
| **M33-14** | Les montants respectent le nombre de décimales et l'arrondi de la devise | Tranché — [D-032](../../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |

### Approvisionnement

| # | Règle | Source |
|---|---|---|
| **M33-15** | Le franchissement d'un **seuil bas de stock** déclenche une alerte de réapprovisionnement vers les achats | Specs V1 M34, confirmé |
| **M33-16** | Une réception validée **entre en stock** automatiquement | Specs V1 M33, confirmé |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Fournisseur** | Partenaire d'approvisionnement, avec ses conditions |
| **Demande d'achat** | Besoin exprimé par un service, avec son circuit d'approbation |
| **Bon de commande** | Engagement auprès d'un fournisseur, immuable une fois envoyé |
| **Réception** | Constat de livraison, totale ou partielle |
| **Facture fournisseur** | Document reçu, à rapprocher avant règlement |
| **Rapprochement** | Résultat du contrôle des trois voies |
| **Règlement** | Paiement du fournisseur |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M33 ← M6 | Configuration | Circuits d'approbation et seuils |
| M33 → M34 | Stocks | Entrée en stock à la réception validée |
| M33 ← M34 | Stocks | Alerte de seuil bas déclenchant un réapprovisionnement |
| M33 → M32 | Comptabilité | Factures fournisseurs et règlements |
| M33 ← M16 | Maintenance | Besoins en pièces détachées |
| M33 ← M18 | Blanchisserie | Commandes au prestataire, renouvellement du linge |
| M33 ← M12 | Gestion commerciale | Contrats-cadres fournisseurs de niveau groupe |
| M33 → M39 | Documents | Bons de commande et factures archivés |
| M33 → M41 | Notifications | Demande à approuver · litige · seuil bas |
| M33 → M40 | BI | Dépenses par famille, par fournisseur, délais |

**Bounded context** (`app/Domain/Purchasing/`, aucune écriture directe hors du module, intégrations par Actions ou événements) posé par [ADR-0028](../../decisions/0028-purchasing-bounded-context.md), même patron que M34 ([ADR-0027](../../decisions/0027-inventory-bounded-context.md)).

---

## Comportement hors-ligne

**En ligne strictement** ([offline §5.4](../../02-architecture/offline-powersync.md#54-modules-strictement-en-ligne)).

**Justification** : le circuit d'approbation est **multi-acteurs par nature** — un demandeur, un ou plusieurs approbateurs, un acheteur. Le réseau est nécessaire au circuit lui-même, pas seulement à l'enregistrement.

**Une exception à considérer** : la **réception de marchandise** se fait sur un quai, parfois mal couvert, et souvent tôt le matin. Un constat de réception est un **fait local** — classe A. *Voir Q2.*

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Émettre une demande d'achat | Chef de service, tout demandeur habilité |
| Approuver une demande | Selon le circuit et le seuil, jusqu'au directeur |
| Créer et envoyer un bon de commande | Responsable achats |
| Réceptionner | Économe, chef de service concerné |
| Saisir une facture fournisseur | Comptabilité, responsable achats |
| **Valider un rapprochement** | Responsable achats ou comptabilité — jamais le réceptionnaire seul |
| Mettre en règlement | Directeur financier |
| Créer un fournisseur | Responsable achats |

**Séparation des fonctions** : celui qui commande, celui qui réceptionne et celui qui paie ne devraient pas être la même personne. Dans un petit établissement c'est difficile — mais le système doit au moins **tracer** quand c'est le cas.

---

## Écarts avec le code actuel

**Le module est le plus complet du système, et de loin.** Le contrôle des trois voies — la brique difficile — est implémenté.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M33-É1** | Le **circuit d'approbation** n'est pas relié aux workflows paramétrables de M6 : les approbations existent, mais pas leur configuration par seuil | **Élevée** | Tranché — M33-1, M33-2 |
| **M33-É2** | Le **déversement comptable** des règlements fournisseurs n'était pas établi | **Élevée** | **Fermé pour le règlement (Chantier 10, 23 août 2026)** — voir note ⓔ |
| **M33-É3** | Aucune **tolérance d'écart** paramétrable sur le rapprochement | **Moyenne** | Tranché — M33-9 |
| **M33-É4** | La **réception partielle** avec reliquat n'est pas établie | **Moyenne** | Tranché — M33-6 |
| **M33-É5** | Aucun contrat-cadre fournisseur de niveau groupe | **Faible** | Tranché — M33 ← M12 |
| **M33-É6** | Les montants sont en deux décimales figées, sans arrondi de devise | **Moyenne** | Tranché — M33-14 |
| **M33-É7** | Aucune trace explicite lorsque commande, réception et règlement sont le fait de la même personne | **Moyenne** | Tranché — §Rôles |
| **M33-É8** | **Les huit événements du domaine Achats étaient fatals à l'émission** (`parent::__construct()` appelé sans l'établissement requis par `DomainEvent`) — `PHP Fatal error: Too few arguments` à chaque demande soumise, chaque approbation, chaque envoi de commande, chaque réception, chaque facture créée, chaque litige, chaque rapprochement trois voies. **Le cycle complet documenté ci-dessous n'avait donc jamais pu s'exécuter jusqu'au bout en pratique** — trouvé et fermé en vérifiant réellement le Chantier 10 | **Critique** | **Fermé (Chantier 10)** |

**Ce qui est conforme, et remarquable** : **contrôle des trois voies implémenté**, avec exception dédiée en cas d'échec · cycle complet demande → approbation → bon de commande → envoi → réception → facture → approbation → règlement · **immutabilité du bon de commande envoyé**, avec exception dédiée · détection de fournisseur en doublon · états typés sur chaque objet · événements émis à chaque étape (voir cependant M33-É8 : l'émission plantait avant ce chantier) · politiques d'autorisation sur les bons de commande et les factures fournisseurs.

### Chantier 10 (23 août 2026) — note de clôture partielle

**ⓔ M33-É2 — le règlement d'une facture fournisseur déclenche désormais une écriture comptable réelle (M33-13).** `PaySupplierInvoiceAction` n'émettait jusqu'ici aucun événement du tout. Ajout de l'événement `SupplierInvoicePaid`, d'une action de génération d'écriture dédiée (`GenerateSupplierPaymentAccountingAction`, débit 401000/crédit 512000) et de son listener — détail complet côté comptabilité dans [M32-comptabilite.md, note ⓐ](M32-comptabilite.md#chantier-10-23-août-2026--notes-de-clôture-partielle). Vérifié par exécution réelle (règlement d'une facture de test, écritures équilibrées et idempotentes). Ce qui reste ouvert : le déversement de la **réception** et du **rapprochement trois voies** eux-mêmes (hors règlement) n'a pas été examiné dans ce chantier — la règle M33-13 ne parle que du règlement, pas des étapes amont.

---

## Zones ouvertes

**Q1 — Quelle tolérance d'écart au rapprochement ?** Une livraison de 99 unités pour 100 commandées bloque-t-elle le règlement ? *Ma recommandation : une tolérance paramétrable en pourcentage et en valeur absolue, l'écart dans la tolérance étant accepté mais tracé, au-delà mis en litige.* Sans tolérance, le contrôle devient un frein et sera contourné.

**Q2 — La réception doit-elle fonctionner hors-ligne ?** C'est le seul point du module qui se fait sur le terrain. *Ma recommandation : oui, en classe A* — un constat de réception est un fait local, et un quai de livraison est rarement bien couvert. Le rapprochement et le règlement restent en ligne.

**Q3 — Les demandes d'achat sont-elles pertinentes dans un petit établissement ?** Un hôtel de 30 chambres où l'économe commande directement n'a pas besoin d'un circuit d'approbation formel. *Ma recommandation : rendre le circuit **activable**, avec un mode simplifié où la demande et la commande se confondent.* Imposer un circuit inutile garantit qu'il sera contourné.
