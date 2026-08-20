<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Folio;

use App\Http\Requests\Concerns\RequiresEstablishmentRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Chantier 5, Lot 3 — enregistre un paiement scopé à un folio
 * (`POST establishment/folios/{id}/payments`). Wrapper de
 * `RecordPaymentAction` (le point d'entrée unique du grand livre,
 * `BillingController::recordPayment`) qui prend `folio_id` depuis
 * l'URL plutôt que le corps — c'est le contrat déjà attendu par
 * `FoliosClient.recordPayment` côté client (jusqu'ici sans route
 * réelle en face).
 */
final class RecordFolioPaymentRequest extends FormRequest
{
    use RequiresEstablishmentRole;

    public function authorize(): bool
    {
        return $this->authorizeWithRoles(['receptionist', 'director']);
    }

    public function rules(): array
    {
        return [
            // `establishment_id` n'est PAS pris du corps de la requête —
            // l'action le reçoit du folio lui-même (résolu par l'URL),
            // jamais d'une valeur cliente non vérifiée qui pourrait ne
            // pas correspondre au propriétaire réel du folio.
            'method' => ['required', 'in:CASH,CARD,BANK_TRANSFER,CHECK,CITY_LEDGER,VOUCHER,ONLINE_GATEWAY'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['nullable', 'string', 'size:3'],
            'provider_reference' => ['nullable', 'string', 'max:128'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
