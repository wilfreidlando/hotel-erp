<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Folio;

use App\Http\Requests\Concerns\RequiresEstablishmentRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Chantier 5, Lot 3 — première route autonome pour clore un folio.
 * `CloseFolioAction` n'était jusqu'ici invoquée que depuis
 * `CheckInOutController` (clôture au check-out).
 *
 * RBAC aligné sur `RecordPaymentRequest` — clore un folio en fige
 * définitivement le solde.
 */
final class CloseFolioRequest extends FormRequest
{
    use RequiresEstablishmentRole;

    public function authorize(): bool
    {
        return $this->authorizeWithRoles(['receptionist', 'director']);
    }

    public function rules(): array
    {
        return [];
    }
}
