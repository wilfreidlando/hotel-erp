# M23 — Gestion des événements

> **Statut** : lot 12 — soumis à validation
> **Prérequis** : [M22](M22-salles-conference.md), [M19](M19-point-de-vente.md), [M13](M13-sales-crm.md)

---

## Objectif

> Coordonner un événement qui mobilise **plusieurs services simultanément** — espaces, restauration, ménage, technique, personnel — et le facturer d'un seul tenant.

M23 n'exécute rien lui-même : c'est un **coordinateur**. Sa valeur est de garantir que tout le monde travaille sur le même plan, le jour J.

## Niveaux concernés

**Établissement uniquement.** Un événement mobilisant plusieurs établissements d'un groupe se traite comme plusieurs événements coordonnés, jamais comme un objet groupe ([P2](../../00-vision/principes-directeurs.md#p2--le-groupe-fédère-il-ne-possède-pas)).

---

## Règles métier

### Fiche événement

| # | Règle | Source |
|---|---|---|
| **M23-1** | Une fiche événement centralise **planning, menus, personnel mobilisé et espaces réservés** | Specs V1 M23, confirmé |
| **M23-2** | Un événement ne peut être **confirmé** que si l'ensemble des **ressources critiques** — salle, personnel clé — sont disponibles **simultanément** | Specs V1 M23, confirmé |
| **M23-3** | Chaque service concerné reçoit son **plan de charge** pour le jour J | Specs V1 M23, confirmé |
| **M23-4** | Un événement peut mobiliser des **chambres** : les participants logés relèvent de M9, rattachés à l'événement | Déduit du métier, à valider |

### Facturation

| # | Règle | Source |
|---|---|---|
| **M23-5** | La facturation finale **consolide l'ensemble des prestations effectivement fournies** | Specs V1 M23, confirmé |
| **M23-6** | La facturation porte sur ce qui a été **fourni**, pas sur ce qui était **prévu**. Les écarts entre devis et réalisé sont explicites | Déduit de M23-5, à valider |
| **M23-7** | Un événement issu d'une vente commerciale suppose un **contrat signé** | Tranché — [M13-7](M13-sales-crm.md#devis-et-contrat) |
| **M23-8** | La facturation peut passer par un **compte débiteur** d'entreprise | Déduit de [M12-11](M12-gestion-commerciale.md#compte-débiteur), à valider |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Événement** | Fiche centrale : client organisateur, dates, type, effectif, état |
| **Ressource mobilisée** | Salle, chambre, personnel, matériel affecté à l'événement |
| **Plan de charge** | Ce que chaque service doit faire, le jour J |
| **Prestation** | Élément vendu : restauration, technique, hébergement, annexes |
| **Écart** | Différence entre prévu et réalisé, justifiant la facturation finale |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M23 ← M22 | Salles | Espaces réservés |
| M23 ← M19 | Point de vente | Prestation traiteur et restauration |
| M23 ← M9 | Réservations | Chambres des participants logés |
| M23 → M15 | Housekeeping | Plan de charge : préparation et remise en état |
| M23 → M16 | Maintenance | Plan de charge technique |
| M23 ← M35 | RH | Personnel mobilisé et planning |
| M23 ← M13 | Sales CRM | Contrat signé déclenchant l'événement |
| M23 → M30 | Facturation | Facturation consolidée |
| M23 → M41 | Notifications | Plan de charge diffusé · ressource manquante |
| M23 → M40 | BI | Chiffre d'affaires événementiel, rentabilité par événement |

---

## Comportement hors-ligne

**En ligne pour la coordination. Hors-ligne pour l'exécution.**

| Fonction | Mode | Pourquoi |
|---|---|---|
| Créer et confirmer un événement | **En ligne** | Mobilise des ressources partagées — classe B |
| Consulter son plan de charge du jour | **Hors-ligne** | L'équipe doit savoir quoi faire, même pendant une coupure |
| Exécuter les prestations | **Hors-ligne** | Par héritage de M19 et M15 |
| Facturer | **En ligne** | Consolidation multi-services |

**Le point qui compte** : le **plan de charge doit descendre dans la fenêtre de travail**. Un événement de 200 couverts un jour de coupure réseau ne peut pas s'improviser — les équipes doivent avoir leur plan localement.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Créer un événement | Chef de projet événementiel, commercial |
| Confirmer un événement | Chef de projet — sous condition de disponibilité des ressources critiques |
| Affecter des ressources | Chef de projet, avec accord des services concernés |
| Consulter son plan de charge | Chaque service concerné |
| Facturer | Comptabilité, direction commerciale |

---

## Écarts avec le code actuel

> **Le module existe à l'état de structure sans comportement**, comme M22 : une entité événement est déclarée, **aucune action, aucun endpoint, aucun événement métier** ne la manipule.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M23-É1** | **Aucune action ni endpoint** : le module est inerte | **Élevée** | Tranché — §Règles |
| **M23-É2** | Aucun contrôle de **disponibilité simultanée des ressources critiques** avant confirmation | **Élevée** | Tranché — M23-2 |
| **M23-É3** | Aucun **plan de charge** diffusé aux services | **Élevée** | Tranché — M23-3 |
| **M23-É4** | Aucune facturation consolidée multi-services | **Élevée** | Tranché — M23-5 |
| **M23-É5** | Aucun rattachement de chambres à un événement | **Moyenne** | Tranché — M23-4 |
| **M23-É6** | Aucun suivi des écarts entre prévu et réalisé | **Moyenne** | Tranché — M23-6 |

**Ce qui existe** : l'entité **événement** est déclarée. Rien d'autre.

---

## Zones ouvertes

**Q1 — Quelle est la vraie valeur de M23 face à M22 ?** Un séminaire simple — une salle, deux pauses café — se gère entièrement dans M22. M23 n'apporte de la valeur que sur les événements **multi-services** : mariage, réception, congrès avec hébergement. *Ma recommandation : construire M22 d'abord et complètement, et ne construire M23 que si les événements complexes représentent une part réelle de l'activité.* Sinon M23 reste une couche de coordination sans contenu propre.

**Q2 — Le plan de charge est-il généré ou saisi ?** Génération automatique depuis les ressources affectées, ou saisie libre par le chef de projet ? *Ma recommandation : généré depuis les affectations, complété par des consignes libres.* Un plan entièrement saisi diverge de la réalité dès la première modification.

**Q3 — Comment facturer un événement dont les participants sont logés ?** Une facture unique consolidant hébergement et prestations, ou des factures séparées ? Les deux se pratiquent, et le choix appartient souvent au client organisateur. *Ma recommandation : supporter les deux, en cohérence avec la règle de facturation ventilée de M30 — la somme des factures ventilées reste strictement égale au total.*
