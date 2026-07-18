<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Support;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/support/tickets/{id}/messages — reply to a ticket.
 * Both the customer and the vendor team can post messages.
 */
final class ReplySupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:1', 'max:8192'],
            // Only a vendor platform admin can set `is_internal_note`.
            // The action re-checks the author kind defensively.
            'is_internal_note' => ['nullable', 'boolean'],
        ];
    }
}
