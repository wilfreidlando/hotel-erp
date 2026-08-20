# AGENTS.md

ERP SaaS de gestion hôtelière, multi-tenant et hors-ligne d'abord.
Marché cible : l'Afrique, et le **Cameroun** comme premier pays d'exploitation.

---

## ⛔ À lire avant toute chose

> **La référence obligatoire de ce projet est [`docs/`](./docs/).**
> Elle prime sur le code existant et sur les cahiers des charges d'origine.

**Un écart entre le code et la documentation est un défaut du code, jamais une mise à jour de la documentation.**

Le code de ce dépôt a été produit sans gouvernance claire, par plusieurs intervenants, et **ne respecte pas le métier voulu**. Il se lit pour comprendre le comportement actuel — **jamais** pour en déduire une règle métier.

### Ordre de lecture minimal

| # | Document | Temps |
|---|---|---|
| 1 | [`docs/README.md`](./docs/README.md) — point d'entrée et navigation | 5 min |
| 2 | [`docs/00-vision/principes-directeurs.md`](./docs/00-vision/principes-directeurs.md) — **14 règles non négociables** | 15 min |
| 3 | [`docs/04-glossaire.md`](./docs/04-glossaire.md) — vocabulaire figé | 10 min |
| 4 | [`docs/02-architecture/conventions.md`](./docs/02-architecture/conventions.md) — comment on travaille | 10 min |
| 5 | La [fiche du module](./docs/01-metier/modules/) sur lequel vous intervenez | 10 min |

---

## Le modèle, en trois phrases

1. **L'établissement est le tenant.** L'isolation des données se fait à ce niveau et à aucun autre. Deux établissements d'un même groupe sont aussi cloisonnés que deux concurrents.
2. **Le groupe fédère, il ne possède pas.** Ce qu'il affiche est une consolidation de données appartenant à ses établissements, traçable jusqu'à leur origine.
3. **L'éditeur vend un service, il n'exploite pas d'hôtel.** Son accès à l'exploitation est limité à un support motivé, borné dans le temps, tracé et visible du client.

**Trois niveaux d'autorité** : Super Admin (éditeur) · Groupe (siège d'un client) · Établissement (le tenant). Ils sont **structurellement séparés** dans le code — voir [`separation-des-portails.md`](./docs/02-architecture/separation-des-portails.md).

---

## Stack et organisation du dépôt

| Composant | Emplacement | Stack |
|---|---|---|
| **API** | [`hotel-erp-api/`](./hotel-erp-api/) | Laravel 12 · PHP 8.3 · PostgreSQL 16 · Redis 7 · Laravel Reverb · Pest 3 · PHPStan · Pint |
| **Web** | [`hotel-erp-web/`](./hotel-erp-web/) | Next.js 16 · Node 20 · TypeScript · vitest · **monorepo npm** `apps/*` + `packages/*` |
| **Spécifications d'origine** | [`specs/`](./specs/) | **Lecture seule** — un hook bloque toute écriture et demande confirmation |

**Le web est un monorepo** : l'app Next.js est dans `apps/app/` ; le code partagé vit dans `packages/{api-client, auth, config, domain-types, offline, powersync-schema, query, repositories, state, utils}`. `npm` workspaces, pas pnpm/yarn (un `pnpm-lock.yaml` historique traîne — utiliser `package-lock.json`).

**Conventions de nommage conteneurs Docker** (ADR-0047, 18 août 2026) : `hotel-erp-local-*` en dev local uniquement (`hotel-erp-local-api`, `hotel-erp-local-postgres`, etc. — `container_name:` fixe, sûr car un poste développeur n'héberge jamais deux environnements en parallèle). En dev/staging/prod, aucun nom codé en dur : les services portent des noms stables (`api-fpm`, `postgres`, `web`...) et c'est le nom de **projet** Compose (`-p hotel-erp-<env>`) qui les distingue. L'ancien préfixe `cpf_*` (« ComPte Facturation », copié tel quel d'un autre projet sans être adapté) a été retiré partout.

**`CLAUDE.md`** contient les règles de session (avant d'écrire du code, avant de déclarer terminé, garde-fous automatiques). Il s'applique quand l'agent est Claude — `AGENTS.md` est sa contrepartie agent-agnostique. Les deux se lisent.

---

## Les interdits qui reviennent le plus

Ces quatre raccourcis paraissent raisonnables et détruisent le modèle. Les reconnaître immédiatement :

| Raccourci | Pourquoi c'est faux |
|---|---|
| « On crée un établissement siège pour ranger les données transverses » | Le groupe ne possède **aucune** donnée d'exploitation |
| « Le responsable de groupe est admin de ses hôtels, c'est plus simple » | Un rôle groupe n'accorde **jamais** de droit d'exploitation |
| « On met un drapeau qui laisse passer le support » | L'accès éditeur est une **habilitation temporaire**, pas un contournement |
| « On emploie *tenant* pour le groupe » | **Tenant = établissement**, toujours. C'est la dérive n° 1 |

---

## Ce que le marché cible impose

| Contrainte | Conséquence non négociable |
|---|---|
| Coupures de réseau et d'électricité fréquentes | Le hors-ligne est une **condition d'exploitation**, pas un confort |
| **Le franc CFA n'a pas de sous-unité** | Le nombre de décimales est une **propriété de la devise**, jamais une constante. Arrondi au **multiple de 25** sur le total à payer, avec ligne d'arrondi explicite |
| Le **Mobile Money** domine | Encaissement **asynchrone**. **L'empreinte bancaire préalable n'existe pas** — la garantie admet dépôt, pré-paiement et caution |
| Cameroun **officiellement bilingue** | Français / anglais est une exigence de **conformité** |
| Pas d'agrégateur de paiement | On pose l'**abstraction**, on n'engage aucun connecteur |

**Aucun taux ni obligation fiscale n'est consigné dans cette documentation** : ils doivent être établis par un fiscaliste et un juriste camerounais avant mise en production.

---

## Périmètre actuel

**Le client hébergé ne se connecte pas au système.** Le produit est un **outil de personnel**. Les communications sortantes vers le client — confirmation, rappel, facture, enquête par lien — restent en place.

Sept modules sur 42 ne sont pas engagés : M11 et M38 différés · M29, M37 et M42 hors périmètre · M35 et M36 réduits. Tous restent documentés. Voir [`docs/README.md`](./docs/README.md#ce-qui-nest-pas-engagé-au-périmètre-actuel).

---

## État du code — ce qu'il faut savoir avant de toucher quoi que ce soit

Établi après inspection module par module. Détail dans chaque fiche, section « Écarts avec le code actuel ».

### Cinq écarts critiques

| Écart | Conséquence |
|---|---|
| **Le circuit de remontée hors-ligne est rompu** — la fonction de transmission au serveur est **vide**, et quatre domaines sur six écrivent en local sans destination | Une consommation imputée pendant une coupure **reste sur la tablette et n'est jamais facturée**. Perte de revenu silencieuse |
| La **fiche client est globale à la plateforme** — sans rattachement ni isolation | Chaque hôtel voit les clients de tous les autres, concurrents compris. La liste noire aussi |
| Les **lignes de facture ne viennent pas du folio** | L'égalité entre le folio et ses factures ventilées ne peut pas être garantie |
| La **résolution de conflit est uniforme** — dernier écrivain gagne, y compris sur l'argent | Risque de doublon ou d'écrasement financier |
| Une **chambre occupée est jugée attribuable** | Risque de double attribution d'une chambre habitée |

### Un écart bloquant

**Le niveau Groupe n'existe pas** : ni portail, ni périmètre d'habilitation, ni rôle attribuable. Une habilitation exige obligatoirement un établissement — au point que le parcours d'inscription est contraint de **simuler** le niveau groupe.

### Le constat d'ensemble

> **Le produit souffre moins de modules manquants que de raccordements manquants.**

Plusieurs modules bien construits — **Stocks**, **Achats**, **Housekeeping**, **Point de vente** — fonctionnent en vase clos. Les 15 liaisons absentes sont listées dans [`liaisons-modules.md §7`](./docs/01-metier/liaisons-modules.md#7-les-liaisons-manquantes-dans-le-code).

### Ce qui est exemplaire et doit servir de modèle

**Le module Stocks** applique seul un principe que tous devraient suivre : *ne jamais écrire un solde, écrire des faits et calculer le solde*. Conséquence : aucun solde négatif possible, aucune résolution de conflit nécessaire, historique complet par construction. **C'est le modèle à reprendre partout où une ressource partagée est consommée** — chambres, créneaux, points de fidélité.

---

## Règles de travail

| # | Règle |
|---|---|
| **1** | La documentation prime. Un écart est un défaut du code |
| **2** | Une règle métier ne s'introduit pas par déduction. On signale l'ambiguïté, on propose des options, **le porteur produit arbitre** |
| **3** | Une fiche module se met à jour **dans le même lot** que le code qu'elle décrit |
| **4** | Toute décision d'architecture s'écrit **avant** de se coder, en ADR dans [`docs/decisions/`](./docs/decisions/) — nouvelles à partir de 0031 |
| **5** | Toute décision de cadrage s'inscrit au [journal](./docs/00-vision/journal-decisions.md). On ne réécrit jamais une entrée, on la supersède |
| **6** | Une règle métier vit dans une unité **testable sans interface et sans réseau**. Jamais dans un contrôleur, jamais dans un écran |
| **7** | Le vocabulaire du [glossaire](./docs/04-glossaire.md) fait loi, y compris dans le code |

---

## Ce qu'il ne faut jamais faire

- Introduire une condition portant sur l'identité d'un établissement, d'un groupe ou d'une marque
- Coder en dur une règle qui varie d'un hôtel à l'autre — horaire, taux, délai, seuil
- Créer un mécanisme transversal qui neutralise le cloisonnement
- Faire dépendre une opération d'exploitation d'un appel synchrone au groupe ou à la plateforme
- Résoudre un conflit par écrasement sur une donnée financière
- Faire agir un intervenant plateforme sous l'identité d'un utilisateur client
- Écrire un solde plutôt que d'écrire un fait
- **Ouvrir l'écriture locale d'un domaine avant que son circuit de remontée existe et soit prouvé**

---

## Commandes utiles

Toutes les cibles `make` attendent `ENV=local|dev|staging|prod` (défaut : `prod`) — voir section *Stack* pour la convention de nommage des conteneurs.

```bash
# Cycle de vie (un seul compose à invoquer pour dev local)
make local-up           # démarre toute la stack (api + web + infra)
make local-down
make local-build        # rebuild images
make local-logs

# Laravel, dans le conteneur
make artisan CMD="route:list" ENV=local
make migrate ENV=local
make tinker ENV=local
make shell ENV=local
make db-backup ENV=local

# Tests / qualité API — ordre obligatoire : lint → stan → test
cd hotel-erp-api
vendor/bin/pint --test                       # formatage (Pint)
vendor/bin/phpstan analyse --memory-limit=512M
php artisan test --compact                   # Pest
php artisan test --filter=<Pattern>           # un test
composer stan:baseline                        # uniquement pour figer un écart

# Tests / qualité Web — ordre : typecheck → test
cd hotel-erp-web
npm run typecheck                             # tsc --noEmit sur apps/app
npm run typecheck:all                         # apps + tous les packages
npm run test:arch                             # vitest arch (config vitest.arch.config.ts)
npm run test:unit                             # vitest unit
```

**Premier démarrage** : `cp .env.local.example .env.local` puis `make local-up`.

**Référence env / runbooks** : [`environment-variables.md`](./docs/operations/environment-variables.md) · [`troubleshooting.md`](./docs/operations/troubleshooting.md) · [`backup-restore.md`](./docs/operations/backup-restore.md) · [`docker.md`](./docs/operations/docker.md) · [`security.md`](./docs/operations/security.md).
