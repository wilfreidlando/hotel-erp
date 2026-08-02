<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Configuration;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base FormRequest for Configuration CRUD controllers.
 *
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T10:
 *   The Configuration controllers previously injected `Request` and
 *   called `$request->merge([...])->all()` directly. While this did
 *   not crash (merge + all is a standard pattern), it bypassed the
 *   project convention (FormRequest → DTO → Action → Resource).
 *
 *   This base class provides:
 *     - `injectEstablishmentId(): bool` — pulls the tenant scope
 *       from `X-Establishment-Id` header (or the URL).
 *     - `actorId(): ?string` — reads the authenticated user id.
 *
 *   Sub-classes define only the rules for their specific entity.
 */
abstract class BaseConfigurationRequest extends FormRequest
{
    /**
     * Default auth: any authenticated user. Sub-classes can tighten
     * (e.g. restrict to platform admin / config manager role).
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Inject tenant scope from X-Establishment-Id header so callers
     * don't need to repeat the boilerplate in every controller.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->headers->has('X-Establishment-Id')) {
            return;
        }
        $this->merge([
            'establishment_id' => $this->headers->get('X-Establishment-Id'),
        ]);
    }

    /**
     * @return string|null
     */
    public function establishmentId(): ?string
    {
        $id = $this->input('establishment_id') ?? $this->headers->get('X-Establishment-Id');
        return is_string($id) && $id !== '' ? $id : null;
    }

    public function actorId(): ?string
    {
        return $this->user() ? (string) $this->user()->getAuthIdentifier() : null;
    }
}