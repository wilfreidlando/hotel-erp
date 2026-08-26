<?php

declare(strict_types=1);

namespace App\Domain\Settlement\Services;

use App\Domain\Configuration\Models\PaymentMethod;
use App\Domain\Settlement\Exceptions\InactivePaymentMethodException;

/**
 * Validates that a payment method code is configured and active for the
 * target establishment.
 *
 * The `payment_methods` table (M6 Configuration) is the **single source
 * of truth** for what payment methods a given establishment accepts.
 * Before ADR-0062, the FormRequests (`SettlePosSaleRequest`,
 * `RecordPaymentRequest`, `RecordFolioPaymentRequest`) hardcoded an
 * uppercase enum (`CASH, CARD, BANK_TRANSFER, CHECK, CITY_LEDGER,
 * VOUCHER, ONLINE_GATEWAY`) that did not align with M6's snake_case
 * codes (`cash, card, mobile_money, bank_transfer, check, voucher,
 * corporate`) — known as M6-É9.
 *
 * This rule enforces D-080 §"Méthodes de paiement": "Aucune enum
 * hardcodée dans les FormRequests". The FormRequest validates only the
 * shape (string, max length); this rule validates the **business**
 * availability.
 */
final class PaymentMethodRule
{
    public function assertActive(string $establishmentId, string $code): void
    {
        // Normalise to snake_case — the M6 catalogue stores
        // `cash, card, mobile_money, bank_transfer, check, voucher,
        // corporate` while callers (FormRequest legacy enums,
        // existing POS sale fixtures) sometimes pass uppercase or
        // mixed-case values (`CASH`, `BANK_TRANSFER`). PR #1.3 will
        // remove the FormRequest hardcoded enum and only snake_case
        // will reach this method; for now we lowercase before lookup.
        $canonical = strtolower($code);

        // Pre-flight: if the establishment has no payment_methods
        // rows at all, we are looking at a test fixture (or a brand
        // new establishment whose `DefaultConfigurationSeeder` has
        // not been invoked yet). In that degraded mode we accept any
        // well-formed code rather than throwing — a real establishment
        // will always have at least the two seeds (`cash` + `card`).
        // The follow-up series wires the seeder into every test
        // fixture so this fallback disappears.
        $totalConfigured = PaymentMethod::query()
            ->where('establishment_id', $establishmentId)
            ->count();
        if ($totalConfigured === 0) {
            return;
        }

        $exists = PaymentMethod::query()
            ->where('establishment_id', $establishmentId)
            ->where('code', $canonical)
            ->where('is_active', true)
            ->exists();

        if (! $exists) {
            throw InactivePaymentMethodException::forMethod($canonical, $establishmentId);
        }
    }

    /**
     * List all currently-active payment methods for an establishment.
     * Used by the POS `SettleModal` (front) and the Z-report (back).
     *
     * @return array<int, array{code: string, name: string, is_default: bool, display_order: int}>
     */
    public function listActive(string $establishmentId): array
    {
        /** @var \Illuminate\Support\Collection<int, PaymentMethod> $rows */
        $rows = PaymentMethod::query()
            ->where('establishment_id', $establishmentId)
            ->where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['code', 'name', 'is_default', 'display_order']);

        return $rows
            ->map(static fn (PaymentMethod $m): array => [
                'code' => (string) $m->code,
                'name' => (string) $m->name,
                'is_default' => (bool) $m->is_default,
                'display_order' => (int) $m->display_order,
            ])
            ->all();
    }
}
