<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Rate;

use App\Domain\Configuration\Models\Currency;
use App\Domain\Rate\Models\RatePlan;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for updating a rate plan.
 *
 * Note: `code`, `type`, and `establishment_id` are immutable on a
 * rate plan and therefore not part of the validation set.
 */
final class UpdateRatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:2', 'max:120'],
            'base_rate' => [
                'sometimes',
                'numeric',
                'min:0',
                // Chantier 3 — M8-18/D-032 : même garde qu'à la
                // création (`CreateRatePlanRequest`) — la devise et
                // l'établissement sont immuables sur un plan
                // tarifaire, résolus depuis l'enregistrement existant.
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $plan = RatePlan::find($this->route('id'));
                    if ($plan === null) {
                        return;
                    }
                    $currency = Currency::resolveFor($plan->establishment_id, $plan->currency);
                    if (! $currency->isValidHumanEnteredAmount((float) $value)) {
                        $fail(sprintf(
                            'Le tarif doit être un multiple de %s %s.',
                            rtrim(rtrim(number_format($currency->effectiveRoundingIncrement(), 4), '0'), '.'),
                            $plan->currency,
                        ));
                    }
                },
            ],
            'valid_from' => ['sometimes', 'date'],
            'valid_to' => ['sometimes', 'nullable', 'date', 'after_or_equal:valid_from'],
            'min_stay' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:365'],
            'max_stay' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:365'],
            'closed_to_arrival' => ['sometimes', 'boolean'],
            'closed_to_departure' => ['sometimes', 'boolean'],
            'min_advance_days' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:3650'],
            'max_advance_days' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:3650'],
            'is_active' => ['sometimes', 'boolean'],
            // Chantier 28 — M8-20/21/22 (D-078). `status` reste hors
            // de cette liste — voir CreateRatePlanRequest.
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_public' => ['sometimes', 'boolean'],
            'is_sellable_on_ota' => ['sometimes', 'boolean'],
            'includes_breakfast' => ['sometimes', 'boolean'],
            'cancellation_policy_id' => ['sometimes', 'nullable', 'uuid', 'exists:cancellation_policies,id'],
            'guarantee_policy_id' => ['sometimes', 'nullable', 'uuid', 'exists:guarantee_policies,id'],
        ];
    }
}
