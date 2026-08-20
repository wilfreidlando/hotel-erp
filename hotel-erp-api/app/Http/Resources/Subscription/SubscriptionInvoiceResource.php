<?php

declare(strict_types=1);

namespace App\Http\Resources\Subscription;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domain\Subscription\Models\SubscriptionInvoice
 */
final class SubscriptionInvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'subscription_id' => $this->subscription_id,
            'group_id' => $this->whenLoaded('subscription', fn () => $this->subscription?->group_id),
            'group_name' => $this->whenLoaded('subscription', fn () => $this->subscription?->group?->name),
            'plan_name' => $this->whenLoaded('subscription', fn () => $this->subscription?->plan?->name),
            'period_start' => $this->period_start?->toDateString(),
            'period_end' => $this->period_end?->toDateString(),
            'subtotal' => $this->subtotal,
            'tax' => $this->tax,
            'total' => $this->total,
            'currency' => $this->currency,
            'status' => $this->status,
            'issued_at' => $this->issued_at?->toIso8601String(),
            'due_at' => $this->due_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'payment_method' => $this->payment_method,
            'line_items' => $this->line_items,
            'credit_notes' => $this->whenLoaded('creditNotes', fn () => $this->creditNotes->map(fn ($cn) => [
                'id' => $cn->id,
                'number' => $cn->number,
                'reason' => $cn->reason,
                'amount' => $cn->amount,
                'currency' => $cn->currency,
                'issued_at' => $cn->issued_at?->toIso8601String(),
            ])),
        ];
    }
}
