# M10 — Distribution multicanale

> **Statut** : lot 10 — soumis à validation
> **Prérequis** : [M8](M08-tarification.md), [M9](M09-reservations.md), [M5](M05-integrations.md)

---

## Objectif

> Vendre les mêmes chambres sur plusieurs canaux **sans jamais en vendre une de plus qu'on n'en a**.

Toute la difficulté du module tient dans cette phrase : la disponibilité est une ressource unique partagée entre des systèmes qui ne se parlent pas directement.

## Niveaux concernés

**Établissement uniquement.** Chaque établissement a ses propres canaux, ses propres contrats de distribution et sa propre disponibilité. Le groupe compare la répartition des ventes par canal entre ses établissements, sans jamais y intervenir.

---

## Règles métier

### Synchronisation

| # | Règle | Source |
|---|---|---|
| **M10-1** | Toute modification de prix ou de disponibilité est répercutée **automatiquement** vers chaque canal connecté | Specs V1 M10, confirmé |
| **M10-2** | Toute réservation venue d'un canal externe est **importée automatiquement** et réduit la disponibilité sur **tous** les autres canaux | Specs V1 M10, confirmé |
| **M10-3** | La disponibilité affichée sur un canal ne dépasse **jamais** la disponibilité réelle | Specs V1 M10, confirmé |
| **M10-4** | En cas de réservations simultanées sur des canaux différents, une **règle de priorité définie** s'applique automatiquement | Specs V1 M10, confirmé |
| **M10-5** | Un échec de synchronisation déclenche une **alerte** à la réception et au revenue manager | Specs V1 M10, confirmé |
| **M10-6** | Un écart tarifaire entre canaux est **détecté et signalé** | Specs V1 M10, confirmé |
| **M10-7** | Le prix affiché en vente directe reste cohérent avec la stratégie multicanale — **parité tarifaire** | Specs V1 M11, confirmé |

### Canaux

| # | Règle | Source |
|---|---|---|
| **M10-8** | Un canal est activé **établissement par établissement**, avec ses propres identifiants et son propre état | Specs V1 M5, confirmé |
| **M10-9** | Un canal en panne ne bloque **jamais** la vente sur les autres canaux ni au comptoir | Tranché — [M5-3](M05-integrations.md#principe-disolation) |
| **M10-10** | Chaque réservation conserve son **canal d'origine**, pour toute sa vie | Déduit du code, confirmé |
| **M10-11** | L'intégration aux systèmes de distribution mondiaux est **hors périmètre** | Specs V1 M10 + V3 §1.1, confirmé |
| **M10-12** | **Aucun canal n'est structurant.** Ajouter un canal ne modifie aucun module métier ; en retirer un n'en casse aucun autre | Tranché — [D-030](../../00-vision/journal-decisions.md#d-030--la-distribution-est-un-modèle-de-canaux-flexible--aucun-canal-nest-structurant) |
| **M10-13** | La **vente au comptoir est un canal de plein exercice**, pas le cas par défaut d'un modèle pensé pour l'en ligne. C'est le canal principal du marché cible | Tranché — D-030 |
| **M10-14** | Aucun connecteur d'agence en ligne n'est engagé. Ce qui se construit, c'est le **modèle de canaux** et la dimension d'analyse, pas les connecteurs | Tranché — D-030 |

### Types de canaux attendus

| Canal | Nature | Priorité au regard du marché cible |
|---|---|---|
| **Vente au comptoir et par téléphone** | Direct, saisie manuelle | **Existante** — c'est le canal principal |
| **Agences et entreprises** | B2B, via M12 | **Haute** |
| **Portail entreprise** | Accès dédié permettant à un compte corporate de réserver aux conditions négociées | Moyenne |
| **Agences de voyage en ligne** | Connecteur bidirectionnel | **Contournable** — aucun connecteur engagé ([D-030](../../00-vision/journal-decisions.md#d-030--la-distribution-est-un-modèle-de-canaux-flexible--aucun-canal-nest-structurant)) |
| **Widget en marque blanche** | Intégrable sur le site d'un partenaire | Basse |
| **Réservation par code visuel** | Affiches, supports physiques, réseaux sociaux | Basse |
| **Réseaux sociaux** | Réservation directe depuis une page | Basse |
| **Moteurs de recherche** | Référencement des prix et lien de réservation | Basse |
| **Vente directe en ligne (M11)** | Booking Engine | **Différé** ([D-028](../../00-vision/journal-decisions.md#d-028--le-booking-engine-m11-est-documenté-mais-son-implémentation-est-différée)) |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Canal de distribution** | Connexion configurée : type, état, dernière synchronisation réussie |
| **Disponibilité diffusée** | Quantité exposée par canal, par date et par catégorie |
| **Tarif diffusé** | Prix exposé par canal |
| **Réservation importée** | Réservation créée par un canal externe, avec sa référence d'origine |
| **Incident de synchronisation** | Échec de diffusion ou d'import, avec sa gravité |
| **Écart de parité** | Divergence tarifaire détectée entre canaux |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M10 ← M8 | Tarification | Tarifs à diffuser |
| M10 ↔ M9 | Réservations | Disponibilité diffusée · réservations importées |
| M10 ← M3 | Catégories | Produits diffusés |
| M10 → M5 | Intégrations | Connecteurs vers chaque canal |
| M10 → M41 | Notifications | Alertes de désynchronisation et d'écart tarifaire |
| M10 → M40 | BI | Répartition des ventes par canal |
| M10 ↔ M12 | Gestion commerciale | Portail entreprise, conditions négociées |

---

## Comportement hors-ligne

**En ligne strictement — le réseau est l'objet même du module.**

**La vraie question n'est pas le mode hors-ligne du module, mais son interaction avec le hors-ligne de M9.** Une réservation prise au comptoir pendant une coupure ne peut pas réduire la disponibilité diffusée : les canaux externes continuent de vendre.

| Moment | Conséquence |
|---|---|
| Pendant la coupure | Les canaux vendent sur une disponibilité qui ne tient pas compte des ventes au comptoir |
| À la reconnexion | La disponibilité est recalculée et rediffusée — potentiellement à la baisse |
| Si surréservation | Une réservation prise hors-ligne peut être **rejetée** à la remontée ([M9](M09-reservations.md#comportement-hors-ligne)) |

**Ce que cela impose** : conserver, pendant une coupure, une **marge de sécurité** sur la disponibilité diffusée, proportionnelle au risque de vente au comptoir. C'est un arbitrage commercial — vendre moins pour ne jamais survendre, ou l'inverse. Voir Q2.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Activer et configurer un canal | Administrateur d'établissement, revenue manager |
| Diffuser tarifs et disponibilité | Revenue manager |
| Traiter un incident de synchronisation | Revenue manager, administrateur |
| Consulter les réservations importées | Réception |
| Comparer la répartition par canal | Revenue manager, revenue manager groupe |

---

## Écarts avec le code actuel

> **Le module n'existe pas.**

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M10-É1** | Aucun canal de distribution : ni table, ni configuration, ni état, ni synchronisation | **Élevée** | Tranché — §Règles |
| **M10-É2** | Aucune diffusion de disponibilité ni de tarifs vers un canal externe | **Élevée** | Tranché — M10-1 |
| **M10-É3** | Aucun import de réservation externe | **Élevée** | Tranché — M10-2 |
| **M10-É4** | Aucune détection d'écart de parité ni d'échec de synchronisation | **Moyenne** | Tranché — M10-5, M10-6 |
| **M10-É5** | Aucune règle de priorité en cas de réservations simultanées | **Moyenne** | Tranché — M10-4 |

**Ce qui existe** : la réservation porte déjà une **source** — direct, agence en ligne, moteur de réservation, agent, groupe — et un libellé de canal libre. La dimension d'analyse est donc disponible, ce qui permet de construire le reporting par canal avant le module lui-même.

---

## Zones ouvertes

*Question tranchée* : les agences en ligne sont **contournables**. Le modèle de canaux doit être flexible, aucun connecteur n'est engagé ([D-030](../../00-vision/journal-decisions.md#d-030--la-distribution-est-un-modèle-de-canaux-flexible--aucun-canal-nest-structurant)).

**Q1 — Quel est le périmètre minimal du modèle de canaux ?** Puisqu'aucun connecteur n'est construit, que faut-il livrer ? *Ma recommandation : la déclaration d'un canal, l'affectation d'une réservation à un canal, et la ventilation des ventes par canal.* Cela suffit à piloter la répartition commerciale et à préparer l'ajout ultérieur d'un connecteur, sans rien construire d'inutile.

**Q2 — Quelle marge de sécurité sur la disponibilité pendant une coupure ?** Réserver quelques chambres non diffusées protège de la surréservation mais fait perdre des ventes. *Ma recommandation : une marge paramétrable par établissement, nulle par défaut, à activer par les établissements réellement exposés aux coupures longues.*

**Q3 — Le portail entreprise relève-t-il de M10 ou de M12 ?** Il permet à un compte corporate de réserver aux conditions négociées : c'est un canal (M10) portant des conditions contractuelles (M12). *Ma recommandation : le canal appartient à M10, les conditions à M12.* À confirmer.
