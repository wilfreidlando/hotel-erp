# M26 — Programme de fidélité

> **Statut** : lot 13 — soumis à validation
> **Prérequis** : [M24](M24-crm-cdp.md), [M30](M30-facturation.md) *(lot 14)*, [D-034](../../00-vision/journal-decisions.md#d-034--la-fidélité-est-acquise-et-consommée-par-établissement--le-cumul-groupe-est-un-choix-explicite)

---

## Objectif

> Récompenser la fidélité et encourager la réservation directe — **sans jamais créer une dette qui n'appartienne à personne**.

Un point de fidélité est une **dette envers le client** : il a une valeur, il se comptabilise, il s'éteint. C'est ce qui rend son périmètre de propriété structurant.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Établissement** | **Possède** le programme appliqué et les soldes de points |
| **Groupe** | Peut **publier un programme type** adopté par ses établissements. Consolide les soldes en lecture. **N'en détient aucun** |

---

## Règles métier

### Acquisition et consommation

| # | Règle | Source |
|---|---|---|
| **M26-1** | Chaque séjour **facturé** génère des points selon les règles du programme | Specs V1 M26, confirmé |
| **M26-2** | Les points sont acquis et consommés **dans l'établissement** qui les a émis. Le solde lui appartient | Tranché — [D-034](../../00-vision/journal-decisions.md#d-034--la-fidélité-est-acquise-et-consommée-par-établissement--le-cumul-groupe-est-un-choix-explicite) |
| **M26-3** | Les points ont une **date d'expiration paramétrable** | Specs V1 M26, confirmé |
| **M26-4** | Le franchissement d'un seuil fait **progresser automatiquement** le client au niveau supérieur | Specs V1 M26, confirmé |
| **M26-5** | Le client convertit ses points en récompense à la réservation ou sur place | Specs V1 M26, confirmé |
| **M26-6** | Une conversion de points est une **opération financière** : idempotente, tracée, jamais rejouée | Tranché — [P7](../../00-vision/principes-directeurs.md#p7--largent-est-sacré) |

### Niveaux et reconnaissance

| # | Règle | Source |
|---|---|---|
| **M26-7** | Les niveaux de fidélité ouvrent des avantages par palier : surclassement, nuits gratuites, coupons, avantages exclusifs | Specs V1 M26, confirmé |
| **M26-8** | Le niveau de fidélité doit être **visible de la réception** pour adapter l'accueil | Specs V1 M26, confirmé |
| **M26-9** | Le **niveau** est une information de **reconnaissance**, pas une dette. Il peut être consolidé et affiché dans tous les établissements du groupe **sans transfert de valeur** | Tranché — D-034 |
| **M26-10** | Un avantage financier accordé automatiquement reste dans les limites paramétrées. Au-delà, validation managériale | Specs V1 M38, confirmé |

### Périmètre groupe

| # | Règle | Source |
|---|---|---|
| **M26-11** | Le groupe peut **publier un programme type** — niveaux, règles d'acquisition, récompenses — adopté par ses établissements | Tranché — D-034, [D-018](../../00-vision/journal-decisions.md#d-018--publication--adoption-avec-propagation-assistée) |
| **M26-12** | Le **solde groupe est une vue consolidée** des soldes d'établissements, via l'annuaire de correspondance. Le groupe n'en détient aucun | Tranché — D-034 |
| **M26-13** | La **consommation croisée** — utiliser dans l'hôtel B des points acquis dans l'hôtel A — est possible mais **explicite** : opération à deux consentements, avec **règlement financier entre établissements** | Tranché — D-034 |

---

## Le point qu'il ne faut pas rater

> **Un point de fidélité n'est pas une donnée de personnalisation, c'est une dette.**

Cela change tout :

| Si on le traite comme… | Conséquence |
|---|---|
| Une information de profil | On le stocke où c'est pratique — au groupe — et on crée une dette qui n'a pas de débiteur identifié |
| **Une dette** | Il appartient à celui qui devra l'honorer, il se provisionne, il s'éteint, et son transfert se règle |

C'est la raison pour laquelle D-034 sépare **le solde** (une dette, donc établissement) du **niveau** (une reconnaissance, donc consolidable librement).

---

## Données manipulées

| Entité | Rôle | Famille |
|---|---|---|
| **Programme** | Règles d'acquisition, niveaux, seuils, récompenses, expiration | A (appliqué) ou B (publié par le groupe) |
| **Solde de points** | Points détenus par un client dans un établissement | **A** |
| **Mouvement de points** | Acquisition, consommation, expiration, ajustement — append-only | A |
| **Niveau de fidélité** | Palier atteint, consolidable | A, consolidé en lecture |
| **Récompense** | Avantage convertible et son coût en points | A |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M26 ← M30 | Facturation | Séjour facturé déclenchant l'acquisition |
| M26 ↔ M24 | CRM | Niveau et solde rattachés à la fiche |
| M26 → M9 | Réservations | Conversion en récompense à la réservation |
| M26 → M14 | Check-in/out | Niveau visible à l'accueil · surclassement |
| M26 → M8 | Tarification | Tarifs réservés aux membres |
| M26 → M38 | Marketing | Déclencheurs liés au niveau ou au solde |
| M26 ↔ Groupe | — | Programme type publié · consolidation des soldes |
| M26 → M32 | Comptabilité | **Provision de la dette de points** |

---

## Comportement hors-ligne

**Lecture hors-ligne. Écriture strictement en ligne.**

| Fonction | Mode | Pourquoi |
|---|---|---|
| Voir le niveau de fidélité du client attendu | **Hors-ligne** | La reconnaissance à l'accueil ne peut pas dépendre du réseau |
| Voir le solde de points | **Hors-ligne**, en lecture | Information, pas engagement |
| **Convertir des points en récompense** | **En ligne** | C'est une opération financière sur un solde partagé — classe B et C combinées |
| Créditer des points | **En ligne** | Déclenché par une facturation consolidée |

**Pourquoi la conversion ne se fait pas hors-ligne** : deux terminaux convertissant le même solde pendant une coupure produiraient un solde négatif ou un double avantage. C'est le cas type où la règle « l'argent est sacré » ([P7](../../00-vision/principes-directeurs.md#p7--largent-est-sacré)) impose de refuser le hors-ligne plutôt que de résoudre un conflit.

**Le compromis acceptable** : hors-ligne, la réception voit le solde et **promet** l'avantage ; la conversion effective est régularisée à la reconnexion, signalée comme en attente. L'engagement est humain, pas systémique.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Consulter niveau et solde | Réception, commercial, marketing |
| Convertir des points | Réception |
| Accorder un avantage hors barème | Chef de réception, directeur — selon seuil |
| Ajuster manuellement un solde | Directeur — **motif obligatoire, tracé** |
| Définir le programme et les règles | Direction, marketing |
| Publier un programme type | Responsable de groupe |

---

## Écarts avec le code actuel

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M26-É1** | Aucune **expiration** des points : la dette ne s'éteint jamais | **Élevée** | Tranché — M26-3 |
| **M26-É2** | Aucun **niveau de fidélité** ni progression automatique. Un statut existe sur la fiche client, sans lien avec les points | **Élevée** | Tranché — M26-4, M26-8 |
| **M26-É3** | Aucune **récompense** ni conversion : les points s'accumulent sans pouvoir être utilisés | **Élevée** | Tranché — M26-5 |
| **M26-É4** | L'acquisition n'est **pas déclenchée par la facturation** | **Élevée** | Tranché — M26-1 |
| **M26-É5** | Aucune **provision comptable** de la dette de points | **Moyenne** | Tranché — M26 → M32 |
| **M26-É6** | Aucun programme type de niveau groupe, ni consolidation, ni consommation croisée | **Moyenne** | Tranché — M26-11 à M26-13 |
| **M26-É7** | Le mouvement de points n'est pas garanti **append-only** ni idempotent | **Élevée** | Tranché — M26-6 |

**Ce qui est conforme** : un **programme par établissement**, avec unicité — la structure est au bon niveau, contrairement à la fiche client · des points rattachés au couple client-établissement · isolation appliquée sur les deux tables · actions de crédit et de consommation.

---

## Zones ouvertes

**Q1 — Un programme de fidélité est-il pertinent dès la V1 ?** Il n'a de valeur qu'avec un volume de clients récurrents. Un établissement qui démarre n'en a pas. *Ma recommandation : construire l'**acquisition et le niveau** dès la V1 — ils créent la donnée qui donnera de la valeur au programme plus tard — et différer les récompenses et la consommation croisée.* Accumuler sans pouvoir consommer est acceptable un temps ; l'inverse ne l'est pas.

**Q2 — Comment valorise-t-on un point ?** La provision comptable (M26 → M32) suppose une valeur monétaire du point. Fixée par le programme, ou calculée sur le coût réel des récompenses converties ? *Ma recommandation : une valeur nominale fixée au programme, révisable, avec un rapprochement périodique sur le coût réel.*

**Q3 — Le règlement inter-établissements d'une consommation croisée est-il réaliste ?** M26-13 le pose par cohérence du modèle, mais il suppose une facturation entre entités d'un même groupe. *Ma position : le documenter, ne le construire que si un client le demande réellement.* Sur un groupe de deux ou trois hôtels appartenant à la même société, un simple suivi analytique peut suffire — mais entre filiales juridiquement distinctes, la facturation devient obligatoire. **À trancher au cas par cas.**
