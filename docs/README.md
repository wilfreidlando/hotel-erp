# Documentation de référence — Hotel ERP

> **Cette documentation est le cadre obligatoire de tout développement sur ce produit.**
> Elle prime sur le code existant et sur les cahiers des charges d'origine ([D-001](00-vision/journal-decisions.md#d-001--la-documentation-docs-devient-la-référence-obligatoire-au-dessus-du-code-et-des-specs)).

**Dernière mise à jour** : 9 août 2026 · **État** : complète — 42 fiches modules, 3 niveaux, 6 documents d'architecture

---

## Par où commencer

Selon ce que vous venez faire.

| Vous voulez… | Lisez, dans cet ordre |
|---|---|
| **Comprendre le produit** en 30 minutes | [Vision produit](00-vision/vision-produit.md) → [Principes directeurs](00-vision/principes-directeurs.md) → [Glossaire](04-glossaire.md) |
| **Développer** un module | [Cadre de développement](03-developpement/) → la [fiche du module](01-metier/modules/) → [Liaisons](01-metier/liaisons-modules.md) |
| **Créer un écran** | [Cadrage UI/UX](03-developpement/ui-ux.md) → [Structure cible](03-developpement/structure-cible.md) |
| **Savoir où poser un changement** | ⭐ [Routing des tâches](03-developpement/task-routing.md) — chaque type de tâche → endroit précis |
| **Déclarer un travail terminé** | [Définition de terminé](03-developpement/definition-of-done.md) |
| **Savoir où on en est et quoi faire** | ⭐ [Plan d'exécution](05-execution/plan.md) — **la source de vérité de l'avancement** |
| **Décider par quoi commencer** | [Plan d'exécution](05-execution/plan.md), puis [Liaisons §6](01-metier/liaisons-modules.md#6-ordre-de-construction-déduit-des-dépendances) |
| **Comprendre le modèle de données** | [Multi-tenant](02-architecture/multi-tenant.md) → [Permissions](02-architecture/permissions.md) |
| **Savoir pourquoi une règle est ce qu'elle est** | [Journal des décisions](00-vision/journal-decisions.md) |
| **Travailler sur le hors-ligne** | [Stratégie hors-ligne](02-architecture/offline-powersync.md) |

**Si vous ne lisez qu'un seul document** : [les principes directeurs](00-vision/principes-directeurs.md). Quatorze règles non négociables, chacune formulée avec ce qu'elle interdit concrètement.

---

## Structure

```
docs/
├── 00-vision/            Vision, principes non négociables, journal des décisions
├── 01-metier/
│   ├── niveau-super-admin/    Niveau 1 — l'éditeur de la plateforme
│   ├── niveau-groupe/         Niveau 2 — le siège d'un client
│   ├── niveau-etablissement/  Niveau 3 — le tenant, là où se produit l'exploitation
│   ├── modules/               Les 42 fiches modules
│   └── liaisons-modules.md    Chaînes, carrefours, ordre de construction, liaisons manquantes
├── 02-architecture/      Multi-tenant · Permissions · Séparation · Hors-ligne · Conventions
├── 03-developpement/     Structure cible · Cadrage UI/UX · Définition de terminé
├── 05-execution/         Plan d'exécution et avancement · vérifications automatiques
├── decisions/            ADR — décisions d'architecture technique
├── operations/           Docker, environnement, sauvegarde, sécurité, dépannage
└── 04-glossaire.md       Vocabulaire figé

specs/                    Les 3 cahiers des charges d'origine — intention, pas vérité
```

---

## Le modèle en trois phrases

1. **L'établissement est le tenant.** L'isolation des données se fait à ce niveau, et à aucun autre. Deux établissements d'un même groupe sont aussi cloisonnés que deux concurrents.
2. **Le groupe fédère, il ne possède pas.** Ce qu'il affiche est toujours une consolidation de données appartenant à ses établissements, traçable jusqu'à leur origine.
3. **L'éditeur vend un service, il n'exploite pas d'hôtel.** Son accès aux données d'exploitation est limité à un support motivé, borné, tracé et visible du client.

---

## Les documents fondateurs

| Document | Ce qu'il fixe |
|---|---|
| [Vision produit](00-vision/vision-produit.md) | Positionnement, marché cible, périmètre des 42 modules, hors-scope |
| [Principes directeurs](00-vision/principes-directeurs.md) | **14 règles non négociables** et ce qu'elles interdisent |
| [Journal des décisions](00-vision/journal-decisions.md) | **42 arbitrages** tracés chronologiquement, avec leur raisonnement |
| [Glossaire](04-glossaire.md) | Vocabulaire figé, correspondance code, termes bannis |

## Les trois niveaux

| Niveau | Document | Ce qu'il pilote |
|---|---|---|
| **1 — Super Admin** | [README](01-metier/niveau-super-admin/README.md) · [processus](01-metier/niveau-super-admin/processus.md) | La plateforme : groupes, offres, souscriptions, support |
| **2 — Groupe** | [README](01-metier/niveau-groupe/README.md) · [processus](01-metier/niveau-groupe/processus.md) | La consolidation, la souscription, les modèles publiés |
| **3 — Établissement** | [README](01-metier/niveau-etablissement/README.md) · [processus](01-metier/niveau-etablissement/processus.md) | **Toute l'exploitation** |

## L'architecture

| Document | Ce qu'il répond |
|---|---|
| [Multi-tenant](02-architecture/multi-tenant.md) | À qui appartient chaque donnée, et qui a le droit de la voir |
| [Permissions](02-architecture/permissions.md) | Qui a le droit de faire quoi, et où |
| [Séparation des portails](02-architecture/separation-des-portails.md) | Où sont les frontières structurelles entre les trois niveaux |
| [Hors-ligne](02-architecture/offline-powersync.md) | Quels modules fonctionnent sans réseau, pourquoi, et avec quelle stratégie de conflit |
| [Conventions](02-architecture/conventions.md) | Comment on travaille à l'intérieur des frontières |

## Le développement

| Document | Ce qu'il fixe |
|---|---|
| [Cadre de travail](03-developpement/README.md) | Le déroulé d'un travail, les quatre oublis systématiques, par quoi commencer |
| [Structure cible](03-developpement/structure-cible.md) | Quatre surfaces, un socle, où sont les frontières dans le code |
| [Routing des tâches](03-developpement/task-routing.md) | Pour chaque type de tâche, l'endroit précis du dépôt à modifier |
| [Cadrage UI/UX](03-developpement/ui-ux.md) | Deux échelles, six états obligatoires, l'indicateur de synchronisation |
| [Définition de terminé](03-developpement/definition-of-done.md) | Ce qu'il faut vérifier **avant** de dire « c'est fait » |

## L'exécution

| Document | Ce qu'il porte |
|---|---|
| ⭐ [Plan d'exécution](05-execution/plan.md) | **15 chantiers ordonnés, et l'état de chacun.** Plan et avancement dans un seul fichier, volontairement |
| [Vérifications automatiques](05-execution/verifications-automatiques.md) | Les 39 contrôles qui doivent bloquer mécaniquement — contenu du chantier 0 |
| [Audit groupe — 9 août 2026](05-execution/audit-group-backend-2026-08-09.md) | Constat d'écart sur les API groupe avant la Vague A.2 — 11 findings, 2 critiques, fond du chantier 7 |
| [Audit routes API — 9 août 2026](05-execution/audit-api-routes-duplications-2026-08-09.md) | Duplications silencieuses entre `api.php` et les surfaces splittées (C-1, E-1, E-2) — fond de S-É8 |
| [Audit middleware — 9 août 2026](05-execution/audit-api-middleware-2026-08-09.md) | 18 blocs × ~160 routes dans `api.php` exposées sans `ScopeToCurrentEstablishment` — fond de S-É8 lot 2 |
| [ADR-0033 — Stratégie Global Scopes](decisions/0033-tenant-global-scopes.md) | Deuxième barrière d'isolation au niveau modèle : `TenantContext` + traits `BelongsToEstablishment` / `BelongsToGroup` / `HasLamportClock` |

Le dossier `.claude/` porte le cadre pour les sessions assistées : instructions, règles à portée de fichiers, et six procédures invocables (`/module`, `/ecran`, `/adr`, `/conformite`, `/frontend-design`, `/webapp-testing`).

## Le métier

- **[Les 42 fiches modules](01-metier/modules/)** — objectif, règles numérotées, données, liaisons, hors-ligne, rôles, écarts avec le code
- **[Cartographie des liaisons](01-metier/liaisons-modules.md)** — les six chaînes, les carrefours, l'ordre de construction, **les 15 liaisons manquantes**
- **[Mise en service de la base de données et seeders](01-metier/setup-and-seeds.md)** — `migrate:fresh --seed` en une commande, 3 users canoniques, permissions effectives vérifiées

---

## Ce que cette documentation dit de l'état du code

Chaque fiche module comporte une section **« Écarts avec le code actuel »**, établie **après inspection du code**. Trois constats d'ensemble :

**1. Le produit souffre moins de modules manquants que de raccordements manquants.** Plusieurs modules bien construits — Stocks, Achats, Housekeeping, Point de vente — fonctionnent en vase clos. Raccorder coûte moins cher que construire.

**2. Le niveau Groupe n'existe pas.** Ni portail, ni périmètre d'habilitation, ni rôle attribuable. C'est l'écart bloquant du produit, et il se manifeste jusque dans le parcours d'inscription.

**3. Cinq écarts critiques** conditionnent la mise en production :

| Écart | Conséquence |
|---|---|
| **Le circuit de remontée hors-ligne est rompu** — la fonction de transmission est vide | Une consommation imputée pendant une coupure **reste sur la tablette et n'est jamais facturée** |
| La fiche client est **globale à la plateforme** | Chaque hôtel voit les clients de tous les autres, concurrents compris |
| Les lignes de facture ne viennent **pas du folio** | L'égalité entre le folio et ses factures ne peut pas être garantie |
| La résolution de conflit est **uniforme**, y compris sur l'argent | Risque de doublon ou d'écrasement financier |
| Une chambre **occupée** est jugée attribuable | Risque de double attribution |

**Audits ciblés disponibles** :
- [Audit global — 25 août 2026](01-metier/audit-global-2026-08-25.md) — **document de prise en main** : 42 modules, 30 chantiers, 5 priorités pour la prochaine session
- [Audit session / robustesse / UX — 26 août 2026](01-metier/audit-session-2026-08-26.md) — backend session + middlewares + front + UX post-login, **3 critiques + 6 hauts à fermer avant signature client**
- [Audit F&B / Service — 25 août 2026](01-metier/audit-ux-fb-service-2026-08-25.md) — POS, Room Service, Minibar, Conference, M-services-config, modules supprimés/divisés
- [Audit configuration / tarification / mise en service — 25 août 2026](01-metier/audit-configuration-tarification-mise-service-2026-08-25.md) — P1 niveau Établissement, M1, M6, M8, M12 (B2B)
- [Pré-audit heures de nuitées — 25 août 2026](01-metier/pre-audit-heures-nuitees-2026-08-25.md) — archivé, supplanté par D-083

---

## Règles d'usage de cette documentation

| # | Règle |
|---|---|
| **1** | Un écart entre le code et une fiche est **un défaut du code**, pas une mise à jour de la fiche |
| **2** | Une règle métier ne s'introduit pas par déduction. On signale, on propose, le porteur produit arbitre |
| **3** | Une fiche se met à jour **dans le même lot** que le code qu'elle décrit |
| **4** | Toute décision d'architecture s'écrit **avant** de se coder, en ADR |
| **5** | Toute décision de cadrage s'inscrit au journal. On ne réécrit jamais une entrée, on la supersède |

---

## Ce qui n'est pas engagé au périmètre actuel

Sept modules sur 42, tous documentés au même niveau d'exigence — un module différé est un module dont on connaît la place.

| Module | Statut |
|---|---|
| M11 Booking Engine · M38 Marketing | ⏸ Implémentation différée |
| M29 Self-service client · M37 RSE · M42 IA | ⏹ Hors périmètre |
| M35 RH · M36 Sécurité physique | ✂ Périmètre réduit |

Détail et conditions de reprise : [D-037](00-vision/journal-decisions.md#d-037--périmètre-des-modules-transverses--trois-réductions-deux-reports-une-priorité), [D-028](00-vision/journal-decisions.md#d-028--le-booking-engine-m11-est-documenté-mais-son-implémentation-est-différée), [D-029](00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système).
