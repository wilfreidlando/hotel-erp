<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Pos;

use Illuminate\Foundation\Http\FormRequest;

final class OpenPosSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Gate(policy) handled in controller/middleware.
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['required', 'uuid'],
            'table_id' => ['nullable', 'uuid'],
            'folio_id' => ['nullable', 'uuid'],
            'reservation_id' => ['nullable', 'uuid'],
            'guest_id' => ['nullable', 'uuid'],
            'guest_name' => ['nullable', 'string', 'max:128'],
            'covers' => ['nullable', 'integer', 'min:1', 'max:50'],
            'channel' => ['nullable', 'in:DIRECT,ROOM_CHARGE,WALK_IN'],
            'notes' => ['nullable', 'string', 'max:500'],
            // Chantier 5, Lot 4 — une vente ouverte hors-ligne porte un
            // id généré côté client (UUIDv7) : la ligne locale
            // optimiste et la ligne serveur doivent partager le même
            // identifiant, sinon elles divergent définitivement une
            // fois la remontée synchronisée.
            'id' => ['nullable', 'uuid'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
