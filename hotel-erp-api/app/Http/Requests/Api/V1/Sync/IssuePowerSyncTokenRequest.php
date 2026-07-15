<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Sync;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the PowerSync JWT issuance payload.
 *
 * The endpoint takes no body — the controller reads everything it
 * needs from the authenticated user + the `X-Establishment-Id` header
 * (set by `ScopeToCurrentEstablishment`). The form request exists for
 * consistency with the rest of the codebase (every public endpoint
 * uses one) and to give the auth middleware a place to hang its
 * `authorize()` check.
 */
final class IssuePowerSyncTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        // auth:sanctum on the route is the real gate; the FormRequest
        // never blocks on its own.
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [];
    }
}
