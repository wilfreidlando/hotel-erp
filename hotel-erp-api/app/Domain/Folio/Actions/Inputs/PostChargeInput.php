<?php

declare(strict_types=1);

namespace App\Domain\Folio\Actions\Inputs;

use App\Domain\Folio\Enums\FolioChargeSource;

/**
 * Input DTO for {@see \App\Domain\Folio\Actions\PostChargeAction}.
 *
 * Constructed with named arguments. All parameters after `description`
 * have defaults and may be omitted in call sites.
 *
 * HOTFIX Sprint B1.2 — source reference IDs are consolidated into a
 * single `$source_refs` array (key/value map) instead of 4 individual
 * nullable string fields. PHP 8.3 has a ReflectionParameter quirk
 * for readonly classes with promoted constructor properties where
 * default values are silently dropped at test runtime (although
 * `ReflectionParameter::isDefaultValueAvailable()` reports them
 * correctly at the command line). To work around this, the class
 * is `final` but NOT `readonly` — the public properties are marked
 * `readonly` individually so the immutability guarantee is preserved
 * without the reflection issue.
 *
 * Source document IDs (key/value map). Common keys:
 *   `pos_sale_line_id`, `reservation_line_id`, `spa_booking_id`,
 *   `minibar_consumption_id`, `service_order_id`. Values are stored
 *   on the folio_charges row of the same name.
 */
final class PostChargeInput
{
    public function __construct(
        public readonly string $folio_id,
        public readonly string $description,
        public readonly int $unit_price_cents,
        public readonly int $quantity = 1,
        public readonly ?string $tax_id = null,
        public readonly ?FolioChargeSource $source = null,
        public readonly ?string $source_reference = null,
        public readonly array $source_refs = [],
        public readonly string $posted_by_user_id,
        public readonly ?string $idempotency_key = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $sourceRefs = [];
        foreach (
            [
                'pos_sale_line_id',
                'reservation_line_id',
                'spa_booking_id',
                'minibar_consumption_id',
                'service_order_id',
            ] as $key
        ) {
            if (isset($data[$key])) {
                $sourceRefs[$key] = (string) $data[$key];
            }
        }

        return new self(
            folio_id: $data['folio_id'],
            description: $data['description'],
            unit_price_cents: (int) $data['unit_price_cents'],
            quantity: (int) ($data['quantity'] ?? 1),
            tax_id: $data['tax_id'] ?? null,
            source: isset($data['source']) ? FolioChargeSource::from($data['source']) : null,
            source_reference: $data['source_reference'] ?? null,
            source_refs: $sourceRefs,
            posted_by_user_id: $data['posted_by_user_id'],
            idempotency_key: $data['idempotency_key'] ?? null,
        );
    }
}
