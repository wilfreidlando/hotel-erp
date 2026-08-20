<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Events\InvoiceGenerated;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Subscription\Models\SubscriptionInvoice;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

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
 *
 * Chantier 15 (lot 6) — deux corrections :
 *   - Numérotation : déléguée à `NextSubscriptionInvoiceNumberAction`
 *     (verrou de ligne, sans trou ni doublon) au lieu d'un suffixe
 *     aléatoire non garanti unique.
 *   - Idempotence (règle argent du dépôt) : rejouer l'action pour
 *     la même période d'un même abonnement renvoie la facture déjà
 *     émise plutôt que d'en créer une seconde — nécessaire pour un
 *     rattrapage de cron sans double facturation.
 *   - XAF n'a pas de sous-unité : le total à payer est arrondi au
 *     multiple de 25 (D-032), avec une ligne d'arrondi explicite
 *     quand elle est non nulle.
 */
final class GenerateInvoiceAction extends BaseAction
{
    public function __construct(
        private readonly NextSubscriptionInvoiceNumberAction $nextNumber,
    ) {}

    public function execute(Subscription $subscription, ?Carbon $periodStart = null, ?Carbon $periodEnd = null): SubscriptionInvoice
    {
        return $this->transaction(function () use ($subscription, $periodStart, $periodEnd): SubscriptionInvoice {
            $plan = $subscription->plan;
            $periodStart ??= $subscription->current_period_starts_at;
            $periodEnd ??= $subscription->current_period_ends_at;

            $existing = SubscriptionInvoice::query()
                ->where('subscription_id', $subscription->id)
                ->whereDate('period_start', $periodStart?->toDateString())
                ->whereDate('period_end', $periodEnd?->toDateString())
                ->first();
            if ($existing !== null) {
                return $existing;
            }

            $subtotal = (float) $plan->price;
            $tax = 0.0; // Tax engine to be plugged in here.
            $rawTotal = $subtotal + $tax;

            $lineItems = [
                [
                    'label' => "Plan {$plan->code} — {$plan->name}",
                    'quantity' => 1,
                    'unit_price' => $plan->price,
                    'amount' => $plan->price,
                ],
            ];

            $total = $rawTotal;
            if ($plan->currency === 'XAF') {
                $rounded = round($rawTotal / 25) * 25;
                $adjustment = $rounded - $rawTotal;
                if (abs($adjustment) >= 0.01) {
                    $lineItems[] = [
                        'label' => 'Arrondi (XAF, multiple de 25)',
                        'quantity' => 1,
                        'unit_price' => $adjustment,
                        'amount' => $adjustment,
                    ];
                }
                $total = $rounded;
            }

            $invoice = SubscriptionInvoice::create([
                'subscription_id' => $subscription->id,
                'number' => $this->nextNumber->execute(),
                'period_start' => $periodStart?->toDateString(),
                'period_end' => $periodEnd?->toDateString(),
                'subtotal' => number_format($subtotal, 4, '.', ''),
                'tax' => number_format($tax, 4, '.', ''),
                'total' => number_format($total, 4, '.', ''),
                'currency' => $plan->currency,
                'status' => SubscriptionInvoice::STATUS_PENDING,
                'issued_at' => Carbon::now(),
                'due_at' => Carbon::now()->copy()->addDays(30),
                'line_items' => $lineItems,
            ]);

            $this->emit(new InvoiceGenerated(
                subscription: $subscription,
                invoice: $invoice,
            ));

            return $invoice;
        });
    }
}
