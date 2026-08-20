# Séparation structurelle des trois niveaux

> **Statut** : lot 3bis — soumis à validation
> **Dernière mise à jour** : 20 août 2026 (resynchronisation S-É1 à S-É3 avec l'état réel du Chantier 7, ajout S-É6)
> **Fonde** : [P5](../00-vision/principes-directeurs.md#p5--trois-portails-trois-périmètres-cloisonnés), [P14](../00-vision/principes-directeurs.md#p14--la-séparation-des-trois-niveaux-est-structurelle-pas-seulement-conceptuelle)
> **Décision** : [D-013](../00-vision/journal-decisions.md#d-013--les-trois-niveaux-sont-structurellement-séparés-dans-le-code)
> **Prérequis de lecture** : [multi-tenant.md](multi-tenant.md), [permissions.md](permissions.md)

---

## 1. Pourquoi ce document existe

Le cloisonnement des trois niveaux est une règle métier depuis le lot 1. Le code actuel ne la respecte pas, et la façon dont il ne la respecte pas est instructive :

- l'unique écran de consolidation groupe est **greffé dans le portail établissement** et désactive l'isolation pour fonctionner ;
- l'accès de l'éditeur est un **mécanisme transversal** appliqué à toutes les routes d'exploitation, pas une porte identifiée ;
- l'administration du groupe est **enfermée dans le portail éditeur**, ce qui rend le niveau groupe inexistant pour son propre responsable.

Aucun de ces trois cas n'est le résultat d'une décision. Ce sont trois raccourcis, pris séparément, chacun raisonnable isolément.

> **Une règle de cloisonnement qui ne s'appuie sur aucune frontière structurelle finit toujours par être contournée « juste cette fois ».**

Ce document transforme la règle métier en **frontière vérifiable**.

---

## 2. Le principe : trois parties, un socle partagé

```
   ┌──────────────┐   ┌──────────────┐   ┌──────────────────────────┐
   │  PLATEFORME  │   │    GROUPE    │   │      ÉTABLISSEMENT       │
   │              │   │              │   │  ┌────────┐ ┌─────────┐  │
   │              │   │              │   │  │ back-  │ │terminal │  │
   │              │   │              │   │  │ office │ │offline  │  │
   └──────────────┘   └──────────────┘   │  └────────┘ └─────────┘  │
          │                  │           └──────────────────────────┘
          │                  │                        │
          └──────────────────┴────────────────────────┘
                             │
              ┌──────────────▼───────────────┐
              │      SOCLE PARTAGÉ           │
              │  Design system · Transport   │
              │  Types du domaine · Outils   │
              │  Authentification · Audit    │
              └──────────────────────────────┘
```

**Trois parties de premier niveau**, chacune avec sa propre porte d'entrée, sa propre navigation, son propre contexte de session, son propre périmètre d'autorisation.

**Un socle partagé** qui ne connaît aucun des trois niveaux : il ne contient ni règle métier de niveau, ni écran, ni décision d'autorisation.

L'établissement se subdivise en deux modes d'usage — back-office en ligne et terminal hors-ligne — qui partagent le même périmètre d'autorisation et les mêmes règles métier, mais pas le même mode d'accès aux données. Cette subdivision est **interne à l'établissement** : ce n'est pas un quatrième niveau.

---

## 3. Ce qui est séparé — obligatoire

| Élément | Règle |
|---|---|
| **Porte d'entrée** | Chaque niveau a sa propre surface d'accès, identifiable dès l'adresse. On sait à quel niveau on s'adresse avant même d'être authentifié. |
| **Contrôle d'accès** | Chaque niveau a sa propre chaîne de vérification, qui établit le périmètre avant toute autre chose. Une requête de niveau groupe n'emprunte jamais la chaîne de l'établissement. |
| **Navigation et enveloppe visuelle** | Chaque niveau a sa propre enveloppe : navigation, en-tête, sélecteur de contexte. Elles ne sont pas conditionnelles l'une de l'autre. |
| **Contexte de session** | Le contexte de travail d'un niveau ne se mélange pas à celui d'un autre. Un utilisateur qui détient des habilitations à deux niveaux **choisit explicitement** dans lequel il travaille. |
| **Écrans** | Un écran appartient à un niveau et un seul. |
| **Règles d'autorisation** | Les décisions d'autorisation d'un niveau sont écrites dans la partie de ce niveau. |
| **Documentation** | Une fiche module indique son ou ses niveaux. Un module servant deux niveaux décrit **deux comportements distincts**, pas un comportement paramétré. |

---

## 4. Ce qui est partageable — délibérément

Le partage n'est pas interdit : il est **encadré**. Un élément n'est partagé que s'il satisfait les trois critères suivants, tous les trois.

| # | Critère |
|---|---|
| **S1** | Il représente **le même concept** dans les trois niveaux, pas trois concepts qui se ressemblent. |
| **S2** | Il **ne connaît aucun niveau** : aucune condition, aucun paramètre, aucun nom de niveau à l'intérieur. |
| **S3** | Il ne prend **aucune décision d'autorisation** et n'applique **aucune règle de cloisonnement**. |

**Partageable, typiquement :**

- le système de design : composants visuels, typographie, couleurs, mise en page ;
- le transport technique vers les services : sérialisation, gestion des erreurs, nouvelles tentatives ;
- les types du domaine décrivant les mêmes objets métier ;
- l'outillage : dates, montants, devises, formats, traduction ;
- le mécanisme d'authentification : établir *qui* est l'utilisateur (mais **jamais** *ce qu'il a le droit de faire*) ;
- le mécanisme de journal d'audit.

**Non partageable, même si la tentation est forte :**

| Élément | Pourquoi |
|---|---|
| Un tableau de bord « qui s'adapte au niveau » | Trois besoins différents avec une apparence commune. La ressemblance est visuelle, pas conceptuelle — échoue à S1. |
| Une liste d'établissements | Celle de l'éditeur, celle du groupe et celle d'un utilisateur multi-sites n'ont ni le même périmètre, ni les mêmes colonnes, ni les mêmes actions — échoue à S1 et S3. |
| Une enveloppe visuelle paramétrée par le niveau | Échoue à S2 par construction. |
| Un mécanisme d'autorisation transversal avec exceptions par niveau | Échoue à S3. C'est exactement la forme du contournement actuel. |
| Un écran de configuration « groupe ou établissement selon le contexte » | Deux objets distincts : un modèle publié par le groupe, une configuration appliquée dans l'établissement ([multi-tenant §8](multi-tenant.md#8-ce-qui-descend-du-groupe-vers-létablissement)). |

---

## 5. Les cinq interdits

Formulés en négatif parce que ce sont les cinq formes concrètes que prend la perte du cloisonnement.

| # | Interdit | Ce que ça produit si on l'accepte |
|---|---|---|
| **X1** | **Un écran ou un service qui change de comportement selon le niveau de son appelant.** | La frontière disparaît dans une condition. Personne ne sait plus quel niveau fait quoi. |
| **X2** | **Un mécanisme transversal qui neutralise le cloisonnement pour un niveau.** | Le cloisonnement devient une convention. Le premier cas particulier en appelle un deuxième. |
| **X3** | **Greffer une fonctionnalité d'un niveau dans la partie d'un autre.** | Le niveau greffé n'existe jamais vraiment, et son portail ne se construit jamais. |
| **X4** | **Faire dépendre une partie d'une autre.** | Les trois parties deviennent une seule, avec trois portes. |
| **X5** | **Partager un élément qui échoue à S1, S2 ou S3.** | Le partage devient le vecteur du couplage qu'on voulait éviter. |

**Sur X4, la seule direction autorisée** : les trois parties dépendent du socle partagé. Le socle ne dépend de rien. Aucune partie ne dépend d'une autre partie — jamais, dans aucun sens.

---

## 6. Le cas de l'accès support

L'accès support de l'éditeur ([permissions §8](permissions.md#8-laccès-support-de-léditeur)) est le seul franchissement de frontière du système. Il ne doit **pas** être implémenté comme une exception dans la partie établissement, ni comme un mécanisme transversal — ce serait X2.

**Il est traité comme ce qu'il est : une habilitation temporaire.** L'intervenant plateforme qui exerce un accès support détient, pendant sa durée de validité, une habilitation en lecture sur l'établissement concerné. Il entre donc par la porte de l'établissement, avec un périmètre légitime, sous sa propre identité.

Conséquence structurelle : **aucun code particulier n'est nécessaire dans la partie établissement pour l'accès support.** La partie plateforme gère la demande, l'accord du client, l'octroi et l'expiration. La partie établissement ne voit qu'une habilitation de plus, temporaire et en lecture seule, comme n'importe quelle autre.

C'est le test qui valide le modèle : **si le franchissement de frontière le plus sensible du système ne nécessite aucune exception, c'est que les frontières sont au bon endroit.**

---

## 7. Comment on vérifie

Une frontière qui n'est pas vérifiée mécaniquement redevient une intention en quelques semaines.

| # | Vérification | Ce qu'elle détecte |
|---|---|---|
| **V1** | Aucune partie ne référence une autre partie | X4 |
| **V2** | Le socle partagé ne contient aucune mention d'un nom de niveau | S2, X5 |
| **V3** | Aucun élément partagé ne prend de décision d'autorisation | S3, X5 |
| **V4** | Chaque écran est atteignable depuis exactement une enveloppe de niveau | X1, X3 |
| **V5** | Chaque service est rattaché à exactement un périmètre d'autorisation | X1, X2 |
| **V6** | Aucun mécanisme ne neutralise le cloisonnement, y compris pour l'éditeur | X2 |
| **V7** | Un utilisateur habilité à deux niveaux travaille dans un contexte à la fois, et le sait | Contexte de session, [permissions A18](permissions.md#9-consultation-inter-établissements) |

Ces vérifications sont exécutables automatiquement et doivent l'être, en continu. Le moment d'implémentation relève de la mission de développement.

---

## 8. Écarts identifiés avec le code actuel

Constatés le 8 août 2026, en lecture seule — statuts S-É1 à S-É3 resynchronisés le 20 août 2026 avec l'avancement réel du Chantier 7 (`plan.md`), S-É6 ajouté le même jour par un audit de fondation indépendant.

| # | Écart constaté | Interdit violé | Gravité |
|---|---|---|---|
| **S-É1** | Le seul écran de consolidation groupe est **greffé dans le portail établissement** et **désactive l'isolation** pour fonctionner. | X3 + X2 | ✅ **Fermé (9 août 2026)** — surface Next.js `(group)` dédiée créée (`app/(group)/{layout,dashboard/page}.tsx`, shell `group-shell.tsx`/`group-sidebar.tsx`), l'ancienne page greffée `app/dashboard/chain/page.tsx` supprimée, `EstablishmentSwitcher` redirige vers `/group/dashboard`. Preuve : `docs/05-execution/plan.md` § Chantier 7 |
| **S-É2** | L'accès de l'éditeur est un **mécanisme transversal** appliqué à l'ensemble des routes d'exploitation, et non une habilitation. | X2 | ✅ **Fermé (11 août 2026, [D-045](../00-vision/journal-decisions.md#d-045))** — le bypass `is_platform_admin` a été retiré (`ScopeToCurrentEstablishment.php`), ainsi que les permissions `PLATFORM_GROUP_IMPERSONATE` et de grant/revoke d'accès support (`Permission.php`). Confirmé par audit de fondation le 20 août 2026 — `docs/01-metier/niveau-super-admin/README.md` marque déjà SA-É3/SA-É4 « Résolu » |
| **S-É3** | L'administration du groupe est **réservée au portail éditeur** : le responsable de groupe n'a aucun accès à son propre niveau. | X3 | ✅ **Fermé, côté écran désormais vérifié (20 août 2026)** — 6 écrans du portail groupe existent et sont fonctionnels (dashboard, établissements, marques, membres, souscription, notifications) ; 7 restent absents (décisionnel, contrats-cadres, RH, directeurs) — c'est un écart de **complétude**, pas de cloisonnement. Voir `docs/01-metier/niveau-groupe/README.md#GR-É10` |
| **S-É4** | Les deux modes de l'établissement (back-office et terminal) existent bien comme parties distinctes — **c'est la seule frontière correctement posée aujourd'hui**. | — | Conforme |
| **S-É5** | Le socle partagé mélange des éléments réellement communs (composants visuels, types, outillage) et des éléments qui décident du cloisonnement (choix du mode d'accès aux données selon le contexte). | S3, X5 | **Moyenne** |
| **S-É6** | **Nouveau (20 août 2026)** — la garde de routage `middleware.ts` (ADR-0034) ne bloque que les entrées vers `/platform/*` et `/group/*` ; rien ne bloque, dans l'autre sens, une session groupe pure sur les routes d'exploitation établissement (back-office, terminal). Le tableau de bord groupe y conduit activement (bouton « Ouvrir » → `router.push("/dashboard")`). | X2 (mécanisme transversal de facto, dans le sens inverse de S-É2) | ✅ **Fermé (20 août 2026, Chantier 19)** — la garde `middleware.ts` est désormais symétrique : bloque les routes d'exploitation établissement (back-office + terminal) lorsque le claim `eid` du cookie de routage est absent. Le claim `eid` est posé à la connexion (`app/api/session/route.ts`, revérifié côté backend) **et** à chaque `setEstablishment()` côté front (`apps/app/src/application/session/session-provider.tsx`) — ce dernier attend la pose effective avant `router.push`, fermant la course asynchrone. Redirection vers `/group/dashboard?denied=establishment-required` : la page reconnaît le paramètre et affiche un encart explicite, pas un blocage brutal. Symétrie exacte avec les gardes `/platform/*` (claim `pa`) et `/group/*` (claim `gid`) déjà en place. Voir M4-É13 pour la fiche côté permissions et GR-É13 pour la fiche côté groupe. |

---

## 9. Ce que ce document ne dit pas

Il définit **où sont les frontières et ce qui les traverse**. Il ne prescrit ni arborescence de dossiers, ni découpage en dépôts, ni nommage de fichiers, ni technologie. Ces choix relèvent de [`conventions.md`](conventions.md) et de la mission de développement, et doivent respecter les frontières définies ici — plusieurs organisations concrètes le permettent.

---

## Documents liés

- [Modèle multi-tenant](multi-tenant.md)
- [Rôles et permissions](permissions.md)
- [Conventions et gouvernance](conventions.md) *(lot 18)*
- [Principes directeurs](../00-vision/principes-directeurs.md)
