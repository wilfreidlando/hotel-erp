# M28 — Réclamations & service de récupération

> **Statut** : lot 13 — soumis à validation
> **Prérequis** : [M24](M24-crm-cdp.md), [M4](M04-administration-securite.md), [hors-ligne](../../02-architecture/offline-powersync.md)

---

## Objectif

> Transformer une expérience négative en fidélisation, en garantissant que **rien ne se perd** — ni la réclamation, ni sa résolution, ni ce qu'elle a coûté.

## Niveaux concernés

**Établissement uniquement.** Le groupe voit des indicateurs consolidés — volume, gravité, délai de résolution, coût des gestes commerciaux — jamais le détail nominatif.

---

## Règles métier

### Enregistrement

| # | Règle | Source |
|---|---|---|
| **M28-1** | Une réclamation est enregistrée **dès sa réception, quel que soit le canal** : sur place, téléphone, avis en ligne | Specs V1 M28, confirmé |
| **M28-2** | Elle est structurée : **nature, gravité, service concerné** | Specs V1 M28, confirmé |
| **M28-3** | Elle est **qualifiée par gravité** et affectée au service responsable | Specs V1 M28, confirmé |
| **M28-4** | Toute réclamation **grave** — sécurité, hygiène — est **remontée immédiatement à la direction** de l'établissement | Specs V1 M28, confirmé |
| **M28-5** | Une réclamation est **immuable une fois enregistrée**. Le suivi se fait par ajout, jamais par réécriture | Tranché — [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |

### Traitement

| # | Règle | Source |
|---|---|---|
| **M28-6** | La réclamation suit un **cycle de traitement jusqu'à résolution** | Specs V1 M28, confirmé |
| **M28-7** | La résolution et le geste commercial éventuel sont **tracés et rattachés à la fiche client** | Specs V1 M28, confirmé |
| **M28-8** | Un **geste commercial** reste dans les limites définies par la politique de l'établissement. Au-delà, **validation managériale supérieure** | Specs V1 M28, confirmé |
| **M28-9** | Un geste commercial est une **opération financière** : imputée sur le folio ou émise en avoir, jamais accordée hors circuit | Tranché — [P7](../../00-vision/principes-directeurs.md#p7--largent-est-sacré) |
| **M28-10** | Le **coût** d'une réclamation — geste, remise, nuit offerte — est mesuré et consolidé | Déduit de M28-8, à valider |

### Mémoire

| # | Règle | Source |
|---|---|---|
| **M28-11** | La réclamation est **historisée sur la fiche client** et visible lors du séjour suivant | Specs V1 M28, confirmé |
| **M28-12** | Un client ayant subi un incident doit être **identifiable à son retour**, pour adapter l'accueil | Déduit de M28-11 et [M27-3](M27-reputation.md#enquête-post-séjour), à valider |
| **M28-13** | Une réclamation est visible dans les autres établissements du groupe **via la vue Guest 360°**, sous droit explicite | Tranché — [M24-3](M24-crm-cdp.md#propriété-et-périmètre) |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Réclamation** | Nature, gravité, service concerné, canal d'origine, client, état |
| **Suivi** | Entrées successives de traitement, en ajout pur |
| **Geste commercial** | Compensation accordée : nature, montant, autorisation, imputation |
| **Résolution** | Clôture avec son motif et sa date |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M28 ↔ M24 | CRM | Historisation sur la fiche client |
| M28 ↔ M27 | Réputation | Avis négatif ouvrant une réclamation, et inversement |
| M28 → M30 | Facturation | Geste commercial imputé ou émis en avoir |
| M28 ← M16 | Maintenance | Panne subie par un client |
| M28 ← M17, M18 | Minibar, Blanchisserie | Consommation contestée · linge perdu |
| M28 → M4 | Sécurité | Traçabilité du geste et de son autorisation |
| M28 → M41 | Notifications | Réclamation grave · réclamation non traitée |
| M28 → M40 | BI | Volume, gravité, délai de résolution, coût |
| M28 → M14 | Check-in | Alerte à l'arrivée d'un client ayant réclamé |

---

## Comportement hors-ligne

**Hors-ligne complet — classe A** ([offline §5.1](../../02-architecture/offline-powersync.md#51-modules-hors-ligne-complet)).

**Justification** : *une réclamation se recueille au moment où le client la formule. La différer, c'est la perdre.* Un client mécontent au comptoir pendant une coupure ne reviendra pas exposer son problème plus tard — il ira l'écrire en ligne.

**Pourquoi la classe A** : l'enregistrement d'une réclamation est un **fait local**. Deux enregistrements de la même réclamation sont deux faits, pas un conflit — le rapprochement est une décision humaine.

| Fonction | Mode | Classe |
|---|---|---|
| Enregistrer une réclamation | **Hors-ligne** | A |
| Ajouter une entrée de suivi | **Hors-ligne** | A |
| Consulter l'historique de réclamations d'un client | **Hors-ligne** | — |
| **Accorder un geste commercial** | **Hors-ligne** si sous le seuil | **C** — imputation idempotente |
| Accorder un geste au-delà du seuil | **En ligne** — la validation exige un second acteur | C |
| Clore une réclamation | **Hors-ligne** | A |

**Nuance importante sur le geste commercial hors-ligne** : sous le seuil, il peut être accordé et imputé localement. Au-delà, la validation managériale suppose un second acteur, donc le réseau — sauf si ce responsable est physiquement présent, auquel cas la validation se fait sur le même terminal. Voir Q2.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Enregistrer une réclamation | **Tout utilisateur d'exploitation** |
| Qualifier et affecter | Responsable qualité, chef de réception |
| Ajouter un suivi | Le service affecté |
| Accorder un geste sous le seuil | Chef de réception |
| Accorder un geste au-delà | Directeur — **tracé** |
| Clore | Responsable qualité |
| Consulter le coût consolidé | Direction, groupe |

---

## Écarts avec le code actuel

> **Le module existe à l'état de structure** : une entité réclamation avec gravité et état, sans aucune action ni traitement.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M28-É1** | **Aucun cycle de traitement** : ni affectation, ni suivi, ni résolution. La réclamation est enregistrable, pas traitable | **Élevée** | Tranché — M28-6 |
| **M28-É2** | Aucun **geste commercial** : ni enregistrement, ni seuil, ni validation, ni imputation financière | **Élevée** | Tranché — M28-8, M28-9 |
| **M28-É3** | Aucune **remontée immédiate** d'une réclamation grave à la direction | **Élevée** | Tranché — M28-4 |
| **M28-É4** | Aucune historisation sur la fiche client, donc aucune alerte au retour du client | **Moyenne** | Tranché — M28-11, M28-12 |
| **M28-É5** | Aucune mesure du **coût** des réclamations | **Moyenne** | Tranché — M28-10 |
| **M28-É6** | Le hors-ligne n'est pas opérationnel, alors que c'est le moment de recueil qui fait toute la valeur du module | **Élevée** | Tranché — §Hors-ligne |
| **M28-É7** | Aucun lien avec la réputation, la maintenance ou les consommations contestées | **Moyenne** | Tranché — §Liaisons |

**Ce qui existe** : une entité **réclamation** avec **gravité** et **état** typés. La modélisation de départ est correcte.

---

## Zones ouvertes

**Q1 — Qu'est-ce qu'une réclamation « grave » ?** M28-4 impose une remontée immédiate sans définir le seuil. *Ma recommandation : sécurité des personnes, hygiène, atteinte à la dignité, et tout ce qui pourrait faire l'objet d'une plainte ou d'une publication — indépendamment du montant.* La gravité ne se mesure pas en argent.

**Q2 — Un geste commercial peut-il être validé hors-ligne ?** La validation managériale suppose un second acteur. Si le responsable est physiquement présent, une validation sur le même terminal est légitime. *Ma recommandation : autoriser la validation sur place par un second utilisateur authentifié sur le terminal, tracée comme telle* — cela respecte l'interdiction d'auto-validation ([A10](../../02-architecture/permissions.md#6-seuils-de-validation-managériale)) sans bloquer le terrain.

**Q3 — Combien de temps une réclamation reste-t-elle visible à l'accueil ?** Alerter le réceptionniste sur un incident vieux de quatre ans est contre-productif. *Ma recommandation : une fenêtre de visibilité paramétrable — par exemple les deux derniers séjours ou vingt-quatre mois —, l'historique complet restant consultable sur demande.*
