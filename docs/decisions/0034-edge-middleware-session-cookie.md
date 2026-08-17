# ADR-0034 — Cookie de session signé + middleware Edge pour le cloisonnement des portails

> **Statut** : Acté · **Date** : 11 août 2026
> **Décideurs** : porteur produit (arbitrage direct, "cookie + middleware, l'approche la plus robuste")
> **Fonde** : P5, P14, [separation-des-portails.md](../02-architecture/separation-des-portails.md)
> **Constat déclencheur** : audit portails du 11 août 2026 (session de travail) — voir §2

---

## 1. Contexte

L'application a trois portails structurellement séparés (éditeur, groupe,
établissement) plus un terminal. La règle P5 exige qu'un portail ne soit
jamais accessible à un utilisateur qui n'y a pas droit.

Aujourd'hui, **aucune barrière ne s'exécute avant le rendu React** :

- Il n'existe **aucun `middleware.ts`** dans `apps/app`.
- `app/group/layout.tsx` et `app/platform/layout.tsx` sont des passe-plats
  (`return <>{children}</>`) — un contrôle serveur y a été tenté puis
  retiré, documenté en commentaire dans les deux fichiers : il ciblait
  `/api/v1/auth/me` sur l'hôte de l'app Next, qui ne pose ni ne consomme
  aucun cookie.
- Le seul garde réel est un `useEffect` par shell (`BackofficeLayout`,
  `GroupShell`, `PlatformShell`), qui lit la session en `localStorage` et
  redirige *après* montage React — un contournement réseau ou un oubli de
  garde sur une future page ne sont interceptés par rien de structurel.
- `apps/app/src/application/auth/session-server.ts` (`getSession()`)
  tente de forwarder les cookies entrants vers `/api/v1/auth/me`, mais
  cette route n'existe pas sur l'hôte de l'app Next (l'API tourne sur un
  domaine séparé, cf. `docker-compose.yml`) : l'appel échoue toujours,
  silencieusement.

**Le backend est stateless bearer-token.** `hotel-erp-api` n'active pas
`EnsureFrontendRequestsAreStateful` (Sanctum SPA), ne pose aucun
`Set-Cookie`. Toute l'authentification transite en
`Authorization: Bearer <token>`, la session vivant côté client
exclusivement en `localStorage` (`packages/auth/src/session-store.ts`).

## 2. Ce que ça permet concrètement

Constaté lors de l'audit : un lien `not-found.tsx` figé vers `/dashboard`
renvoyait un admin plateforme ou un utilisateur groupe vers le mauvais
portail. Plus généralement, rien n'empêche structurellement qu'une future
page oublie le garde `useEffect`, ou qu'un accès réseau initial (avant
hydratation) atteigne une route protégée.

## 3. Options considérées

### Option A — Migration complète vers Sanctum SPA stateful (cookie de session côté backend)

Activer `EnsureFrontendRequestsAreStateful`, `SANCTUM_STATEFUL_DOMAINS`,
CORS `supports_credentials`, flux CSRF (`/sanctum/csrf-cookie`), migrer
tous les appels `api-client` en `credentials: "include"`.

**Écarté pour cette itération** : c'est la voie "manuel Sanctum", mais
elle touche `hotel-erp-api` (non audité dans cette session), engage un
changement de sécurité transverse (CSRF, CORS cross-origin puisque l'API
et l'app Next sont sur des domaines séparés — cf. `docker-compose.yml`)
qui mérite sa propre revue dédiée, pas une décision prise en marge d'un
audit de design. Reste une évolution possible, non fermée par cette ADR.

### Option B — Cookie de session signé, émis par l'app Next elle-même (BFF), vérifié par un middleware Edge

Après un login réussi (flux bearer-token inchangé), un Route Handler
Next (`app/api/session/route.ts`, runtime Node) reçoit le token, **le
revérifie lui-même auprès du backend** (`GET /auth/me` avec ce token) —
il ne fait jamais confiance à des affirmations envoyées par le client —
puis émet un cookie **httpOnly, signé HMAC-SHA256**, contenant
uniquement les claims nécessaires au routage (`uid`, `pa`
is_platform_admin, `gid`, `eid`, `exp`). Le `middleware.ts` (runtime
Edge, `crypto.subtle` disponible nativement) vérifie la signature et
l'expiration à chaque requête vers un portail, et redirige avant tout
rendu si l'accès n'est pas autorisé.

**Retenu.** N'exige aucun changement backend, ne duplique pas le token
porteur dans le cookie (seulement des claims de routage), ferme le vrai
trou constaté (rien avant hydratation) sans ouvrir un chantier CSRF/CORS
non préparé.

### Option C — Factoriser seulement les trois `useEffect` en un hook partagé, sans middleware

Réduit la duplication mais ne change rien au problème de fond : toujours
aucune barrière avant hydratation, toujours contournable par un futur
oubli. **Écarté explicitement par le porteur produit** ("les cookies +
middleware").

## 4. Décision

**Option B.** Un cookie de session signé, minté côté serveur Next après
vérification réelle contre le backend, lu par un middleware Edge qui
gate les trois portails avant rendu. Le mécanisme `localStorage` +
`Authorization: Bearer` existant pour les appels API **ne change pas** —
ce cookie sert uniquement au routage/autorisation de page, jamais
d'authentification API.

## 5. Conséquences

**Positives**
- Un accès non autorisé à `/platform/*` ou `/group/*` est bloqué **avant**
  qu'aucun octet de la page protégée ne soit servi — plus de dépendance
  exclusive à un `useEffect` client.
- Le lien de retour d'un 404 (ou toute redirection générique) peut
  désormais s'appuyer sur une source fiable côté serveur.
- `session-server.ts`, mort depuis toujours (mauvais hôte), redevient
  fonctionnel : il décode le même cookie signé au lieu de retenter un
  appel réseau voué à l'échec — corrige au passage l'erreur de typage
  préexistante sur le champ `groupId` manquant.

**Négatives / dette assumée**
- Deux mécanismes de session cohabitent (cookie de routage signé +
  session complète en `localStorage`) — ce n'est pas un SSO unifié, c'est
  un garde-fou additif. Documenté ici pour ne pas être redécouvert comme
  une incohérence plus tard.
- Le cookie de routage a sa propre expiration (alignée sur la TTL de
  session, 24 h) mais n'est **pas révoqué** si le token bearer est
  invalidé côté backend avant son expiration (ex. déconnexion forcée
  par un admin) — une fenêtre resterait où le cookie autorise l'accès à
  la page pendant que les appels API échoueraient en 401. Acceptable car
  le garde `useEffect` client reste en place en défense en profondeur et
  réagira à ce 401.
- Un nouveau secret serveur (`SESSION_COOKIE_SECRET`) doit être
  provisionné par environnement — jamais préfixé `NEXT_PUBLIC_`.
- L'option A (Sanctum stateful complet) reste ouverte si le produit veut
  un jour un SSO cookie unifié côté backend ; cette ADR ne la ferme pas,
  elle documente pourquoi elle n'a pas été choisie maintenant.

## 6. Portée non couverte par cette ADR

- Le rôle métier fin (ex. réceptionniste vs housekeeping sur le
  terminal) reste hors du middleware — celui-ci ne tranche que
  l'appartenance au portail (P5), jamais une permission applicative
  (P4). Le middleware ne fait ni RBAC ni décision d'autorisation
  granulaire, uniquement le cloisonnement de niveau.
