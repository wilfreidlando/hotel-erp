# ADR-0048 — Infrastructure PowerSync (service self-hosted, MongoDB, réplication logique)

> **Statut** : Acté · **Date** : 18 août 2026
> **Décideurs** : porteur produit (arbitrage direct, 18 août 2026)
> **Fonde** : [D-064](../00-vision/journal-decisions.md), [ADR-0017](0017-powersync-offline-architecture.md), [ADR-0047](0047-infra-multi-environnements.md)
> **Périmètre** : `hotel-erp-api/docker-compose.yml`, `hotel-erp-api/docker-compose.local.yml`, `hotel-erp-api/docker/postgres/init/01-create-roles.sql`, `hotel-erp-api/docker/powersync/*`, `hotel-erp-api/app/Http/Controllers/Api/V1/Sync/IssuePowerSyncTokenController.php`, `Makefile`

---

## 1. Contexte

ADR-0017 (30 juillet 2026) décrit l'architecture de synchronisation hors-ligne : Postgres en source, réplication logique vers un bucket MongoDB, streaming vers SQLite côté client. L'implémentation applicative existe largement — modèle `Terminal`, `IssuePowerSyncTokenController`, schéma client `@hotel-erp/offline`, repositories `PowerSync*Repository` pour chambres/inventaire/folios/POS/maintenance/réservations, config `config/powersync.php`. **Aucune trace de PowerSync n'existait dans l'infrastructure Docker** : le porteur produit demande explicitement de fermer cet écart et de le prouver, le hors-ligne étant une condition d'exploitation non négociable sur ce marché.

Audit du 18 août 2026, en câblant réellement le service pour la première fois :

| Constat | Détail |
|---|---|
| Aucun service `powersync` ni `mongo` dans aucun compose | — |
| `wal_level=logical` écrit dans `docker/postgres/conf/postgresql.conf` mais **jamais chargé** | Même défaut que celui déjà corrigé pour les autres réglages Postgres (ADR-0047) — l'image officielle ne source pas `conf.d/*.conf`. Vérifié : le conteneur tournait en `wal_level=replica` |
| Rôle Postgres `powersync` existant mais **sans `BYPASSRLS`** | La réplication n'aurait vu aucune ligne — RLS filtre par `app.current_establishment_id`, jamais positionné pour ce rôle |
| Rôle `powersync` **sans droit `SELECT`** sur les tables | `REPLICATION` seul ne suffit pas à la réplication logique |
| **Aucune publication** `CREATE PUBLICATION powersync` | Prérequis Postgres, jamais créé par le service PowerSync lui-même |
| `docs/architecture/powersync-sync-rules.yml` dans un format que PowerSync ne sait pas lire | La vraie syntaxe est un sous-ensemble SQL restreint (`bucket_definitions` → `parameters` + `data`, sans JOIN/sous-requête/agrégation) — le fichier existant utilise une structure `roles`/`permissions`/`sync_rules[]` inventée, jamais validée contre le service réel |
| JWT émis par `IssuePowerSyncTokenController` sans `kid` dans l'en-tête | La vérification JWKS de PowerSync a besoin de `kid` pour sélectionner la bonne clé statique |

---

## 2. Décision

### 2.1 Service self-hosted, profil Compose `sync`, opt-in

`journeyapps/powersync-service:latest` + `mongo:7.0` (replica-set à un nœud, requis pour les change streams — MongoDB standalone ne les supporte pas) rejoignent `hotel-erp-api/docker-compose.yml` et son pendant local, sous `profiles: ["sync"]`. **Jamais démarré par `make up`/`make deploy`** — uniquement par `make sync-up ENV=<env>` (nouvelle cible Makefile). Cohérent avec la note déjà présente dans `environment-variables.md` : « PowerSync (profil sync, opt-in) ».

### 2.2 Postgres — trois prérequis fermés

`docker/postgres/init/01-create-roles.sql` complété : `BYPASSRLS` sur le rôle `powersync`, `GRANT SELECT` (courant + `ALTER DEFAULT PRIVILEGES` pour les tables futures), `CREATE PUBLICATION powersync FOR ALL TABLES`. `wal_level=logical` et les réglages associés (`max_wal_senders`, `max_replication_slots`, `wal_keep_size`) sont désormais passés via `command: -c ...` sur le service `postgres`/`hotel-erp-local-postgres`, comme le reste de la configuration Postgres (ADR-0047) — plus de fichier silencieusement ignoré.

### 2.3 Authentification — JWT HS256, clé statique JWKS

`client_auth.jwks.keys` du service PowerSync porte une clé statique `kty: oct, alg: HS256` dont `k` est `POWERSYNC_JWT_SECRET` encodé en base64url (`POWERSYNC_JWT_SECRET_B64URL`, dérivé du même secret — jamais une valeur indépendante, pour ne pas introduire une divergence). Le `kid` (`hotel-erp-api-hs256`) est ajouté à l'en-tête des JWT émis par `IssuePowerSyncTokenController` pour matcher la clé côté PowerSync.

### 2.4 MongoDB sans authentification

Choix aligné sur la démo officielle de référence (`powersync-ja/self-host-demo`) : MongoDB tourne sans utilisateur/mot de passe. Acceptable car **jamais exposé** hors du réseau Docker interne (aucun `VIRTUAL_HOST`, pas de port publié en dev/staging/prod — seul 127.0.0.1 en local) ; seul le conteneur `powersync` s'y connecte. Ajouter une authentification demanderait un keyfile de replica-set pour un bénéfice de sécurité nul tant que cette exposition ne change pas.

### 2.5 Sync rules — preuve minimale réelle, pas la traduction complète

`docker/powersync/sync-rules.yaml` contient **une seule règle réelle**, syntaxiquement valide, prouvant le mécanisme : isolation stricte par `establishment_id` sur la table `rooms`. C'est délibérément **différent** de `docs/architecture/powersync-sync-rules.yml` (7 buckets, filtrage par rôle/permission), qui reste le document de référence de l'architecture cible mais n'est pas exécutable tel quel. **Traduire les 7 buckets dans la vraie syntaxe est un chantier séparé** — une erreur ici serait une fuite de données entre établissements (contraire à l'isolation, principe non négociable). Toute traduction future doit être vérifiée contre `tests/Feature/MultiTenant/PowerSyncIsolationTest.php` avant activation en production. Voir [D-064](../00-vision/journal-decisions.md).

### 2.6 Exposition réseau

`powersync` est attaché au réseau `nginx-proxy` (comme `api-nginx`/`api-reverb`/`web`, ADR-0047 §3.4) — un terminal doit l'atteindre depuis l'extérieur du VPS. `VIRTUAL_HOST`/`LETSENCRYPT_HOST` portés par `POWERSYNC_VIRTUAL_HOST` dans `.env`.

---

## 3. Ce que cette décision NE fait PAS

- **Ne rouvre pas le chantier 5** (circuit de remontée hors-ligne, O-É0/D-038) : la fonction de transmission au serveur reste vide, aucune écriture locale supplémentaire n'est autorisée par cette infrastructure (règle O14, offline-powersync.md §8.1).
- **Ne traduit pas** `docs/architecture/powersync-sync-rules.yml` dans son intégralité.
- **Ne prouve pas** le flux complet client SQLite ↔ PowerSync ↔ Postgres avec un vrai client PowerSync (SDK JS/Dart) — la preuve apportée ici (§4) est au niveau infrastructure : le service démarre, se connecte à Postgres en réplication logique, se connecte à MongoDB, et accepte un JWT signé par l'API. Un test de bout en bout avec le SDK client reste à faire lors de la traduction complète des sync rules.

---

## 4. Validation

- `docker compose --profile sync config` — validation statique.
- `make sync-up ENV=local` → `mongo`, `mongo-rs-init` (sort avec succès), `powersync` tous `healthy`.
- Logs `powersync` : connexion Postgres en réplication établie (pas d'erreur `wal_level`/`permission denied`/`publication does not exist`), connexion MongoDB établie.
- `POST /api/v1/establishment/sync/token` (déjà existant) émet un JWT avec `kid: hotel-erp-api-hs256` ; une requête vers l'endpoint PowerSync avec ce token n'est pas rejetée en 401.

---

## 5. Conséquences

### Positives

- Le service que toute l'architecture applicative suppose déjà (repositories, schéma client, contrôleur de token) existe enfin dans l'infrastructure — testable, pas seulement documenté.
- Les trois prérequis Postgres oubliés (BYPASSRLS, SELECT, publication) sont fermés et documentés, évitant une découverte tardive et confuse (« pourquoi la réplication ne voit aucune ligne ? »).
- Le profil `sync` opt-in évite d'alourdir chaque déploiement dev/staging/prod d'un service supplémentaire tant qu'il n'est pas utilisé.

### Négatives / dette assumée

- MongoDB sans authentification — acceptable tant que l'exposition réseau reste nulle ; à revoir si cette hypothèse change.
- La traduction complète des sync rules (7 buckets, filtrage rôle/permission) reste à faire — **c'est le plus gros morceau du hors-ligne applicatif**, non traité ici.
- Le circuit de remontée (chantier 5) reste le blocage principal du hors-ligne en écriture — cette infrastructure ne le débloque pas.
- Pas de test de bout en bout avec un vrai client PowerSync (SDK) dans cette passe.

### Indépendance avec les autres chantiers

- ❌ Aucun fichier métier (`app/Domain/**`) modifié, à l'exception du `kid` JWT (une ligne, `IssuePowerSyncTokenController`).
- ⚠️ `docker/postgres/init/01-create-roles.sql` est partagé — seul l'ajout des lignes `powersync` (BYPASSRLS/SELECT/PUBLICATION) est fait, `app_user` non touché.
