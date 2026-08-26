<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Actions\Inputs\CreateInvoiceInput;
use App\Domain\Billing\Models\CityLedgerAccount;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Folio\Enums\FolioChargeSource;
use App\Domain\Folio\Models\Folio;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Sprint B3 — Split-billing by service.
 *
 * Generates N invoices from a single {@see Folio}, one per service
 * category. Common patterns:
 *   - The hotel wants the room rate on the establishment's main
 *     invoice, F&B on the F&B invoice, and minibar on the minibar
 *     invoice (city-ledger accounts for companies).
 *   - A group with multiple occupants needs each room's charges on
 *     a separate invoice.
 *
 * Each generated invoice carries the lines whose
 * `FolioCharge.source` matches the requested group. The original
 * folio is NOT closed — only the invoices are created. Closure
 * happens at check-out (Sprint B1 — CloseFolioAction).
 */
final class SplitFolioByServiceAction extends BaseAction
{
    public function __construct(
        private readonly CreateInvoiceAction $createInvoice,
        private readonly EnsureCreditLimitNotExceededAction $ensureCreditLimit,
    ) {}

    /**
     * @param  string  $grouping  'service' | 'room' | 'guest'
     * @return array<int, Invoice>
     */
    public function execute(
        string $folioId,
        string $grouping = 'service',
        ?string $actorId = null,
        ?string $creditLimitOverrideReason = null,
    ): array {
        return $this->transaction(function () use ($folioId, $grouping, $actorId, $creditLimitOverrideReason): array {
            $folio = Folio::query()
                ->where('id', $folioId)
                ->with('charges', 'reservation.guest', 'reservation')
                ->firstOrFail();

            $buckets = match ($grouping) {
                'service' => $this->bucketByService($folio),
                'room' => $this->bucketByRoom($folio),
                'guest' => $this->bucketByGuest($folio),
                default => throw new \InvalidArgumentException("Unknown grouping '{$grouping}'"),
            };

            // ADR-0063 — les factures scindées héritent toutes du
            // rattachement compte débiteur de LEUR folio d'origine
            // (jamais reconstruit ailleurs) : soit toutes sur le
            // compte, soit aucune, puisqu'elles partagent le même
            // folio source.
            /** @var CityLedgerAccount|null $account */
            $account = $folio->city_ledger_account_id !== null
                ? CityLedgerAccount::query()->find($folio->city_ledger_account_id)
                : null;
            $dueAt = $account !== null
                ? Carbon::now()->addDays($account->payment_terms_days)->toIso8601String()
                : null;

            $invoices = [];
            foreach ($buckets as $bucket) {
                if ($bucket['charges'] === []) {
                    continue;
                }
                $invoices[] = $this->createInvoice->execute(new CreateInvoiceInput(
                    establishment_id: $folio->establishment_id,
                    customer_id: $folio->guest_id,
                    customer_kind: 'GUEST',
                    customer_name: $folio->reservation?->guest?->guest_full_name
                        ?? $folio->reservation?->guest_full_name
                        ?? 'Guest',
                    customer_address: null,
                    customer_tax_id: null,
                    folio_id: $folio->id,
                    reservation_id: $folio->reservation_id,
                    scope: $bucket['scope'],
                    due_at: $dueAt,
                    city_ledger_account_id: $account?->id,
                    notes: "Split by {$grouping}: {$bucket['label']}",
                    lines: array_map(fn ($charge) => [
                        'source' => $charge->source?->value,
                        'source_id' => $charge->id,
                        'description' => $charge->description,
                        'quantity' => (float) $charge->quantity,
                        'unit_price' => (float) $charge->unit_price_cents / 100.0,
                        'tax_rate' => 0.0,
                        'service_date' => $charge->occurred_at?->toDateString(),
                    ], $bucket['charges']),
                ));
            }

            // ADR-0063 / M12-12 — un seul contrôle de limite de crédit
            // portant sur la somme des factures scindées (elles vont
            // toutes sur le même compte) plutôt qu'un contrôle par
            // facture, qui laisserait passer un dépassement réparti
            // sur plusieurs petites factures.
            if ($account !== null && $invoices !== []) {
                $total = array_reduce(
                    $invoices,
                    fn (string $sum, Invoice $inv): string => bcadd($sum, (string) $inv->total, 2),
                    '0.00',
                );
                $this->ensureCreditLimit->execute(
                    account: $account,
                    additionalAmount: $total,
                    actorId: (string) $actorId,
                    overrideReason: $creditLimitOverrideReason,
                );
                $account->recomputeBalance();
            }

            return $invoices;
        });
    }

    /**
     * Group by FolioCharge.source — separates room rate, F&B, minibar,
     * spa, etc. into distinct invoices.
     */
    private function bucketByService(Folio $folio): array
    {
        // Chantier 4 — M30-É1/X1 : labels propres à cette action,
        // mais le scope de chaque source vient désormais de
        // `FolioChargeSource::invoiceScope()`, la même source unique
        // que `CreateInvoiceAction::resolveLines()`. Corrige au
        // passage un défaut pré-existant : `TAX` n'avait aucune
        // entrée dans ce tableau — une charge de taxe faisait échouer
        // `$buckets[$key]` (clé absente) dès qu'un folio en portait une.
        $labels = [
            'ROOM_CHARGE' => 'Hébergement',
            'TAX' => 'Taxes de séjour',
            'POS' => 'Restauration & Bar',
            'ROOM_SERVICE' => 'Room service',
            'MINIBAR' => 'Minibar',
            'SPA' => 'Spa & bien-être',
            'LAUNDRY' => 'Blanchisserie',
            'PARKING' => 'Parking',
            'MANUAL' => 'Frais divers',
            'OTHER' => 'Autres',
        ];

        $buckets = [];
        foreach (FolioChargeSource::cases() as $source) {
            $buckets[$source->value] = [
                'label' => $labels[$source->value],
                'scope' => $source->invoiceScope(),
                'charges' => [],
            ];
        }

        foreach ($folio->charges as $charge) {
            $key = $charge->source?->value ?? 'OTHER';
            $buckets[$key]['charges'][] = $charge;
        }
        return array_values($buckets);
    }

    /**
     * Group by reservation line (room). Each line's charges go on a
     * separate invoice — useful for groups where each guest pays for
     * their own room + incidentals.
     */
    private function bucketByRoom(Folio $folio): array
    {
        $byLine = [];
        foreach ($folio->charges as $charge) {
            $lineId = $charge->reservation_line_id ?? 'orphan';
            if (! isset($byLine[$lineId])) {
                $byLine[$lineId] = [
                    'label' => 'Chambre ' . ($charge->reservation_line_id ?? 'sans-ligne'),
                    'scope' => 'GLOBAL',
                    'charges' => [],
                ];
            }
            $byLine[$lineId]['charges'][] = $charge;
        }
        return array_values($byLine);
    }

    /**
     * Group by guest (reservation.guest_id). Useful for group bookings
     * where each occupant is invoiced separately.
     */
    private function bucketByGuest(Folio $folio): array
    {
        $byGuest = [];
        foreach ($folio->charges as $charge) {
            $guestId = $folio->guest_id;
            if (! isset($byGuest[$guestId])) {
                $byGuest[$guestId] = [
                    'label' => $folio->reservation?->guest?->guest_full_name ?? 'Guest',
                    'scope' => 'GLOBAL',
                    'charges' => [],
                ];
            }
            $byGuest[$guestId]['charges'][] = $charge;
        }
        return array_values($byGuest);
    }
}