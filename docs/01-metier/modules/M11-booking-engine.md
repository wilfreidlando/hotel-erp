# M11 — Booking Engine (réservation directe)

> ## ⏸ Documenté — implémentation différée
> **Aucun développement n'est engagé sur ce module** ([D-028](../../00-vision/journal-decisions.md#d-028--le-booking-engine-m11-est-documenté-mais-son-implémentation-est-différée)).
> Il est documenté parce qu'il **contraint M8, M9 et M10, qui se construisent maintenant**. L'ignorer reviendrait à les construire d'une façon qu'il faudrait défaire.

> **Statut** : lot 10 — soumis à validation
> **Prérequis** : [M8](M08-tarification.md), [M9](M09-reservations.md), [M10](M10-distribution.md), [M6](M06-configuration.md)

---

## Objectif

> Permettre au client final de réserver directement, sans intermédiaire et **sans commission**, depuis le site de l'établissement.

## Pourquoi il est différé, et ce que ça implique

Deux décisions convergentes :

| Décision | Effet sur M11 |
|---|---|
| [D-028](../../00-vision/journal-decisions.md#d-028--le-booking-engine-m11-est-documenté-mais-son-implémentation-est-différée) | Implémentation non engagée |
| [D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système) — le client ne se connecte pas au système | Renforce le report : la réservation directe suppose au minimum un parcours client en ligne |

**Ce qui reste vrai malgré le report** : les exigences que M11 impose aux autres modules restent valides et doivent être respectées dès maintenant. C'est tout l'objet de cette fiche.

## Niveaux concernés

**Établissement.** Chaque établissement a son propre moteur, sa propre charte graphique et ses propres tarifs. Le groupe peut imposer une charte de marque ([M6-21](M06-configuration.md#adoption-des-modèles-du-groupe)).

---

## Règles métier

### Vente

| # | Règle | Source |
|---|---|---|
| **M11-1** | Le calendrier de disponibilité et de tarifs est affiché **en temps réel** | Specs V1 M11, confirmé |
| **M11-2** | Le prix affiché est **toujours cohérent** avec la stratégie tarifaire multicanale — parité tarifaire | Specs V1 M11, confirmé |
| **M11-3** | Une réservation directe **réduit immédiatement la disponibilité sur tous les canaux** | Specs V1 M11, confirmé |
| **M11-4** | Une réservation directe non payée intégralement doit être **garantie** | Specs V1 M11, confirmé |
| **M11-5** | **L'empreinte bancaire n'est pas supposée disponible.** La garantie admet le pré-paiement et le dépôt comme alternatives de plein exercice | Tranché — [D-026](../../00-vision/journal-decisions.md#d-026--marché-cible-africain--le-paiement-se-limite-à-poser-labstraction-sans-connecteur) |
| **M11-6** | La vente additionnelle — options, petit-déjeuner, surclassement — est proposée au moment de la réservation | Specs V1 M11, confirmé |
| **M11-7** | Les codes promotionnels sont applicables et vérifiés à la saisie | Specs V1 M11, confirmé |
| **M11-8** | Une confirmation automatique est envoyée par courriel ou SMS | Specs V1 M11, confirmé |

### Identité visuelle et langue

| # | Règle | Source |
|---|---|---|
| **M11-9** | La charte graphique — logo, couleurs, thème — est paramétrée en M6, par établissement ou par marque | Specs V1 M6, confirmé |
| **M11-10** | Le moteur est disponible dans les langues configurées pour l'établissement. Le bilinguisme français / anglais est une exigence de conformité sur le marché cible | Tranché — [D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun) |
| **M11-11** | Les prix sont affichés dans la devise de l'établissement, avec le nombre de décimales de cette devise | Tranché — D-027 |

---

## Ce que M11 impose aux modules construits maintenant

C'est la section utile de cette fiche. **Ces exigences sont à respecter dès aujourd'hui**, même sans implémenter M11.

| Module | Exigence imposée par M11 | Conséquence si ignorée |
|---|---|---|
| **M8 Tarification** | Un tarif doit pouvoir être **exposé publiquement** : libellé commercial, description, conditions lisibles par un client non professionnel | Il faudra ajouter une couche de présentation commerciale à tous les tarifs existants |
| **M8** | La **parité tarifaire** suppose de savoir, pour chaque tarif, sur quels canaux il est diffusé | Il faudra rétro-ajouter la notion de canal à la structure tarifaire |
| **M9 Réservations** | Une réservation doit pouvoir être créée **sans utilisateur du personnel** — donc sans dépendre d'un contexte d'habilitation interne | Le parcours de création est à revoir en profondeur |
| **M9** | La **disponibilité doit être interrogeable publiquement**, sans authentification, et sans exposer de donnée d'exploitation | Une interface de disponibilité distincte devra être créée |
| **M10 Distribution** | La vente directe est **un canal parmi d'autres** : elle doit être modélisée comme telle dès le départ | La vente directe deviendrait un cas particulier hors du modèle de canaux |
| **M6 Configuration** | La charte graphique doit exister comme objet de configuration | À rétro-ajouter |
| **M5 Intégrations** | Le paiement en ligne doit être une capacité abstraite, pas un connecteur | Déjà respecté par [D-026](../../00-vision/journal-decisions.md#d-026--marché-cible-africain--le-paiement-se-limite-à-poser-labstraction-sans-connecteur) |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Recherche de disponibilité** | Interrogation publique : dates, occupants, catégorie |
| **Panier** | Sélection en cours, non encore confirmée |
| **Option additionnelle** | Prestation vendue en complément |
| **Réservation directe** | Réservation M9 dont la source est le moteur direct |

Aucune de ces entités n'est propre à M11 sauf le panier : M11 est essentiellement une **interface de vente** sur les objets de M3, M8 et M9.

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M11 ← M3, M8 | Catégories, Tarification | Catalogue et prix affichés |
| M11 → M9 | Réservations | Création de la réservation directe |
| M11 ↔ M10 | Distribution | Parité tarifaire · disponibilité partagée |
| M11 ← M6 | Configuration | Charte graphique · langues · politiques affichées |
| M11 → M5 | Intégrations | Paiement en ligne |
| M11 → M41 | Notifications | Confirmation au client |
| M11 → M40 | BI | Part de la vente directe, coût d'acquisition évité |

---

## Comportement hors-ligne

**Sans objet.** Le client est sur internet ; le module n'existe que connecté.

**En revanche, une indisponibilité du moteur ne doit jamais affecter l'exploitation** : la réception continue de vendre au comptoir. La règle [M5-3](M05-integrations.md#principe-disolation) s'applique — un canal en panne ne bloque pas les autres.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Configurer le moteur et sa charte | Administrateur d'établissement, marketing |
| Choisir les tarifs diffusés en direct | Revenue manager |
| Consulter les réservations directes | Réception |
| Réserver | **Le client final, sans compte** |

---

## Écarts avec le code actuel

> **Le module n'existe pas — c'est conforme à la décision de report.**

Ce qui doit être suivi n'est pas l'absence de M11, mais le respect par M8, M9, M10, M6 et M5 des exigences listées ci-dessus. Trois d'entre elles sont **déjà en écart** :

| # | Exigence non satisfaite aujourd'hui | Module porteur |
|---|---|---|
| **M11-É1** | Aucune notion de **canal de diffusion** sur un tarif | [M8](M08-tarification.md), [M10](M10-distribution.md) |
| **M11-É2** | Aucune **charte graphique** comme objet de configuration | [M6-É4](M06-configuration.md#écarts-avec-le-code-actuel) |
| **M11-É3** | Aucune interface de **disponibilité publique** séparée des données d'exploitation | [M9](M09-reservations.md) |

---

## Zones ouvertes

**Q1 — Quand reconsidérer le report ?** La vente directe supprime la commission des intermédiaires : c'est l'argument économique le plus fort du module. Sa priorité dépend directement de la réponse à [M10-Q1](M10-distribution.md#zones-ouvertes) — le poids réel des agences en ligne sur le marché. Si elles sont marginales, M11 l'est aussi ; si elles pèsent, M11 devient prioritaire.

**Q2 — Un paiement en ligne est-il réaliste sur le marché cible ?** Le Mobile Money fonctionne bien en présentiel. Le paiement en ligne par un client depuis son domicile suppose un parcours différent — redirection vers l'opérateur, confirmation asynchrone, délai. À évaluer avant de s'engager.

**Q3 — Le moteur peut-il servir sans paiement en ligne ?** Une réservation directe **demandée en ligne et confirmée par l'hôtel** après contact — sans paiement immédiat — est un compromis réaliste. *Ma recommandation : si M11 est réactivé, commencer par là.* Cela lève l'obstacle du paiement en ligne tout en captant la demande directe.
