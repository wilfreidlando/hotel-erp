# M29 — Self-service client (portail / application)

> ## ⏸ Documenté — hors périmètre
> **Le client hébergé ne se connecte pas au système** ([D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système)).
> Ce module est documenté pour que les règles qu'il porte soient **suspendues explicitement plutôt qu'oubliées**, et pour que sa réactivation éventuelle sache exactement quoi construire.

> **Statut** : lot 13 — soumis à validation
> **Prérequis** : [M9](M09-reservations.md), [M14](M14-check-in-check-out.md), [M24](M24-crm-cdp.md), [M25](M25-preferences-client.md)

---

## Objectif

> Donner au client de l'autonomie sur son séjour, **en réduisant la charge de la réception** plutôt qu'en la déplaçant.

## Pourquoi il est hors périmètre

| Raison | Détail |
|---|---|
| **Décision produit** | Le produit est à ce stade un **outil de personnel**, pas une plateforme client ([D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système)) |
| **Cohérence du marché cible** | L'équipement et la connectivité des clients ne peuvent pas être supposés sur le marché visé |
| **Surface de sécurité** | Aucun accès externe non maîtrisé, aucun compte client à gérer, aucune exposition publique |
| **Charge assumée** | Rien n'est déporté vers le client : la réception garde l'intégralité de la charge opérationnelle. C'est un choix, pas un oubli |

---

## Règles suspendues

Ces règles des cahiers des charges restent **valides dans l'absolu** mais **sans objet** aujourd'hui. Elles sont listées ici pour être réactivables telles quelles.

| # | Règle suspendue | Module impacté |
|---|---|---|
| **M29-1** | Check-in en ligne avant l'arrivée : formulaire, pièce d'identité, signature | [M14](M14-check-in-check-out.md) |
| **M29-2** | Le check-in en ligne **ne dispense pas** du contrôle d'identité à l'arrivée physique | M14 |
| **M29-3** | Clé mobile et accès chambre dématérialisé | [M5](M05-integrations.md) |
| **M29-4** | Consultation par le client de sa facture en cours | [M30](M30-facturation.md) |
| **M29-5** | Consultation et correction par le client de ses propres préférences | [M25-5](M25-preferences-client.md#nature-et-recueil) |
| **M29-6** | Demande de services depuis le portail | [M20](M20-room-service.md) |
| **M29-7** | Check-out express initié par le client | M14 |
| **M29-8** | Assistant conversationnel pour les demandes courantes | [M42](M42-intelligence-artificielle.md) *(lot 16)* |

---

## Ce qui reste actif malgré la suspension

**La distinction essentielle** ([D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système)) : ce qui disparaît, c'est **l'accès authentifié du client**. Les **communications sortantes** restent intégralement en place.

| Reste actif | Porté par |
|---|---|
| Confirmation de réservation par courriel ou SMS | [M41](M41-notifications.md) |
| Rappel avant l'arrivée | M41 |
| Envoi de la facture après le séjour | [M30](M30-facturation.md) |
| Enquête de satisfaction **par lien sans authentification** | [M27-2](M27-reputation.md#enquête-post-séjour) |
| Toute alerte ou information poussée vers le client | M41 |

---

## Ce que la réactivation exigerait

À lire avant toute décision de réactivation. Ces exigences ne sont **pas** satisfaites aujourd'hui, et deux d'entre elles touchent des modules déjà construits.

| # | Exigence | Module porteur |
|---|---|---|
| **M29-R1** | Une **identité client authentifiable**, distincte des utilisateurs du personnel — un client n'est pas un employé et ne relève pas du même modèle d'habilitation | [M4](M04-administration-securite.md) |
| **M29-R2** | Une surface d'accès **publique**, isolée des trois portails existants — ce serait une **quatrième partie** au sens de la séparation structurelle | [separation-des-portails](../../02-architecture/separation-des-portails.md) |
| **M29-R3** | Une exposition **en lecture seule** des données du séjour, sans jamais donner accès aux données d'exploitation | M14, M30 |
| **M29-R4** | Un paiement en ligne réellement praticable sur le marché cible | [M5](M05-integrations.md), voir [M11-Q2](M11-booking-engine.md#zones-ouvertes) |
| **M29-R5** | Une gestion du consentement et des droits RGPD **exerçables par le client lui-même** | [M4](M04-administration-securite.md), [M24](M24-crm-cdp.md) |

**Le point structurel à retenir** : un portail client ne se greffe pas sur le portail établissement. Ce serait exactement l'interdit [X3](../../02-architecture/separation-des-portails.md#5-les-cinq-interdits) — greffer une fonctionnalité d'un niveau dans la partie d'un autre. Il faudrait une quatrième partie, avec sa propre porte d'entrée et son propre modèle d'identité.

---

## Comportement hors-ligne

**Sans objet.** Le client est sur son propre réseau ; le module n'existerait que connecté.

**Point à ne pas manquer si le module est réactivé** : une indisponibilité du portail client ne doit **jamais** affecter l'exploitation. La réception continue de fonctionner sans lui, comme pour tout canal externe ([M5-3](M05-integrations.md#principe-disolation)).

---

## Écarts avec le code actuel

> **Le module n'existe pas — c'est conforme à la décision.**

Ce qui doit être suivi n'est pas son absence, mais que les autres modules **n'introduisent pas de dépendance** vers un accès client qui n'existe pas. Deux points de vigilance :

| # | Point de vigilance | Statut |
|---|---|---|
| **M29-É1** | M25 porte une règle des specs — le client corrige ses préférences via le self-service — **suspendue** et documentée comme telle | Traité — [M25-5](M25-preferences-client.md#nature-et-recueil) |
| **M29-É2** | M20 prévoit des canaux de commande client — téléviseur, application, code visuel — **sans objet**. Le canal opérationnel est le téléphone | Traité — [M20-2, M20-3](M20-room-service.md#commande) |

---

## Zones ouvertes

**Q1 — Quand reconsidérer ce report ?** Le portail client se justifie quand la charge de la réception devient le facteur limitant, ou quand la clientèle internationale l'attend comme un standard. *Ma recommandation : le réévaluer une fois l'exploitation stabilisée sur plusieurs établissements, pas avant.*

**Q2 — Le check-in en ligne mérite-t-il un traitement à part ?** C'est la fonction du module qui apporterait le plus de valeur immédiate — elle réduit le temps de comptoir et permet de préparer la fiche de police à l'avance. Elle ne nécessite pas de compte permanent : un **lien nominatif à usage unique** envoyé avant l'arrivée suffirait. *Ma recommandation : si une seule fonction devait être réactivée en premier, c'est celle-là* — et elle contourne M29-R1 en évitant la création d'identités clients.
