<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Reservation;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for the pricing-engine quote endpoint.
 *
 * Pure read — never touches state. The Action returns a full
 * breakdown (per-night, subtotal, taxes, grand total).
 */
final class QuoteReservationRequest extends FormRequest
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
            // Both optional — when omitted, the pricing engine picks
            // the cheapest applicable rate plan / category. For the
            // booking engine UI we pass them explicitly; for the
            // public "best-available-rate" lookup we omit them.
            'rate_plan_id' => ['nullable', 'uuid', 'exists:rate_plans,id'],
            'room_category_id' => ['nullable', 'uuid', 'exists:room_categories,id'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
            // Chantier 30 — M9, ChildrenPolicy : un âge par enfant.
            // La cohérence avec `children` se vérifie dans
            // `withValidator()` — `size:` ne compare qu'à une valeur
            // littérale, pas à un autre champ.
            'child_ages' => ['nullable', 'array'],
            'child_ages.*' => ['integer', 'min:0', 'max:17'],
            // Chantier 28 — M8-14/15 : validité/quota/plancher vérifiés
            // par ApplyPromoCodeAction, pas ici (règle métier, pas une
            // règle de forme).
            'promo_code' => ['nullable', 'string', 'max:64'],
        ];
    }

    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $v): void {
            $ages = $this->input('child_ages');
            if (! is_array($ages)) {
                return;
            }
            $childrenInput = $this->input('children');
            $expected = is_numeric($childrenInput) ? (int) $childrenInput : 0;
            if (count($ages) !== $expected) {
                $v->errors()->add(
                    'child_ages',
                    "Le nombre d'âges fournis doit correspondre au nombre d'enfants ({$expected}).",
                );
            }
        });
    }
}
