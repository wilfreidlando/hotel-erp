<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Support;

use App\Domain\Support\Enums\SupportTicketCategory;
use App\Domain\Support\Enums\SupportTicketPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /api/v1/support/tickets — open a new support ticket.
 *
 * The endpoint is auth-protected; the tenant scope is enforced by
 * the `ScopeToCurrentEstablishment` middleware. The customer can
 * either pass a `group_id` explicitly (multi-tenant groups) or
 * rely on the action to resolve it from their first active
 * establishment.
 */
final class CreateSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'group_id' => ['nullable', 'uuid', 'exists:groups,id'],
            'establishment_id' => ['nullable', 'uuid', 'exists:establishments,id'],
            'subject' => ['required', 'string', 'min:4', 'max:256'],
            'body' => ['required', 'string', 'min:10', 'max:8192'],
            'category' => [
                'required',
                'string',
                Rule::in(array_column(SupportTicketCategory::cases(), 'value')),
            ],
            'priority' => [
                'nullable',
                'string',
                Rule::in(array_column(SupportTicketPriority::cases(), 'value')),
            ],
        ];
    }
}
