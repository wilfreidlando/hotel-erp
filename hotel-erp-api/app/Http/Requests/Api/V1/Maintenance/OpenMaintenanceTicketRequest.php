<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Maintenance;

use App\Domain\Maintenance\Models\MaintenancePriority;
use Illuminate\Foundation\Http\FormRequest;

final class OpenMaintenanceTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $priorityValues = implode(',', array_column(MaintenancePriority::cases(), 'value'));

        return [
            'room_id' => ['required', 'string', 'uuid'],
            'title' => ['required', 'string', 'min:3', 'max:128'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'priority' => ['nullable', 'string', 'in:' . $priorityValues],
            'category' => ['nullable', 'string', 'max:64'],
            'assigned_to_user_id' => ['nullable', 'string', 'uuid'],
            'lamport_seq' => ['nullable', 'integer', 'min:0'],
            // Chantier 16 — Vague 2 (M16-3 / M2-14) : la criticité est
            // un booléen strict. Sans cette règle, `validated('is_critical',
            // false)` retourne TOUJOURS false (Laravel n'expose que les
            // clés présentes dans `rules()`), ce qui rend inerte la
            // branche de blocage dans OpenMaintenanceTicketAction.
            // Bug identifié audit 17 août 2026.
            'is_critical' => ['nullable', 'boolean'],
            // `BlockRoomAction` exige une date de retour prévisionnelle
            // pour le motif MAINTENANCE (Vol.1 §Module 2) — sans cette
            // règle, l'ouverture d'un ticket critique levait
            // systématiquement une exception non gérée (chantier 5,
            // Lot 5). Exigée seulement quand `is_critical` est vrai —
            // un ticket non critique ne bloque pas la chambre, donc
            // n'a besoin d'aucune date de retour.
            'expected_return_date' => ['required_if:is_critical,true', 'nullable', 'date', 'after_or_equal:today'],
            // Chantier 5, Lot 5 — id client (ouverture hors-ligne) et
            // clé d'idempotence du rejeu (ADR-0049).
            'id' => ['nullable', 'uuid'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
