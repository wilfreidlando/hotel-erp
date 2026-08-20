# ADR-0047 — Infrastructure Docker multi-environnements (local, dev, staging, prod) et intégration `nginx-proxy`

> **Statut** : Acté · **Date** : 18 août 2026
> **Décideurs** : porteur produit (arbitrage direct, 18 août 2026)
> **Fonde** : [D-062, D-063](../00-vision/journal-decisions.md)
> **Périmètre** : `docker-compose.*.yml`, `Makefile`, `.gitlab-ci.yml`, `hotel-erp-api/docker-compose.yml`, `hotel-erp-web/docker-compose.yml`, `hotel-erp-api/bootstrap/app.php`, `docs/operations/*`

---

## 1. Contexte

Audit de l'infrastructure existante (18 août 2026), à la demande du porteur
produit qui la juge non fiable et incomplète. Constats vérifiés :

| Constat | Localisation |
|---|---|
| `docker-compose.dev.yml` référencé par `Makefile` (`ENV=dev`) et `.gitlab-ci.yml` (stage `deploy-dev`) mais absent du dépôt | `Makefile:20`, `.gitlab-ci.yml:32-40` |
| `.gitlab-ci.yml` cible des noms de service (`cpf_api`, `cpf_web`, `cpf_nginx`, `cpf_postgres`) qui n'existent dans aucun compose réel (services réels : `api-fpm`, `api-nginx`, `web`, `postgres`) | `.gitlab-ci.yml:32-95` vs `hotel-erp-api/docker-compose.yml`, `hotel-erp-web/docker-compose.yml` |
| `ENV=prod` du `Makefile` invoque `docker compose` sans `-f` — cherche un `docker-compose.yml` racine qui n'existe pas | `Makefile:28` |
| Aucune notion de staging | `Makefile:11-35`, `.gitlab-ci.yml` (2 stages seulement) |
| `container_name:` codé en dur dans les composes prod-like (`hotel-erp-api-fpm`, `hotel-erp-postgres`, etc.) | `hotel-erp-api/docker-compose.yml`, `hotel-erp-web/docker-compose.yml` |
| Réseau externe `hotel-erp-net` codé en dur avec la même valeur par défaut dans les deux projets | idem, bloc `networks:` en fin de fichier |
| Aucun service câblé sur un réseau `nginx-proxy` ni ne portant `VIRTUAL_HOST`/`LETSENCRYPT_HOST` | idem |
| Healthcheck CI (`curl http://127.0.0.1:8080/up`) exécuté depuis l'hôte alors qu'aucun port n'est publié en prod (conforme à `security.md`) | `.gitlab-ci.yml:43-45` |
| `.gitlab-ci.yml` réimplémente à la main la séquence que `make deploy` encode déjà | `.gitlab-ci.yml:31-48` vs `Makefile:126-132` |
| Aucun `TrustProxies` configuré côté Laravel | `hotel-erp-api/bootstrap/app.php` |
| `.env.dev` / `.env.dev.example` présents à la racine, référencés par rien | racine du dépôt |

Le porteur produit exige quatre environnements opérationnels (local, dev,
staging, prod), un pipeline GitLab CI/CD complet, l'intégration au
`nginx-proxy` déjà en exploitation sur le(s) VPS (réseau Docker nommé,
gestion SSL par ce composant), et pose un besoin confirmé de sous-domaine
par établissement (marque blanche) dont le mécanisme dynamique est différé
(voir D-062).

---

## 2. Options considérées

### Option A — Un fichier compose par environnement (4 fichiers quasi identiques)

Créer `docker-compose.dev.yml`, `docker-compose.staging.yml` en complément
de l'existant, chacun une copie ajustée du prod actuel.

**Avantage** : correspond littéralement au vocabulaire « 4 environnements ».
**Limite** : reproduit exactement le défaut structurel signalé — 3 à 4
fichiers qui divergent avec le temps, chacun un point de correction séparé
pour le même bug. C'est le pattern qui a produit le bug #1 du diagnostic
(un fichier créé en pensée, jamais réellement écrit).

### Option B — Un compose unique pour dev/staging/prod, différencié par nom de projet + fichier d'environnement (retenue)

`docker-compose.deploy.yml` à la racine `include:` les deux composes
existants par projet (`hotel-erp-api/docker-compose.yml`,
`hotel-erp-web/docker-compose.yml`), sans les dupliquer — même mécanisme
que `docker-compose.local.yml` utilise déjà pour combiner API + Web en dev.
La distinction entre dev/staging/prod se fait uniquement par :
- le nom de projet Compose (`-p hotel-erp-dev`, etc.), qui namespace
  automatiquement conteneurs et volumes ;
- le fichier `.env` propre à chaque projet et environnement
  (`hotel-erp-api/.env`, copié depuis `.env.<env>.example`) ;
- la valeur de `DOCKER_NETWORK`, distincte par environnement.

**Avantage** : une seule définition de service à maintenir pour les trois
environnements non-local. Élimine mécaniquement le bug #2 (plus qu'un seul
endroit où les noms de service sont écrits) et réduit la surface du bug #1
(rien à dupliquer, donc rien à oublier de créer).
**Limite** : demande de retirer les `container_name:` actuels (ils
empêcheraient deux environnements de cohabiter sur un même hôte, ce qui est
précisément le cas de dev/staging).

### Retenue : Option B

---

## 3. Décision

### 3.1 Deux topologies, pas quatre

- `docker-compose.local.yml` (racine) — inchangé dans son principe : bind
  mount, `php artisan serve`, MailHog, MinIO. Le seul cas structurellement
  différent (poste de développeur).
- `docker-compose.deploy.yml` (racine, nouveau) — `include:` de
  `hotel-erp-api/docker-compose.yml` et `hotel-erp-web/docker-compose.yml`.
  Utilisé pour dev, staging et prod. Les deux composes par projet restent
  également déployables **seuls** (serveur API dédié, cas déjà prévu par
  leurs en-têtes) — `include:` ne casse pas cet usage.

### 3.2 Retrait des `container_name:` codés en dur

Les composes `hotel-erp-api/docker-compose.yml` et
`hotel-erp-web/docker-compose.yml` perdent leurs `container_name:`. Les
noms de **service** (`api-fpm`, `api-nginx`, `api-worker`, `api-scheduler`,
`api-reverb`, `postgres`, `redis`, `web`) restent stables et identiques
quel que soit l'environnement — c'est sur eux que `Makefile` et
`.gitlab-ci.yml` opèrent désormais, jamais sur un nom de conteneur généré.
Le nom de projet Compose (`-p hotel-erp-$(ENV)`) assure l'unicité réelle des
conteneurs sur un hôte qui héberge plusieurs environnements.

### 3.3 `DOCKER_NETWORK` distinct par environnement

`hotel-erp-dev-net`, `hotel-erp-staging-net`, `hotel-erp-prod-net` — point
impératif puisque dev et staging partagent le même VPS (D-063). Documenté
comme prérequis de premier déploiement dans `docs/operations/docker.md`.

### 3.4 Intégration `nginx-proxy`

Réseau externe `nginx-proxy`, **global au VPS** (jamais namespacé par
environnement — il est partagé par toutes les applications qui y tournent).
Seuls les services réellement exposés y sont attachés, en plus de leur
réseau interne : `api-nginx`, `web`, `api-reverb`. Chacun porte
`VIRTUAL_HOST` / `VIRTUAL_PORT` / `LETSENCRYPT_HOST` / `LETSENCRYPT_EMAIL`
lus depuis `.env` — `nginx-proxy` et son compagnon Let's Encrypt gèrent la
découverte et le TLS automatiquement. `postgres`, `redis`, `api-worker`,
`api-scheduler` restent strictement internes (surface minimale, conforme à
`security.md`).

Conséquence Laravel : `bootstrap/app.php` configure `trustProxies(at: '*',
headers: ...)`. Sans port publié sur l'hôte (seul `nginx-proxy` peut
atteindre `api-nginx`), faire confiance à `*` ne dégrade pas la surface
d'attaque — c'est la condition pour que `APP_URL`, le schème détecté
(`https`) et l'IP client (audit, rate limiting) restent corrects derrière
le proxy.

### 3.5 Makefile et CI comme uniques sources de la séquence de déploiement

`check-env` accepte `local|dev|staging|prod`. `.gitlab-ci.yml` appelle
`make db-backup ENV=<env>`, `make deploy ENV=<env>`, `make migrate
ENV=<env>` — jamais de commande `docker compose` réimplémentée dans le YAML
CI. Le healthcheck s'exécute **dans** le réseau Docker (`docker compose ...
exec -T api-fpm ...`), jamais par un `curl` côté hôte.

### 3.6 Sous-domaine par établissement — différé

Voir [D-062](../00-vision/journal-decisions.md). Cette passe ne construit
aucun mécanisme de sous-domaine dynamique (pas de colonne, pas de
middleware de résolution par `Host`, pas de certificat wildcard) : un seul
domaine par environnement, porté par `VIRTUAL_HOST`. Le besoin reste
documenté pour ne pas être perdu, mais son architecture concrète (colonne
`establishments.subdomain`, middleware de résolution, choix du fournisseur
DNS pour le défi ACME DNS-01) est un chantier séparé, non engagé ici.

---

## 4. Conséquences

### Positives

- Les quatre environnements sont réellement déployables — chacun des 11
  points du diagnostic est fermé.
- Une seule définition de service à maintenir pour dev/staging/prod : plus
  de risque de divergence entre CI, Makefile et compose.
- Staging et dev peuvent cohabiter sur un même VPS sans collision.
- Le passage derrière `nginx-proxy` est explicite, documenté, et ne
  dépend d'aucune connaissance tribale.

### Négatives / dette assumée

- Le sous-domaine par établissement reste un besoin non couvert par le
  code — seulement par la documentation. Toute demande future devra
  d'abord trancher le fournisseur DNS (D-062).
- `trustProxies(at: '*')` fait confiance à toute IP amont. Acceptable
  uniquement tant qu'aucun port n'est publié directement sur l'hôte
  (invariant à revérifier si la topologie réseau change).
- Le healthcheck CI in-network (`docker compose exec`) suppose que le job
  CI tourne sur la même machine que les conteneurs (runner shell executor,
  D-063) — ne fonctionnerait pas tel quel avec un runner distant.

### Indépendance avec les autres chantiers

- ❌ Aucun fichier métier (`app/Domain/**`, écrans) modifié — chantier
  purement infrastructure.
- ⚠️ `hotel-erp-api/bootstrap/app.php` est un fichier partagé ; seul l'ajout
  de `trustProxies` y est fait, aucune autre section touchée.

---

## 5. Validation

- `docker compose -f docker-compose.deploy.yml -p hotel-erp-dev config` (et
  `staging`/`prod`) — validation statique du YAML.
- `make up ENV=dev` réel → `docker compose ps` tout `healthy`, aucun port
  publié sur l'hôte hors accès `nginx-proxy`.
- Déploiement simultané `dev` + `staging` sur une même machine sans
  collision de nom de conteneur ni de réseau.
- Requête passée par un `nginx-proxy` de test confirmant que
  `request()->getScheme()` restitue `https` (`trustProxies` effectif).
