# M21 — Spa, piscine & salle de sport

> **Statut** : lot 12 — soumis à validation
> **Prérequis** : [M30](M30-facturation.md) *(lot 14)*, [M31](M31-caisse.md) *(lot 14)*

---

## Objectif

> Vendre du temps et des compétences — un créneau, un praticien, un équipement — à **deux clientèles qui ne se facturent pas de la même façon** : les résidents et les externes.

## Niveaux concernés

**Établissement uniquement.**

---

## Règles métier

### Réservation de créneau

| # | Règle | Source |
|---|---|---|
| **M21-1** | Un créneau est réservé selon la disponibilité **du praticien et de l'équipement**, les deux devant être libres simultanément | Specs V1 M21, confirmé |
| **M21-2** | Le catalogue de soins porte une **durée** et un **tarif** par prestation | Specs V1 M21, confirmé |
| **M21-3** | Un créneau réservé bloque le praticien et la ressource pour toute la durée de la prestation | Déduit de M21-1, à valider |
| **M21-4** | Une annulation tardive peut être soumise à une politique, comme une réservation d'hébergement | Déduit, à valider — voir Q2 |

### Facturation selon le profil

| # | Règle | Source |
|---|---|---|
| **M21-5** | La prestation réalisée est facturée **selon le profil du client** : imputation sur folio pour un résident, encaissement direct pour un externe | Specs V1 M21, confirmé |
| **M21-6** | Un **abonnement externe** est distinct d'un folio d'hébergement et suit **son propre cycle de facturation** | Specs V1 M21, confirmé |
| **M21-7** | Le report sur folio suppose un résident avec garantie active | Tranché — [M19-10](M19-point-de-vente.md#règlement) |
| **M21-8** | Un encaissement direct passe par la **caisse** de l'établissement | Déduit de M21-5, à valider |

### Clientèle externe

| # | Règle | Source |
|---|---|---|
| **M21-9** | Le module accueille une **clientèle locale non hébergée**, avec ses propres abonnements | Specs V1 M21, confirmé |
| **M21-10** | Un client externe est une **personne connue de l'établissement** sans séjour associé. Il relève du même référentiel client que les résidents | Déduit de [D-009](../../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance), à valider — voir Q1 |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Prestation** | Soin ou service au catalogue : durée, tarif, ressources requises |
| **Praticien** | Personne délivrant la prestation, avec ses disponibilités et ses compétences |
| **Ressource** | Équipement ou espace mobilisé : cabine, bassin, appareil |
| **Réservation de créneau** | Prestation, praticien, ressource, client, horaire, état |
| **Abonnement** | Droit d'accès récurrent d'un client externe |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M21 → M30 | Facturation | Imputation sur folio pour un résident |
| M21 → M31 | Caisse | Encaissement direct pour un externe |
| M21 ← M14 | Check-in/out | Statut de résident et garantie |
| M21 ↔ M24 | CRM | Fiche client, résident ou externe |
| M21 → M34 | Stocks | Consommation de produits de soin |
| M21 → M16 | Maintenance | Panne d'équipement |
| M21 ← M35 | RH | Planning des praticiens |
| M21 → M41 | Notifications | Rappel de rendez-vous · créneau libéré |
| M21 → M40 | BI | Chiffre d'affaires, taux d'occupation des créneaux |

---

## Comportement hors-ligne

**En ligne pour la réservation. Hors-ligne pour l'encaissement, via le point de vente.**

| Fonction | Mode | Pourquoi |
|---|---|---|
| Réserver un créneau | **En ligne** | Un créneau est une **ressource partagée** — classe B. La réservation se fait depuis un poste fixe, à l'accueil du spa ou à la réception |
| Consulter le planning du jour | **Hors-ligne** | Le praticien doit savoir qui il reçoit |
| Facturer une prestation réalisée | **Hors-ligne** | Passe par le point de vente ([M19](M19-point-de-vente.md#comportement-hors-ligne)) — classe C |
| Encaisser un externe | **Hors-ligne** | Espèces, via la caisse |

**Le choix de conception** : ne pas dupliquer une capacité d'encaissement dans M21. **La prestation réalisée devient une vente de point de vente**, ce qui lui fait hériter du hors-ligne, de la multivente, des ajustements et du transfert vers folio sans un seul mécanisme supplémentaire.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Réserver un créneau | Réceptionniste, accueil spa |
| Réaliser et clore une prestation | Praticien |
| Encaisser | Praticien, caissier |
| Imputer sur folio | Sous condition de résidence et garantie |
| Gérer le catalogue et les tarifs | Administrateur d'établissement |
| Gérer les praticiens et leurs disponibilités | Responsable spa, RH |
| Vendre un abonnement externe | Accueil spa, direction |

---

## Écarts avec le code actuel

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M21-É1** | Aucune vérification de **double disponibilité** praticien et ressource : deux réservations peuvent mobiliser le même praticien au même moment | **Élevée** | Tranché — M21-1 |
| **M21-É2** | Aucune **facturation** de la prestation réalisée : ni imputation sur folio, ni encaissement | **Élevée** | Tranché — M21-5 |
| **M21-É3** | Aucun **abonnement** pour la clientèle externe | **Moyenne** | Tranché — M21-6 |
| **M21-É4** | Le **client externe** n'a pas de représentation : le référentiel client suppose un séjour | **Moyenne** | Tranché — M21-10 |
| **M21-É5** | Aucun cycle d'état sur la réservation de créneau : ni réalisation, ni annulation, ni absence | **Moyenne** | Tranché — M21-4 |
| **M21-É6** | Aucun lien avec le planning du personnel | **Faible** | Tranché — M21 ← M35 |

**Ce qui est conforme** : catalogue de prestations avec durée et tarif · praticiens · ressources · création de réservation de créneau · événement émis · consultation des réservations.

---

## Zones ouvertes

**Q1 — Comment représenter un client externe ?** Il n'a pas de séjour, mais il a une identité, un historique et parfois un abonnement. *Ma recommandation : la fiche client de l'établissement, avec un indicateur distinguant résident et externe.* Créer un second référentiel dupliquerait le dédoublonnage, la liste noire et le traitement RGPD.

**Q2 — Une annulation tardive est-elle pénalisée ?** Un créneau non honoré immobilise un praticien. La pratique varie : gratuit, pénalité partielle, facturation complète. *Ma recommandation : une politique d'annulation spécifique au spa, portée par M6 comme les autres politiques* — cela évite d'inventer un mécanisme parallèle.

**Q3 — Le spa est-il un point de vente à part entière ?** Si la prestation devient une vente de point de vente (§Hors-ligne), le spa hérite de la multivente, de la scission d'addition et du transfert. *Ma recommandation : oui, en faire un point de vente de type « service ».*
