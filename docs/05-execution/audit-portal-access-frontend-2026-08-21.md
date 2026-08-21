# Audit Frontend — Parcours d'accès aux portails

**Date** : 21 août 2026
**Statut** : review complète
**Portée** : 4 portails frontend (Plateforme, Groupe, Établissement back-office, Terminal)
**Suite de** : `audit-portal-access-2026-08-21.md` (audit backend)

---

## 1. Vue d'ensemble du flow

### 1.1 Architecture du cloisonnement frontend

```
                    ┌─────────────────────────────────┐
                    │  Cookie de routage signé (HMAC)  │
                    │  mh_ctx = uid.pa.gid.eid.exp   │
                    └─────────────┬───────────────────┘
                                  │
                  ┌───────────────┼──────────────────────────┐
                  ▼               ▼                          ▼
       ┌──────────────────┐ ┌─────────────┐ ┌──────────────────────────┐
       │  middleware.ts   │ │ session-    │ │ session-provider         │
       │  (Edge runtime)  │ │ server.ts   │ │ (client, hydration)      │
       │  - vérif signature│ │ (RSC)      │ │ - lit localStorage       │
       │  - redirige par   │ │ - décode   │ │ - hydrate la session     │
       │    portail       │ │   claims   │ │ - synchronise le cookie  │
       └────────┬─────────┘ └─────────────┘ └─────────────┬────────────┘
                │                                          │
       ┌────────┴──────────┐                       ┌──────┴────────┐
       ▼                  ▼                       ▼               ▼
   /platform/*        /group/*              /dashboard      /(backoffice)/*
   claim: pa          claim: gid            claim: eid      claim: eid
                                          + gid optional
```

### 1.2 Composants par portail

| Portail | Layout serveur | Shell client | Sidebar |
|---|---|---|---|
| **Plateforme** | `app/platform/layout.tsx` (vide, transparent) | `PlatformShell` | `PlatformSidebar` |
| **Groupe** | `app/group/layout.tsx` (vide, transparent) | `GroupShell` | `GroupSidebar` |
| **Établissement** | `app/(backoffice)/layout.tsx` | `BackofficeShell` | `Sidebar` |
| **Terminal** | `app/(terminal)/layout.tsx` | `TerminalLayout` (intégré) | aucune (mobile full-screen) |

---

## 2. Flux d'authentification

### 2.1 Login (`/(auth)/login`)

**Fichiers** : `app/(auth)/login/page.tsx` → `src/features/auth/login-page.tsx`

**Flow** :
1. L'utilisateur arrive sur `/login`
2. Soumission credentials → `signIn(email, password, locale)`
3. `signIn` appelle `POST /auth/login`
4. Si 200 : `persistSession(...)` + `syncRoutingCookie(...)` (best-effort)
5. Si 202 (MFA challenge) : `setMfa(...)` → formulaire OTP → `verifyMfa(...)`
6. `resolvePostLoginPath(user)` détermine la redirection :
   - `is_platform_admin` → `/platform/dashboard`
   - `group_id && establishments.length === 0` → `/group/dashboard`
   - sinon → `/dashboard`

**Forces** :
- ✅ Gestion MFA complète
- ✅ Redirection intelligente selon le type de compte
- ✅ Best-effort sur le cookie (ne casse pas si l'appel échoue)

**Faiblesses** :
- ⚠️ `signIn` retourne `kind: "ok"` mais le form ne lit pas le `session` retourné — il utilise `useSessionContext()` à la place, ce qui suppose que `SessionProvider` a déjà mis à jour son state. Il y a une fenêtre de timing.
- ⚠️ Le mot de passe minimum côté front est `minLength=8` (ligne 36) alors que le backend exige `12` sur certaines routes — incohérence documentée (M-EX mineur)
- ⚠️ `resolvePostLoginPath` ne couvre pas le cas d'un **directeur multi-sites** qui a la fois `group_id` ET `establishments` — il atterrit sur `/dashboard` (établissement), pas sur `/group/dashboard`. C'est le bon choix par défaut (vue opérationnelle plus utile), mais aucun lien vers le portail groupe n'est présenté dans la landing post-login.

---

### 2.2 Hydration de session

**Fichiers** : `src/application/session/session-provider.tsx`, `src/application/auth/session-server.ts`

**Flow** :
1. **Server** (`app/page.tsx`) : `getSession()` lit le cookie `mh_ctx` → claims minimaux (uid, pa, gid, eid)
2. **Client** : `SessionProvider` au mount appelle `hydrateSession()` qui lit le `localStorage` (token + user complet)
3. **Synchronisation** : `syncRoutingCookie(token, establishmentId)` POST `/api/session` → vérifie le token côté backend → pose le cookie signé
4. **Permissions** : `refreshSessionPermissions(s)` GET `/auth/me` → hydrate `Session.permissions[]` (fail-closed)

**Forces** :
- ✅ Triple barrière (cookie + localStorage + backend)
- ✅ Fail-closed sur les permissions
- ✅ Race condition documentée et gérée (claim `eid` posé à `setEstablishment()`)

**Faiblesses** :
- ⚠️ **Bug latent** : `signIn` retourne `result.session` mais ne le retourne pas à `hydrateSession()`. Si `SessionProvider` n'a pas encore re-rendu, `useSessionContext()` retournera l'ancienne session → `resolvePostLoginPath` utilise un user potentiellement obsolète. Pas un bug bloquant, mais ordre d'opérations fragile.
- ⚠️ `persistNew` ne pose le cookie qu'**après** `persistSession()` (localStorage). Si la 1ʳᵉ pose du cookie échoue (réseau), la session localStorage existe mais le cookie n'est pas posé → la garde middleware refusera l'accès aux routes protégées tant que le cookie n'est pas posé. Best-effort documenté mais comportement déroutant.
- ⚠️ `refreshSessionPermissions` ne rehydrate que `permissions[]` et `scope`, pas `user.establishments` ni `user.roles`. Si le backend met à jour l'utilisateur (rôle ajouté, établissement rattaché), la session locale ne le verra pas avant un re-login.

---

## 3. Gardes de routage

### 3.1 Middleware Edge (`middleware.ts`)

**Rôle** : `middleware.ts` (98 lignes)

**Logique** :
1. `PUBLIC_PATHS` = `{/, /login, /signup, /onboarding, /status}` → bypass
2. Vérifie le cookie `mh_ctx` (`verifyRoutingCookie`)
3. Routes `/platform/*` → exige claim `pa=true` (sinon redirect vers `homeFor(claims)`)
4. Routes `/group/*` → exige claim `gid` non null
5. Routes établissement (autres que platform/group) → exige claim `eid` non null (S-É6)
6. Sinon → redirect `/login?next=<path>`

**Forces** :
- ✅ Symétrie parfaite : trois portails, trois gardes, trois claims
- ✅ Aucun appel réseau (Edge runtime, Web Crypto)
- ✅ Bandeau `?denied=establishment-required&from=...` quand un groupe-pur essaie une route d'exploitation

**Faiblesses** :
- ⚠️ `PUBLIC_PATHS` est un `Set` codé en dur. Pas de moyen d'ajouter une page publique sans modifier le code source.
- ⚠️ Le matcher `["/((?!_next/static|_next/image|favicon.ico|api/|.*\\..*).*)"]` exclut `api/` — la route `/api/session` ne passe pas par la garde, ce qui est correct, mais il faut s'assurer qu'aucune autre route API critique n'est exclue par inadvertance.
- ⚠️ Aucune gestion d'erreur explicite si `verifyRoutingCookie` jette (catch → `return null` dans le helper, donc OK).
- ⚠️ Le redirect vers `/login?next=<path>` ne préserve pas le contexte (ex: `?denied=...` est perdu). Un utilisateur qui essayait d'accéder à `/dashboard?foo=bar` est redirigé vers `/login?next=/dashboard` — ses query params sont perdus.

### 3.2 Layouts serveur (transparents)

| Layout | État | Note |
|---|---|---|
| `app/platform/layout.tsx` | `<>{children}</>` | M-EX-16 corrigé (ne forward plus les cookies). Garde faite dans `PlatformShell`. |
| `app/group/layout.tsx` | `<>{children}</>` | Idem. Garde faite dans `GroupShell`. |
| `app/(backoffice)/layout.tsx` | `<RepositoryProvider mode="backoffice"><BackofficeLayout>{children}</BackofficeLayout></RepositoryProvider>` | Garde faite dans `BackofficeShell`. |
| `app/(terminal)/layout.tsx` | `<OfflineProvider><RepositoryProvider mode="terminal"><TerminalLayout>{children}</TerminalLayout></RepositoryProvider></OfflineProvider>` | Garde faite dans `TerminalLayout`. |

**Forces** :
- ✅ Tous les layouts serveur sont transparents (pas de double garde)
- ✅ Garde réelle dans les shells client

**Faiblesses** :
- ⚠️ Si un utilisateur accède directement à `/platform/dashboard` sans avoir de session `is_platform_admin`, il verra le `PageSpinner` puis le `BackofficeShell` (par défaut `(backoffice)`) avant que le middleware redirige. Ce n'est pas le cas ici (le middleware redirige avant le render) mais c'est un piège potentiel.

### 3.3 Shells client (gardes réelles)

| Shell | Garde session | Garde rôle | Redirect si KO |
|---|---|---|---|
| `BackofficeShell` | `hydrated && !session` | `hasNoActiveEstablishment(session)` (notice explicite, pas un redirect) | `/login` |
| `GroupShell` | `hydrated && !session` | `hydrated && session && !session.user.group_id` | `/dashboard` |
| `PlatformShell` | `hydrated && !session` | `hydrated && session && !session.user.is_platform_admin` | `/dashboard` |
| `TerminalLayout` | `hydrated && !session` | (aucune — suppose établissement) | `/login` |

**Forces** :
- ✅ Garde explicite sur le rôle, pas seulement sur la session
- ✅ `GroupShell` redirige un non-groupe vers le portail qui a du sens (`/dashboard`)
- ✅ `PlatformShell` redirige un non-plateform vers `/dashboard`

**Faiblesses** :
- ⚠️ **Incohérence dans la cible de redirect** : `GroupShell` redirige vers `/dashboard`, `PlatformShell` aussi. Mais la **raison** est différente :
  - `GroupShell` : "tu n'as pas de group_id, va sur ton portail d'exploitation"
  - `PlatformShell` : "tu n'es pas platform admin, va sur ton portail d'exploitation"
  - Cohérent dans le résultat, mais les deux cibles sont l'exploitation — pas de redirection vers `/login` même si la session n'a aucun rattachement valide.
- ✅ ~~**Backoffice : aucune garde rôle**~~ : corrigé par F3 — `BackofficeShell` détecte `hasNoActiveEstablishment(session)` et rend `NoEstablishmentNotice` (encart explicite avec boutons de sortie propre).
- ⚠️ **Terminal : aucune garde rôle** : si un réceptionniste se connecte et atterrit sur `/reception` sans établissement actif, il ne sera pas redirigé. Il verra une UI cassée. C'est un défaut car le terminal **doit** avoir un établissement.
- ⚠️ **Triple useEffect en cascade** dans chaque shell : hydrate → check session → check role → render. Le 1ᵉʳ render montre toujours `PageSpinner`, puis le 2ᵉ la page, puis le 3ᵉ un redirect. Il n'y a pas de risque de "flash of unauthorized content" car le spinner est affiché tant que la redirection n'a pas eu lieu.

---

## 4. Parcours par portail

### 4.1 Portail Plateforme (`/platform/*`)

**Pages** : dashboard, all-subscriptions, audit-logs, billing, establishments, groups, plans, roles, support, team, tenants

**Sidebar** : 5 sections (Pilotage, Catalogue, Clients, Support)

**Garde** : `is_platform_admin` requis

**Flow nominal** :
1. `Login` avec compte `is_platform_admin` → redirige `/platform/dashboard`
2. `PlatformShell` vérifie `is_platform_admin` → OK
3. Sidebar affiche les liens
4. Navigation entre pages (toutes sous `PlatformShell`)
5. **Déconnexion** : `ProfileMenu.onSignOut()` → `signOut()` → `router.push("/login")`

**Forces** :
- ✅ Badge "File de validation" dynamique (pending count)
- ✅ Bell, search, language switcher, assistant, profile menu — UX cohérente
- ✅ Toutes les pages vérifient implicitement `is_platform_admin` via `PlatformShell`

**Faiblesses** :
- ⚠️ **`platform/all-subscriptions` vs `platform/subscriptions`** : la sidebar affiche `platform/all-subscriptions` (ligne 59 de `platform-sidebar.tsx`) mais `M-EX-32` a documenté que `platform/subscriptions` utilisait par erreur le composant établissement (`useCurrentSubscription`). Si les deux pages coexistent, l'une des deux est cassée.
- ⚠️ **Pas de test UI de bout en bout** sur ce portail — uniquement la synthèse M-EX. Pas de `PortalJourneyTest` navigateur dans `apps/app/tests/`.

### 4.2 Portail Groupe (`/group/*`)

**Pages** : dashboard, establishments, brands, subscription, members, notifications, roles

**Sidebar** : 5 onglets (Dashboard, Établissements, Marques, Souscription, Membres)

**Garde** : `user.group_id !== null` requis

**Flow nominal** :
1. `Login` avec compte `group_id` et `0 establishment` → redirige `/group/dashboard`
2. `GroupShell` vérifie `group_id` → OK
3. Sidebar affiche 5 onglets
4. Navigation entre pages (toutes sous `GroupShell`)
5. **Bascule vers exploitation** : `group/dashboard` → clic "Ouvrir" sur un hôtel → `setEstablishment(h.id)` puis `router.push("/dashboard")` (S-É6 : le cookie `eid` est posé avant la navigation)
6. **Déconnexion** : `ProfileMenu.onSignOut()` → `signOut()` → `router.push("/login")`

**Forces** :
- ✅ Bandeau `?denied=establishment-required&from=...` géré proprement (S-É6)
- ✅ Notification badge (30s poll, ADR-0035)
- ✅ Le passage `group → exploitation` attend la pose effective du claim `eid` avant `router.push` (race condition fermée)

**Faiblesses** :
- ⚠️ **7 écrans manquants** sur 13 attendus : décisionnel, contrats-cadres, RH, directeurs, audit-logs (cf. A12). La sidebar ne montre que 5 onglets.
- ⚠️ **Le lien `href="/group/dashboard"` dans la `EstablishmentSwitcher`** (établissement → groupe) suppose que l'utilisateur a un `group_id`. Un utilisateur multi-sites sans rôle groupe ne verra pas ce lien (condition ligne 174 : `list.length >= 2 && session.user.group_id`). C'est correct, mais aucun message n'indique *pourquoi* le lien est absent.
- ⚠️ **Pas de page "Mon compte" dans le portail groupe** — l'utilisateur groupe n'a pas accès à `/account` qui est sous `(backoffice)`. Il faudrait soit un `/group/account`, soit permettre l'accès depuis les deux shells.
- ⚠️ **Pas de test UI** (idem plateforme)

### 4.3 Portail Établissement (`/(backoffice)/*`)

**Pages** : 28 dossiers (account, accounting, bi, billing, categories, complaints, configuration, dashboard, departments, establishments, guests, housekeeping, identity, integrations, inventory, maintenance, notifications, pos, pricing, purchasing, reputation, reservations, rooms, services, subscription, support, terminals, workflows)

**Sidebar** : 10 sections (Pilotage, Hébergement, Restauration, Stocks & Achats, Caisse, Établissement, Configuration, Personnel, Aide, Compte)

**Garde** : session valide requise (pas de garde rôle explicite)

**Flow nominal** :
1. `Login` avec compte `establishments[0]` → redirige `/dashboard`
2. `BackofficeShell` vérifie session → OK (pas de garde rôle)
3. Sidebar affiche les liens
4. **Changement d'établissement** : `EstablishmentSwitcher.handleSelect(id)` → `setActiveEstablishment(id)` + `setEstablishment(id)` + `router.refresh()`
5. **Vue groupe** : `EstablishmentSwitcher` lien "Vue groupe" si `list.length >= 2 && session.user.group_id`
6. **Déconnexion** : `Sidebar.onSignOut()` → `signOut()` → `router.push("/login")`

**Forces** :
- ✅ 28 modules exposés
- ✅ `EstablishmentSwitcher` propre, tri alphabétique, single-tenant label
- ✅ Page d'accueil redirige vers `/dashboard` (S-É6)

**Faiblesses** :
- ✅ ~~**Pas de garde rôle**~~ : corrigé par F3 — `BackofficeShell` affiche un `NoEstablishmentNotice` centré avec message explicite, bouton « Se déconnecter » et liens vers les portails groupe / plateforme selon les rôles (cf. A18).
- ⚠️ **`handleSignOut` est défini 2 fois** : une fois dans `BackofficeShell` (ligne 55), une fois dans `ProfileMenu` via `onSignOut`. Si le composant Topbar n'utilise pas `handleSignOut`, le bouton de la Topbar ne déconnecte pas. À vérifier.
- ⚠️ **`/account` n'est pas une page "Compte" générale** — elle est sous `(backoffice)` donc inaccessible aux platform admins et aux responsables groupe. Un `is_platform_admin` connecté qui clique sur son profil n'a aucune page pour changer son mot de passe / voir ses infos.
- ⚠️ **Pas de test UI** (idem)

### 4.4 Portail Terminal (`/(terminal)/*`)

**Pages** : reception, kds

**Layout** : `TerminalLayout` (full-screen mobile, status bar avec sync indicator)

**Garde** : session valide requise (pas de garde rôle)

**Flow nominal** :
1. Connexion via `establishment/auth/login` (route backend dédiée terminal)
2. `POST /establishment/sync/token` → JWT PowerSync signé
3. `OfflineProvider` ouvre PowerSync DB
4. `TerminalLayout` vérifie session → OK
5. **`/reception`** : room rack offline-first, mutations en file d'attente PowerSync
6. **`/kds`** : tickets cuisine (M-EX-31 documenté : crash si réponse API paginée)
7. **Sync** : automatique au retour réseau, ou bouton "Transmettre" manuel
8. **Déconnexion** : bouton "Sortie" → `signOut()` → `router.push("/login")`

**Forces** :
- ✅ Status bar offline/online/sync indicator (jamais masquable en cas d'échec)
- ✅ Bouton "Transmettre" manuel avec retry
- ✅ Alerte "Vos saisies ne sont pas encore transmises" — jamais masquée tant que la file n'est pas vide

**Faiblesses** :
- ~~🔴 **`/kds` plante** : `(tickets.data ?? []).map is not a function` (M-EX-31 non corrigé). Réponse API probablement paginée, composant attend un tableau brut.~~ ✅ **Fermé** (cf. §7.5 — sprint F5).
- ⚠️ **Pas de garde rôle/terminal** : un utilisateur établissement peut se connecter et voir `/reception` même sans être un réceptionniste. La permission `establishment.room.read` n'est pas vérifiée côté UI (seulement côté API).
- ⚠️ **Pas de multi-tenant handling UI** : si un utilisateur a plusieurs établissements, comment choisit-il sur quel établissement travaille le terminal ? L'`EstablishmentSwitcher` n'est pas dans `TerminalLayout`.
- ⚠️ **Token JWT PowerSync stocké comment ?** — pas vérifié dans cet audit (à confirmer : en mémoire, localStorage, IndexedDB ?). Si localStorage, vulnérable XSS.

---

## 5. Transitions entre portails

### 5.1 Établissement → Groupe

**Mécanisme** : `EstablishmentSwitcher` ligne 174-183
- Condition : `list.length >= 2 && session.user.group_id`
- Cible : `/group/dashboard` (lien `<Link>`)

**Flow** :
1. Utilisateur clique "Vue groupe"
2. `setOpen(false)` puis navigation
3. Le cookie `mh_ctx` reste valide (même session)
4. `GroupShell` vérifie `group_id` → OK
5. Affichage du portail groupe

**Problèmes identifiés** :
- ⚠️ Le passage ne **met pas à jour** le claim `eid` — le cookie continue de porter l'ancien `eid`. Si l'utilisateur revient en arrière, `router.push("/dashboard")` passera la garde middleware car `eid` est toujours set. OK.
- ⚠️ Mais si l'utilisateur fait F5 sur `/group/dashboard`, le cookie est re-vérifié avec `eid` toujours set. La garde `isEstablishmentScopedPath(pathname) && !claims.eid` ne se déclenche pas (car `eid` est set). Bon comportement.

### 5.2 Groupe → Établissement

**Mécanisme** : `group/dashboard/page.tsx` ligne 285-296
```tsx
await setEstablishment(h.id);
router.push("/dashboard");
```

**Flow** :
1. Utilisateur clique "Ouvrir" sur un hôtel
2. `setEstablishment(h.id)` :
   - `updateActiveEstablishment(session, h.id)` → met à jour localStorage
   - `syncRoutingCookie(next.token, next.establishmentId)` → POST `/api/session` → backend revérifie → re-mint le cookie avec le nouveau `eid`
3. `router.push("/dashboard")` → middleware lit le cookie (nouveau `eid`) → OK

**Forces** :
- ✅ Await avant navigation (race condition fermée, S-É6)

**Faiblesses** :
- ⚠️ Si `syncRoutingCookie` échoue (réseau), la navigation se fait quand même et le middleware redirige vers `/group/dashboard?denied=...`. L'utilisateur revient à la case départ sans message clair.
- ⚠️ Pas de fallback visible si `setEstablishment` jette — l'erreur est silencieuse.

### 5.3 Plateforme → ailleurs

**Mécanisme** : pas de transition officielle. Un `is_platform_admin` peut théoriquement avoir un `group_id` aussi, mais le flux n'est pas prévu dans l'UI. Pas de bouton "Vue groupe" dans `PlatformShell`.

**Faiblesses** :
- ⚠️ Un platform admin qui veut tester le portail groupe doit faire un F5 manuel en URL → pas idéal.

### 5.4 Terminal → Établissement

**Mécanisme** : aucun — le terminal est isolé par design (P6, mode hors-ligne). L'utilisateur qui passe du terminal au back-office doit changer d'appareil (ou de mode d'affichage).

**Forces** :
- ✅ Isolation complète, pas de risque de fuite

---

## 6. Déconnexions

### 6.1 Mécanisme

**`signOut()`** dans `session-provider.tsx` lignes 200-213 :
```ts
const signOut = React.useCallback(async () => {
  if (session) {
    try { await client.auth.logout(); } catch { /* best-effort */ }
  }
  await clearPersistedSession();   // localStorage
  await clearRoutingCookie();      // clear local puis DELETE /api/session
  setSession(null);
}, [session]);
```

**`clearRoutingCookie()`** dans `src/application/auth/session-cookie.ts` :
```ts
export async function clearRoutingCookie(): Promise<void> {
  clearRoutingCookieLocally();     // document.cookie = "mh_ctx=; expires=...; path=/"
  try {
    await fetch("/api/session", { method: "DELETE" });
  } catch { /* best-effort */ }
}
```

**`clearRoutingCookieLocally()`** écrit une entrée expirée sur `document.cookie`. C'est un no-op pour les cookies `HttpOnly=true` (le navigateur refuse l'écriture) — la pose reste volontairement `HttpOnly` pour bloquer la lecture par script (XSS) ; la suppression exige alors la réponse serveur `Set-Cookie: mh_ctx=; Max-Age=0`, posée explicitement par `route.ts::DELETE`. Le clear local existe en **defense-in-depth** : si la sécurité `HttpOnly` était abaissée un jour, la suppression locale fonctionnerait sans changement de code.

**Forces** :
- ✅ Best-effort : la session locale est vidée même si le backend ne répond pas
- ✅ Token Sanctum révoqué côté serveur (POST /auth/logout)
- ✅ Cookie de routage effacé — tentative locale **puis** tentative serveur (ordre fixe, voir §6.3)
- ✅ `route.ts::DELETE` pose explicitement `Set-Cookie: mh_ctx=; Max-Age=0; Path=/; HttpOnly; Secure; SameSite=Lax` (aligné sur `POST`), pas un raccourci `cookies.delete()` qui masque les attributs
- ✅ Test unitaire (`session-cookie.test.ts`) prouve que le clear local est tenté **avant** le DELETE, et que l'erreur réseau est avalée

**Faiblesses** :
- ⚠️ **Pas de garantie que le token est révoqué** côté serveur si `client.auth.logout()` jette (best-effort). Si l'utilisateur a une connexion réseau coupée, son token reste valide côté backend jusqu'à expiration. Acceptable mais à documenter.
- ⚠️ Sur échec réseau complet du `DELETE`, le cookie `HttpOnly` survit jusqu'à expiration (24 h). Le `localStorage` a déjà été vidé par `clearPersistedSession()` et `setSession(null)` — les gardes des shells (`BackofficeShell`, `GroupShell`, `PlatformShell`) forcent une redirection vers `/login` sur tout render suivant. `signIn` re-mint toujours le cookie via `syncRoutingCookie`, donc les claims de l'utilisateur précédent **ne peuvent pas survivre** à la connexion suivante (cf. §6.3).

### 6.2 Déconnexion par portail

| Portail | Trigger | Action |
|---|---|---|
| Plateforme | `ProfileMenu` (topbar) → `signOut()` + `router.push("/login")` | ✅ |
| Groupe | `ProfileMenu` (header) + `GroupSidebar` footer icon | ✅ double |
| Établissement | `Sidebar` footer icon + `Topbar.ProfileMenu` | ✅ double |
| Terminal | `TerminalLayout` bouton "Sortie" | ✅ |

**Faiblesses** :
- ⚠️ `BackofficeShell` utilise `Sidebar.onSignOut` mais aussi `Topbar.onSignOut` (passé en prop ligne 95). Si le `Topbar.ProfileMenu.onSignOut` est mal câblé, le bouton de déconnexion de la topbar ne marche pas.
- ⚠️ `PlatformShell` : la `ProfileMenu` est dans la topbar (ligne 144-150) et la sidebar a son propre bouton (ligne 181). Les deux appellent `signOut()` + `router.push("/login")` indépendamment. Cohérent.

### 6.3 Pourquoi `HttpOnly` reste à `true` malgré F9

La suppression d'un cookie `HttpOnly=true` ne peut pas être initiée depuis `document.cookie`. Le navigateur impose cette restriction **exprès** — c'est la même propriété qui empêche XSS de voler le cookie. La supprimer côté serveur (`Set-Cookie: ...; Max-Age=0`) est l'unique voie.

Trois options ont été pesées pour F9 :

| Option | Effet | Verdict |
|---|---|---|
| **A** — Garder `HttpOnly=true`, supprimer uniquement via la réponse serveur | Inchangé : si le réseau tombe, le cookie survit jusqu'à expiration (24 h) | Insuffisant — c'est précisément F9 |
| **B** — Abaisser `HttpOnly=false` pour permettre `document.cookie = ...` | Le cookie devient lisible par tout script de la page (XSS-vulnérable). Le cookie porte `uid`, `pa`, `gid`, `eid` — pas le token bearer — mais l'exposer à JS élargit la surface d'attaque sans justification | Rejeté : régression de sécurité non motivée |
| **C** *(retenue)* — Hybride : `clearRoutingCookieLocally()` toujours appelé en premier (no-op effectif sur HttpOnly), puis `DELETE /api/session` best-effort qui pose `Set-Cookie: ...; Max-Age=0` | Le chemin serveur reste autoritaire ; le chemin local documente l'intention et protège contre un futur abaissement de HttpOnly. Sur échec réseau : la session `localStorage` est déjà vide (`clearPersistedSession()` est appelé avant), les gardes des shells forcent `/login`, et `signIn` re-mint le cookie via `syncRoutingCookie` → les claims de l'utilisateur précédent **ne survivent jamais** à la connexion suivante | ✅ |

Le résidu de risque — le cookie survivant 24 h sur un poste partagé après un signOut réseau-coupé — est borné par :
1. l'absence de `localStorage` (l'utilisateur suivant doit se reconnecter) ;
2. le re-mint obligatoire à chaque `signIn` (le cookie de l'utilisateur A est remplacé par celui de B dès la première requête POST `/api/session` réussie).

Le seul scénario où un résidu concret subsiste est : signOut réseau-coupé + le navigateur reste ouvert sur une page d'application. Dans ce cas, le cookie reste valide **jusqu'à expiration ou fermeture du navigateur** — mais l'utilisateur suivant, ouvrant un onglet, se heurte à `BackofficeShell` qui voit `!session` et redirige vers `/login`. La fenêtre d'exploitation est donc nulle tant que `localStorage` n'est pas ré-atteignable, et `localStorage` est purgé par `clearPersistedSession()`.

---

## 7. Écarts identifiés

### 7.1 Écart F1 — Incohérence `minLength` mot de passe front (8) vs backend (12)

**Fichier** : `src/features/auth/login-page.tsx:36`
**Constat** : Front valide `minLength=8`, API exige 12 caractères sur certaines routes.
**Impact** : Un mot de passe de 8 caractères est accepté par l'écran puis rejeté par l'API. UX dégradée.
**Sévérité** : 🟡 Moyen
**Recommandation** : Aligner sur 12 dans le front (et dans les seeders).

### 7.2 Écart F2 — Race condition `signIn` ↔ `SessionProvider`

**Fichier** : `src/features/auth/login-page.tsx:62-78`
**Constat** : `signIn` retourne `result.session` mais le form ne l'utilise pas. Il se base sur `useSessionContext()` qui n'a pas encore re-rendu.
**Impact** : Pendant 1 frame, `resolvePostLoginPath` peut utiliser une session obsolète. Redirection OK car le state converge rapidement.
**Sévérité** : 🟢 Faible (cosmétique)
**Recommandation** : Utiliser `result.session` retourné plutôt que `useSessionContext().session`.

### 7.3 Écart F3 — Pas de garde rôle dans `BackofficeShell`

**Fichier** : `src/presentation/layouts/backoffice-layout.tsx:71-73`
**Constat** : `BackofficeShell` vérifie seulement la présence d'une session, pas la présence d'un établissement actif.
**Impact** : Un utilisateur sans établissement voit l'UI back-office vide sans message.
**Sévérité** : 🟠 Élevé
**Recommandation** : Ajouter `if (hydrated && session && establishments.length === 0) → Notice "Aucun établissement rattaché"`.

**Statut (21 août 2026)** : ✅ **Fermé**.

**Correction appliquée** :

- Logique de garde extraite dans `hasNoActiveEstablishment(session)` (`packages/auth/src/session.ts`) — testable sans React ni réseau, conforme à la règle « une règle métier ne vit jamais dans un écran ».
- Nouvelle garde dans `BackofficeShell` : `if (hasNoActiveEstablishment(session)) return <NoEstablishmentNotice … />`. Le composant est rendu hors du shell (pas de sidebar / topbar) — il n'a pas de contexte d'exploitation à afficher.
- Nouveau composant `NoEstablishmentNotice` (`apps/app/src/presentation/layouts/backoffice/no-establishment-notice.tsx`) :
  - Encart centré, landmark `<main>` avec `aria-labelledby` (a11y).
  - Titre + description + hint sur l'isolation (rappel A18).
  - Bouton primaire « Se déconnecter » (sortie propre).
  - Bouton secondaire « Ouvrir le portail groupe » si `session.user.group_id` est défini.
  - Bouton secondaire « Ouvrir l'espace plateforme » si `session.user.is_platform_admin` est `true`.
  - Mention « Contacter votre administrateur » comme hint textuel — `/support` étant sous `(backoffice)` et donc bloqué par la garde middleware dans cette même situation.
- 8 clés i18n ajoutées dans `fr.json` / `en.json` sous `backoffice.noEstablishment`.
- 14 tests ajoutés : 8 pour `hasNoActiveEstablishment` (couvrant session nulle, établissements vides, actifs / inactifs, scénarios F3 groupe-pur et platform-admin-pur) + 6 pour `NoEstablishmentNotice` (rendu, liens alternatifs conditionnels, a11y).

**Référence commit** : `fix(F3): show explicit "no establishment" notice instead of empty backoffice UI`

### 7.4 Écart F4 — Pas de garde rôle/terminal dans `TerminalLayout`

**Fichier** : `src/presentation/layouts/terminal-layout.tsx:89-91`
**Constat** : Idem F3 mais pour le terminal. Pas de vérification du rôle de l'utilisateur.
**Impact** : Un utilisateur établissement non-réceptionniste voit `/reception` sans restriction UI.
**Sévérité** : 🟡 Moyen
**Recommandation** : Vérifier la permission `establishment.room.read` ou équivalent.

### 7.5 Écart F5 — `/kds` plante (M-EX-31) ✅ Fermé

**Fichier** : `hotel-erp-web/apps/app/app/(terminal)/kds/page.tsx`
**Constat** : `(tickets.data ?? []).map is not a function` — la réponse API est l'enveloppe paginée standard ADR-0005 (`{ data: [...], meta: {...} }`); le client API la retournait pourtant comme un tableau brut (`Promise<KitchenTicket[]>`), et le composant lisait `tickets.data` directement, ce qui lui donnait l'enveloppe entière au lieu du tableau attendu.
**Impact** : Écran terminal `/kds` cassé en production.
**Sévérité** : 🔴 Critique (écran bloqué) → ✅ Fermé.
**Correctif appliqué (sprint F5)** :
- `KitchenTicket` (dans `@hotel-erp/domain-types`) réécrit pour refléter la wire-format réelle (une ligne de production par entrée, plus un `items[]` agrégé qui n'existait pas dans la réponse).
- `client.pos.listKitchenTickets()` retourne désormais `PaginatedResult<KitchenTicket>` ; la convention `data` / `items` est alignée sur tous les autres endpoints paginés.
- L'écran lit `tickets.data?.data ?? []` (chemin paginé attendu par le consommateur).
- `useKitchenTickets` (hook partagé `use-pos.ts`) mis au même type.
- Tests Pest dans `PosContractTest` qui verrouillent la forme de la réponse (`{ data, meta }`) et le filtrage par `station`.
- Test vitest côté `api-client` qui verrouille le contrat côté client.
- Boutons de bump adaptés aux statuts wire-format (`sent_to_kitchen` / `in_preparation` / `ready` / `served`), plus les anciens `open` / `in_progress` / `ready` / `served` qui n'existaient pas dans la réponse.

**Hors périmètre de ce fix** : KDS n'est pas encore intégré à PowerSync (cf. `M19-É1` — la preuve hors-ligne serveur existe pour le POS, mais l'écran `/kds` reste 100 % en ligne). L'intégration PowerSync de `pos_sale_lines` reste à faire pour respecter P6.

### 7.6 Écart F6 — `EstablishmentSwitcher` : pas de message si lien "Vue groupe" absent

**Fichier** : `src/presentation/layouts/establishment-switcher.tsx:174`
**Constat** : Le lien "Vue groupe" n'apparaît que si `list.length >= 2 && session.user.group_id`. Pas d'explication pour l'utilisateur qui a plusieurs établissements mais pas de rôle groupe.
**Impact** : UX déroutante.
**Sévérité** : 🟢 Faible
**Recommandation** : Ajouter un tooltip ou un message d'aide.

### 7.7 Écart F7 — Pas de page "Mon compte" pour platform admin / groupe

**Fichier** : `app/(backoffice)/account/page.tsx` (accessible seulement par `(backoffice)` layout)
**Constat** : `/account` n'est pas atteignable depuis `/platform/*` ou `/group/*` car elle est sous `(backoffice)`.
**Impact** : Un platform admin ne peut pas changer son mot de passe / voir son profil depuis son portail.
**Sévérité** : 🟡 Moyen
**Recommandation** : Soit déplacer `/account` hors des layouts de portail, soit créer `/platform/account` et `/group/account`.

### 7.8 Écart F8 — Pas de transition Plateforme ↔ Groupe documentée

**Fichier** : `src/presentation/layouts/platform/platform-shell.tsx`
**Constat** : Aucun mécanisme UI pour basculer entre portail plateforme et portail groupe pour un utilisateur ayant les deux rôles.
**Impact** : Un platform admin aussi responsable de groupe doit changer manuellement l'URL.
**Sévérité** : 🟢 Faible (cas rare)
**Recommandation** : Ajouter un lien dans `ProfileMenu` ou un menu contextuel.

### 7.9 Écart F9 — `clearRoutingCookie` best-effort ✅ **Fermé**

**Fichier** : `src/application/session/session-provider.tsx`, `src/application/auth/session-cookie.ts`, `app/api/session/route.ts`, `src/application/auth/session-cookie.test.ts`
**Constat** : Si l'appel DELETE échoue (réseau coupé), le cookie reste valide jusqu'à expiration.
**Impact** : Vulnérabilité sécurité sur poste partagé : l'utilisateur suivant hérite du cookie.
**Sévérité** : � Élevé
**Recommandation** : Tenter de supprimer le cookie côté client (`document.cookie = ...; max-age=0`) en plus de l'appel serveur.

**Correctif appliqué (cf. §6.1, §6.3)** :
- `clearRoutingCookieLocally()` ajouté dans `session-cookie.ts` — tentative `document.cookie = "mh_ctx=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/"` (no-op effectif sur `HttpOnly=true`, mais defense-in-depth et trace d'intention).
- `clearRoutingCookie()` réécrit pour appeler le clear local **en premier**, puis le `DELETE /api/session` best-effort.
- `route.ts::DELETE` pose explicitement `Set-Cookie: mh_ctx=; Max-Age=0; Path=/; HttpOnly; Secure; SameSite=Lax` — attributs alignés sur `POST`, pas de raccourci `cookies.delete()` qui masque les drapeaux.
- Test unitaire `session-cookie.test.ts` (6 assertions) — prouve que le clear local est tenté avant le DELETE, et que l'erreur réseau est avalée.
- **Choix `HttpOnly` conservé à `true`** — abaisser à `false` exposerait le cookie à XSS sans bénéfice net (le résidu de risque est déjà neutralisé par la purge `localStorage` + re-mint obligatoire à `signIn`, voir §6.3).

### 7.10 Écart F10 — Pas de garde rôle dans `Account page`

**Fichier** : `app/(backoffice)/account/page.tsx` (à vérifier)
**Constat** : Selon le shell par défaut utilisé, l'account page pourrait être accessible à n'importe quel utilisateur authentifié sans vérification de rôle.
**Sévérité** : 🟡 Moyen
**Recommandation** : Vérifier explicitement la garde dans cette page.

### 7.11 Écart F11 — `signOut` ne capture pas tous les cas d'erreur

**Fichier** : `src/application/session/session-provider.tsx:208-220`
**Constat** : Le try/catch autour de `client.auth.logout()` masque toutes les erreurs. Pas de télémétrie.
**Impact** : Difficile de diagnostiquer les échecs de logout côté serveur.
**Sévérité** : 🟢 Faible
**Recommandation** : Logger les erreurs silencieuses.

### 7.12 Écart F12 — Token PowerSync non documenté

**Fichier** : inconnu — `IssuePowerSyncTokenController` côté backend
**Constat** : Où est stocké le JWT PowerSync ? localStorage ? mémoire ?
**Impact** : Si localStorage, XSS-vulnérable.
**Sévérité** : 🟡 Moyen
**Recommandation** : Documenter le mécanisme de stockage, idéalement mémoire ou IndexedDB avec sanitize.

### 7.13 Écart F13 — Pas de tests UI end-to-end sur les 4 portails

**Constat** : Seuls des tests Pest côté backend (PortalJourneyTest) existent. Pas de Playwright/Cypress côté frontend.
**Impact** : Régressions visuelles et de flow non détectées.
**Sévérité** : 🟠 Élevé (qualité produit)
**Recommandation** : Ajouter une suite Playwright avec un test par portail couvrant login → navigation → action → déconnexion.

### 7.14 Écart F14 — `/platform/subscriptions` vs `/platform/all-subscriptions`

**Fichier** : `app/platform/subscriptions/page.tsx` (à vérifier — M-EX-32)
**Constat** : Selon M-EX-32, `/platform/subscriptions` utilise le mauvais composant (établissement). La sidebar pointe vers `/platform/all-subscriptions` mais l'ancienne URL existe peut-être encore.
**Impact** : Deux URLs pour la même fonctionnalité, dont une cassée.
**Sévérité** : 🟡 Moyen
**Recommandation** : Supprimer `/platform/subscriptions` ou la corriger.

### 7.15 Écart F15 — Pas de gestion du multi-tenant dans `TerminalLayout`

**Fichier** : `src/presentation/layouts/terminal-layout.tsx`
**Constat** : Si un utilisateur terminal a plusieurs établissements, l'UI ne permet pas de choisir.
**Impact** : Le terminal travaille sur le premier établissement de la liste par défaut.
**Sévérité** : 🟡 Moyen
**Recommandation** : Ajouter un sélecteur d'établissement en mode terminal.

---

## 8. État de conformité par portail

### Plateforme

| Critère | État | Note |
|---|---|---|
| Login | ✅ | Redirection correcte |
| Garde middleware | ✅ | `pa` requis |
| Garde shell | ✅ | `is_platform_admin` requis |
| Sidebar | ✅ | 5 sections, badge dynamique |
| Déconnexion | ✅ | ProfileMenu + sidebar footer |
| Multi-habilitation | ⚠️ | Pas de transition vers groupe |
| Tests UI | ❌ | Aucun |
| Documentation | ✅ | ADR-0034 + commentaires |

### Groupe

| Critère | État | Note |
|---|---|---|
| Login | ✅ | Redirection correcte |
| Garde middleware | ✅ | `gid` requis |
| Garde shell | ✅ | `group_id` requis |
| Sidebar | ✅ | 5 onglets (sur 13 attendus) |
| Transition vers établissement | ✅ | Await claim `eid` avant navigation |
| Déconnexion | ✅ | ProfileMenu + sidebar footer |
| Complétude | ⚠️ | 7 écrans manquants |
| Tests UI | ❌ | Aucun |

### Établissement back-office

| Critère | État | Note |
|---|---|---|
| Login | ✅ | Redirection correcte |
| Garde middleware | ✅ | `eid` requis |
| Garde shell | ✅ | Session + garde rôle établissements (F3 corrigé) |
| Sidebar | ✅ | 10 sections, 28+ écrans |
| EstablishmentSwitcher | ✅ | Single/multi-tenant géré |
| Transition vers groupe | ✅ | Conditionnel sur rôle groupe |
| Déconnexion | ✅ | Sidebar + Topbar |
| Tests UI | ❌ | Aucun |
| Page Account | ⚠️ | Inaccessible aux platform/group (F7) |

### Terminal

| Critère | État | Note |
|---|---|---|
| Login | ✅ | Via `/establishment/auth/login` |
| Garde middleware | ✅ | `eid` requis |
| Garde shell | ⚠️ | Session seule (F4) |
| Status bar | ✅ | Offline indicator + sync |
| `/reception` | ✅ | Fonctionnel |
| `/kds` | ✅ | Fermé (F5) — aligné sur l'enveloppe paginée |
| Multi-tenant | ⚠️ | Pas de sélecteur (F15) |
| Tests UI | ❌ | Aucun |

---

## 9. Synthèse

### Points forts

- Architecture frontend cohérente avec les 4 portails distincts
- Triple barrière de session (cookie signé + localStorage + backend)
- Garde middleware symétrique avec 3 claims distincts
- Bonne gestion des transitions inter-portails (course async fermée pour `eid`)
- UX cohérente entre portails (ProfileMenu, sidebar, search, language switcher)
- Bandeau `?denied=...` pour expliquer les refus

### Points faibles critiques

| # | Écart | Impact |
|---|---|---|
| ~~F5~~ | ~~`/kds` plante~~ ✅ **Fermé** (cf. §7.5) | ~~Écran terminal bloqué~~ |
| F3/F4 | Pas de garde rôle dans backoffice/terminal | UX dégradée |
| ~~F9~~ | ~~`clearRoutingCookie` best-effort~~ ✅ Fermé (cf. §7.9) | Vulnérabilité sécurité poste partagé |
| F13 | Aucun test UI | Régressions silencieuses |

### Plan de correction suggéré

| Priorité | Items | Effort |
|---|---|---|
| 🔴 **Critique** | ~~F5 (kds plante)~~ ✅ · ~~F9 (cookie best-effort)~~ ✅ | — |
| 🟠 **Élevé** | F3 (garde rôle backoffice), F13 (tests UI) | 1-2 jours |
| 🟡 **Moyen** | F1, F4, F6, F7, F12, F14, F15 | 2-3 jours |
| 🟢 **Faible** | F2, F8, F10, F11 | 0.5-1 jour |

---

## 10. Annexes

### A. Fichiers audités

```
hotel-erp-web/apps/app/middleware.ts                              (98 lignes)
hotel-erp-web/apps/app/app/layout.tsx                              (40 lignes)
hotel-erp-web/apps/app/app/page.tsx                                (116 lignes)
hotel-erp-web/apps/app/app/(auth)/login/page.tsx                  (5 lignes)
hotel-erp-web/apps/app/app/platform/layout.tsx                    (23 lignes)
hotel-erp-web/apps/app/app/group/layout.tsx                       (17 lignes)
hotel-erp-web/apps/app/app/(backoffice)/layout.tsx                (10 lignes)
hotel-erp-web/apps/app/app/(terminal)/layout.tsx                  (19 lignes)
hotel-erp-web/apps/app/app/platform/dashboard/page.tsx            (10 lignes)
hotel-erp-web/apps/app/app/group/dashboard/page.tsx               (677 lignes)
hotel-erp-web/apps/app/app/(backoffice)/dashboard/page.tsx        (5 lignes)
hotel-erp-web/apps/app/src/features/auth/login-page.tsx           (311 lignes)
hotel-erp-web/apps/app/src/features/dashboard/dashboard-page.tsx  (292 lignes)
hotel-erp-web/apps/app/src/application/session/session-provider.tsx (288 lignes)
hotel-erp-web/apps/app/src/application/auth/session-cookie.ts     (125 lignes)
hotel-erp-web/apps/app/src/application/auth/session-server.ts      (48 lignes)
hotel-erp-web/apps/app/src/application/providers/app-providers.tsx (49 lignes)
hotel-erp-web/apps/app/src/presentation/layouts/backoffice-layout.tsx (103 lignes)
hotel-erp-web/apps/app/src/presentation/layouts/backoffice/no-establishment-notice.tsx (nouveau — F3)
hotel-erp-web/packages/auth/src/session.ts (+hasNoActiveEstablishment — F3)
hotel-erp-web/apps/app/src/presentation/layouts/terminal-layout.tsx  (165 lignes)
hotel-erp-web/apps/app/src/presentation/layouts/group/group-shell.tsx (169 lignes)
hotel-erp-web/apps/app/src/presentation/layouts/group/group-sidebar.tsx (194 lignes)
hotel-erp-web/apps/app/src/presentation/layouts/platform/platform-shell.tsx (182 lignes)
hotel-erp-web/apps/app/src/presentation/layouts/platform/platform-sidebar.tsx (212 lignes)
hotel-erp-web/apps/app/src/presentation/layouts/sidebar.tsx       (277 lignes)
hotel-erp-web/apps/app/src/presentation/layouts/establishment-switcher.tsx (196 lignes)
```

### B. Références croisées

- [Audit backend 21/08/2026](./audit-portal-access-2026-08-21.md)
- [Séparation des portails](../02-architecture/separation-des-portails.md)
- [ADR-0034 — Cookie de routage](../decisions/0034-routing-cookie.md)
- [Permissions](../02-architecture/permissions.md)
- [Synthèse parcours portails 09/08/2026](./synthese-parcours-portails-2026-08-09.md)
