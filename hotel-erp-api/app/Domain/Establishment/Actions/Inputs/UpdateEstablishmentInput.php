<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions\Inputs;

use App\Http\Requests\Api\V1\Establishment\UpdateEstablishmentRequest;

/**
 * Transport DTO for "update an existing establishment".
 *
 * Only carries the fields the caller actually sent (`sometimes` rules
 * in the FormRequest). The action merges them with the existing model.
 */
final readonly class UpdateEstablishmentInput
{
    public function __construct(
        public ?string $name,
        public ?string $legal_name,
        public ?string $tax_id,
        public ?string $country_code,
        public ?string $timezone,
        public ?string $currency,
        public ?int $star_rating,
        public ?string $category,
        public ?string $brand_id,
        public ?array $address,
        public ?array $coordinates,
        public ?string $check_in_time,
        public ?string $check_out_time,
        public ?array $settings,
        public ?string $status,
        public string $actor_id,
    ) {}

    public static function fromRequest(UpdateEstablishmentRequest $request): self
    {
        $data = $request->validated();

        return new self(
            name: $data['name'] ?? null,
            legal_name: array_key_exists('legal_name', $data) ? $data['legal_name'] : null,
            tax_id: array_key_exists('tax_id', $data) ? $data['tax_id'] : null,
            country_code: $data['country_code'] ?? null,
            timezone: $data['timezone'] ?? null,
            currency: $data['currency'] ?? null,
            star_rating: array_key_exists('star_rating', $data) ? $data['star_rating'] : null,
            category: array_key_exists('category', $data) ? $data['category'] : null,
            brand_id: array_key_exists('brand_id', $data) ? $data['brand_id'] : null,
            address: array_key_exists('address', $data) ? $data['address'] : null,
            coordinates: array_key_exists('coordinates', $data) ? $data['coordinates'] : null,
            check_in_time: $data['check_in_time'] ?? null,
            check_out_time: $data['check_out_time'] ?? null,
            settings: array_key_exists('settings', $data) ? $data['settings'] : null,
            status: $data['status'] ?? null,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
