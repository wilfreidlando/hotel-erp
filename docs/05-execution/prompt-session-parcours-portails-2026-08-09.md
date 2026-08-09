# Prompt magic — Session « parcours minimal par portail »

> **But** : exercer effectivement sur écran + API tous les chemins minimaux de connexion, navigation, action simple et déconnexion pour chacun des quatre portails, de sorte que la **fondation soit éprouvée** et que le développement des modules métier (M1 → M42) puisse s'appuyer dessus sans regret.

---

## Le prompt à copier-coller dans la prochaine session

```
Contexte : ERP SaaS hôtelier multi-tenant camerounais, Laravel 12 + Next.js. État du
code au 9 août 2026 décrit dans docs/05-execution/audit-portals-coverage-2026-08-09.md.

Mission : exercer effectivement (pas seulement vérifier l'existence) le parcours minimal
de chaque portail — connexion, navigation, lecture d'une donnée phare, action simple,
déconnexion — pour prouver que la fondation est complète avant de continuer les modules.

Quatre portails à éprouver, dans cet ordre :
1. Plate-forme (super admin)        → http://localhost:3001/platform
2. Groupe (siège client)             → http://localhost:3001/group
3. Établissement (back-office)      → http://localhost:3001/dashboard
4. Terminal (terrain, hors-ligne)   → http://localhost:3001/terminal

Pour chaque portail, l'épreuve minimale exige :
- LOGIN : un compte de seed déjà créé, login UI → JWT posé, redirection vers la racine
  du portail. Vérifier l'en-tête X-Group-Id ou X-Establishment-Id selon le portail.
- NAVIGATION : la sidebar rend les 3 à 5 entrées principales sans lien mort.
- LECTURE : une route GET phare du portail retourne 200 et la donnée attendue
  (exemples : platform/groups, group/dashboard, establishment/rooms, terminal/state).
- ACTION : une mutation simple (POST) est acceptée par l'API et tracée
  (audit-log écrit, événement émis selon ADR-0007).
- ISOLEMENT : un acteur d'un autre groupe ou établissement qui essaie la même URL
  reçoit 403/404 ; prouver par un test Pest ou un curl scripté.
- DÉCONNEXION : le bouton logout vide la session et redirige vers /login.

Trois règles non négociables pendant l'épreuve :
- Aucune chaîne de texte en dur dans les écrans (i18n fr.json + en.json).
- Aucune règle métier dans un contrôleur ou un écran (vérifier ADR-0033 §2.2).
- Aucun screenshot ni preuve visuelle qui laisse paraître un identifiant technique.

Trois invariants à prouver par exécution :
- ADR-0033 §2.6 (1=0 + RLS + tests) : actor A ne voit jamais la ligne d'actor B.
- ADR-0032 (RBAC granulaire) : une permission refusée retourne 403, pas 200.
- ADR-0004 (Lamport) : deux POST concurrents sur la même ressource n'écrasent pas
  la donnée, ils produisent chacun une révision et convergent par horloge logique.

Plan d'exécution recommandé (NE PAS mélanger les portails entre eux) :
- Chantier 8.1 : preuve parcours plate-forme (login, navigation, audit-log visible).
- Chantier 8.2 : preuve parcours groupe (login, dashboard consolidé, refus hors-périmètre).
- Chantier 8.3 : preuve parcours établissement (login, room rack, refus cross-tenant).
- Chantier 8.4 : preuve parcours terminal (token PowerSync, sync offline, reconnexion).
- Chantier 8.5 : synthèse — un document
  docs/05-execution/synthese-parcours-portails-2026-MM-JJ.md avec captures,
  sorties curl, et tests Pest ajoutés.

Pré-requis dans cette session, à vérifier AVANT de commencer :
1. pnpm dev tourne (Next.js sur :3001) ET php artisan serve tourne (Laravel sur :8000).
2. Base Postgres `infra-postgres` accessible (sinon docker-compose up -d).
3. Seeders Jouets en place : RoleAndPermissionCatalogSeeder, DemoGroupSeeder,
   DemoEstablishmentSeeder, DemoUserSeeder (au moins 1 user par portail).
4. Skill /webapp-testing disponible pour pilotage navigateur.

Si un pré-requis manque, le résoudre d'abord — c'est dans la fondation.
Ne jamais déclarer un parcours validé sur une simple lecture de code : l'épreuve
est runtime, sur l'application démarrée, avec session réelle et base réelle.

Hors-périmètre de cette session :
- Ajouter des fonctionnalités nouvelles (un parcours est un test de l'existant).
- Migrer les 62 routes hors portail canonique (chantier séparé, audit §4).
- Refactor large (un parcours qui échoue doit produire un patch minimal, pas
  un re-design).

Livrable de fin de session :
- 4 parcours prouvés (un par portail), logs et curls joints.
- 1 test Pest ajouté par portail, dans tests/Feature/{Platform,Group,Establishment,Terminal}/,
  qui rejoue le parcours sans navigateur.
- Le document de synthèse 8.5 + mise à jour de plan.md (chantier 8 coché).
- Aucune régression sur les tests existants : vendor/bin/pest doit rester 100% vert
  pour les fichiers touchés (les 1-2 tests skip actuels sont des écarts déjà documentés).

Règle de signalement : tout comportement inattendu pendant l'épreuve est documenté
dans 8.5 et ajouté au backlog (M-EX-XX), pas corrigé en même temps que le parcours.
La session prouve, ne corrige pas — sauf si la correction est un patch d'une ligne
évidente. Au-delà, c'est un chantier à part.
```

---

## Pourquoi ce prompt, dans cet ordre

| Décision | Justification |
|---|---|
| **Épreuve runtime, pas lecture** | Les fondations « conformes » dans le code (ADR-0033, ADR-0031) ne valent que si elles se manifestent à l'écran et au curl. Une route `200` dans `route:list` n'est pas une connexion réussie. |
| **Quatre portails, dans cet ordre** | Plate-forme d'abord (la plus simple, surface minimale), puis groupe (medium), puis établissement (le plus large), puis terminal (le plus complexe — implique un état offline). Cet ordre suit la pyramide des complexités comme les chantiers précédents. |
| **Pas de chantier « fonctionnel » durant l'épreuve** | Si on découvre un bug en passant, c'est un M-EX-XX, pas une correction immédiate. La discipline du scope protège la session contre la dérive. |
| **Chantier 8.5 = synthèse** | Sans document de fin, on a des bouts de log, pas une preuve. Le document doit être rejouable : un collègue qui ouvre 8.5 doit pouvoir reproduire chaque assertion. |
| **Skill webapp-testing** | L'épreuve half-écran (par navigation) sans navigateur ne prouverait pas que Chrome affiche bien la sidebar. La photographie explicite est plus rapide qu'un test e2e. |
| **Pas de migration des 62 routes** | C'est un chantier séparé, déjà tracé. Le mélanger ferait exploser le scope. |

---

## Pré-requis au lancement de la prochaine session

Ces éléments doivent être en place **avant** d'invoquer le prompt ci-dessus. Si l'un manque, le résoudre en premier lot — sinon la session passera 80% de son temps à les obtenir.

| # | Pré-requis | Commande / fichier | Vérification |
|---|---|---|---|
| 1 | Postgres accessible | `docker-compose up -d infra-postgres` | `psql -h infra-postgres -U postgres hotel_erp` répond |
| 2 | Migrations à jour | `php artisan migrate` | Table `migrations` sans pending |
| 3 | Seeders | `php artisan db:seed --class=DemoSeeder` | Comptes demo@demo, alice@grouptest, etc. créés |
| 4 | Next.js build | `pnpm install && pnpm dev` | `curl localhost:3001/login` → 200 |
| 5 | Laravel serve | `php artisan serve` | `curl localhost:8000/api/v1/health` → 200 |
| 6 | Comptes test | voir `docs/seeders/demo-comptes.md` si disponible | 1 super-admin, 1 group-admin, 1 hotel-admin, 1 terminal-token |
| 7 | Documents de référence | ces 4 docs au minimum dans le contexte | `docs/05-execution/audit-portals-coverage-2026-08-09.md` + ADR-0033 + ADR-0031 + ADR-0032 |

Si un pré-requis manque, l'épreuve ne sera pas probante — la session butera sur l'authentification ou les seeders, pas sur le parcours réel.

---

## Risques connus, à anticiper

1. **Le bug `rooms_total = 0` est corrigé en code** (refactor 9 août 2026) mais **n'a pas été exécuté** (Postgres pas lancé pendant la session). Chantier 8.3 (établissement) ou 8.2 (groupe) reverra probablement l'assertion `aggregate_rooms_across_hotels` au runtime — c'est attendu, le test Pest correspondant doit alors passer en vert.
2. **62 routes hors portail canonique** (cf. `audit-portals-coverage-2026-08-09.md` §4) — elles fonctionnent, mais appeler `users`, `roles`, `audit-logs`, `brands`, `subscription` retourne leur version legacy. Ce n'est pas une régression, c'est un écart tracé. Le signaleur ne crée pas de ticket.
3. **Tests Pest 2.x** : la convention globale `tests/Pest.php:7` pose `uses(TestCase::class)` pour `Feature` et `Unit`. Les fichiers déclarant `uses(TestCase::class)` au niveau fichier sont en conflit. Ce nettoyage a été fait le 9 août 2026 dans 10 fichiers ; ne pas l'annuler.
4. **Postgres `infra-postgres` peut être absent** si le dev local ne lance pas docker-compose. La session le découvre tôt (premier `php artisan migrate` échoue) — c'est le pré-requis #1.
5. **Le shell `(group)` Next.js est tout neuf** (`app/(group)/layout.tsx`, livré 9 août 2026). Le parcours 8.2 sera sa première épreuve réelle à l'écran. Prévoir un test E2E de plus si nécessaire.

---

## Critère de fin de session (à vérifier avant de quitter)

- [ ] 4 parcours prouvés (1 par portail), logs conservés
- [ ] 4 tests Pest ajoutés (1 par portail), au vert
- [ ] `docs/05-execution/synthese-parcours-portails-2026-MM-JJ.md` rédigé
- [ ] `docs/05-execution/plan.md` mis à jour (chantier 8 coché)
- [ ] Aucun test existant cassé (pour les fichiers touchés)
- [ ] `audit-portals-coverage` est remplacé/cité dans la synthèse
- [ ] Backlog M-EX-XX alimenté si imprévu rencontré

Si la session s'arrête avant que tous les parcours soient prouvés, NE PAS cocher le chantier 8 dans `plan.md` — un chantier partiel n'est pas un chantier terminé.
