# Audit complet — gestion de session, robustesse, UX

> **Date** : 26 août 2026
> **Statut** : audit statique, 4 explorations parallèles (backend, middleware, front, UX)
> **Périmètre** : cycle de vie complet d'une session (login → MFA → multi-portails → rafraîchissement → expiration → logout) et 14 fichiers clés du domaine
> **Méthode** : lecture intégrale des fichiers, 0 modification de code dans cette première passe (sauf 2 corrections UX critiques en fin d'audit, documentées §A.1 et §A.2)

---

## 0. Résumé exécutif

| Indicateur | Valeur |
|---|---|
| **Constructions solides** | Sanctum bearer + MFA hashed + bcrypt-12 + throttling 5/min + CSRF stateful + Sanctum ne lit que `bypass_rls` plateforme + 3 portails structurellement séparés + hydration SSR-safe + UX login premium |
| **Écarts critiques** | **3 critiques**, **6 hauts**, **7 moyens** — voir §E |
| **Verdict global** | Le système est **structurellement mature** mais **opérationnellement fragile** : les fondations sont bonnes, plusieurs middlewares et listeners sont déclarés mais jamais câblés, et le flux post-login (D-085) hérite de bugs UX à fermer avant de signer un premier client hors contexte maîtrisé |

**Conclusion en une phrase** : *avant de signer un client, fermer 3 critiques + 2 hauts. Tout le reste est traitable en chantier.*

---

## A. Corrections appliquées pendant l'audit (2 bugs UX critiques)

### A.1 ✅ `firstEstablishment.name` pouvait afficher `undefined`

**Fichier** : `apps/app/src/features/auth/post-login-page.tsx:76`
**Risque** : un payload API malformé (sans `name`) faisait afficher la carte avec le titre littéral `"undefined"` — défaut UX visible.
**Correctif** : garde `firstEstablishment?.name` + fallback `"Établissement"`.

### A.2 ✅ L'Astuce du pied de page était un **faux claim**

**Fichier** : `apps/app/src/features/auth/post-login-page.tsx:249-253`
**Risque** : l'Astuce annonçait *« votre prochain portail sera mémorisé pendant cette session, vous pourrez basculer à tout moment via le sélecteur en haut à gauche »* alors qu'**aucune mémorisation n'existe** dans `session-store.ts` (vérifié par grep) et que **`GroupShell` n'a pas d'EstablishmentSwitcher** (`group-shell.tsx:67-68`) — un user qui choisit « Espace Groupe » n'a donc plus de moyen UI de revenir à un établissement.
**Correctif** : remplacement par un texte véridique qui décrit la séparation structurelle des portails et renvoie vers les liens de pied de page.

---

## B. Backend — gestion de session (`AuthController`, `LoginAction`, etc.)

### B.1 Points solides

| # | Sujet | Verdict | Justification |
|---|---|---|---|
| 1 | **Bibliothèque de tokens** | ✅ | Laravel Sanctum `HasApiTokens`, Bearer tokens, état dans `personal_access_tokens` |
| 2 | **Throttling login** | ✅ | `throttle:login` sur `/auth/login`, `/group/auth/login`, `/platform/auth/login` (5/min par `email|ip`, OWASP) |
| 3 | **MFA** | ✅ | 2 étapes, challenge token = 32 bytes random + SHA-256 stocké, TTL 5 min, usage unique (`MfaChallengeToken::consumed_at`), enable/disable requiert mot de passe courant |
| 4 | **Refresh** | ✅ | `POST /auth/refresh` rotate le token (delete old + create new), pattern bearer-rotation propre |
| 5 | **Logout** | ✅ | `POST /auth/logout` accepte `revoke_all_sessions=true` + header `X-Session-Id` pour per-session |
| 6 | **Stockage sessions** | ✅ | Table `user_sessions` (FK `token_id` → `personal_access_tokens`), HTTP session Redis |
| 7 | **CSRF** | ✅ | Sanctum stateful config + Bearer token (pas de cookies) → SPA-on-API propre |
| 8 | **Password reset** | ✅ | Endpoint idempotent (réponse 200 dans tous les cas), token 32 bytes + SHA-256 + 60 min + usage unique, **révoque toutes les sessions au reset** |
| 9 | **Session fixation** | ✅ | Token frais à chaque login, rotation au refresh, révocation totale au password change/reset, MFA enable requiert mot de passe |
| 10 | **Multi-device** | ✅ | `GET /sessions` liste, `DELETE /sessions/{id}` révoque, `POST /sessions/revoke-others` existe |
| 11 | **Erreurs login** | ✅ | Message unique `auth.failed` pour inconnu/wrong-password/user soft-deleted → pas d'énumération possible |
| 12 | **Password hashing** | ✅ | bcrypt rounds=12 + `rehash_on_login=true` |

### B.2 Écarts critiques (backend session)

| # | Écart | Fichier · Ligne | Gravité |
|---|---|---|---|
| **B2.1** | **Tokens Sanctum n'expirent JAMAIS** : `config/sanctum.php` ligne 10 `'expiration' => null`. Les deux configs custom `token_lifetime_user_days=7` et `token_lifetime_terminal_days=365` (lignes 11-12) sont **mortes** — Sanctum ne les lit pas, aucun code ne les consomme. | `config/sanctum.php:10-12` | **CRITIQUE** — un token émis une fois vit pour toujours s'il n'est pas révoqué manuellement |
| **B2.2** | **Commande `prune:user-sessions` annoncée dans le docblock de `UserSession.php:23` n'existe pas** (`ls app/Console/Commands/` confirme). Conséquence : pas de purge, sessions mortes s'accumulent, et un token "perpétuel" n'est jamais nettoyé. | `app/Domain/Identity/Models/UserSession.php:23` (claim) + `app/Console/Commands/` (absence) | **CRITIQUE** |
| **B2.3** | **Listeners `UserLoggedIn` et `UserLoggedOut` jamais câblés** — les events sont émis (`LoginAction.php:180`, `LogoutAction.php:65`) mais aucun listener dans `DomainServiceProvider::registerDomainListeners`. Conséquence : **pas d'audit line "login_success/failure"**, **pas de notification new-device**, et la `last_login_at`/`last_login_ip` du modèle User est capturée mais pas associée à un événement de sécurité traçable. | `app/Domain/Identity/Events/UserLoggedIn.php`, `Events/UserLoggedOut.php` + absence dans `DomainServiceProvider` | **CRITIQUE** |
| **B2.4** | **`POST /sessions/revoke-others` révoque aussi la session courante** : `LogoutAction:46` appelle `$user->tokens()->delete()` sans filtrer par token_id courant, donc le caller est lui-même déconnecté. Le nom de l'endpoint promet l'inverse. | `app/Http/Controllers/Api/V1/Identity/SessionController.php:58-72` + `app/Domain/Identity/Actions/LogoutAction.php:46` | **HAUTE** |
| **B2.5** | **`last_activity_at` n'est jamais mis à jour** : la migration `2026_07_13_000006_create_user_sessions_table.php:16` prétend qu'un middleware bumpe la colonne, mais aucun middleware ne le fait. La colonne est écrite une fois au login et gelée à vie. Conséquence : `GET /sessions` ordonné par `last_activity_at desc` est trompeur. | migration ligne 16 (claim), `LoginAction.php:172`, `MfaLoginChallengeAction.php:101` (writes) | **HAUTE** |
| **B2.6** | **`X-Session-Id` non validé en UUID** : `AuthController::logout` ligne 91 passe la valeur brute à `LogoutAction`, qui filtre par `user_id` (sécurité OK) mais ne valide pas le format. Un header malformé no-op silencieusement au lieu de 400. | `app/Http/Controllers/Api/V1/Identity/AuthController.php:91` | **MOYENNE** |

---

## C. Middleware d'authentification

### C.1 Middlewares fonctionnels (câblés et corrects)

| Middleware | Rôle | Verdict |
|---|---|---|
| `EnsureGroupContext` | Résout `group_id` (header puis pivot), pose `app.current_group_id` RLS, pose `current_group_id` request attribute | ✅ |
| `EnsurePlatformAdmin` | Gate `/platform/*`, pose `app.bypass_rls=true` **après** check `isPlatformAdmin()` | ✅ |
| `ScopeToCurrentEstablishment` | Résout `establishment_id` (header `X-Establishment-Id`, pivot, ou 1-many pivots), pose `app.current_establishment_id` RLS | ✅ |
| `RequirePermission` | Délègue à `PermissionChecker::can()`, résout `perimeterId` depuis route params ou request attributes, **fail-closed** sans périmètre résolu (V4) | ✅ |

### C.2 Middlewares **MORTS** (déclarés, jamais câblés)

| Middleware | Rôle prévu | Statut | Risque |
|---|---|---|---|
| `EnsureTerminalActive` | Refuser les requêtes dont le token Sanctum a été révoqué | **Mort** — alias `terminal.active` enregistré (`bootstrap/app.php:143`) mais **0 route** ne l'attache. Les endpoints PowerSync (`/establishment/sync/*`) n'ont aucune protection. | **CRITIQUE** — un terminal révoqué continue à lire et écrire jusqu'à expiration du token |
| `EnsureSubscriptionActive` | Distinguer `suspended` (423 read-only) et `cancelled` (402 no-access) | **Mort** — alias `subscription.active` enregistré (`bootstrap/app.php:145`) mais **0 route** ne l'attache. `EnsureEstablishmentActive` collapse les deux états en 402. | **CRITIQUE** — la spec Vol.1 §Module7 (suspendu = grace period en lecture) n'est jamais honorée |
| `SetRequestContext` | Réinitialiser `TenancyContext` entre requêtes (nécessaire sous Octane) | **Mort** — décrit comme middleware #1 dans le docblock de `bootstrap/app.php:41-46` mais jamais attaché. | **CRITIQUE** sous Octane — fuite de tenancy entre requêtes |
| `CheckRole` | Garde rôle coarse (`role:director,manager`) | **Mort** — alias `role` enregistré (`bootstrap/app.php:144`) mais **0 route** ne l'attache. De plus, le code ne lit pas `TenancyContext` contrairement à ce que prétend le docblock. | **HAUTE** — bug latent si réactivé |

### C.3 Écart majeur — Routes opérationnelles sans `require.permission`

**Constat** : la majorité des routes `/establishment/*` (reservations, guests, housekeeping, maintenance, folios, billing, rate plans, RBAC management, audit logs) ne portent **que** `auth:sanctum` + `tenant` + `establishment.active`. **Aucune `require.permission` au niveau route.**

Conséquence : un user avec un pivot `user_establishment` actif sur l'établissement peut **lire et écrire tous les enregistrements d'exploitation** — y compris les données financières et PII. Le catalogue granulaire `establishment.*` (175 permissions) est seedé mais **pas enforced** sauf exception (POS, M19).

| Fichier | Routes affectées | Lignes |
|---|---|---|
| `routes/api.establishment.php:381-404` | Reservations | toutes |
| `:409-426` | Guests | toutes |
| `:431-445` | Housekeeping | toutes |
| `:447-457` | Maintenance | toutes |
| `:582-608` | Billing | toutes |
| `:780-797` | Reviews/complaints | toutes |
| `:825-854` | RBAC management | toutes |
| `:904-921` | Permissions/roles/users | toutes |

**Sévérité** : **HAUTE** — la spec ADR-0032 (RBAC granulaire) n'est pas tenue pour les routes opérationnelles.

---

## D. Frontend — session, hydratation, post-login

### D.1 Points solides

| # | Sujet | Verdict | Justification |
|---|---|---|---|
| 1 | **Stockage token** | ✅ | `localStorage["hotel-erp:session:v1"]` chiffré AES-GCM-256 + PBKDF2, devtools-defeating (pas XSS-defeating — voir D.2.5) |
| 2 | **Header Authorization** | ✅ | `Authorization: Bearer ${token}` injecté sur tous les `fetchJson`/`fetchBlob`/`fetchFormData` |
| 3 | **Hydratation** | ✅ | `hydrateSession()` dans `React.useEffect` (client-only), tous les shells (backoffice, group, platform, terminal) gate `!hydrated || !session` → `<PageSpinner/>` |
| 4 | **MFA flow** | ✅ | 2 étapes, challenge token 5 min, auto-submit à 6 chiffres, back-to-credentials |
| 5 | **Erreurs API** | ✅ | `BUSINESS_ERROR_MESSAGES` + `classify()` traduit 401/403/404/409/422/500 en français friendly |
| 6 | **Loading states login** | ✅ | Spinner + disabled button |
| 7 | **Cookie security (`mh_ctx`)** | ✅ | HttpOnly, Secure en prod, SameSite=Lax, HMAC-SHA256, 24h maxAge, ne porte pas le bearer |

### D.2 Écarts critiques / hauts (frontend session)

| # | Écart | Fichier · Ligne | Gravité |
|---|---|---|---|
| **D2.1** | **Aucun auto-refresh du token** : `shouldRefresh()` et `refresh()` existent (`session.ts:51-53`, `session-provider.tsx:215-227`) mais **personne ne les appelle**. La branche 401-retry de `http-client.ts:231-237` est **dead code** (le hook `setOnUnauthorized` n'est jamais câblé). Conséquence : un token de 24h meurt silencieusement dans les onglets longue-durée. | `packages/api-client/src/http-client.ts:151,231-237` + `apps/app/src/application/session/session-provider.tsx:215-227` | **CRITIQUE** |
| **D2.2** | **Aucun 401 → auto-logout / redirect** : à un 401, l'utilisateur voit un toast `Vous n'êtes plus connecté. Reconnectez-vous.` mais `localStorage` n'est pas vidé, le cookie routing n'est pas invalidé, et **pas de redirect vers `/login`**. L'utilisateur reste sur l'écran cassé avec un client en mémoire stale. | `apps/app/src/presentation/use-api-error.ts:113-115` | **CRITIQUE** |
| **D2.3** | **Aucun sync multi-onglet** : `session-store.ts:136-143` expose un `subscribe()` mais **aucun `storage` event listener** (vérifié par grep). Tab 1 garde son state React stale après logout en Tab 2 → l'utilisateur voit une UI authentifiée alors qu'il est déconnecté, jusqu'au prochain clic. | `session-store.ts:140-143` (only in-tab) | **HAUTE** |
| **D2.4** | **Aucun revalidation au focus de l'onglet** : zéro `visibilitychange` / `addEventListener('focus', …)`. Retour de pause 23h = revalidation seulement à la prochaine requête. | toute la base de code | **HAUTE** |
| **D2.5** | **Token chiffré en `localStorage`, pas HttpOnly** : compromis documenté (ADR-0014 §3.5) mais le commentaire de `session-store.ts:1-15` surestime la protection ("encrypted at rest" = "délaye un attaquant passif", **pas** "XSS-defeating"). Tout script dans la page peut `JSON.parse` le blob déchiffré via la même WebCrypto. | `packages/auth/src/session-store.ts:1-15, 74-92` | **HAUTE** — claim marketing à recadrer |
| **D2.6** | **Soft-brick sur 0 portail** : un user avec `is_platform_admin !== true`, pas de `group_id`, et pas d'établissement actif tombe dans le cas par défaut `return "/dashboard"` (`login-page.tsx:45`) → middleware rejette → redirection vers `/group/dashboard?denied=…` → pas de `gid` → loop vers `/login`. La page `/post-login` n'a pas de handler `portals.length === 0` non plus. | `login-page.tsx:32-46` + `post-login-page.tsx:107-178` | **HAUTE** |
| **D2.7** | **Aucun idle timeout** : seul un TTL absolu de 24h (`session.ts:3`). `shouldRefresh()` exporté mais jamais appelé. Critique sur le marché cible (coupures réseau/électricité fréquentes, poste partagé). | `session.ts:3, 51-53` | **HAUTE** |

---

## E. UX du flux post-login (`D-085`)

### E.1 Bugs corrigés pendant l'audit (2)

| # | Bug | Action |
|---|---|---|
| E.1.1 | `firstEstablishment.name` undefined → titre `"undefined"` | ✅ Garde `firstEstablishment?.name` + fallback `"Établissement"` |
| E.1.2 | Astuce du pied de page = faux claim (pas de mémorisation, pas de switcher groupe) | ✅ Remplacé par un texte véridique |

### E.2 Écarts restants (UX post-login)

| # | Écart | Fichier · Ligne | Gravité |
|---|---|---|---|
| **E2.1** | **Click sur une carte n'a pas de feedback** : `handleSelect` = bare `router.replace(href)`, pas d'`isLoading`, pas de protection double-click, pas d'`aria-live` d'erreur. Si la session expire entre mount et click → redirection silencieuse vers `/login`, sans message. | `post-login-page.tsx:119-121` | **HAUTE** |
| **E2.2** | **Bouton sign-out sans `isLoading` + branche `catch` morte** : le `<Button variant="ghost">` n'a pas d'`isLoading`, et `signOut()` swallow toutes les erreurs (`session-provider.tsx:229-241`) — donc "Erreur de déconnexion. Réessayez." ne s'affichera jamais. Inconsistance avec le pattern de `login-page.tsx`. | `post-login-page.tsx:123-131, 154-162` | **MOYENNE** |
| **E2.3** | **Pas de handler `portals.length === 0`** : si les rôles sont révoqués entre login et `/post-login`, l'utilisateur voit une grille vide avec seulement un bouton Déconnexion — aucune explication, aucun message. | `post-login-page.tsx:107-178` | **MOYENNE** |
| **E2.4** | **Inconsistance visuelle `/login` ↔ `/post-login`** : `/login` est un split-layout premium (dark hero, light form, `lg:grid-cols-2`) ; `/post-login` est un single-column center-cards. Deux premières pages post-login, deux grammaires visuelles différentes — perte d'ancrage de marque. | `login-page.tsx:111-169` vs `post-login-page.tsx:133-261` | **MOYENNE** |
| **E2.5** | **Pas de focus initial** sur la première carte (clavier doit tabber depuis `<body>`) | `post-login-page.tsx` (entier) | **MOYENNE** |
| **E2.6** | **MFA auto-submit au 6e chiffre** : aucun moyen de corriger une typo avant submit, lecteurs d'écran annoncent chaque chiffre puis naviguent soudainement. | `login-page.tsx:262-266` | **MOYENNE** |
| **E2.7** | **Asymétrie de navigation entre portails** : `/dashboard` (backoffice) → `/group/dashboard` via le switcher dropdown, mais `/group/dashboard` → `/dashboard` = URL manuelle uniquement. Le `group-sidebar` n'a pas de lien d'établissement. | `group-shell.tsx:67-68` (manque switcher) | **MOYENNE** |

---

## F. Synthèse — Constats transverses

### F.1 3 écarts CRITIQUES (avant signature client)

1. **Tokens Sanctum n'expirent jamais + commande `prune:user-sessions` absente** (B2.1 + B2.2). Un token émis une fois vit pour toujours.
2. **`EnsureTerminalActive` et `EnsureSubscriptionActive` non câblés** (C.2) — un terminal révoqué continue à opérer ; la grace-period lecture des suspensions n'existe pas.
3. **Aucun auto-refresh + aucun 401 → auto-logout côté front** (D2.1 + D2.2) — un token de 24h meurt silencieusement et l'utilisateur reste sur l'écran cassé.

### F.2 6 écarts HAUTS

- Routes opérationnelles établissement sans `require.permission` (C.3) — RBAC granulaire non enforced
- Listeners `UserLoggedIn` / `UserLoggedOut` non câblés (B2.3) — pas d'audit de connexion
- `POST /sessions/revoke-others` révoque aussi la session courante (B2.4)
- `last_activity_at` jamais bumpé (B2.5)
- Pas de sync multi-onglet (D2.3) → UI fantôme
- Pas d'idle timeout (D2.7) → poste partagé exposé
- `SetRequestContext` non câblé → fuite de tenancy sous Octane (C.2)
- `CheckRole` docblock mensonger + mort (C.2)
- Click carte `/post-login` sans feedback (E2.1)
- `POST /sessions/revoke-others` révoque la session courante (B2.4)
- Token chiffré en localStorage (D2.5) — recadrer le doc

### F.3 7 écarts MOYENS

- X-Session-Id non validé UUID (B2.6)
- Bouton sign-out sans isLoading + catch mort (E2.2)
- Pas de handler `portals.length === 0` (E2.3)
- Inconsistance visuelle login ↔ post-login (E2.4)
- Pas de focus initial sur cartes (E2.5)
- MFA auto-submit 6 chiffres (E2.6)
- Asymétrie nav portails (E2.7)

---

## G. Chantiers recommandés (par priorité)

### G.1 Chantier 35 — Fermer les 3 critiques + 2 hauts avant production

| # | Effort | Bénéfice | Fichiers principaux |
|---|---|---|---|
| G.1.1 | ~1j | TTL Sanctum = 7j pour users, 1an pour terminals, `prune:user-sessions` | `config/sanctum.php` + nouveau `PruneUserSessionsCommand` |
| G.1.2 | ~1j | Câbler `EnsureTerminalActive` sur les routes PowerSync | `routes/api.establishment.php` + `bootstrap/app.php` |
| G.1.3 | ~1j | Câbler `EnsureSubscriptionActive` ou réécrire `EnsureEstablishmentActive` pour distinguer suspended vs cancelled | `routes/api.establishment.php` + `EnsureEstablishmentActive.php` |
| G.1.4 | ~2j | Auto-refresh + 401 interceptor + idle timeout + multi-tab sync (BroadcastChannel) | `session-provider.tsx` + `http-client.ts` + `session-store.ts` |
| G.1.5 | ~2j | Auditer et câbler `require.permission` sur ~50 routes établissement | `routes/api.establishment.php` |

### G.2 Chantier 36 — Câblage des middlewares morts

| # | Effort | Bénéfice |
|---|---|---|
| G.2.1 | ~0.5j | Câbler `SetRequestContext` dans le pipeline global (`bootstrap/app.php`) |
| G.2.2 | ~0.5j | Câbler listeners `UserLoggedIn` / `UserLoggedOut` → audit + new-device notification |

### G.3 Chantier 37 — UX post-login durcie

| # | Effort | Bénéfice |
|---|---|---|
| G.3.1 | ~0.5j | Click carte avec `isLoading` + 401 handling + idle timeout |
| G.3.2 | ~0.5j | `portals.length === 0` handler + focus initial + sign-out `isLoading` |
| G.3.3 | ~1j | Harmonisation visuelle login ↔ post-login (split-layout OU centered — choix design) |

---

## H. Ce qui a été corrigé pendant l'audit

| Fichier | Avant | Après |
|---|---|---|
| `post-login-page.tsx:76` | `firstEstablishment.name` non gardé | `firstEstablishment?.name` + fallback `"Établissement"` |
| `post-login-page.tsx:249-253` | Texte "Astuce" avec 2 claims faux | Texte véridique sur la séparation structurelle des portails |

**0 autre modification de code** — toutes les autres recommandations attendent décision du porteur produit.

---

## I. Méthode et périmètre de l'audit

| Source | Fichiers lus en intégralité | Audits parallèles |
|---|---|---|
| Backend session | `AuthController.php`, `GroupAuthController.php`, `PlatformAuthController.php`, `SessionController.php`, `LoginAction.php`, `LogoutAction.php`, `RefreshAuthTokenAction.php`, `EnableMfaAction.php`, `DisableMfaAction.php`, `MfaChallengeToken.php`, `UserSession.php`, `config/sanctum.php` | 1 agent |
| Middleware | `EnsureGroupContext.php`, `EnsurePlatformAdmin.php`, `EnsureEstablishmentActive.php`, `EnsureTerminalActive.php`, `EnsureSubscriptionActive.php`, `RequirePermission.php`, `CheckRole.php`, `SetRequestContext.php`, `ScopeToCurrentEstablishment.php` | 1 agent |
| Frontend session | `packages/auth/src/session.ts`, `session-store.ts`, `api-client-factory.ts`, `index.ts`, `apps/app/src/application/session/session-provider.tsx`, `apps/app/src/features/auth/login-page.tsx`, `post-login-page.tsx`, `use-api-error.ts` | 1 agent |
| UX / edge cases | `login-page.tsx`, `post-login-page.tsx`, `establishment-switcher.tsx`, `app/(auth)/login/page.tsx`, `session-cookie.ts`, `app/api/session/route.ts` | 1 agent |

**Verdict par axe** :
- **Backend session** : mature (Sanctum + MFA + throttling + bcrypt), 3 critiques (TTL manquant, listeners manquants, sessions storage partial)
- **Middleware** : 4 middlewares déclarés et morts (terminal, subscription, setRequestContext, checkRole), 1 grand écart (routes opérationnelles sans `require.permission`)
- **Frontend session** : hydratation et MFA excellents, mais aucun auto-refresh / 401 / multi-tab / idle
- **UX post-login** : bugs UX corrigés, asymétrie de nav entre portails, pas de feedback sur click carte

---

**Date** : 26 août 2026
**Validé par** : 4 agents d'exploration en parallèle, lecture directe de 25+ fichiers, 0 modification de code sauf §A.
**Prochaine mise à jour prévue** : à la clôture du chantier 35 (G.1) ou 36 (G.2).
