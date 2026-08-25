<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Rate;

use App\Domain\Configuration\Models\Currency;
use App\Domain\Rate\Models\RatePlanType;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for creating a rate plan.
 *
 * Authorization: any authenticated user can attempt; tenant
 * isolation is enforced server-side by the BelongsToTenant
 * scope on the model and the RLS policy on the table.
 */
final class CreateRatePlanRequest extends FormRequest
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
        $types = implode(',', array_column(RatePlanType::cases(), 'value'));

        return [
            'code' => ['required', 'string', 'min:2', 'max:40'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'type' => ['required', 'string', 'in:' . $types],
            'base_rate' => [
                'required',
                'numeric',
                'min:0',
                // Chantier 3 — M8-18/D-032 : un prix saisi par un
                // humain (tarif, supplément) est un multiple de
                // l'incrément d'arrondi de la devise (25 en XAF),
                // contrôlé à la saisie — pas seulement au total.
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $establishmentId = (string) $this->attributes->get('current_establishment_id');
                    $code = (string) $this->input('currency');
                    if ($establishmentId === '' || $code === '') {
                        return;
                    }
                    $currency = Currency::resolveFor($establishmentId, $code);
                    if (! $currency->isValidHumanEnteredAmount((float) $value)) {
                        $fail(sprintf(
                            'Le tarif doit être un multiple de %s %s.',
                            rtrim(rtrim(number_format($currency->effectiveRoundingIncrement(), 4), '0'), '.'),
                            $code,
                        ));
                    }
                },
            ],
            'currency' => ['required', 'string', 'size:3'],
            'valid_from' => ['required', 'date'],
            'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'min_stay' => ['nullable', 'integer', 'min:1', 'max:365'],
            'max_stay' => ['nullable', 'integer', 'min:1', 'max:365'],
            'closed_to_arrival' => ['nullable', 'boolean'],
            'closed_to_departure' => ['nullable', 'boolean'],
            'min_advance_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'max_advance_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'room_category_ids' => ['required', 'array', 'min:1'],
            'room_category_ids.*' => ['required', 'string', 'uuid', 'exists:room_categories,id'],
            // Chantier 28 — M8-20/21/22 (D-078). `status` n'est
            // délibérément pas validable ici — un tarif naît toujours
            // en brouillon (CreateRatePlanAction), seule
            // PublishRatePlanAction le publie.
            'description' => ['nullable', 'string', 'max:255'],
            'is_public' => ['nullable', 'boolean'],
            'is_sellable_on_ota' => ['nullable', 'boolean'],
            'includes_breakfast' => ['nullable', 'boolean'],
            'cancellation_policy_id' => ['nullable', 'uuid', 'exists:cancellation_policies,id'],
            'guarantee_policy_id' => ['nullable', 'uuid', 'exists:guarantee_policies,id'],
        ];
    }
}
