<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Folio;

use App\Http\Requests\Concerns\RequiresEstablishmentRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Chantier 2 (23 août 2026) — première route pour ouvrir un folio
 * hors du parcours de check-in (`OpenFolioAction` n'était jusqu'ici
 * invoquée que par `CheckInOutController`). Sert le sélecteur M3
 * (folio supplémentaire — CITY/PERSONAL/GROUP), écrit côté front
 * depuis toujours (`FolioTypeSelector`) sans jamais avoir eu de route
 * en face.
 *
 * RBAC aligné sur les autres écritures de ce contrôleur
 * (`PostFolioChargeRequest`, `CloseFolioRequest`).
 */
final class OpenFolioRequest extends FormRequest
{
    use RequiresEstablishmentRole;

    public function authorize(): bool
    {
        return $this->authorizeWithRoles(['receptionist', 'director']);
    }

    public function rules(): array
    {
        return [
            'reservation_id' => ['required', 'uuid'],
            'folio_type' => ['nullable', 'in:GUEST,CITY,PERSONAL,GROUP'],
            'city_ledger_account_id' => ['nullable', 'uuid'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
