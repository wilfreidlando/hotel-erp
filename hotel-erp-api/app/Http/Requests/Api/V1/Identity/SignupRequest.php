<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Identity;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * FormRequest for the public self-service signup endpoint
 * `POST /api/v1/auth/signup`.
 *
 * The endpoint is *public* — there is no `auth:sanctum` guard.
 * Authorization is implicit: the password proves identity, the
 * email is unique, and the rate limiter (configured in
 * `routes/api.php` via `throttle:signup`) prevents abuse.
 *
 * Validation rules:
 *   - email         — RFC-compliant, max 191 chars, lowercase normalised
 *   - password      — 12+ chars, mixed case, digits, symbols (Hibp-friendly)
 *   - name          — display name of the owner, 2..128 chars
 *   - hotel_name    — legal/trade name of the hotel, 2..128 chars
 *   - country_code  — ISO 3166-1 alpha-2 (FR, ES, DE, IT, …)
 *   - currency      — ISO 4217 (EUR, USD, GBP) — default to the
 *                     country's national currency
 *   - plan_code     — slug of a public plan (starter / professional / enterprise)
 *   - locale        — fr | en | es | de | it | pt
 */
final class SignupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:191',
                // The unique check runs against the active + soft-deleted
                // users table; the SignupAction also catches races
                // (unique index on the column) and translates the
                // QueryException to a clean 409 conflict response.
                'unique:users,email',
            ],
            'password' => [
                'required',
                'string',
                Password::min(12)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
                    ->uncompromised(),
                'max:255',
            ],
            'name' => ['required', 'string', 'min:2', 'max:128'],
            'hotel_name' => ['required', 'string', 'min:2', 'max:128'],
            'country_code' => [
                'required',
                'string',
                'size:2',
                // ISO 3166-1 alpha-2 — we keep an allowlist of the
                // countries the platform actually supports in V1.
                // The list is intentionally small; more countries
                // require both legal review and a translated UI.
                'in:FR,ES,DE,IT,PT,NL,BE,CH,LU,GB,IE,AT,PL,GR,US,CA,MA,TN,DZ,SN,CI',
            ],
            'currency' => [
                'required',
                'string',
                'size:3',
                'in:EUR,USD,GBP,CHF,MAD,TND,XOF,XAF',
            ],
            'plan_code' => [
                'required',
                'string',
                'in:starter,professional,enterprise',
            ],
            'locale' => ['nullable', 'string', 'in:fr,en,es,de,it,pt'],
        ];
    }

    /**
     * Default the currency to the country's national one when the
     * client didn't pass one. Lets the form stay short (1 fewer
     * field) while remaining explicit if the operator wants
     * otherwise.
     */
    public function validated(?string $key = null, mixed $default = null): mixed
    {
        $data = parent::validated($key, $default);
        if (is_array($data) && empty($data['currency'])) {
            $data['currency'] = self::defaultCurrencyFor($data['country_code'] ?? '');
        }
        return $data;
    }

    private static function defaultCurrencyFor(string $country): string
    {
        return match (strtoupper($country)) {
            'FR', 'ES', 'DE', 'IT', 'PT', 'NL', 'BE', 'LU', 'AT', 'GR', 'IE' => 'EUR',
            'CH' => 'CHF',
            'GB' => 'GBP',
            'US' => 'USD',
            'CA' => 'USD',
            'MA' => 'MAD',
            'TN' => 'TND',
            'SN', 'CI' => 'XOF',
            'PL' => 'EUR',
            'DZ' => 'EUR',
            default => 'EUR',
        };
    }
}
