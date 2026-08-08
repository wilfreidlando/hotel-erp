# M27 — Réputation & satisfaction client

> **Statut** : lot 13 — soumis à validation
> **Prérequis** : [M14](M14-check-in-check-out.md), [M24](M24-crm-cdp.md), [M28](M28-reclamations.md)

---

## Objectif

> Savoir ce que les clients pensent, **avant qu'ils ne l'écrivent publiquement** — et réagir quand c'est encore réparable.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Établissement** | Enquêtes, avis, alertes, suivi de la note |
| **Groupe** | **Consolidation et comparaison** des notes entre établissements |

---

## Règles métier

### Enquête post-séjour

| # | Règle | Source |
|---|---|---|
| **M27-1** | Une enquête de satisfaction est envoyée **automatiquement après le check-out** | Specs V1 M27, confirmé |
| **M27-2** | L'enquête est accessible **par lien, sans authentification** — le client ne se connecte pas au système | Tranché — [D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système) |
| **M27-3** | Un client ayant exprimé une **insatisfaction pendant son séjour** est identifié **avant l'envoi**, afin d'adapter la sollicitation | Specs V1 M27, confirmé |
| **M27-4** | L'envoi respecte le consentement du client et consomme le quota de notifications | Tranché — [M41-10](M41-notifications.md#quotas) |

### Avis externes

| # | Règle | Source |
|---|---|---|
| **M27-5** | Les avis publiés sur les plateformes externes sont **centralisés** dans un tableau de bord unique | Specs V1 M27, confirmé |
| **M27-6** | Un **avis négatif** ou une note basse déclenche une **alerte** vers le responsable qualité | Specs V1 M27, confirmé |
| **M27-7** | La centralisation des avis externes suppose une intégration ; en son absence, la saisie manuelle reste possible | Déduit de [M5](M05-integrations.md), à valider |

### Exploitation

| # | Règle | Source |
|---|---|---|
| **M27-8** | L'évolution de la note moyenne est suivie **par établissement et par période** | Specs V1 M27, confirmé |
| **M27-9** | Un avis ou une note est **historisé sur la fiche client** | Specs V1 M27, confirmé |
| **M27-10** | Un avis négatif peut donner lieu à une **réclamation** (M28), qui a son propre circuit de traitement | Déduit, à valider |
| **M27-11** | Une réponse à un avis engage l'établissement : elle est tracée avec son auteur | Déduit de [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît), à valider |

---

## Le lien avec M28, à ne pas confondre

| | M27 Réputation | M28 Réclamations |
|---|---|---|
| Nature | **Mesure** — ce que le client pense | **Traitement** — ce qu'on fait d'un problème |
| Origine | Enquête, avis public | Signalement du client, à tout moment |
| Finalité | Piloter la qualité dans la durée | Résoudre un cas et récupérer un client |
| Sortie | Une note, une tendance | Une résolution, parfois un geste commercial |

Un avis négatif **peut** ouvrir une réclamation. Une réclamation **peut** faire baisser une note. Les deux modules se parlent mais ne se remplacent pas.

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Enquête** | Questionnaire envoyé, avec son état de réponse |
| **Réponse** | Notes et commentaires du client |
| **Avis externe** | Avis publié sur une plateforme, avec sa source et sa note |
| **Réponse publique** | Réaction de l'établissement à un avis, tracée |
| **Note consolidée** | Moyenne par période, par établissement |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M27 ← M14 | Check-out | Déclenchement de l'enquête |
| M27 ↔ M24 | CRM | Historisation sur la fiche · consentement |
| M27 ↔ M28 | Réclamations | Avis négatif ouvrant une réclamation, et inversement |
| M27 → M41 | Notifications | Envoi de l'enquête · alerte sur avis négatif |
| M27 → M5 | Intégrations | Collecte des avis externes |
| M27 → M40 | BI | Note moyenne, tendance, comparaison inter-établissements |
| M27 → M38 | Marketing | Segmentation par satisfaction |

---

## Comportement hors-ligne

**En ligne strictement.**

**Justification** : l'enquête part vers le client, les avis viennent de plateformes externes, la note se calcule côté serveur. Aucune de ces opérations n'est un usage terrain, aucune n'a de criticité horaire.

**Une nuance** : le **signalement d'une insatisfaction pendant le séjour** (M27-3) doit pouvoir se faire hors-ligne — c'est une entrée de main courante ou une réclamation, donc de classe A. C'est M14 et M28 qui portent cette capacité, pas M27.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Consulter les avis et la note | Responsable qualité, direction, marketing |
| Répondre à un avis public | Responsable qualité, direction — **tracé** |
| Signaler une insatisfaction en séjour | Tout utilisateur d'exploitation |
| Configurer l'enquête | Responsable qualité, marketing |
| Comparer les notes entre établissements | Direction groupe, lecteur consolidé |

---

## Écarts avec le code actuel

> **Le module existe à l'état de structure minimale** : une entité avis avec sa source, rien d'autre.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M27-É1** | **Aucune enquête post-séjour** : ni questionnaire, ni envoi automatique, ni collecte de réponses | **Élevée** | Tranché — M27-1 |
| **M27-É2** | Aucune identification préalable d'un client insatisfait avant sollicitation | **Moyenne** | Tranché — M27-3 |
| **M27-É3** | Aucune **alerte sur avis négatif** | **Élevée** | Tranché — M27-6 |
| **M27-É4** | Aucune centralisation d'avis externes, ni par intégration ni par saisie | **Moyenne** | Tranché — M27-5 |
| **M27-É5** | Aucun suivi de la **note moyenne** par période | **Moyenne** | Tranché — M27-8 |
| **M27-É6** | Aucune réponse publique tracée | **Faible** | Tranché — M27-11 |
| **M27-É7** | Aucun lien avec les réclamations | **Moyenne** | Tranché — M27-10 |

**Ce qui existe** : une entité **avis** avec sa source. Une entité d'enquête liée au check-out est amorcée côté notifications. C'est un point de départ.

---

## Zones ouvertes

**Q1 — Par quel canal envoyer l'enquête sur le marché cible ?** Le courriel suppose une adresse et une habitude de consultation. Le **SMS ou WhatsApp** sont probablement plus efficaces. *Ma recommandation : SMS ou WhatsApp en priorité, avec un lien court* — mais cela consomme le quota de notifications, ce qui doit être arbitré commercialement.

**Q2 — Quel délai avant l'envoi ?** Trop tôt, le client n'est pas rentré ; trop tard, il a oublié. *Ma recommandation : paramétrable, avec un défaut à 24 h après le départ.*

**Q3 — Faut-il collecter les avis externes dès la V1 ?** Cela suppose une intégration par plateforme, avec un coût récurrent. *Ma recommandation : commencer par la **saisie manuelle** d'une note relevée périodiquement par le responsable qualité.* Cela donne la tendance sans engager de connecteur, cohérent avec la posture retenue sur [M8-Q3](M08-tarification.md#zones-ouvertes) pour la veille concurrentielle.
