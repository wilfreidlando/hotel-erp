# Onboarding — prendre le projet en 45 minutes

> Pour toute personne, ou tout assistant, qui rejoint le projet.
> **Dernière mise à jour** : 8 août 2026

---

## 1. Le produit en une minute

Un ERP de gestion hôtelière vendu en abonnement, conçu pour l'Afrique et d'abord pour le **Cameroun**. Il couvre l'exploitation complète d'un hébergement : réservations, chambres, réception, restauration, facturation, achats, stocks.

Sa particularité tient en une phrase : **un hôtel ne ferme jamais, même quand le réseau et l'électricité tombent.** Les modules d'exploitation fonctionnent sans connexion.

Il n'est **pas en production**. Du code existe, produit sans gouvernance claire, et ne respecte pas le métier voulu.

---

## 2. Les trois niveaux

C'est l'ossature. Tout le reste en découle.

```
   SUPER ADMIN (l'éditeur)          vend et opère la plateforme
          │                          ne gère aucun hôtel
          ▼
   GROUPE (le siège d'un client)    fédère, consolide, compare
          │                          ne possède aucune donnée d'exploitation
          ▼
   ÉTABLISSEMENT (le tenant)        ← TOUTE l'exploitation est ici
   ◄── cloison étanche ──►           et l'isolation des données aussi
```

**Le point qui piège tout le monde** : la cloison étanche est entre **établissements**, pas entre groupes. Deux hôtels du même groupe sont aussi isolés l'un de l'autre que deux concurrents.

---

## 3. Les cinq règles à connaître par cœur

Il y en a quatorze ; celles-ci reviennent tous les jours.

| # | Règle | Ce qu'elle interdit concrètement |
|---|---|---|
| **P1** | L'établissement est le tenant | Une donnée d'exploitation sans propriétaire identifié |
| **P2** | Le groupe fédère, il ne possède pas | Ranger une réservation, un folio ou un client au niveau groupe |
| **P4** | Un droit à un niveau n'en accorde jamais un autre | « Le responsable de groupe est forcément admin de ses hôtels » |
| **P6** | Un hôtel ne ferme jamais | Un écran qui affiche une erreur quand le réseau tombe |
| **P7** | L'argent est sacré | Résoudre un conflit financier par « le dernier qui écrit gagne » |

Les quatorze : [`00-vision/principes-directeurs.md`](00-vision/principes-directeurs.md).

---

## 4. Le vocabulaire — cinq pièges

| Ne dites pas | Dites | Pourquoi |
|---|---|---|
| Tenant (pour le groupe) | **Établissement** | Le tenant est **toujours** l'établissement. Dérive n° 1 |
| Chaîne, siège | **Groupe** | Un client mono-établissement est aussi un groupe |
| Hôtel, propriété, site | **Établissement** | Le produit sert aussi résidences, auberges, resorts |
| Client (pour le client du SaaS) | **Groupe** | « Client » est réservé à la personne hébergée |
| Mode dégradé (pour l'offline) | **Mode hors-ligne** | Pour les modules concernés, le hors-ligne est **nominal** |

Le glossaire complet : [`04-glossaire.md`](04-glossaire.md).

---

## 5. Comment est organisée la documentation

```
docs/
├── README.md              ⭐ le point d'entrée, avec les parcours de lecture
├── 00-vision/             vision · 14 principes · journal des 37 décisions
├── 01-metier/
│   ├── niveau-*/          les 3 niveaux, périmètre + processus
│   ├── modules/           les 42 fiches modules
│   └── liaisons-modules.md  chaînes, carrefours, ordre de construction
├── 02-architecture/       multi-tenant · permissions · séparation · hors-ligne · conventions
├── decisions/             ADR techniques
└── operations/            docker, environnement, sauvegarde, sécurité, dépannage
```

**Une fiche module** contient toujours, dans cet ordre : objectif · niveaux concernés · règles numérotées avec leur source · données · liaisons · comportement hors-ligne · rôles · **écarts avec le code actuel** · zones ouvertes.

**La source d'une règle** est toujours indiquée : *Specs, confirmé* · *Déduit, à valider* · *Tranché* (avec renvoi au journal).

---

## 6. L'état réel du code

À savoir avant de toucher quoi que ce soit.

**Ce qui est bien construit** : Stocks · Achats · Housekeeping · Point de vente · Configuration. Certains sont même meilleurs que les specs.

**Ce qui n'existe pas** : le niveau Groupe · la gestion documentaire · la main courante · la fiche de police · les partenaires B2B · les allotements · l'overbooking · le planning du personnel · le décisionnel consolidé.

**Les cinq écarts critiques** :

1. **Le circuit de remontée hors-ligne est rompu** — les écritures locales ne partent jamais vers le serveur
2. La fiche client est **globale à toute la plateforme** — chaque hôtel voit les clients de tous les autres
3. Les lignes de facture ne sont **pas construites depuis le folio**
4. La résolution de conflit est **uniforme**, y compris sur l'argent
5. Une chambre **occupée** est considérée comme attribuable

**Le constat d'ensemble** : le produit souffre moins de modules manquants que de **raccordements manquants**. Plusieurs modules bien construits fonctionnent en vase clos — les 14 liaisons absentes sont listées dans [`01-metier/liaisons-modules.md §7`](01-metier/liaisons-modules.md#7-les-liaisons-manquantes-dans-le-code).

---

## 7. Par quoi commencer, selon votre tâche

| Tâche | Chemin |
|---|---|
| Développer un module | Fiche du module → ses liaisons → ses écarts → conventions |
| Corriger un défaut | Fiche du module, section « Écarts » — il y est probablement déjà décrit |
| Décider d'un ordre de travail | [Liaisons §6 — ordre de construction](01-metier/liaisons-modules.md#6-ordre-de-construction-déduit-des-dépendances) |
| Ajouter une donnée | [Test d'appartenance](02-architecture/multi-tenant.md#5-le-test-dappartenance) — 4 questions, la première réponse « oui » tranche |
| Comprendre une décision | [Journal des décisions](00-vision/journal-decisions.md) |

---

## 8. Les réflexes

| Situation | Réflexe |
|---|---|
| Le code contredit la documentation | **Le code a tort.** Signalez-le, ne modifiez pas la fiche |
| Une règle métier est ambiguë | **Ne tranchez pas seul.** Signalez, proposez des options, le porteur produit arbitre |
| Vous créez une donnée nouvelle | Appliquez le test d'appartenance **avant** d'écrire |
| Vous prenez une décision d'architecture | Écrivez l'ADR **avant** de coder |
| Vous êtes tenté d'une exception « juste cette fois » | C'est exactement ainsi que le cloisonnement se perd |
| Vous modifiez du code | Mettez la fiche à jour **dans le même lot** |

---

## 9. Environnement

| Quoi | Où |
|---|---|
| Stack locale complète | `docker-compose.local.yml` à la racine |
| Cibles de build et de test | `Makefile` à la racine |
| Variables d'environnement | [`operations/environment-variables.md`](operations/environment-variables.md) |
| Docker | [`operations/docker.md`](operations/docker.md) |
| Dépannage | [`operations/troubleshooting.md`](operations/troubleshooting.md) |

---

## 10. Les documents à ne pas manquer

| Document | Pourquoi |
|---|---|
| [Principes directeurs](00-vision/principes-directeurs.md) | Les 14 règles. Si vous n'en lisez qu'un, c'est celui-là |
| [Liaisons entre modules](01-metier/liaisons-modules.md) | Les six chaînes du produit, et ce qui manque pour les boucler |
| [Journal des décisions](00-vision/journal-decisions.md) | Le **pourquoi** derrière chaque règle |
| [Séparation des portails](02-architecture/separation-des-portails.md) | Où sont les frontières, et les cinq façons de les perdre |
