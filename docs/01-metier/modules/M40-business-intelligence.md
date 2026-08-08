# M40 — Business intelligence & reporting

> ## ⬆ Priorité haute
> **Sans ce module, le portail Groupe n'a rien à afficher** ([D-037](../../00-vision/journal-decisions.md#d-037--périmètre-des-modules-transverses--trois-réductions-deux-reports-une-priorité)).
> Il n'est pas un module de pilotage secondaire : c'est un **prérequis du niveau Groupe**.

> **Statut** : lot 15 — soumis à validation
> **Prérequis** : [multi-tenant](../../02-architecture/multi-tenant.md), [niveau Groupe](../niveau-groupe/README.md)

---

## Objectif

> Donner à chaque niveau **la vue dont il a besoin pour décider** — l'exploitation au directeur d'hôtel, la comparaison au siège — **sans jamais qu'un chiffre soit affiché sans qu'on puisse remonter à sa source**.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Établissement** | Tableau de bord d'exploitation : occupation, prix moyen, revenu par chambre, chiffre d'affaires par service |
| **Groupe** | **Consolidation et comparaison** inter-établissements. C'est la raison d'être du portail groupe |
| **Super Admin** | Indicateurs **business de l'éditeur** — nombre de groupes, revenu récurrent, essais — sur ses propres données commerciales. **Jamais les données d'exploitation d'un client** |

---

## Règles métier

### Traçabilité

| # | Règle | Source |
|---|---|---|
| **M40-1** | **Un indicateur consolidé au niveau groupe doit toujours pouvoir être détaillé jusqu'à l'établissement d'origine** | Specs V1 M40, confirmé — [P3](../../00-vision/principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement) |
| **M40-2** | Une consolidation **ne crée jamais de donnée** : elle lit, additionne, compare et présente | Tranché — [C1](../../02-architecture/multi-tenant.md#trois-règles-de-consolidation) |
| **M40-3** | Un **instantané pré-calculé est un cache, jamais une source** : entièrement reconstructible, daté, et conservant la dimension établissement | Tranché — C2 |
| **M40-4** | Tout indicateur porte sa **date d'arrêté** et son **périmètre exact** — établissements inclus **et exclus** | Tranché — [GR-20](../niveau-groupe/README.md#consolidation) |
| **M40-5** | Une consolidation multi-devises s'effectue dans la devise du groupe, avec le **taux et sa date visibles** | Tranché — GR-19 |

### Comparabilité

| # | Règle | Source |
|---|---|---|
| **M40-6** | Un comparatif inter-établissements **neutralise les effets de taille et de saison**, ou **signale explicitement** qu'il ne le fait pas | Tranché — GR-18 |
| **M40-7** | Un établissement **en pause ou ouvert en cours de période** est signalé dans tout comparatif qui l'inclut | Déduit de M40-4, à valider |
| **M40-8** | Un établissement **archivé** reste dans les consolidations historiques : les chiffres passés ne changent jamais rétroactivement | Tranché — [GR-6](../niveau-groupe/README.md#structure-et-cycle-de-vie) |

### Indicateurs attendus

| # | Règle | Source |
|---|---|---|
| **M40-9** | Indicateurs d'hébergement : **taux d'occupation, prix moyen journalier, revenu par chambre disponible, profit d'exploitation par chambre disponible** | Specs V1 M40, confirmé |
| **M40-10** | Chiffre d'affaires **par service** : hébergement, restauration, spa, événementiel, autres | Specs V1 M40, confirmé |
| **M40-11** | Répartition des ventes **par canal** | Specs V1 M40, confirmé |
| **M40-12** | Rentabilité **par catégorie de chambre** | Specs V1 M40, confirmé |
| **M40-13** | Consolidation par **ville, pays, marque** | Specs V1 M40, confirmé |
| **M40-14** | Suivi des **consommations d'eau et d'énergie**, comme indicateur de **contrôle de gestion** | Tranché — [D-037](../../00-vision/journal-decisions.md#d-037--périmètre-des-modules-transverses--trois-réductions-deux-reports-une-priorité), réaffecté depuis M37 |

### Accès

| # | Règle | Source |
|---|---|---|
| **M40-15** | La consolidation est un **service du système** déclenché sous permission de périmètre groupe, **pas une lecture des enregistrements d'exploitation** par un utilisateur | Tranché — [permissions §2](../../02-architecture/permissions.md#comment-le-groupe-consolide-sans-droit-dexploitation) |
| **M40-16** | Le **lecteur consolidé** descend jusqu'à l'établissement, **jamais au détail nominatif** | Tranché — [D-019](../../00-vision/journal-decisions.md#d-019--le-lecteur-consolidé-descend-à-létablissement-jamais-au-nominatif) |
| **M40-17** | Un rapport exporté porte les mêmes mentions qu'un indicateur affiché : date d'arrêté, périmètre, devise | Déduit de M40-4, à valider |

---

## Ce qui distingue un bon indicateur d'un chiffre

C'est ce que le module doit garantir, et c'est plus exigeant qu'il n'y paraît.

| Un chiffre | Un indicateur exploitable |
|---|---|
| « Chiffre d'affaires : 42 M » | « Chiffre d'affaires **hébergement**, **3 établissements sur 4** — le quatrième ouvert en mars —, **période close au 31/07**, **en XAF, taux du 31/07** » |
| Non opposable | Opposable, reproductible, auditable |
| Ne se compare pas | Se compare à périmètre constant |

Un chiffre groupe sans périmètre, sans date d'arrêté et sans devise n'est **pas** un indicateur — c'est une source de désaccord en réunion de direction.

---

## Données manipulées

| Entité | Rôle | Famille |
|---|---|---|
| **Indicateur** | Mesure calculée : nom, valeur, période, niveau d'agrégation | A ou consolidé |
| **Instantané** | Cache daté d'un calcul, reconstructible | **Cache**, jamais source |
| **Périmètre de consolidation** | Établissements inclus, regroupement analytique, devise | B (groupe) |
| **Rapport** | Restitution exportable, portant ses mentions |  — |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M40 ← **tous les modules d'exploitation** | — | Les données sources de tout indicateur |
| M40 ← M9, M2 | Réservations, Chambres | Occupation, nuitées, disponibilité |
| M40 ← M30, M32 | Facturation, Comptabilité | Chiffre d'affaires, marge |
| M40 ← M8 | Tarification | Prix moyen, performance tarifaire |
| M40 ← M10 | Distribution | Répartition par canal |
| M40 ← M27, M28 | Réputation, Réclamations | Satisfaction, coût des réclamations |
| M40 ← M31, M34 | Caisse, Stocks | Écarts de caisse, valeur de stock, pertes |
| M40 → Groupe | — | **Consolidation et comparatifs** |
| M40 → M7 | Abonnements | Indicateurs business de l'éditeur |

---

## Comportement hors-ligne

**En ligne strictement** ([offline §5.4](../../02-architecture/offline-powersync.md#54-modules-strictement-en-ligne)).

**Justification** : une consolidation lit l'ensemble des données de plusieurs modules et parfois de plusieurs établissements. Elle n'a de sens que côté serveur, et aucune décision de pilotage n'a de criticité horaire.

**Ce que cela impose** : les calculs analytiques ne doivent **jamais concurrencer les écritures d'exploitation**. Un directeur qui construit un rapport ne doit pas ralentir un check-in.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Consulter le tableau de bord d'établissement | Directeur, chef de service sur son périmètre |
| Consulter la consolidation groupe | Responsable de groupe, contrôleur de gestion, revenue manager groupe |
| Descendre au détail par établissement | Les mêmes, et le lecteur consolidé |
| Accéder au détail nominatif | **Personne depuis M40** — cela relève des modules d'exploitation |
| Créer un rapport personnalisé | Contrôleur de gestion, direction |
| Définir les périmètres de consolidation | Responsable de groupe |

---

## Écarts avec le code actuel

> **Le module est à l'état d'amorce** : une entité d'instantané d'indicateur et une action de génération.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M40-É1** | **Aucune consolidation groupe**, alors que c'est la raison d'être du niveau Groupe. Le seul écran existant est greffé dans le portail établissement et désactive l'isolation | **Bloquant** | Tranché — [GR-É2](../niveau-groupe/README.md#11-écarts-identifiés-avec-le-code-actuel) |
| **M40-É2** | Aucun **comparatif** inter-établissements | **Élevée** | Tranché — M40-6 |
| **M40-É3** | Aucune **traçabilité descendante** : un chiffre consolidé ne s'ouvre pas | **Élevée** | Tranché — M40-1 |
| **M40-É4** | Aucune **date d'arrêté** ni **périmètre** porté par un indicateur | **Élevée** | Tranché — M40-4 |
| **M40-É5** | Aucune gestion **multi-devises** dans la consolidation | **Moyenne** | Tranché — M40-5 |
| **M40-É6** | Les indicateurs d'hébergement ne sont pas calculés faute de sources fiables — la facturation et l'occupation ne sont pas complètes | **Élevée** | Tranché — dépend de M9, M14, M30 |
| **M40-É7** | Aucun **rapport personnalisé** ni export | **Moyenne** | Tranché — M40-17 |
| **M40-É8** | Aucun suivi des consommations d'eau et d'énergie | **Faible** | Tranché — M40-14 |

**Ce qui existe** : une entité d'**instantané d'indicateur** et une action de génération. La forme est correcte — un instantané est bien un cache —, il lui manque des sources fiables et la dimension de consolidation.

---

## Zones ouvertes

**Q1 — Quels indicateurs livrer en premier ?** Les sources ne sont pas toutes fiables aujourd'hui. *Ma recommandation, par ordre : occupation et nuitées (M2 et M9 sont exploitables) · chiffre d'affaires hébergement (dès que M30 est corrigé) · prix moyen et revenu par chambre disponible (qui en découlent) · répartition par canal (la dimension existe déjà sur la réservation) · le reste ensuite.*

**Q2 — Comment neutraliser saison et positionnement dans un comparatif ?** Les indicateurs par chambre disponible neutralisent la taille, pas la saison ni le segment. *Ma recommandation : comparer chaque établissement **à lui-même** sur la période équivalente de l'année précédente, en complément de la comparaison entre établissements.* C'est le seul comparatif qui reste juste quand les établissements sont hétérogènes.

**Q3 — Le profit d'exploitation par chambre disponible est-il calculable ?** Il suppose une ventilation analytique des charges que M32, réduit à l'alimentation ([D-036](../../00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres)), ne produira pas. *Ma position : le documenter, ne pas le promettre tant que les charges ne sont pas ventilées analytiquement.* Un indicateur faux est pire qu'un indicateur absent.
