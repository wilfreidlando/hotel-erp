<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Platform;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/platform/establishments/{id}/reject
 *
 * SA-11 — le motif est obligatoire (« un refus silencieux est un
 * défaut », processus P2).
 */
final class RejectEstablishmentValidationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isPlatformAdmin();
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:512'],
        ];
    }
}
