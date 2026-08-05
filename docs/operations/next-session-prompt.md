# Front-end Technical Debt Cleanup — Session Prompt

> **Objectif de la prochaine session** : éliminer la dette technique du front-end
> (Hotel ERP web) et restaurer la cohérence end-to-end entre le back-end Laravel
> et le front-end Next.js. Rendre `npx tsc --noEmit` et `next build` propres.

---

## 📍 Contexte projet

**Stack** :
- API : Laravel 12 + PHP 8.3 (multi-tenant, RLS, ADR-0002)
- Web : Next.js 16 + TypeScript (monorepo Turborepo-like)
- Workspace : `hotel-erp-web/` (apps/app + 10 packages)

**Branche de travail** :
```
feat/frontend/integration-matrix-and-identity
```

**Tests credentials** (seeders déjà exécutés) :
- `owner@hotel-erp.local` / `Demo1234!`
- `admin@hotel-erp.local` / `Demo1234!`
- `reception@hotel-erp.local` / `Demo1234!`

**URLs locales** :
- API : http://localhost:8000/up
- Web : http://localhost:3000

---

## 🎯 Objectifs chiffrés

| Métrique | État actuel | Cible |
|----------|-------------|-------|
| Erreurs `npx tsc --noEmit` | 172 | **0** |
| `GET /<route>` retourne HTTP 200 (auth) | 13/14 | **14/14** |
| Routes avec runtime errors | plusieurs | **0** |
| `next build` exit code | 1 | **0** |

---

## 📂 Structure du code à maîtriser

```
hotel-erp-web/
├── apps/app/                          ← Next.js 16 app (la cible)
│   ├── app/                          ← App Router (routes + layouts)
│   ├── src/
│   │   ├── application/              ← Providers (auth, repo, session, reverb)
│   │   ├── presentation/             ← UI primitives + layouts
│   │   ├── features/                 ← 22 modules métier (auth, folio, pos, etc.)
│   │   └── shared/                    ← Helpers partagés
│   ├── tsconfig.json                  ← Path aliases importants
│   └── package.json
└── packages/                          ← Workspace libs
    ├── api-client/                    ← Généré depuis OpenAPI
    │   ├── src/modules/              ← accounting, auth, billing, etc.
    │   ├── http-client.ts            ← Transport
    │   └── index.ts                  ← Barrel re-exports
    ├── auth/                          ← Session/token helpers
    ├── domain-types/                  ← Partagé avec api-client
    │   └── src/common.ts             ← ApiResponse, ApiMeta, ApiErrorItem
    ├── repositories/                  ← HTTP/PowerSync impls
    ├── state/                         ← useEstablishmentId (PAS useEstablishmentStore)
    ├── query/                         ← queryKeys builder
    └── offline/                       ← PowerSync helpers
```

---

## 🔬 Catégories de bugs à fixer (par ordre de priorité)

### 1. `ApiResponse` envelope non respecté (~80 erreurs)

**Symptôme** :
```
error TS2339: Property 'data' does not exist on type 'NonNullable<TQueryFnData>'.
```

**Cause** : les consumers accèdent à `query.data.x` au lieu de `query.data.data.x`.

**Pattern à appliquer** dans **chaque hook** (par exemple `src/features/folio/hooks.ts`) :

```ts
// AVANT
export function useFolioList(args) {
  return useQuery<ApiResponse<Folio[]>>({
    queryKey: queryKeys.folios.list(args),
    queryFn: async () => {
      const result = await repo.list({ filter: ... });
      return { data: result.items };   // ❌ renvoie raw items, pas ApiResponse
    },
  });
}
// Consumer : foliosQuery.data?.data ✅

// APRÈS
export function useFolioList(args) {
  return useQuery({
    queryKey: queryKeys.folios.list(args),
    queryFn: async () => {
      const result = await repo.list({ filter: ... });
      return { data: { data: result.items, meta: { request_id: '' } } };  // ✅ ApiResponse wrappé
    },
    select: (r) => r?.data ?? [],  // ← extract ici, query.data = Folio[]
  });
}
// Consumer : foliosQuery.data ✅
```

**Alternative** (moins invasive) : utiliser `select` sur le hook.

**Fichiers concernés** (recherche : `queryFn: async () => {` dans `apps/app/src/features/**/hooks.ts`) :
- `src/features/folio/hooks.ts` (5 hooks)
- `src/features/workflows/hooks.ts` (3 hooks)
- `src/features/reservations/hooks.ts` (~3 hooks)
- `src/features/billing/**`
- ... (environ 25 hooks au total)

---

### 2. Champs domain-types manquants (~50 erreurs)

**Symptôme** :
```
error TS2339: Property 'description' does not exist on type 'FolioLine'.
error TS2339: Property 'quantity' does not exist on type 'FolioLine'.
error TS2339: Property 'unit_price_cents' does not exist on type 'FolioLine'.
```

**Cause** : drift entre le modèle Laravel (DB) et `packages/domain-types/src/folio.ts`.

**Action** : pour chaque champ manquant, ajouter le dans `packages/domain-types/src/<module>.ts` ET vérifier que le consumer ne l'utilise pas de manière incorrecte.

**Fichiers domain-types à compléter** :
- `folio.ts` : `description`, `quantity`, `unit_price_cents`, `total_cents`, `occurred_at`, `tax_id`
- `reservation.ts` : `notes`, `lines`, `expected_check_out_time`
- `pos-sale.ts` : `guest_name`, `discount_amount`, `gratuity_amount`, `tip_amount`, `channel`
- `room.ts` : `notes` (déjà présent ?), `room_status` cases
- `minibar-consumption.ts` : `total_amount`
- `payment-method.ts` : `display_order`
- `city-ledger-account.ts` : `code`, `name`

**Attention** : si l'API backend (Laravel) ne renvoie PAS ces champs, ils seront `undefined` à l'exécution. Il faut soit :
1. Ajouter le champ dans le cast `$casts` du modèle Laravel ET la migration
2. OU l'ajouter côté front uniquement avec un fallback

---

### 3. Enum string case mismatch (~15 erreurs)

**Symptôme** :
```
error TS2322: Type '"vacant_clean"' is not assignable to type
'"OUT_OF_ORDER" | "VACANT_CLEAN" | ...'.
```

**Cause** : consumers envoient des strings minuscules alors que les enums sont en UPPER_CASE.

**Action** : helper de normalisation ou remplacement des enums par des open string unions.

**Fichiers concernés** : `src/features/rooms/`, `src/features/reservation-actions/`.

**Fix** : ajouter un mapper dans `domain-types/room.ts` :
```ts
export const ROOM_STATUS_NORMALIZE: Record<string, RoomStatus> = {
  vacant_clean: 'VACANT_CLEAN',
  vacant_dirty: 'VACANT_DIRTY',
  // ...
};
```

---

### 4. Signatures hook incorrectes (~15 erreurs)

**Symptôme** :
```
error TS2554: Expected 1 arguments, but got 0.
error TS2353: 'idempotency_key' does not exist in type 'PostChargeInput'.
error TS2769: No overload matches this call.
```

**Cause** : drift entre le consumer (front) et la définition de l'input (api-client).

**Action** : aligner les inputs. Pour `PostChargeInput`, ajouter le champ `idempotency_key` qui est généré par le hook mais pas dans le type.

---

### 5. `useXxxx` non disponible dans `api-client` (~5 erreurs)

**Symptôme** :
```
error TS2305: Module '"./modules/folios"' has no exported member 'AuditLogEntry'.
error TS2307: Cannot find module '@hotel-erp/api-client/modules/accounting'.
```

**Solution** : le path alias existe déjà, juste vérifier que les modules sont bien exportés.

---

### 6. Runtime : composants UI ne s'affichent pas (~5-10 cas)

**Symptôme** : page retourne 200 mais composants en erreur console.

**Action** : `docker logs cpf_local_web --tail 50` pour voir les erreurs client-side.

---

## 🔧 Méthodologie

### Étape 1 : environnement de travail
```bash
# Vérifier la stack est UP
cd 'C:\Users\GLC\Desktop\hotel-erp'
docker compose -f docker-compose.local.yml --env-file .env.local --project-name hotel-erp-local ps

# Si pas UP :
docker compose -f docker-compose.local.yml --env-file .env.local --project-name hotel-erp-local up -d
```

### Étape 2 : mesurer le point de départ
```bash
docker compose -f docker-compose.local.yml --env-file .env.local --project-name hotel-erp-local \
    exec cpf_local_web sh -c 'cd /app/apps/app && npx tsc --noEmit 2>&1' | tee /tmp/tsc.log

# Compter les erreurs (ligne par ligne, chaque "error TS\d+" = 1)
grep -c 'error TS[0-9]\+' /tmp/tsc.log
```

### Étape 3 : fixer par catégorie

**Ordre recommandé** (commence par le plus simple) :

1. **Enum string cases** (15 min) — `vacant_clean` → `VACANT_CLEAN` (regex replace)
2. **Champs domain-types manquants** (2-3h) — ajouter dans `packages/domain-types/src/*.ts`
3. **`ApiResponse` envelope** (3-4h) — refactor des hooks (select option)
4. **Signatures hook** (1-2h) — aligner avec api-client
5. **Runtime errors** (1-2h) — débuggage avec logs

### Étape 4 : tester

```bash
# Front doit compiler et tourner
docker compose -f docker-compose.local.yml --env-file .env.local --project-name hotel-erp-local \
    restart cpf_local_web
Start-Sleep -Seconds 15

# Test des 14 routes principales (auth requise pour les pages privées)
$token = (Invoke-WebRequest -Uri 'http://127.0.0.1:8000/api/v1/auth/login' -Method POST -ContentType 'application/json' -Body '{"email":"owner@hotel-erp.local","password":"Demo1234!"}' -TimeoutSec 15).Content | ConvertFrom-Json | Select-Object -ExpandProperty data | Select-Object -ExpandProperty meta | Select-Object -ExpandProperty token

# Test les URLs (ajoute -Headers @{Authorization = "Bearer $token"} si nécessaire)
$pages = @('/','/dashboard','/reservations','/rooms','/accounting','/reports','/housekeeping','/maintenance','/pos','/inventory','/purchasing','/billing','/reception','/services')
foreach ($p in $pages) {
  $code = (Invoke-WebRequest -Uri "http://127.0.0.1:3000$p" -TimeoutSec 15 -Headers @{Cookie = "..."}).StatusCode
  Write-Host "$p → HTTP $code"
}
```

### Étape 5 : commit régulièrement

```bash
git add -A
git commit -m "fix(web): <description courte>

<détail du fix>
- fichier1: changement
- fichier2: changement

Test: <résultat du test>"
```

**Conventions** : préfixer par `fix(web):` ou `chore(web):`. Grouper par catégorie.

---

## 📚 Fichiers clés à connaître

### Documentation architecture (ADRs)

- `docs/decisions/0002-multi-tenant-isolation.md` — RLS pattern
- `docs/decisions/0004-lamport-clock.md` — offline-first
- `docs/decisions/0005-api-response-format.md` — **format ApiResponse (à lire !)**

### Types principaux

- `packages/domain-types/src/common.ts` — `ApiResponse<T>`, `ApiMeta`, `ApiErrorItem`
- `packages/domain-types/src/folio.ts` — modèle Folio
- `packages/domain-types/src/reservation.ts` — modèle Reservation
- `packages/api-client/src/modules/` — clients par bounded context

### tsconfig.json (apps/app/tsconfig.json)

```jsonc
"paths": {
  "@/*": ["./src/*"],
  "@/app/*": ["./app/*"],
  "@/presentation/*": ["./src/presentation/*"],
  "@/application/*": ["./src/application/*"],
  "@/features/*": ["./src/features/*"],
  "@hotel-erp/api-client": ["../../packages/api-client/src/index.ts"],
  "@hotel-erp/api-client/*": ["../../packages/api-client/src/*"],
  "@hotel-erp/state": ["../../packages/state/src/index.ts"]
  // etc.
}
```

---

## ⚠️ Pièges à éviter

1. **Ne pas faire de `// @ts-ignore`** — ça masque la dette sans la résoudre
2. **Ne pas modifier `bootstrap/cache/`** — il est regénéré par Laravel
3. **Ne pas modifier `domain-types/src/*.ts` sans vérifier le backend** — le front
   doit refléter l'API réelle
4. **Ne pas utiliser `as any`** — préférer fixer le type
5. **Toujours tester la page après modification** — `npx tsc --noEmit` peut passer mais
   la page crasher au runtime

---

## 🎯 Definition of Done

La session est terminée quand **tous** ces critères sont satisfaits :

- [ ] `npx tsc --noEmit` retourne 0 erreur
- [ ] `next build` exit code 0
- [ ] `GET /` retourne HTTP 200 (page de login)
- [ ] `POST /api/v1/auth/login` + `GET /dashboard` (avec cookie) retourne HTTP 200
- [ ] Les 14 pages principales (/, /dashboard, /reservations, /rooms, /accounting,
  /housekeeping, /maintenance, /pos, /inventory, /purchasing, /billing, /reception,
  /services) retournent HTTP 200
- [ ] `git log` montre des commits atomiques par catégorie
- [ ] `git push` réussit (CI verte)
- [ ] Le code de la PR a été reviewé par au moins 1 reviewer

---

## 📞 Contacts utiles

- **Spec métier** : `docs/modules/` (01-establishments à 41-notifications)
- **Sprints** : `docs/sprints/` (001 à 028)
- **Reference project** : `F:\VCAM\PROJET_LARAVEL\app\app-de-gestion-des-centres-de-formation`
  (pattern d'infra Docker utilisé pour cette stack)
- **AGENTS.md** : règles d'ingénierie complètes

---

## 🚀 Quick start pour la prochaine session

```bash
# 1. Checkout la branche
cd 'C:\Users\GLC\Desktop\hotel-erp'
git checkout feat/frontend/integration-matrix-and-identity
git pull

# 2. S'assurer que la stack est UP
docker compose -f docker-compose.local.yml --env-file .env.local --project-name hotel-erp-local up -d
docker compose -f docker-compose.local.yml --env-file .env.local --project-name hotel-erp-local ps

# 3. Mesurer l'état initial
docker compose -f docker-compose.local.yml --env-file .env.local --project-name hotel-erp-local exec cpf_local_web sh -c 'cd /app/apps/app && npx tsc --noEmit 2>&1' | tee /tmp/tsc-initial.log
grep -c 'error TS[0-9]\+' /tmp/tsc-initial.log

# 4. Commencer le fix par catégorie 1 (enum string cases)
# 5. Commit, re-measurer, passer à la catégorie suivante
# 6. Répéter jusqu'à 0 erreurs

# 7. Tester les 14 routes principales (voir Étape 4)
# 8. Commit final + push + ouvrir une PR
```

Bon courage ! 🚀
