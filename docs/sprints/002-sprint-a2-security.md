# Sprint A2 — Sécurité & conformité

> **Phase** : A (Fondations)
> **Effort** : 3 jours-homme
> **Dépendances** : A1 ✅
> **Status** : ⬜ Pending
> **Findings fermés** : C9 (HOTFIX-CHECKLIST)

## Objectif

Durcir la sécurité du produit (production-ready criteria #7 du master plan) :
- Headers de sécurité HTTP (CSP, HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy).
- Chiffrement réel des PII (`Guest::$casts` avec cast `encrypted`).
- Rate limiting sur tous les endpoints sensibles (login, password reset, invitation accept).
- Amélioration des policies RBAC sur les controllers actuellement `authorize(): true`.

## Tâches

### A2.1 — Middleware de sécurité HTTP (1.5 h)

**Backend** : Créer `hotel-erp-api/app/Http/Middleware/AddSecurityHeaders.php` (final class) :

```php
<?php
declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AddSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if (app()->environment('staging', 'production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=63072000; includeSubDomains; preload');
        }
        // CSP : à adapter selon les besoins (CDN, fonts, etc.)
        $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data: https://fonts.gstatic.com; connect-src 'self' https://api.hotel-erp.com wss://reverb.hotel-erp.com");
        return $response;
    }
}
```

Enregistrer dans `hotel-erp-api/bootstrap/app.php` :
```php
$middleware->append(\App\Http\Middleware\AddSecurityHeaders::class);
```

**Frontend** : Éditer `hotel-erp-web/apps/app/next.config.mjs` :
```javascript
const securityHeaders = [
  { key: 'X-DNS-Prefetch-Control', value: 'off' },
  { key: 'X-Content-Type-Options', value: 'nosniff' },
  { key: 'X-Frame-Options', value: 'DENY' },
  { key: 'Referrer-Policy', value: 'strict-origin-when-cross-origin' },
  { key: 'Permissions-Policy', value: 'camera=(), microphone=(), geolocation=()' },
];

module.exports = {
  // ...
  async headers() {
    return [{ source: '/:path*', headers: securityHeaders }];
  },
};
```

### A2.2 — Chiffrement PII Guest (0.5 h)

Fichier : `hotel-erp-api/app/Domain/Guest/Models/Guest.php`

Ajouter dans `$casts` :
```php
protected function casts(): array
{
    return [
        // ...
        'id_document_encrypted' => 'encrypted',
        'bank_details_encrypted' => 'encrypted',
    ];
}
```

Ajouter dans `$hidden` :
```php
protected $hidden = ['id_document_encrypted', 'bank_details_encrypted'];
```

Tester chiffrement/déchiffrement avec un test Pest.

### A2.3 — Rate limiting (0.5 h)

Fichier : `hotel-erp-api/app/Providers/AppServiceProvider.php` (méthode `boot`)

```php
RateLimiter::for('login', fn (Request $request) => [
    Limit::perMinute(5)->by($request->input('email') . '|' . $request->ip()),
]);
RateLimiter::for('password-reset', fn (Request $request) => [
    Limit::perHour(3)->by($request->ip()),
]);
RateLimiter::for('invitation-accept', fn (Request $request) => [
    Limit::perMinute(10)->by($request->ip()),
]);
```

Fichier : `hotel-erp-api/routes/api.php` — appliquer `throttle:login`, `throttle:password-reset`, `throttle:invitation-accept` aux routes correspondantes.

### A2.4 — Policies RBAC manquantes (0.5 h)

Auditer tous les controllers qui ont `authorize(): bool { return true; }` (cf. `BillingController::recordPayment`). Pour chacun :
- Identifier le rôle requis.
- Créer ou étendre la Policy.
- Brancher dans le FormRequest (`authorize()` appelle la Policy).

## Quality gates

```bash
cd hotel-erp-api
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=2G
php artisan test --parallel

# Test manuel : curl avec -I pour voir les headers
curl -I http://localhost:8000/api/v1/health
# Attendu : X-Frame-Options, X-Content-Type-Options, CSP présents

cd ../hotel-erp-web/apps/app
pnpm lint
pnpm typecheck
pnpm test
pnpm build
```

## Commits

```
feat(security): add security headers middleware (CSP, HSTS, X-Frame-Options)

Refs: docs/sprints/002-sprint-a2-security.md
Refs: ADR-0009 (cache strategy cross-ref)
Refs: HOTFIX-CHECKLIST.md#c9
```

```
fix(security): encrypt PII fields in Guest model

Refs: docs/sprints/002-sprint-a2-security.md
Refs: HOTFIX-CHECKLIST.md (RGPD finding)
```

```
feat(security): rate limit login, password reset, invitation accept

Refs: docs/sprints/002-sprint-a2-security.md
```

```
refactor(security): wire policies on previously-allow-all controllers

Refs: docs/sprints/002-sprint-a2-security.md
```

## Critère d'acceptation

- ✅ Headers `X-Frame-Options`, `X-Content-Type-Options`, `CSP`, `Referrer-Policy` présents sur toutes les réponses HTTP
- ✅ HSTS actif en staging/prod
- ✅ `Guest::$casts` chiffre réellement `id_document_encrypted` et `bank_details_encrypted`
- ✅ Login limité à 5/min, password-reset à 3/h, invitation-accept à 10/min
- ✅ Tous les controllers ont une policy appropriée
- ✅ 0 régression sur les tests existants
- ✅ HOTFIX-CHECKLIST#c9 marqué ✅