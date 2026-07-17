<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Platform;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/platform/subscriptions/{id}/suspend
 *
 * Body:
 *   reason   — optional, free text (max 1 KiB), recorded in the
 *              subscription row AND in the audit log so the platform
 *              admin can justify the action later.
 */
final class SuspendPlatformSubscriptionRequest extends FormRequest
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
            'reason' => ['nullable', 'string', 'max:1024'],
        ];
    }
}
