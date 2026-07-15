<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Events\InvoiceGenerated;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Subscription\Models\SubscriptionInvoice;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Generates a recurring SaaS invoice for a subscription period.
 *
 * Vol.1 §Module 7:
 *   "En fin de période, une facture d'abonnement SaaS est générée
 *    automatiquement et transmise au client."
 *
 * Tax calculation is intentionally minimal: the SaaS invoice
 * has a single subtotal line (the plan price) and a flat tax
 * (configurable per plan, default 0). For multi-jurisdiction
 * VAT, replace this with a real tax engine.
 */
final class GenerateInvoiceAction extends BaseAction
{
    public function execute(Subscription $subscription, ?Carbon $periodStart = null, ?Carbon $periodEnd = null): SubscriptionInvoice
    {
        return $this->transaction(function () use ($subscription, $periodStart, $periodEnd): SubscriptionInvoice {
            $plan = $subscription->plan;
            $periodStart ??= $subscription->current_period_starts_at;
            $periodEnd ??= $subscription->current_period_ends_at;

            $subtotal = (float) $plan->price;
            $tax = 0.0; // Tax engine to be plugged in here.
            $total = $subtotal + $tax;

            $invoice = SubscriptionInvoice::create([
                'subscription_id' => $subscription->id,
                'number' => $this->nextInvoiceNumber(),
                'period_start' => $periodStart?->toDateString(),
                'period_end' => $periodEnd?->toDateString(),
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'tax' => number_format($tax, 2, '.', ''),
                'total' => number_format($total, 2, '.', ''),
                'currency' => $plan->currency,
                'status' => SubscriptionInvoice::STATUS_PENDING,
                'issued_at' => Carbon::now(),
                'due_at' => Carbon::now()->copy()->addDays(30),
                'line_items' => [
                    [
                        'label' => "Plan {$plan->code} — {$plan->name}",
                        'quantity' => 1,
                        'unit_price' => $plan->price,
                        'amount' => $plan->price,
                    ],
                ],
            ]);

            $this->emit(new InvoiceGenerated(
                subscription: $subscription,
                invoice: $invoice,
            ));

            return $invoice;
        });
    }

    private function nextInvoiceNumber(): string
    {
        // INV-{YEAR}-{RANDOM}. A real implementation would use a
        // monotonic counter on a dedicated sequence table.
        return sprintf('INV-%s-%s', date('Y'), strtoupper(Str::random(8)));
    }
}
