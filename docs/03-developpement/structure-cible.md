# Structure cible du code

> **Statut** : lot 19 — soumis à validation
> **Fonde** : [P14](../00-vision/principes-directeurs.md#p14--la-séparation-des-trois-niveaux-est-structurelle-pas-seulement-conceptuelle), [conventions](../02-architecture/conventions.md), [separation-des-portails](../02-architecture/separation-des-portails.md)

---

## 1. Ce que ce document fixe, et ce qu'il ne fixe pas

**Il fixe** : quelles frontières doivent exister dans le code, et ce qui a le droit de traverser.

**Il ne fixe pas** : les noms de dossiers, les technologies, les outils. Plusieurs organisations concrètes respectent ces frontières.

---

## 2. Les quatre surfaces

```
                    ┌──────────────────────────────────────────────┐
                    │              SOCLE PARTAGÉ                   │
                    │  jetons de design · primitives · formats     │
                    │  transport · types du domaine · outillage    │
                    │                                              │
                    │  ⛔ ne connaît AUCUN niveau                  │
                    │  ⛔ ne prend AUCUNE décision d'autorisation  │
                    └──────────────────────────────────────────────┘
                        ▲            ▲            ▲            ▲
            ┌───────────┘            │            │            └──────────┐
            │                        │            │                       │
  ┌─────────────────┐   ┌────────────────┐  ┌──────────────┐  ┌──────────────────┐
  │  ÉDITEUR        │   │  GROUPE        │  │ ÉTABLISSEMENT│  │ TERMINAL         │
  │                 │   │                │  │ back-office  │  │ hors-ligne       │
  │ · sa porte      │   │ · sa porte     │  │ · sa porte   │  │ · sa porte       │
  │ · sa navigation │   │ · sa navigation│  │ · sa nav.    │  │ · sa navigation  │
  │ · son contexte  │   │ · son contexte │  │ · son ctx.   │  │ · son contexte   │
  │ · ses écrans    │   │ · ses écrans   │  │ · ses écrans │  │ · ses écrans     │
  └─────────────────┘   └────────────────┘  └──────────────┘  └──────────────────┘
            ╳                     ╳                  ╳                  ╳
                 aucune dépendance entre surfaces — jamais
```

**Règle S1** — Chaque surface a sa **porte d'entrée**, identifiable dès l'adresse, sa **navigation**, son **contexte de session** et ses **écrans**.

**Règle S2** — **Aucune surface ne dépend d'une autre.** Toutes dépendent du socle. Le socle ne dépend de rien.

**Règle S3** — Le terminal n'est **pas** une variante responsive du back-office. Ce sont deux surfaces distinctes ([ui-ux §1](ui-ux.md#1-le-principe-fondateur)).

**Règle S4** — Un écran appartient à **une seule** surface. S'il semble en servir deux, ce sont deux écrans qui se ressemblent.

---

## 3. Ce que contient le socle partagé

Un élément entre dans le socle **seulement** s'il satisfait les trois critères ([S1, S2, S3 de la séparation](../02-architecture/separation-des-portails.md#4-ce-qui-est-partageable--délibérément)).

| Contenu | Précision |
|---|---|
| **Jetons de design** | Couleurs, espacements, typographie, rayons, ombres — valeurs, pas décisions |
| **Primitives** | Bouton, champ, carte, badge, tableau, onglets, panneau, états de chargement et vides |
| **Formats** | Dates, montants, devises, langues — pilotés par la devise et le fuseau, jamais en dur |
| **Transport** | Sérialisation, gestion des erreurs, nouvelles tentatives. **Aucune règle métier** |
| **Types du domaine** | Descriptions des objets métier communs |
| **Outillage** | Fonctions utilitaires sans état ni métier |

**Interdit dans le socle** : toute mention d'un niveau, toute décision d'autorisation, tout composant métier, toute enveloppe de navigation.

---

## 4. Organisation à l'intérieur d'une surface

**Règle S5** — Une surface s'organise **par module métier**, jamais par type de fichier.

```
<surface>/
├── <enveloppe>              navigation, contexte de session, en-tête
└── modules/
    ├── reservations/        écrans + logique de présentation du module
    ├── chambres/
    └── folio/
```

**Règle S6** — Un dossier de module dans une surface correspond à un module **numéroté** M1 → M42. Un dossier sans fiche module correspondante est une anomalie ([C5](../02-architecture/conventions.md#3-organisation-du-code)).

**Règle S7** — La **logique de présentation** — quoi afficher, dans quel ordre, avec quel état — vit dans le module de la surface. La **règle métier** n'y vit jamais ([C7](../02-architecture/conventions.md#4-où-vit-une-règle-métier)).

---

## 5. Accès aux données — une interface, deux réalisations

C'est le mécanisme qui rend le terminal possible sans dupliquer les écrans.

```
   Écran
     │  consomme TOUJOURS la même interface
     ▼
  ┌────────────────────────┐
  │  Interface d'accès     │
  │  aux données du module │
  └────────────────────────┘
     │                    │
     ▼                    ▼
  ┌──────────┐      ┌──────────────┐
  │ EN LIGNE │      │ HORS-LIGNE   │
  │ service  │      │ base locale  │
  │ distant  │      │ + file       │
  └──────────┘      └──────────────┘
```

**Règle S8** — Un écran consomme **toujours la même interface**. Il ne sait jamais s'il travaille en ligne ou hors-ligne.

**Règle S9** — Le choix de la réalisation se fait **une fois, au niveau de la surface**. Jamais dispersé dans les écrans.

**Règle S10** — La réalisation hors-ligne d'un module n'existe **qu'après** son circuit de remontée ([D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé)).

---

## 6. Structure du service applicatif

**Règle S11** — Le service s'organise **par domaine métier**, aligné sur les 42 modules.

```
service/
├── domaines/
│   └── <module>/
│       ├── modeles/        les objets métier
│       ├── traitements/    UNE règle métier = UNE unité testable isolément
│       ├── evenements/     les faits émis
│       └── autorisations/  qui a le droit
├── entrees/
│   ├── api/                points d'entrée fins : valident, délèguent, restituent
│   └── remontee/           réception des écritures hors-ligne, par domaine
└── socle/
    ├── isolation/          le filtre par établissement, appliqué à deux niveaux
    ├── audit/              le journal append-only
    └── outillage/
```

**Règle S12** — Un point d'entrée **valide, délègue, restitue**. Il ne décide pas ([C8](../02-architecture/conventions.md#4-où-vit-une-règle-métier)).

**Règle S13** — Chaque domaine autorisé à écrire hors-ligne possède son **point de remontée** dans `entrees/remontee/` ([O15](../02-architecture/offline-powersync.md#82-les-quatre-exigences-du-contrat)).

**Règle S14** — L'**isolation par établissement** est appliquée dans le socle, à deux niveaux indépendants, et ne se contourne nulle part ([C11](../02-architecture/conventions.md#5-conventions-de-données)).

---

## 7. Écarts avec la structure actuelle

| # | Écart | Gravité |
|---|---|---|
| **S-É1** | **Une seule surface existe réellement** côté interface — celle de l'éditeur. Le groupe n'a pas d'enveloppe, et son unique écran est greffé dans le back-office établissement | **🟨 partiellement fermé (9 août 2026)** — la surface `app/group/` Next.js existe désormais (dossier littéral, préfixe URL `/group/*` explicite, à l'image de `app/platform/`) avec layout server-side guard et shell dédié ; les règles `dependency-cruiser no-cross-portal-imports-*` (une par portail) verrouillent la séparation. Reste : livrer les autres écrans de la Vague A (établissements, marques, souscription, membres, journal d'audit) pour fermer définitivement l'écart |
| **S-É2** | Le terminal partage l'échelle et les composants du back-office | **Élevée** |
| **S-É3** | Des règles métier vivent dans les points d'entrée — check-in, check-out, caisse | **Élevée** |
| **S-É4** | Les points de **remontée** n'existent que pour deux domaines sur six qui écrivent en local | **Critique** |
| **S-É5** | Le socle partagé contient une décision de cloisonnement — le choix du mode d'accès aux données selon le contexte | **Moyenne** |
| **S-É6** | Deux points d'entrée concurrents pour la caisse | **Élevée** |
| **S-É7** | Des dossiers de modules ne correspondent à aucune fiche, et inversement | Moyenne |
| **S-É8** | **Routes API dupliquées** entre `routes/api.php` et les surfaces splittées (`api.platform.php`, `api.group.php`, `api.establishment.php`) — 22 blocs établissement-scoped ré-enregistrés sans le middleware `ScopeToCurrentEstablishment`, plus 10 routes plateforme en conflit silencieux avec `api.platform.php` (audit [C-1 du 9 août 2026](../../docs/05-execution/audit-api-routes-duplications-2026-08-09.md)) | **🟨 partiellement fermé (9 août 2026)** — closures inline d'`api.platform.php` extraites vers `PlatformGroupController` + `UpdatePlatformGroupAction` ; les 10 routes plateforme silencieusement en conflit (`/platform/{groups,tenants,kpis,subscriptions,team,support}`) retirées d'`api.php` ; une bannière de dépréciation explicite annonce les 22 blocs E-1 (URL canonique = `/establishment/*`). Reste : migrer ~80 références de tests Pest vers les URLs `/establishment/*`, puis retirer les blocs E-1 — chantier séparé (lot 2) |
| **S-É9** | **L'isolation multi-niveau n'a qu'une seule barrière applicative** (le middleware HTTP) ; un oubli de `where('establishment_id', …)` dans un contrôleur ou une action ouvre une traversée de frontière silencieuse. Côté groupe, le filtrage est entièrement **manuel** (cf. `BrandController::index` avant cette correction). | **🟨 partiellement fermé (9 août 2026)** — [ADR-0033](../../docs/decisions/0033-tenant-global-scopes.md) pose la deuxième barrière : `BelongsToTenant` (107 modèles) + `BelongsToGroup` (`Brand`, premier modèle group-scopé). Le scope Eloquent pose `WHERE establishment_id = ?` / `WHERE group_id = ?` automatiquement ; sans contexte, il applique `1 = 0` (zéro row, jamais les rows d'un autre tenant). `EnsureGroupContext` alimente `GroupContext::set()` pour que le scope voie la valeur ; `tests/Architecture/TenantScopeCoverageTest.php` empêche un modèle tenant d'exister sans son trait. Reste : appliquer `BelongsToGroup` aux autres modèles `group_id` (rôles groupe, membres, départements transverses) — chantier séparé (ADR-0033 §5 étape 8) |

**Ce qui est conforme** : l'organisation du service **par domaine métier** est en place et respectée · la séparation back-office / terminal existe côté interface · les traitements à responsabilité unique sont la norme dans la plupart des domaines · l'isolation par établissement est appliquée à **deux niveaux indépendants** depuis l'ADR-0033 (middleware HTTP + Global Scope Eloquent `BelongsToTenant`), et l'isolation par groupe a sa symétrie (`BelongsToGroup` + `GroupScope`, `Brand` migré le 9 août 2026).

---

## 8. Ordre de reprise recommandé

Déduit des écarts et des dépendances.

| # | Reprise | Pourquoi en premier |
|---|---|---|
| **1** | **Rétablir le circuit de remontée** et le rendre visible | Sans lui, tout travail sur le terminal produit de la donnée perdue ([D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé)) |
| **2** | **Créer la surface Groupe** | Le niveau n'existe pas ; c'est l'écart bloquant du produit |
| **3** | **Sortir les règles métier des points d'entrée** | Condition pour que quoi que ce soit soit vérifiable |
| **4** | **Dériver l'échelle terminal** des jetons existants | Le socle est sain, seule son application manque |
| **5** | **Raccorder les modules en vase clos** | 15 liaisons absentes, dont 4 critiques ([liaisons §7](../01-metier/liaisons-modules.md#7-les-liaisons-manquantes-dans-le-code)) |

---

## Documents liés

- [Cadrage UI/UX](ui-ux.md) · [Définition de terminé](definition-of-done.md)
- [Conventions](../02-architecture/conventions.md) · [Séparation des portails](../02-architecture/separation-des-portails.md)
