# ADR-0016 — Frontend Authentication Session Flow (client + server)

- **Statut** : Accepté
- **Date** : 2026-07-30
- **Décideurs** : Tech Lead, Lead dev frontend
- **Supersède** : aucune

## Contexte

Le frontend Next.js doit gérer une session Sanctum (token bearer + refresh) dans **deux contextes distincts** :

1. **Client Components** (côté navigateur) : session dans `localStorage` chiffrée, exposée via un React Context (`SessionProvider`) — utilisée par tous les hooks TanStack Query, le state Zustand, les composants interactifs.
2. **Server Components** (côté Next.js runtime) : session forwardée par cookie (via `auth/session-server.tsx`) — utilisée par les pages publiques, le marketing, le onboarding.

Les deux contextes doivent rester synchronisés (le login met à jour les deux ; le logout invalide les deux).

Le token Sanctum est par défaut très sensible (accès API complet au tenant). On ne peut pas le stocker en clair dans `localStorage` (XSS). On utilise donc :

- **Chiffrement AES-GCM 256-bit** avec PBKDF2 (100k iter, SHA-256), IV de 12 bytes random.
- **Stockage** sous la clé `hotel-erp:v1`.
- **`APP_SECRET`** : constante de build hardcoded (note explicite : "NOT a substitute for server-side hardening" — la protection réelle vient de l'isolation de l'origine, du CSP et de la durée de session courte).

Le MFA est géré via un branchement sur `ApiError.status === 202` retourné par `/auth/login` : le composant `LoginForm` détecte ce code et bascule vers un second formulaire où l'utilisateur saisit son code TOTP.

## Décision

On adopte le pattern suivant (cf. `apps/app/src/application/auth/session-provider.tsx:204` + `apps/app/src/application/auth/session-server.tsx:91` + `packages/auth/session-store.ts:242`) :

| Élément | Implémentation |
|---|---|
| Stockage client | `localStorage["hotel-erp:v1"]` chiffré AES-GCM 256-bit |
| Stockage server | Cookie httpOnly forwarded depuis `/api/v1/auth/me` |
| TTL | 24h par défaut (`DEFAULT_SESSION_TTL_MS`), refresh 60s avant expiration (`SESSION_REFRESH_MARGIN_MS`) |
| Header HTTP | `Authorization: Bearer <token>` (sanctum) + `X-Establishment-Id: <uuid>` (multi-tenant) |
| MFA | Détection `status === 202` côté client, second form TOTP |
| Logout | Invalide le token Sanctum côté serveur + efface le localStorage + redirect |

## Conséquences

### Positives

- ✅ Session transparente entre Server et Client Components (pas de double-fetch).
- ✅ Token chiffré en localStorage réduit drastiquement la surface XSS.
- ✅ Refresh automatique 60s avant expiration évite les coupures utilisateur.
- ✅ MFA intégré nativement sans plugin tiers.

### Négatives (assumées)

- ⚠️ `APP_SECRET` hardcodé : tout build est lié à un seul secret. Rotation = rebuild + redéploiement. Acceptable en V1 (Secret Manager V2 dans Phase D2).
- ⚠️ Si l'utilisateur efface son localStorage manuellement, la session est perdue (fallback : redirect /login).
- ⚠️ Le chiffrement AES-GCM côté client n'est pas un secret — c'est un *obfuscation*. La sécurité réelle repose sur la brièveté du TTL et le CSP.

## Alternatives considérées

- **Cookies httpOnly uniquement** (rejetée) : incompatible avec Server Components Next.js qui s'exécutent dans un contexte où le localStorage est accessible mais pas les cookies httpOnly établis par le navigateur. On aurait dû tout passer en Client Components, perte de perf.
- **JWT en cookie non httpOnly** (rejetée) : exposé à XSS.
- **Refresh token via cookie httpOnly + access token en mémoire** (rejetée pour V1, à reconsidérer en Phase 2) : meilleure sécurité, mais plus complexe à synchroniser entre Server/Client Components.

## Liens

- `apps/app/src/application/auth/session-provider.tsx`
- `apps/app/src/application/auth/session-server.tsx`
- `packages/auth/session-store.ts`
- `packages/auth/session.ts`
- ADR-0005 (API response format — `meta.request_id` est propagé dans les logs session)