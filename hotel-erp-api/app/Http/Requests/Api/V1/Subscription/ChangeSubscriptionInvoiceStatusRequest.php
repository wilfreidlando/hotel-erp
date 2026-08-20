<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Subscription;

use App\Domain\Subscription\Models\SubscriptionInvoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH /api/v1/platform/billing/invoices/{id}/status
 *
 * La permission réelle (`platform.subscription.invoice.manage`)
 * est vérifiée dans le contrôleur (PermissionChecker), pas ici —
 * même pattern que PlatformRoleController (ADR-0037).
 */
final class ChangeSubscriptionInvoiceStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    SubscriptionInvoice::STATUS_PENDING,
                    SubscriptionInvoice::STATUS_PAID,
                    SubscriptionInvoice::STATUS_OVERDUE,
                ]),
            ],
        ];
    }
}
