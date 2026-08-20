<?php

declare(strict_types=1);

namespace App\Domain\Cash\Actions;

use App\Domain\Cash\Actions\Inputs\OpenCashSessionInput;
use App\Domain\Cash\Events\CashSessionOpened;
use App\Domain\Cash\Exceptions\CashSessionAlreadyOpenException;
use App\Domain\Cash\Models\CashSession;
use App\Domain\Support\BaseAction;

/**
 * Chantier 5, Lot 4 (M31-É2) — logique extraite de `PosController`, où
 * elle vivait sans être testable isolément. Idempotente (ADR-0049) :
 * une remontée hors-ligne rejouée après coupure retrouve la session
 * déjà ouverte plutôt que d'échouer une seconde fois.
 */
final class OpenCashSessionAction extends BaseAction
{
    public function execute(OpenCashSessionInput $input, string $actorUserId): CashSession
    {
        return $this->transaction(function () use ($input, $actorUserId): CashSession {
            if ($input->idempotency_key !== null) {
                $existing = CashSession::query()
                    ->where('establishment_id', $input->establishment_id)
                    ->where('idempotency_key', $input->idempotency_key)
                    ->first();
                if ($existing !== null) {
                    return $existing;
                }
            }

            $open = CashSession::query()
                ->where('establishment_id', $input->establishment_id)
                ->where('status', CashSession::STATUS_OPEN)
                ->first();
            if ($open !== null) {
                throw CashSessionAlreadyOpenException::forEstablishment($input->establishment_id);
            }

            $session = CashSession::create([
                'establishment_id' => $input->establishment_id,
                'opened_by_user_id' => $actorUserId,
                'opened_at' => now(),
                'opening_float' => $input->opening_float,
                'status' => CashSession::STATUS_OPEN,
                'notes' => $input->notes,
                'idempotency_key' => $input->idempotency_key,
            ]);

            $this->emit(new CashSessionOpened($session, $actorUserId));

            return $session;
        });
    }
}
