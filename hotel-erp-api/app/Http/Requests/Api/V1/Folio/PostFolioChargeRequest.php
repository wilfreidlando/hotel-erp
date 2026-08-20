<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Folio;

use App\Http\Requests\Concerns\RequiresEstablishmentRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Chantier 5, Lot 3 — première route autonome pour poster une charge
 * de folio. `PostChargeAction` n'était jusqu'ici invoquée que depuis
 * `CheckInOutController` (suppléments early check-in / late check-out) ;
 * la remontée hors-ligne (`postCharge` côté PowerSync) a besoin d'un
 * point d'entrée qui lui est propre.
 *
 * RBAC de sensibilité équivalente à `RecordPaymentRequest` (modifie
 * le solde d'un folio), mais **pas** la même liste de rôles : celle
 * de `RecordPaymentRequest` (`['manager', 'receptionist']`) référence
 * un slug `manager` absent du catalogue `EstablishmentRole` — la
 * moitié du contrôle est morte depuis toujours (trouvé le 19 août
 * 2026, non corrigé ici — hors périmètre de ce chantier, à signaler).
 * `director` est le rôle réel le plus proche de « responsable ».
 */
final class PostFolioChargeRequest extends FormRequest
{
    use RequiresEstablishmentRole;

    public function authorize(): bool
    {
        return $this->authorizeWithRoles(['receptionist', 'director']);
    }

    public function rules(): array
    {
        return [
            // `establishment_id` vient du folio résolu par l'URL, pas
            // d'une valeur cliente non vérifiée (voir RecordFolioPaymentRequest).
            'description' => ['required', 'string', 'max:255'],
            'unit_price_cents' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'tax_id' => ['nullable', 'uuid'],
            'source' => ['nullable', 'in:ROOM_CHARGE,POS,SPA,MINIBAR,ROOM_SERVICE,PARKING,LAUNDRY,MANUAL,TAX,OTHER'],
            'source_reference' => ['nullable', 'string', 'max:128'],
            'pos_sale_line_id' => ['nullable', 'uuid'],
            'reservation_line_id' => ['nullable', 'uuid'],
            'spa_booking_id' => ['nullable', 'uuid'],
            'minibar_consumption_id' => ['nullable', 'uuid'],
            'service_order_id' => ['nullable', 'uuid'],
            // `idempotency_key` permet un rejeu sûr après coupure réseau.
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
