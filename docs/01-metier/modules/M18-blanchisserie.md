# M18 — Blanchisserie

> **Statut** : lot 11 — soumis à validation
> **Prérequis** : [M15](M15-housekeeping.md), [M30](M30-facturation.md) *(lot 14)*, [M34](M34-stocks.md) *(lot 14)*
>
> **Note 25 août 2026** : M18 couvre **uniquement le linge de l'hôtel**
> (draps, serviettes, nappes — un actif en rotation). Le **linge du
> client** (pressing à l'unité) est un **service générique** vendu par
> l'établissement : il passe par [M-services-config](M-services-config.md)
> (catégorie `LAUNDRY`), pas par M18. La distinction est portée par
> le porteur produit du 25 août 2026.

---

## Objectif

> Traiter **le linge de l'hôtel** — un actif en rotation (draps,
> serviettes, nappes) à faire tourner entre la buanderie, les
> chambres, le stockage. Le **linge du client** (pressing à l'unité)
> est un **service générique** vendu par l'hôtel, géré par
> [M-services-config](M-services-config.md) (catégorie `LAUNDRY`) —
> **pas** par M18.

### Distinction claire (25 août 2026)

| Type de linge | Module responsable | Cycle de vie | Qui gère |
|---|---|---|---|
| **Linge de l'hôtel** (draps, serviettes, nappes) | **M18** (ce module) | Stock en rotation — comptage, usure, remplacement | Gouvernante, housekeeping lead, directeur |
| **Linge du client** (pressing à l'unité) | **[M-services-config](M-services-config.md)** (catégorie `LAUNDRY`) | Vente à la volée — comptoir ou room service | Serveur, réceptionniste, voiturier |

> **Conséquence** : un client qui dépose une chemise au pressing
> **n'est pas un flux M18**. C'est une vente de service générique
> (M-services-config), avec un mode de règlement direct (cash,
> mobile money, ou imputation au folio si résident).
>
> Si l'établissement veut un **pressing sur mesure** (commande
> déposée → en traitement → prête → livrée), c'est un futur module
> `M-new-laundry-workflow` à part — la V1 du M-services-config gère
> seulement le **pressing à prix fixe** (ex : « pressing chemise
> 2 500 XAF »).

## Niveaux concernés

**Établissement uniquement.** Un prestataire mutualisé entre plusieurs établissements d'un groupe reste un partenaire contractuel de niveau groupe (M12), mais chaque flux de linge appartient à son établissement.

---

## Règles métier

### Les deux flux

| # | Règle | Source |
|---|---|---|
| **M18-1** | M18 couvre **uniquement le linge de l'hôtel** — draps, serviettes, nappes — qui est un stock en rotation. Le **linge du client** (pressing à l'unité) est un **service générique** géré par [M-services-config](M-services-config.md) (catégorie `LAUNDRY`) | Décision 25 août 2026 (porteur produit) |
| **M18-2** | Le linge hôtel est un **stock en rotation** : il se compte, s'use, se remplace | Déduit de M18-1 et [M34](M34-stocks.md), à valider |
| **M18-3** | *(Supprimé — absorbé par M-services-config §Q7)* Le pressing à l'unité est désormais un service générique. Le **pressing sur mesure** (commande déposée → en traitement → prête → livrée → payée) reste un futur module `M-new-laundry-workflow` à part | Décision 25 août 2026 |

### Linge client (supprimé — absorbé par M-services-config + futur M-new-laundry-workflow)

**Décision 25 août 2026 (porteur produit)** : le linge du client
(pressing) n'est plus dans le périmètre de M18. Il est traité en
deux temps :

1. **Pressing à l'unité** (chemise 2 500 XAF, costume 5 000 XAF,
   robe 4 500 XAF) — géré comme **service générique** par
   [M-services-config](M-services-config.md) (catégorie `LAUNDRY`).
   Le client paie au comptoir ou impute sur son folio. Cycle de
   vie simple : vendu → encaissé.

2. **Pressing sur mesure** (commande déposée → en traitement →
   prête → livrée → payée, avec suivi qualité et procédure de
   dédommagement) — futur module `M-new-laundry-workflow` à part.
   La V1 du M-services-config ne couvre pas ce workflow.

Anciennes règles M18 (M18-4 à M18-9) **archivées** — à reprendre au
moment de l'implémentation du M-new-laundry-workflow si le marché le
demande :

| # | Règle archivée | Source |
|---|---|---|
| **M18-4** *(archivée)* | Une demande de pressing est enregistrée avec le **détail des articles** et le **délai souhaité** | Specs V1 M18, confirmé |
| **M18-5** *(archivée)* | Le linge est envoyé en traitement — interne ou prestataire — puis **retourné à la chambre** | Specs V1 M18, confirmé |
| **M18-6** *(archivée)* | La prestation est facturée **automatiquement sur le folio** du client | Specs V1 M18, confirmé |
| **M18-7** *(archivée)* | Un article **perdu ou endommagé** suit une procédure de dédommagement définie contractuellement | Specs V1 M18, confirmé |
| **M18-8** *(archivée)* | Le suivi des cycles et des délais permet de savoir à tout instant **où se trouve le linge d'un client** | Specs V1 M18, confirmé |
| **M18-9** *(archivée)* | Un client ne peut pas partir sans que son linge lui ait été restitué ou qu'une décision explicite ait été prise | Déduit de M18-7, à valider — voir Q2 |

### Prestataire externe

| # | Règle | Source |
|---|---|---|
| **M18-10** | Le prestataire externe est géré par **bons de commande** et **suivi qualité** | Specs V1 M18, confirmé |
| **M18-11** | Un prestataire externe est un fournisseur au sens des Achats (M33) | Déduit, à valider |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Demande de pressing** | Commande d'un client : articles, délai souhaité, état d'avancement |
| **Article de linge client** | Pièce confiée, avec son état de traitement |
| **Cycle de traitement** | Étapes : collecté, envoyé, en traitement, retourné, restitué |
| **Stock de linge hôtel** | Quantités en circulation, en traitement, en réserve, réformées |
| **Prestation tarifée** | Catalogue des services de pressing avec leurs prix |
| **Incident** | Perte ou dommage, avec sa procédure de dédommagement |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M18 ← M15 | Housekeeping | Collecte du linge en tournée · besoins en linge propre |
| M18 → M30 | Facturation | Imputation de la prestation sur le folio |
| M18 → M14 | Check-out | Consommations à consolider avant clôture |
| M18 ↔ M34 | Stocks | Rotation du linge hôtel |
| M18 → M33 | Achats | Bons de commande au prestataire · renouvellement du linge |
| M18 → M28 | Réclamations | Perte ou dommage devenant réclamation |
| M18 → M41 | Notifications | Linge prêt · retard de restitution · départ imminent avec linge en cours |

---

## Comportement hors-ligne

**Hors-ligne complet — classe A.** *Extension au-delà des cahiers des charges, à valider.*

**Justification** : la collecte se fait en chambre, pendant la tournée de nettoyage, dans les mêmes zones mal couvertes que le housekeeping et le minibar. Une demande de pressing recueillie et non enregistrée est une prestation perdue — et parfois du linge perdu.

| Fonction | Mode |
|---|---|
| Enregistrer une demande de pressing en chambre | **Hors-ligne** |
| Mettre à jour l'état d'un cycle de traitement | **Hors-ligne** |
| Imputer la prestation sur le folio | **Hors-ligne** — classe C |
| Commander auprès d'un prestataire externe | **En ligne** |
| Suivre le stock de linge hôtel | **En ligne** — solde recalculé serveur |

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Enregistrer une demande de pressing | Agent d'étage, gouvernante, réception |
| Mettre à jour l'état d'un cycle | Gouvernante, agent de blanchisserie |
| Facturer la prestation | Automatique, sur imputation |
| Traiter une perte ou un dommage | Gouvernante, puis chef de réception selon le montant |
| Commander auprès d'un prestataire | Gouvernante, responsable achats |
| Définir le catalogue et les tarifs | Administrateur d'établissement |

---

## Écarts avec le code actuel

> **Le module n'existe pas.** Seule une **source de charge « blanchisserie »** est prévue dans le folio — la facturation est possible, mais rien ne la produit.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M18-É1** | Aucune demande de pressing : ni article, ni délai, ni état d'avancement | **Moyenne** | Tranché — M18-4 |
| **M18-É2** | Aucun suivi de cycle : impossible de savoir où se trouve le linge d'un client | **Moyenne** | Tranché — M18-8 |
| **M18-É3** | Aucun stock de linge hôtel, donc aucune gestion de rotation ni de renouvellement | **Moyenne** | Tranché — M18-2 |
| **M18-É4** | Aucune procédure de perte ou de dommage | **Moyenne** | Tranché — M18-7 |
| **M18-É5** | Aucun lien avec un prestataire externe | **Faible** | Tranché — M18-10 |
| **M18-É6** | Aucun contrôle du linge en cours avant le check-out | **Moyenne** | Tranché — M18-9 |

**Ce qui existe** : la **source de charge blanchisserie** est déclarée dans le folio. C'est le seul point d'ancrage du module — suffisant pour facturer manuellement, insuffisant pour gérer le service.

---

## Zones ouvertes

**Q1 — Le linge hôtel relève-t-il de M18 ou de M34 ?** C'est un stock qui tourne : il pourrait être traité comme un magasin de M34 avec des mouvements de sortie et de retour. *Ma recommandation : le linge hôtel appartient à M34 comme un magasin dédié ; M18 ne gère que le **service** — traitement, cycles, prestataire, linge client. Cela évite de dupliquer une gestion de stock.* À confirmer.

**Q2 — Que fait-on d'un client qui part avec du linge en traitement ?** M18-9 l'interdit sans décision explicite. Options : bloquer le check-out, restituer en urgence, expédier, ou renoncer et dédommager. *Ma recommandation : alerte bloquante non contraignante — le réceptionniste est prévenu et tranche, comme pour une consommation non imputée ([M14-Q1](M14-check-in-check-out.md#zones-ouvertes)).*

**Q3 — Quelle priorité pour ce module ?** M18 est le module le moins critique du lot : il ne bloque aucun autre, et son absence se contourne par une imputation manuelle sur le folio. *Ma position : le construire après M17, et après les modules financiers.* **À confirmer** — la réponse dépend de la place réelle du pressing dans l'offre des établissements visés.
