<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Reservation;

use App\Http\Requests\Concerns\RequiresEstablishmentRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for check-in.
 *
 * HOTFIX-CHECKLIST Sprint HF1bis CK-T3:
 *   Replaces the inline `$request->validate(...)` previously embedded
 *   in CheckInOutController. Aligns with the project convention
 *   (FormRequest → DTO → Action → Resource).
 *
 * M9-13 — a check-in without a valid guarantee is only allowed with a
 * traced managerial waiver (`guarantee_waiver_reason`). Per
 * `docs/01-metier/modules/M09-reservations.md §Rôles et
 * permissions` (« Déroger à l'obligation de garantie | Chef de
 * réception ou directeur — tracé »), supplying a waiver reason
 * requires the `head_receptionist` or `director` role on the
 * establishment. A user without either role who nonetheless submits
 * a reason is refused (403) rather than silently ignored — otherwise
 * an unauthorized reason would look accepted client-side while never
 * reaching {@see \App\Domain\Reservation\Actions\EnsureCheckInGuaranteeAction}.
 */
final class CheckInRequest extends FormRequest
{
    use RequiresEstablishmentRole;

    public function authorize(): bool
    {
        if ($this->user() === null) {
            return false;
        }

        $reason = $this->input('guarantee_waiver_reason');
        if (is_string($reason) && trim($reason) !== '') {
            // Chantier 30 — M9-13 : le rôle habilité vient désormais de
            // RoleThreshold (`permission = 'waive_guarantee'`) si
            // l'établissement l'a configuré, sinon repli sur les deux
            // rôles catalogue historiques.
            return $this->authorizeWithRolesOrThreshold(
                ['head_receptionist', 'director'],
                'waive_guarantee',
            );
        }

        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'room_id' => ['required', 'uuid', 'exists:rooms,id'],
            'expected_check_out_time' => ['nullable', 'date', 'after:now'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:2000'],
            // M9-13 — dérogation managériale tracée à l'obligation de
            // garantie. Sans garantie valide sur la réservation,
            // absent ce champ, le check-in est refusé (422,
            // GUARANTEE_REQUIRED).
            'guarantee_waiver_reason' => ['nullable', 'string', 'max:200'],
        ];
    }
}