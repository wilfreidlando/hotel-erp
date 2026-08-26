<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Reservation;

use App\Http\Requests\Concerns\RequiresEstablishmentRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for check-out.
 *
 * HOTFIX-CHECKLIST Sprint HF1bis CK-T3:
 *   Replaces inline validation.
 *
 * ADR-0063 / M12-12 — un check-out dont une facture serait rattachée
 * à un compte débiteur au-delà de sa limite de crédit exige un motif
 * de dérogation (`credit_limit_override_reason`), même patron que
 * `blacklist_waiver_reason` (M9-27) : le rôle habilité à le fournir
 * vient de `RoleThreshold` (`permission = 'waive_credit_limit'`),
 * repli sur `finance_director`/`director` si non configuré.
 */
final class CheckOutRequest extends FormRequest
{
    use RequiresEstablishmentRole;

    public function authorize(): bool
    {
        if ($this->user() === null) {
            return false;
        }

        $reason = $this->input('credit_limit_override_reason');
        if (is_string($reason) && trim($reason) !== '') {
            return $this->authorizeWithRolesOrThreshold(
                ['finance_director', 'director'],
                'waive_credit_limit',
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
            'actual_check_out_time' => ['nullable', 'date'],
            'late_checkout_hours' => ['nullable', 'integer', 'min:0', 'max:48'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'force' => ['nullable', 'boolean'],
            'credit_limit_override_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}