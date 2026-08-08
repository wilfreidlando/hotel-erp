# Processus du niveau Groupe

> **Statut** : lot 5 — soumis à validation
> **Dernière mise à jour** : 8 août 2026
> **Complète** : [README.md](README.md) — périmètre, interdits et règles de gestion du niveau

Huit processus. Chacun indique son déclencheur, ses étapes, ses règles applicables et ce qui l'interrompt.

---

## P1 — Création d'un établissement

**Déclencheur** : le groupe ouvre, acquiert ou intègre un nouvel établissement.

> **Le premier établissement ne suit pas ce processus.** Il est créé en même temps que le groupe, par le propriétaire, à l'inscription en libre-service, et il est immédiatement exploitable (GR-2bis, [D-023](../../00-vision/journal-decisions.md#d-023--lentrée-dans-la-plateforme-est-en-libre-service--le-propriétaire-crée-son-groupe-et-son-premier-établissement)). Le processus ci-dessous concerne les établissements **2 à n**, ceux qui engagent la souscription.

```
1. Vérification du QUOTA d'établissements de la souscription   [GR-3]
   │
   ├── quota atteint ──► demande de mise à niveau de forfait  → P8
   │
   └── quota disponible
       ▼
2. Création de la fiche établissement
   └─ identité, adresse, marque éventuelle, classement
       ▼
3. État EN ATTENTE — l'établissement existe, non exploitable    [GR-4]
       ▼
4. Validation par l'éditeur                    → niveau Super Admin, P2
   ├── refus motivé ──► notification au groupe, correction possible
   └── validation
       ▼
5. Définition de la devise et des taxes locales                 [SA-13]
       ▼
6. Désignation du directeur                                     → P2
   └─ ou auto-désignation si le responsable est seul            [D-022]
       ▼
7. Configuration initiale
   ├─ par le directeur et l'administrateur d'établissement
   └─ ou sous MANDAT DE MISE EN SERVICE                         → P3
       ▼
8. ACTIF — exploitation possible
```

**Règles applicables** : GR-3 à GR-5, SA-10 à SA-13, [D-022](../../00-vision/journal-decisions.md#d-022--exception-damorçage-à-la-création-dun-établissement).

**Ce que le groupe ne fait pas** : rendre l'établissement exploitable sans validation de l'éditeur (I-GR8), ni configurer directement ses politiques, taxes ou tarifs (I-GR4).

---

## P2 — Désignation et révocation d'un directeur d'établissement

**Déclencheur** : ouverture d'un établissement, ou changement de direction.

| Étape | Règle |
|---|---|
| Le responsable de groupe désigne le directeur — **et ce rôle uniquement** | GR-5, [D-020](../../00-vision/journal-decisions.md#d-020--le-responsable-de-groupe-désigne-le-directeur-détablissement-et-lui-seul) |
| L'habilitation porte sur **un** établissement. Un directeur multi-sites reçoit une habilitation par établissement | [permissions A16](../../02-architecture/permissions.md#9-consultation-inter-établissements) |
| Le responsable de groupe **ne s'attribue pas** cette habilitation — sauf exception d'amorçage à la création | [permissions G3](../../02-architecture/permissions.md#10-gouvernance--qui-peut-accorder-quoi), [D-022](../../00-vision/journal-decisions.md#d-022--exception-damorçage-à-la-création-dun-établissement) |
| Le directeur attribue ensuite **tous** les autres rôles d'exploitation | permissions G4 |
| La révocation est immédiate et journalisée | permissions G6, G7 |

**Point de vigilance** : révoquer un directeur ne révoque pas les habilitations qu'il a accordées. Elles restent valides et doivent être revues par son successeur. Une révocation en cascade détruirait l'exploitation du jour au lendemain.

---

## P3 — Mandat de mise en service

**Déclencheur** : le groupe souhaite être accompagné pour installer un nouvel établissement.

```
GROUPE                                    ÉDITEUR
  │
  │ accorde un MANDAT DE MISE EN SERVICE
  │ ├─ intervenant désigné
  │ ├─ établissement concerné
  │ └─ date d'expiration convenue
  ▼
        ┌──────────────────────────────────────────────┐
        │  MANDAT ACTIF                                │
        │                                              │
        │  Autorisé : structure physique, référentiels,│
        │  rôles initiaux, intégrations, modèles de    │
        │  documents                                   │
        │                                              │
        │  Interdit : toute donnée d'exploitation,     │
        │  toute opération financière                  │
        │                                              │
        │  Tracé intégralement · révocable à tout      │
        │  moment par le groupe                        │
        └──────────────────────────────────────────────┘
                          │
              expiration à la date convenue
```

**Règles applicables** : [D-014](../../00-vision/journal-decisions.md#d-014--mandat-de-mise-en-service--laccompagnement-à-linstallation-est-une-habilitation-pas-une-exception).

**Différence avec l'accès support** — trois points, à ne pas confondre :

| | Mandat de mise en service | Accès support |
|---|---|---|
| Droits | Écriture, sur la configuration | Lecture seule |
| Objet | Configuration | Exploitation |
| Durée | Semaines | 24 heures |
| Accordé par | Responsable de groupe | Client, sur demande motivée de l'éditeur |

---

## P4 — Publication et adoption d'un modèle groupe

**Déclencheur** : le groupe veut harmoniser une politique, un modèle de document, une charte ou un standard de service.

```
GROUPE                                       ÉTABLISSEMENTS
  │
  │ publie un MODÈLE
  │ (politique type, modèle de document,
  │  charte de marque, standard qualité)
  ▼
┌──────────────┐
│ MODÈLE       │ ──────── proposition d'adoption ────────►  ┌─────────────┐
│ (famille B,  │                                            │ Établissement│
│  au groupe)  │                                            │ adopte       │
└──────────────┘                                            └─────────────┘
       │                                                           │
       │                                                           ▼
       │                                            ┌──────────────────────────┐
       │                                            │ OBJET APPLIQUÉ           │
       │                                            │ appartient à             │
       │                                            │ l'ÉTABLISSEMENT [GR-13]  │
       │                                            └──────────────────────────┘
       │
       │ modification du modèle
       ▼
  proposition de MISE À JOUR ──────────────────────►  chaque établissement valide
  [GR-14, D-018]                                       (ou non)
                                                             │
                                                             ▼
                                        jamais rétroactif sur les réservations
                                        déjà confirmées, sauf décision explicite
                                        et tracée de l'établissement  [GR-15]
```

**Règles applicables** : GR-12 à GR-16, [D-018](../../00-vision/journal-decisions.md#d-018--publication--adoption-avec-propagation-assistée).

**Modèle obligatoire** : le groupe peut imposer un modèle — l'établissement l'adopte sans pouvoir le modifier, mais l'objet appliqué reste sien. La limite de ce pouvoir reste à préciser (voir [README §12, Q1](README.md#12-zones-ouvertes)).

**Pourquoi ce détour plutôt qu'une application directe** : parce qu'une réservation doit pouvoir dire, des mois plus tard, sous quelles conditions exactes elle a été prise — même si le siège a changé sa politique depuis.

---

## P5 — Contrat-cadre B2B négocié au groupe

**Déclencheur** : le groupe signe un accord avec une entreprise, une agence ou un tour-opérateur, portant sur plusieurs établissements.

```
1. Le groupe négocie et enregistre le CONTRAT-CADRE      [famille B]
   └─ partenaire, conditions, commission, validité
   └─ établissements d'application
       ▼
2. Chaque établissement concerné applique les conditions
   └─ tarifs négociés, allotements, conditions de paiement
       ▼
3. L'exploitation produit des données LOCALES            [famille A]
   ├─ réservations         → établissement
   ├─ factures             → établissement
   └─ commissions dues     → établissement
       ▼
4. Le groupe CONSOLIDE la production du partenaire
   └─ nuitées, chiffre d'affaires, commissions
   └─ ventilable par établissement                        [GR-17]
```

**Le piège à éviter** : croire que le contrat et sa production sont un seul objet. Le **contrat** appartient au groupe ; les **réservations, factures et commissions** qui en découlent appartiennent chacune à leur établissement. C'est l'illustration la plus claire du [test d'appartenance](../../02-architecture/multi-tenant.md#5-le-test-dappartenance).

---

## P6 — Consolidation et comparatif inter-établissements

**Déclencheur** : consultation d'un tableau de bord groupe, ou arrêté périodique.

```
Établissement A ─┐
Établissement B ─┼──► CONSOLIDATION ──► indicateurs groupe
Établissement C ─┘    (service système,
                       sous permission
                       de périmètre groupe)
                            │
              ┌─────────────┴──────────────┐
              ▼                            ▼
      chiffre consolidé          détail par établissement
                                 toujours accessible  [GR-17]
                                            │
                                            ▼
                                  jamais de détail nominatif
                                  [GR-21, D-019]
```

**Règles applicables** : GR-17 à GR-21.

**Trois exigences de qualité, souvent oubliées et pourtant décisives :**

| Exigence | Pourquoi elle compte |
|---|---|
| **Périmètre explicite** (GR-20) | Un chiffre groupe doit dire quels établissements il inclut **et lesquels il exclut**. Un établissement en pause ou ouvert en cours d'année fausse toute comparaison silencieuse |
| **Date d'arrêté** (GR-20) | Deux consultations à deux instants donnent deux chiffres. Sans date, aucun des deux n'est opposable |
| **Devise et taux** (GR-19) | Une consolidation multi-devises sans taux ni date de taux n'est pas vérifiable |

**Comparabilité** (GR-18) : comparer un 40 chambres de bord de mer et un 200 chambres d'affaires sur le chiffre d'affaires brut n'a aucun sens. Les indicateurs par chambre disponible neutralisent la taille, pas la saisonnalité ni le positionnement. À défaut de neutralisation, le comparatif doit **signaler explicitement** qu'il n'en fait pas.

**Ce que la consolidation n'est pas** : un accès aux données d'exploitation. L'utilisateur groupe obtient le **résultat** du calcul, jamais les enregistrements ([permissions §2](../../02-architecture/permissions.md#comment-le-groupe-consolide-sans-droit-dexploitation)).

---

## P7 — Annuaire de correspondance client

**Déclencheur** : un client séjourne dans un deuxième établissement du groupe.

```
Établissement A                Établissement B
┌──────────────┐              ┌──────────────┐
│ Fiche client │              │ Fiche client │
│ (appartient  │              │ (appartient  │
│  à A)        │              │  à B)        │
└──────┬───────┘              └───────┬──────┘
       │                              │
       └──────────┬───────────────────┘
                  ▼
        ┌────────────────────────┐
        │ ANNUAIRE DE            │   au GROUPE
        │ CORRESPONDANCE         │
        │                        │
        │ "ces 2 fiches = la     │
        │  même personne"        │
        │                        │
        │ AUCUNE donnée client   │  [GR-22]
        └────────────────────────┘
                  │
                  ▼
        Vue Guest 360° construite À LA DEMANDE
        par lecture de chaque fiche dans son établissement
```

**Règles applicables** : GR-22 à GR-25, [D-009](../../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance).

**Ce que l'annuaire ne fait pas :**
- il **ne fusionne pas** les fiches — chaque établissement garde la sienne, ses préférences observées et son historique ;
- il **n'accorde aucun droit** — savoir qu'une fiche existe ailleurs ne donne pas le droit de la lire (GR-23) ;
- il **ne dépasse jamais le groupe** — aucun appariement entre groupes clients (GR-24).

**Réversibilité obligatoire** (GR-25) : un appariement erroné fusionne deux personnes distinctes dans une vue unique — erreur grave, aux conséquences RGPD immédiates. La dé-fusion doit être possible et tracée.

**Questions ouvertes** : critères d'appariement, caractère automatique ou validé, périmètre de la liste noire, périmètre des points de fidélité, propagation d'une demande de droit à l'oubli. À trancher dans les fiches M24, M25 et M26 (lot 13).

---

## P8 — Souscription et quotas, côté groupe

**Déclencheur** : approche d'un seuil, besoin d'un établissement supplémentaire, ou évolution de l'activité.

| Situation | Traitement | Règle |
|---|---|---|
| **Quota d'établissements atteint** | Demande de mise à niveau à l'éditeur. Aucune création possible avant | GR-3 |
| **Approche d'un seuil de notifications ou de stockage** | Alerte au groupe et à l'éditeur. Choix entre mise à niveau et facturation à l'usage | SA-15, SA-16 |
| **Un établissement consomme anormalement** | La consommation est **ventilable par établissement** : le groupe identifie la source | GR-28 |
| **Le groupe veut protéger les autres établissements** | Il fixe des **plafonds internes** par établissement — paramétrage groupe, pas clause du plan | GR-29 |
| **Dépassement effectif** | Aucune opération d'exploitation critique n'est bloquée. Seules les fonctions non critiques dégradent | GR-30, SA-17 |
| **Impayé** | Suspension du groupe, données intégralement conservées, réversible par le seul règlement | SA-7, SA-8 |

**Point structurel** : le quota est global au groupe ([D-016](../../00-vision/journal-decisions.md#d-016--les-quotas-de-notifications-et-de-stockage-sont-globaux-au-groupe)). Un établissement peut donc épuiser le quota commun. C'est un choix assumé, dont le garde-fou est SA-17 et le levier de pilotage GR-29.

---

## Documents liés

- [Niveau Groupe — périmètre et règles](README.md)
- [Niveau Super Admin — processus](../niveau-super-admin/processus.md)
- [Multi-tenant](../../02-architecture/multi-tenant.md) · [Permissions](../../02-architecture/permissions.md)
- [Journal des décisions](../../00-vision/journal-decisions.md)
