# ADR-0020 — PlatformShell multi-tenant bypass (SaaS super-admin)

- **Statut** : Accepté
- **Date** : 2026-07-30
- **Décideurs** : Tech Lead
- **Supersède** : aucune

## Contexte

Le Hotel ERP est multi-tenant : chaque `Establishment` est isolé par RLS Postgres (cf. ADR-0002) et par le middleware `ScopeToCurrentEstablishment`. Toutes les routes `/api/v1/*` sauf `/health` et `/auth/*` requièrent un `establishment_id` dans le scope.

Mais le SaaS a besoin d'un **rôle super-admin** (équipe plateforme Hotel ERP) qui doit accéder à **tous les établissements** pour :

- Onboarding d'un nouveau tenant (créer Group + Brand + Establishment).
- Support client (voir le dashboard d'un établissement précis, débugger un bug).
- Billing (gérer les plans SaaS, suspendre/réactiver un tenant).
- Statistiques agrégées (nombre total d'établissements, MRR, etc.).

Sans bypass, un super-admin ne peut rien faire de cross-tenant.

## Décision

### 1. Côté backend

Le middleware `ScopeToCurrentEstablishment` reconnaît le flag `is_platform_admin = true` sur le `User` et **bypass** le scope :

```php
public function handle(Request $request, Closure $next): Response
{
    $user = $request->user();
    if ($user !== null && $user->is_platform_admin === true) {
        // Super admin : bypass ScopeToCurrentEstablishment mais tracer.
        AuditLog::record([
            'actor_user_id' => $user->id,
            'action' => 'platform.cross_tenant_access',
            'target_establishment_id' => $request->header('X-Establishment-Id'),
            'request_path' => $request->path(),
        ]);
        return $next($request);
    }
    // ... existing logic ...
}
```

**Important** : chaque accès cross-tenant est tracé dans `audit_logs` (table append-only cf. ADR-0007). Un super-admin ne peut pas "espionner" un tenant sans laisser de trace.

### 2. Côté frontend

Le `PlatformShell` (`apps/app/src/presentation/layouts/platform/platform-shell.tsx:42-44`) est un layout dédié qui :

- Ne s'affiche que si l'utilisateur est `is_platform_admin === true`.
- Bypass le `RepositoryProvider mode="backoffice"` (qui force un `establishment_id`).
- Présente un sidebar différent avec les liens : Tenants, Groups, Brands, Subscriptions, Plans, Audit Logs, Support.

L'auth check est double :

- **Layout server-side** (`apps/app/app/platform/layout.tsx:17-45`) : fetch `/auth/me` avec forwarding cookies, redirect `/login` si non-authentifié.
- **Client-side shell** (`platform-shell.tsx`) : check `user.is_platform_admin`, redirect `/login` si non-admin.

### 3. Routes cross-tenant

Les controllers `/platform/*` (cf. `routes/api.php` L490+) sont exemptés de `ScopeToCurrentEstablishment` via le bypass ci-dessus. Ils opèrent sur **n'importe quel `establishment_id`** passé en query ou body.

Endpoints typiques :

- `GET /platform/tenants` (liste tous les établissements)
- `GET /platform/groups/{id}/dashboard` (vue cross-tenant d'un groupe)
- `POST /platform/subscriptions/{id}/suspend`
- `GET /platform/kpis` (métriques agrégées)

### 4. Vendor staff

Un cas spécial existe : le **vendor staff** (cf. ADR-0004 Identity). Ces utilisateurs ne sont pas super-admin mais ont accès à un sous-ensemble de tenants (par contrat). Le bypass est plus restrictif : un vendor ne voit QUE les `Establishment` liés à son contrat (`user_establishment` pivot avec flag `is_vendor = true`).

## Conséquences

### Positives

- ✅ L'équipe plateforme peut opérer (onboarding, support, billing) sans dégrader l'isolation tenant.
- ✅ Toutes les actions cross-tenant sont audibles.
- ✅ Le vendor staff a un scope limité (sécurité by design).

### Négatives (assumées)

- ⚠️ Risque d'abus de privilèges : un super-admin véreux peut lire tous les tenants. Mitigation : audit log + rotation des accès + 2FA obligatoire pour `is_platform_admin = true`.
- ⚠️ Complexité du modèle d'auth : 3 rôles distincts (user / vendor / platform_admin) avec bypass différents. Documenté dans `docs/modules/04-security.md`.

## Alternatives considérées

- **Pas de bypass** (rejetée) : impossible d'opérer le SaaS.
- **Tenant dédié "Hotel ERP HQ"** (rejetée) : pollue les métriques et les filtres UX.
- **API séparée pour plateforme** (rejetée) : double maintenance pour 5 % du code.

## Liens

- `apps/app/src/presentation/layouts/platform/platform-shell.tsx`
- `apps/app/app/platform/layout.tsx`
- `hotel-erp-api/app/Http/Middleware/ScopeToCurrentEstablishment.php`
- ADR-0002 (multi-tenant isolation)
- ADR-0007 (audit log append-only)