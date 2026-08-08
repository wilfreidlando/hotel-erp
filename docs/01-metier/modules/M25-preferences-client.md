# M25 — Préférences client

> **Statut** : lot 13 — soumis à validation
> **Prérequis** : [M24](M24-crm-cdp.md), [M14](M14-check-in-check-out.md), [M15](M15-housekeeping.md)

---

## Objectif

> Se souvenir de ce qui compte pour un client et **le lui restituer sans qu'il ait à le redemander** — c'est le geste qui transforme un hébergement en accueil.

## Niveaux concernés

**Établissement uniquement.** Une préférence est une donnée d'exploitation ; elle appartient à l'établissement qui l'a recueillie. Le groupe la voit via la vue Guest 360°, jamais en propre.

---

## Règles métier

### Nature et recueil

| # | Règle | Source |
|---|---|---|
| **M25-1** | Une préférence est **déclarée par le client** ou **observée** au cours d'un séjour. La source est enregistrée | Specs V1 M25, confirmé |
| **M25-2** | Catégories attendues : literie, température, boisson, alimentation, chambre, communication, dates importantes | Specs V1 M25, confirmé |
| **M25-3** | Une préférence appartient à l'établissement qui l'a recueillie | Tranché — [D-009](../../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance) |
| **M25-4** | Une préférence observée porte un **degré de confiance** distinct d'une préférence déclarée | Déduit du code, confirmé conforme aux usages |
| **M25-5** | **Le client ne saisit pas ses préférences lui-même.** La règle des specs prévoyant qu'il les consulte et les corrige via un self-service est **suspendue** | Tranché — [D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système) |

### Restitution

| # | Règle | Source |
|---|---|---|
| **M25-6** | Les préférences sont **restituées automatiquement à la réception** dès l'identification du client sur une nouvelle réservation | Specs V1 M25, confirmé |
| **M25-7** | Elles sont restituées au **housekeeping** pour préparer la chambre en conséquence | Specs V1 M25, confirmé |
| **M25-8** | Une **allergie ou restriction alimentaire** déclarée doit être **visible du service restauration avant toute commande** | Specs V1 M25, confirmé |
| **M25-9** | Les préférences d'un séjour dans un autre établissement du groupe sont visibles **via la vue Guest 360°**, si le droit correspondant est accordé | Tranché — [M24-3](M24-crm-cdp.md#propriété-et-périmètre) |

### Sensibilité

| # | Règle | Source |
|---|---|---|
| **M25-10** | Une **allergie** ou une **restriction médicale** est une donnée de santé : sa consultation est journalisée et son accès restreint aux rôles qui en ont besoin | Déduit de [M4-30](M04-administration-securite.md#protection-des-données-personnelles), à valider — voir Q2 |
| **M25-11** | Une préférence suit le sort de la fiche client lors d'une anonymisation | Tranché — [M24-25](M24-crm-cdp.md#conformité) |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Préférence** | Catégorie, valeur, source, degré de confiance, date de recueil |
| **Catégorie de préférence** | Typologie fermée permettant la restitution ciblée au bon service |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M25 ← M24 | CRM | Rattachement à la fiche client |
| M25 → M14 | Check-in/out | Restitution à la réception à l'arrivée |
| M25 → M15 | Housekeeping | Préparation de la chambre |
| M25 → M19, M20 | Restauration | **Allergies et restrictions, avant toute commande** |
| M25 → M9 | Réservations | Préférence de chambre à l'attribution |
| M25 → M38 | Marketing | Personnalisation des communications |
| M25 ← M37 | RSE | Choix de limiter le changement de linge |

---

## Comportement hors-ligne

**Lecture hors-ligne. Écriture en ligne.**

**Pourquoi la lecture est indispensable** : les préférences n'ont de valeur qu'**au moment du service** — à l'arrivée, dans la chambre, à table. Ce sont précisément les moments où le réseau peut manquer. Une préférence connue mais non restituée ne sert à rien.

| Fonction | Mode |
|---|---|
| Consulter les préférences du client attendu | **Hors-ligne** |
| Voir une allergie avant de prendre une commande | **Hors-ligne** — critique |
| Enregistrer une préférence observée | **Hors-ligne** — ajout pur, classe A |
| Modifier ou supprimer une préférence | **En ligne** |

**Nuance importante** : l'**enregistrement** d'une préférence observée doit fonctionner hors-ligne. Un agent d'étage qui constate que le client demande toujours deux oreillers supplémentaires doit pouvoir le noter sur place, sinon l'observation se perd.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Consulter les préférences | Réception, housekeeping, restauration — **selon la catégorie** |
| Consulter une allergie ou restriction médicale | Réception, restauration — **journalisé** |
| Enregistrer une préférence | Réception, housekeeping, restauration |
| Modifier ou supprimer | Réception, chef de réception |
| Consulter les préférences d'un autre établissement | Sous droit explicite, via la vue Guest 360° |

**Principe de restitution ciblée** : le housekeeping voit les préférences de chambre et de literie, pas les préférences de communication. La restauration voit les allergies, pas la préférence d'étage. Chaque service voit ce dont il a besoin.

---

## Écarts avec le code actuel

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M25-É1** | La préférence porte un rattachement d'établissement **facultatif** : une préférence peut être globale, sans propriétaire. Ambiguïté directe avec [M24-É1](M24-crm-cdp.md#écarts-avec-le-code-actuel) | **Élevée** | Tranché — M25-3 |
| **M25-É2** | **Aucune restitution automatique** : les préférences existent en base, rien ne les remonte à la réception, au housekeeping ou à la restauration | **Élevée** | Tranché — M25-6 à M25-8 |
| **M25-É3** | **L'allergie n'a aucun traitement particulier** : ni visibilité garantie avant commande, ni journalisation, ni restriction d'accès. C'est une donnée de santé traitée comme une préférence d'oreiller | **Élevée** | Tranché — M25-8, M25-10 |
| **M25-É4** | Aucune **restitution ciblée par service** : tout ou rien | **Moyenne** | Tranché — §Rôles |
| **M25-É5** | Le hors-ligne n'est pas opérationnel, alors que c'est au moment du service que les préférences comptent | **Élevée** | Tranché — §Hors-ligne |
| **M25-É6** | Le choix de limiter le changement de linge n'est pas transmis au housekeeping | **Faible** | Tranché — M25 ← M37 |

**Ce qui est conforme** : catégories de préférences typées — literie, température, fumeur, alimentaire, accessibilité, étage, transport, communication · **degré de confiance** sur la préférence, ce qui distingue déclaré et observé · rattachement à la fiche client · action d'enregistrement.

---

## Zones ouvertes

**Q1 — Une préférence se propage-t-elle entre établissements du groupe ?** M25-9 permet de la **voir** via la vue 360°. Faut-il aussi permettre de la **copier** dans le nouvel établissement, pour qu'elle soit restituée nativement ? *Ma recommandation : proposer la copie à l'arrivée, avec validation du réceptionniste* — une préférence recopiée devient une donnée de l'établissement d'accueil, ce qui est cohérent avec D-009, et le client bénéficie immédiatement de sa reconnaissance.

**Q2 — Une allergie est-elle une donnée de santé au sens réglementaire ?** Si oui, son traitement relève d'un régime plus strict : base légale spécifique, accès restreint, journalisation. *Ma position : la traiter comme telle par précaution* — le coût est faible et l'exposition en cas de fuite est disproportionnée. **À faire confirmer par un juriste.**

**Q3 — Que fait-on d'une préférence contradictoire ?** Le client a demandé un étage élevé en 2024, un étage bas en 2026. *Ma recommandation : la plus récente prime, l'ancienne reste consultable* — jamais d'écrasement silencieux, conformément à [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît).
