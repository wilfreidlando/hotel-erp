<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Support;

use App\Domain\Support\Enums\SupportTicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH /api/v1/platform/support/tickets/{id}/status
 *
 * Vendor-only status transition. The action also enforces the
 * `allowedTransitions()` state machine; this FormRequest is the
 * first layer.
 */
final class ChangeSupportTicketStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user !== null
            && $user->isPlatformAdmin()
            && in_array($user->vendor_role?->value, [
                'super_admin',
                'support',
                'engineering',
            ], true);
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in(array_column(SupportTicketStatus::cases(), 'value')),
            ],
        ];
    }
}
