<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Pos\Actions\Inputs\OpenPosSaleInput;
use App\Domain\Pos\Events\PosSaleOpened;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosTable;
use App\Domain\Settlement\Services\CurrencyResolver;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use App\Support\Sequences\DocumentSequence;
use Illuminate\Support\Carbon;

/**
 * Opens a new POS sale (multivente).
 *
 * Generates a sequential per-establishment number ("R-2026-000123") and
 * marks the table as occupied. Idempotent on table: trying to open a
 * second sale on an occupied table throws.
 */
final class OpenPosSaleAction extends BaseAction
{
    public function __construct(
        private readonly CurrencyResolver $currencyResolver,
    ) {}

    public function execute(OpenPosSaleInput $input, string $serverUserId): PosSale
    {
        return $this->transaction(function () use ($input, $serverUserId): PosSale {
            // Chantier 5, Lot 4 (ADR-0049/0050) — une remontée
            // hors-ligne rejouée après coupure doit retrouver la même
            // vente, jamais en créer une seconde. Vérifie d'abord
            // l'id client (la ligne locale optimiste peut déjà exister
            // côté serveur suite à une première tentative réussie dont
            // la réponse s'est perdue), puis la clé d'idempotence.
            if ($input->id !== null) {
                $existing = PosSale::find($input->id);
                if ($existing !== null) {
                    return $existing;
                }
            } elseif ($input->idempotency_key !== null) {
                $existing = PosSale::query()
                    ->where('establishment_id', $input->establishment_id)
                    ->where('idempotency_key', $input->idempotency_key)
                    ->first();
                if ($existing !== null) {
                    return $existing;
                }
            }

            // Reserve the table if provided.
            if ($input->table_id !== null) {
                $table = PosTable::find($input->table_id);
                if ($table === null) {
                    throw new \RuntimeException("Table {$input->table_id} not found.");
                }
                if ($table->status !== PosTable::STATUS_FREE) {
                    throw new \RuntimeException(
                        "Table {$table->number} is not free (current status: {$table->status}).",
                    );
                }
                $table->markOccupied();
            }

            // Generate sequential number per establishment per day.
            // Atomic, race-free via DocumentSequence.
            $sequence = DocumentSequence::next(
                'pos_sale',
                $input->establishment_id,
                '',
                now()->format('Ymd'),
            );
            $number = sprintf('R-%s-%s', now()->format('Ymd'), $sequence);

            $sale = PosSale::create([
                ...($input->id !== null ? ['id' => $input->id] : []),
                'establishment_id' => $input->establishment_id,
                'idempotency_key' => $input->idempotency_key,
                'number' => $number,
                'table_id' => $input->table_id,
                'folio_id' => $input->folio_id,
                'reservation_id' => $input->reservation_id,
                'guest_id' => $input->guest_id,
                'guest_name' => $input->guest_name,
                'covers' => $input->covers,
                'channel' => $input->channel,
                'status' => PosSale::STATUS_OPEN,
                'server_user_id' => $serverUserId,
                // M6-C1 / D-080 — Currency::resolveFor() resolves the
                // establishment's ISO code via the M6 catalogue,
                // applying the ISO 4217 fallback (XAF/XOF/JPY/KRW)
                // when no row exists. No hardcoded `'EUR'`.
                'currency' => $this->currencyResolver->resolve($input->establishment_id),
                'opened_at' => now(),
                'notes' => $input->notes,
            ]);

            $this->emit(new PosSaleOpened($sale, $serverUserId));

            return $sale;
        });
    }
}
