# Cartographie des liaisons entre modules

> **Statut** : lot 17 — soumis à validation
> **Dernière mise à jour** : 8 août 2026
> **Prérequis** : les [42 fiches modules](modules/), [multi-tenant](../02-architecture/multi-tenant.md)

---

## 1. Objet de ce document

Les fiches modules décrivent chacune **ses** liaisons. Ce document fait ce qu'aucune fiche ne peut faire seule : montrer les **chaînes complètes**, l'**ordre de construction** qui en découle, les **liaisons manquantes** dans le code, et celles qu'il ne faut **jamais** créer.

C'est le document à consulter avant de décider *par quoi commencer* ou *ce qu'une modification va casser ailleurs*.

---

## 2. Les six chaînes structurantes

Presque tout le produit se ramène à six chaînes. Les connaître dispense de lire 42 fiches pour comprendre un impact.

### 2.1 La chaîne du séjour — celle qui produit le revenu

```
M3 Catégorie ──► M8 Tarif ──► M9 Réservation ──► M2 Chambre attribuée
                                                        │
                                                        ▼
                                                  M14 Check-in
                                                        │
                                                        ▼
                                                  M30 Folio ouvert
                                                        │
                                                        ▼
                                                  M14 Check-out
                                                        │
                                                        ▼
                                     M30 Facture ──► M31 Caisse ──► M32 Comptabilité
```

**Ce qu'il faut en retenir** : chaque maillon dépend strictement du précédent. Un tarif sans politique (M6) bloque M8 ; un folio non alimenté bloque M30 ; une facture sans document (M39) n'est pas remettable. **C'est la chaîne à faire fonctionner de bout en bout avant toute autre chose.**

### 2.2 La chaîne de la consommation — celle qui alimente le folio

```
M17 Minibar ─┐
M19 POS      ─┤
M20 Room svc ─┼──► M30 FOLIO ──► M14 Check-out
M21 Spa      ─┤         │
M18 Blanchi. ─┤         └──────► M34 Stocks (événement de consommation)
M22/M23      ─┘
```

**Le point de vigilance** : le folio est un **carrefour**. Sept modules y écrivent. Si l'un d'eux n'impute pas, l'établissement perd du revenu **sans s'en apercevoir** — c'est exactement ce qui rend [M14-16](modules/M14-check-in-check-out.md#départ) (aucune consommation non imputée avant clôture) essentiel et non cosmétique.

### 2.3 La chaîne de la propreté — celle qui remet en vente

```
M14 Check-out ──► M2 Chambre SALE ──► M15 Tâche de nettoyage
                                              │
                                    ┌─────────┴──────────┐
                                    ▼                    ▼
                            M15 Inspection        M16 Anomalie signalée
                                    │                    │
                        ┌───────────┴──────┐             ▼
                        ▼                  ▼      M2 Chambre BLOQUÉE
                  M2 Chambre PROPRE   reprise            │
                        │                                ▼
                        ▼                          M16 Intervention
                  M9 Attribuable                         │
                        ◄────────────────────────────────┘
                              après validation
```

**Ce qu'il faut en retenir** : c'est la chaîne la plus rapide du produit — quelques heures — et celle qui détermine le taux d'occupation réel. Un maillon lent ou manquant se paie en chambres invendues.

### 2.4 La chaîne de l'approvisionnement

```
M34 Seuil bas ──► M33 Demande d'achat ──► approbation ──► M33 Bon de commande
                                                                   │
                                                                   ▼
M32 Comptabilité ◄── M33 Règlement ◄── contrôle 3 voies ◄── M33 Réception
                                                                   │
                                                                   ▼
                                                          M34 Entrée en stock
```

**Ce qu'il faut en retenir** : c'est la **seule chaîne bouclée** du système — le stock déclenche l'achat qui réalimente le stock. C'est aussi celle dont les deux extrémités sont les modules les mieux construits (M33 et M34), et dont le raccordement manque.

### 2.5 La chaîne de la connaissance client

```
M9 + M14 ──► M24 Fiche client
                    │
      ┌─────────────┼──────────────┬──────────────┐
      ▼             ▼              ▼              ▼
M25 Préférences  M26 Fidélité  M27 Avis    M28 Réclamations
      │             │              │              │
      └─────────────┴──────────────┴──────────────┘
                          │
                          ▼
              M14 Restitution au séjour suivant
                          │
                          ▼
              M15 / M19 préparation adaptée
```

**Ce qu'il faut en retenir** : cette chaîne n'a de valeur **qu'en boucle**. Recueillir sans restituer ne sert à rien — c'est précisément l'écart [M25-É2](modules/M25-preferences-client.md#écarts-avec-le-code-actuel). Elle est aussi la seule chaîne à traverser le groupe, via l'annuaire de correspondance.

### 2.6 La chaîne de la décision

```
Tous les modules d'exploitation ──► M40 Indicateurs d'établissement
                                              │
                                              ▼
                                    M40 Consolidation GROUPE
                                              │
                                    ┌─────────┴─────────┐
                                    ▼                   ▼
                            Comparatifs        Détail par établissement
```

**Ce qu'il faut en retenir** : **le niveau Groupe n'existe que par cette chaîne.** Et un indicateur ne vaut que ce que valent ses sources — d'où le fait que M40 dépende de la fiabilité de M9, M14 et M30 avant tout.

---

## 3. Les carrefours

Cinq modules concentrent l'essentiel des dépendances. Une modification chez eux se propage partout.

| Carrefour | Nombre de modules dépendants | Nature de la dépendance |
|---|---|---|
| **M1 Établissements** | **Tous les 41 autres** | Toute donnée appartient à un établissement |
| **M4 Sécurité** | **Tous les 41 autres** | Toute action est autorisée et tracée |
| **M30 Folio** | 12 en écriture, 4 en lecture | Carrefour de toutes les consommations |
| **M6 Configuration** | 11 | Politiques, taxes, modèles, seuils, numérotation |
| **M41 Notifications** | 15 en émission | Toute alerte passe par lui |

**Conséquence pratique** : ces cinq modules ne se modifient jamais « rapidement ». Et c'est ce qui justifie qu'ils soient tous des **modules socles** — sauf M30, qui est un module métier au rôle de socle, et c'est ce qui en fait le point le plus fragile du produit.

---

## 4. Flux entre niveaux

### 4.1 Ce qui remonte de l'établissement vers le groupe

**Toujours en lecture, toujours agrégé, toujours avec la dimension établissement conservée.**

| Ce qui remonte | Module source | Forme au niveau groupe |
|---|---|---|
| Occupation, prix moyen, revenu par chambre | M2, M9, M30 | Consolidation et comparatif |
| Chiffre d'affaires par service et par canal | M30, M10 | Consolidation ventilable |
| Satisfaction, réclamations | M27, M28 | Volume, gravité, coût |
| Consommation de quota | M41, M39 | Total groupe, ventilable |
| Effectifs | M35 | Consolidation |
| Production d'un partenaire | M12 | Consolidation sur les établissements d'application |
| **Existence** d'une fiche client appariée | M24 | **Le fait seulement, jamais le contenu** |

### 4.2 Ce qui descend du groupe vers l'établissement

**Toujours par publication et adoption, jamais par application directe** ([D-018](../00-vision/journal-decisions.md#d-018--publication--adoption-avec-propagation-assistée)).

| Ce qui descend | Module cible | Forme |
|---|---|---|
| Politiques types, modèles de documents | M6 | Proposition d'adoption |
| Charte de marque | M6 | Applicable, éventuellement imposée |
| Contrat-cadre B2B | M12 | Conditions applicables ; réservations et factures restent locales |
| Programme de fidélité type | M26 | Modèle adopté ; **les soldes restent locaux** |
| Désignation du directeur | M4 | Acte administratif, seul rôle concerné |
| Standards de service | M36, M15 | Référentiel de contrôle adopté |

### 4.3 Ce qui circule avec l'éditeur

| Sens | Quoi | Module |
|---|---|---|
| Éditeur → Groupe | Plan, quotas, statut de souscription, validation d'établissement | M7, M1 |
| Groupe → Éditeur | Création d'établissement, demande de support | M1, M4 |
| Établissement → Éditeur | **Compteurs de consommation uniquement** | M7 |
| Éditeur → Établissement | **Accès support** : habilitation temporaire, lecture seule, visible | M4 |

---

## 5. Cloisonnement — ce qui ne circule jamais

| # | Interdit absolu | Fondement |
|---|---|---|
| **L1** | **Aucune donnée entre deux établissements**, même du même groupe. Un besoin réel se traite par **habilitations multiples**, jamais par élargissement de périmètre | [P1](../00-vision/principes-directeurs.md#p1--létablissement-est-le-tenant), [A16](../02-architecture/permissions.md#9-consultation-inter-établissements) |
| **L2** | **Aucune donnée d'exploitation stockée au niveau groupe** | [P2](../00-vision/principes-directeurs.md#p2--le-groupe-fédère-il-ne-possède-pas) |
| **L3** | **Aucun accès de l'éditeur à l'exploitation**, hors accès support encadré | [D-012](../00-vision/journal-decisions.md#d-012--paramètres-de-laccès-support-de-léditeur) |
| **L4** | **Aucun module métier ne connaît un prestataire nommé** — toujours via une capacité abstraite de M5 | [M5-1](modules/M05-integrations.md#principe-disolation) |
| **L5** | **Aucune écriture directe d'un solde** — toujours un événement ajouté, le solde étant recalculé | [M34-6](modules/M34-stocks.md#le-principe-fondateur--solde-recalculé-jamais-décrémenté) |
| **L6** | **Aucun consentement marketing transitif** entre établissements d'un groupe | [M38-4](modules/M38-marketing-automation.md#consentement--la-règle-qui-prime-sur-toutes-les-autres) |
| **L7** | **Aucune liste noire au-delà du groupe**, et jamais bloquante hors de l'établissement d'origine | [D-033](../00-vision/journal-decisions.md#d-033--la-liste-noire-est-établissement--le-groupe-reçoit-une-alerte-informative) |

**Les trois contournements classiques**, à reconnaître immédiatement :

1. « On crée un établissement siège pour y ranger les données transverses » → viole L2
2. « Le responsable de groupe est admin de ses hôtels, c'est plus simple » → viole L1
3. « On met un drapeau qui laisse passer le support » → viole L3

---

## 6. Ordre de construction déduit des dépendances

```
                    ┌──────────────────────────────────┐
  SOCLE             │ M1 ──► M4 ──► M41(min) ──► M6    │
                    │              M39 ──► M7 ──► M5   │
                    └──────────────┬───────────────────┘
                                   ▼
  RÉFÉRENTIEL       ┌──────────────────────────────────┐
                    │ M2 Chambres ──► M3 Catégories    │
                    └──────────────┬───────────────────┘
                                   ▼
  CHAÎNE DU SÉJOUR  ┌──────────────────────────────────┐
                    │ M8 ──► M9 ──► M14 ──► M30 ──► M31│
                    └──────────────┬───────────────────┘
                                   ▼
  OPÉRATIONS        ┌──────────────────────────────────┐
                    │ M15 ──► M16    M19 ──► M17, M20  │
                    │ M34 ──► M33    M24 ──► M25       │
                    └──────────────┬───────────────────┘
                                   ▼
  PILOTAGE          ┌──────────────────────────────────┐
                    │ M40 ◄── indispensable au GROUPE  │
                    │ M32 (alimentation) · M35(réduit) │
                    └──────────────┬───────────────────┘
                                   ▼
  RELATION CLIENT   ┌──────────────────────────────────┐
                    │ M26 · M27 · M28 · M36(réduit)    │
                    │ M12 ──► allotements M9 ──► M13   │
                    └──────────────────────────────────┘

  DIFFÉRÉS : M10 (modèle de canaux seulement) · M11 · M18 · M21 · M22 · M23
  HORS PÉRIMÈTRE : M29 · M37 · M38 · M42
```

**Trois règles d'ordre qui ne se négocient pas :**

| # | Règle | Pourquoi |
|---|---|---|
| **O1** | M1 et M4 avant **tout** | Sans propriétaire ni autorisation, aucune donnée n'a de sens |
| **O2** | M6 avant tout module qui consomme une politique, une taxe ou un modèle | Sinon on code en dur ce qui devait être configurable, et on recâble tout ensuite |
| **O3** | M39 avant M14 et M30 | Sans stockage documentaire, ni fiche de police ni facture n'est produisible |

**Une inversion de priorité issue de l'analyse** : **M40 remonte** ([D-037](../00-vision/journal-decisions.md#d-037--périmètre-des-modules-transverses--trois-réductions-deux-reports-une-priorité)). Il était traité comme un module de pilotage de fin de parcours ; il conditionne en réalité l'existence du niveau Groupe.

---

## 7. Les liaisons manquantes dans le code

**C'est la section la plus actionnable de ce document.** Chaque ligne est un raccordement absent entre deux modules qui existent tous les deux.

| # | Liaison manquante | Conséquence concrète | Gravité |
|---|---|---|---|
| **X0** | **Terminal → serveur** : le circuit de remontée des écritures hors-ligne est **rompu**. La fonction de transmission est vide ; quatre domaines sur six écrivent en local **sans point de remontée serveur** | Une consommation imputée pendant une coupure **reste sur la tablette et n'est jamais facturée**. Perte de revenu silencieuse, sans trace côté serveur | **Critique** |
| ~~**X1**~~ | ~~**M30 → M30** : les lignes de facture ne sont pas construites depuis le folio~~ — **fermé (Chantier 4, 22 août 2026)**, voir [M30-É1](modules/M30-facturation.md#écarts-avec-le-code-actuel) | La règle « somme des factures ventilées = total du folio » peut désormais être garantie sur le chemin générique | ~~Critique~~ |
| ~~**X2**~~ | ~~**M19, M17, M15, M16 → M34** : aucun module consommateur n'alimente le stock~~ — **fermé (Chantier 9, 22 août 2026)**, voir [M34-É1](modules/M34-stocks.md#écarts-avec-le-code-actuel) pour le détail (POS/minibar avaient déjà un raccordement, cassé de trois façons distinctes ; housekeeping/maintenance n'en avaient aucun) | Le module le mieux conçu du système reçoit désormais réellement les quatre flux. Zone ouverte signalée : rupture housekeeping/maintenance bloque le service au lieu d'alerter (M34-18) — voir [M34 — Q4](modules/M34-stocks.md#zones-ouvertes) | ~~Critique~~ |
| **X3** | **M31, M34 → M32** : caisse et stocks ne déversent toujours pas en comptabilité — **partiellement fermé (Chantier 10, 23 août 2026)** : la facturation (M30 → M32) déverse désormais réellement (elle ne le pouvait pas avant ce chantier — le modèle `AccountingEntry` n'existait pas comme classe), et le règlement fournisseur (M33 → M32, M33-13) déverse aussi. Voir [M32-É1](modules/M32-comptabilite.md#écarts-avec-le-code-actuel) pour le détail | Comptabilité **toujours incomplète** sur caisse et stocks — plus dangereux qu'absente, elle donne une fausse assurance | **Critique**, réduite à M31/M34 |
| **X4** | **M24 → tous** : la fiche client est globale à la plateforme | Tout établissement voit les clients de tous les autres, concurrents compris | **Critique** |
| **X5** | **M30 → M26** : l'acquisition de points n'est pas déclenchée par la facturation | Programme de fidélité inerte | Élevée |
| **X6** | **M20 → M19** : le service en chambre ne transmet pas en production | Deux circuits séparés au lieu d'un | Élevée | ✅ **Partiellement fermé (Chantier Settlement, 25 août 2026)** — `PostServiceOrderToFolioListener` ([ADR-0062](../../decisions/0062-settlement-service-unique.md)) consomme `RoomServiceOrderCreated` et crée une `FolioCharge` par ligne, dérivée du folio ouvert du séjour. Le câblage vers M19 (transmission cuisine par station via mirror `pos_sale_lines`) reste hors Vague 1 — à câbler quand l'écran Terminal POS existera (PR future). |
| **X7** | **M25 → M14, M15, M19** : aucune restitution automatique des préférences | La connaissance client est recueillie et **jamais utilisée** | Élevée |
| **X8** | **M35 → M15** : aucun effectif disponible | Le plan de nettoyage ignore qui travaille | Élevée |
| **X9** | **M15 → M2** : l'état « en cours de nettoyage » n'existe pas côté chambre | La réception ne distingue pas une chambre non commencée d'une chambre en cours | Élevée |
| **X10** | ~~**M16 → M2** : aucun blocage automatique sur panne critique~~ | ~~Une chambre dangereuse peut rester vendable~~ | **Élevée** | ✅ **Fermé 17 août 2026 — chantier 16 Vague 2 (M16-3 / M2-14)** : `MaintenanceTicket::is_critical` (booléen) posé. `OpenMaintenanceTicketAction` ne bloque la chambre QUE si `is_critical = true`. `CloseMaintenanceTicketAction` débloque uniquement si la chambre est `BLOCKED` ET non occupée. Une ampoule grillée (URGENT non-critique) ne bloque plus la chambre, une fuite sécurité/hygiène (LOW mais critique) bloque correctement. Voir [M16-maintenance.md](modules/M16-maintenance.md#écarts-avec-le-code-actuel) pour le détail. |
| **X11** | **M12 → M30** : la table des partenaires n'existe pas | Le compte débiteur est **structurellement orphelin** | Élevée |
| **X12** | **M41 → rôles** : le destinataire est une personne nommée | Un changement d'organisation casse les notifications | Élevée |
| **X13** | **Établissements → M40** : aucune consolidation groupe | **Le portail Groupe n'a rien à afficher** | Bloquante |
| **X14** | **M39 → M14, M30, M13** : aucun stockage documentaire | Ni fiche de police, ni facture archivée, ni contrat signé | Élevée |

**Ce que cette liste révèle** : le produit souffre moins de **modules manquants** que de **raccordements manquants**. Plusieurs modules bien construits — M34, M33, M15, M19 — fonctionnent en vase clos. C'est une bonne nouvelle : raccorder coûte moins cher que construire.

**X0 est d'une nature différente des autres.** Les treize suivantes sont des raccordements **absents** : rien n'est produit, rien n'est perdu. X0 est un raccordement **rompu** : le maillon d'écriture fonctionne, celui de remontée non. On produit de la donnée qu'on détruit. C'est pourquoi elle figure en tête et pourquoi elle fonde une règle de non-régression ([D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé)).

---

## 8. Modules cloisonnés, modules partagés

| Nature | Modules | Ce que ça implique |
|---|---|---|
| **Strictement cloisonnés par établissement** | M2, M3, M9, M14, M15, M16, M17, M18, M19, M20, M21, M22, M23, M25, M26, M27, M28, M30, M31, M32, M33, M34, M36 | Aucune donnée ne franchit la frontière. 23 modules sur 42 |
| **Cloisonnés avec consolidation groupe** | M1, M8, M10, M12, M35, M40 | Données locales, lecture transverse au groupe |
| **Cloisonnés avec correspondance groupe** | M24 | Le groupe ne connaît que l'**existence** d'un appariement |
| **Transverses par nature** | M4, M6, M39, M41, M5 | Présents à plusieurs niveaux, avec des périmètres distincts |
| **Niveau plateforme** | M7 | Relation commerciale éditeur ↔ groupe |
| **Sans propriétaire d'exploitation** | M11, M29, M37, M38, M42 | Différés ou hors périmètre |

---

## 9. Comment utiliser ce document

| Question | Section à consulter |
|---|---|
| Par quoi commencer ? | [§6 Ordre de construction](#6-ordre-de-construction-déduit-des-dépendances) |
| Que va casser ma modification ? | [§3 Carrefours](#3-les-carrefours) puis la fiche du module |
| Pourquoi cette fonctionnalité ne marche pas de bout en bout ? | [§7 Liaisons manquantes](#7-les-liaisons-manquantes-dans-le-code) |
| Ai-je le droit de faire circuler cette donnée ? | [§5 Cloisonnement](#5-cloisonnement--ce-qui-ne-circule-jamais) |
| Où placer une donnée nouvelle ? | [test d'appartenance](../02-architecture/multi-tenant.md#5-le-test-dappartenance) |

---

## Documents liés

- [Fiches modules](modules/) — les 42 fiches
- [Modèle multi-tenant](../02-architecture/multi-tenant.md) · [Permissions](../02-architecture/permissions.md) · [Hors-ligne](../02-architecture/offline-powersync.md)
- [Journal des décisions](../00-vision/journal-decisions.md) · [Glossaire](../04-glossaire.md)
