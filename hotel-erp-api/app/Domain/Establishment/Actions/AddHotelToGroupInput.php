<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;

/**
 * Input DTO for {@see AddHotelToGroupAction}.
 *
 * Carries the hotel's commercial identity (name, country, currency)
 * plus a few optional hints (brand, address, timezone override).
 * The DTO does NOT carry the `group_id` — the action resolves the
 * target group from the `X-Group-Id` header (or the caller's
 * primary establishment as a fallback) inside `fromRequest()`.
 */
final readonly class AddHotelToGroupInput
{
    public function __construct(
        public string $group_id,
        public string $name,
        public ?string $legal_name,
        public ?string $tax_id,
        public string $country_code,
        public string $currency,
        public ?string $timezone,
        public ?int $star_rating,
        public ?string $category,
        public ?string $brand_id,
        public ?array $address,
        public ?array $coordinates,
        public ?string $check_in_time,
        public ?string $check_out_time,
        public ?array $settings,
        public ?string $preferred_plan_code,
        public string $actor_id,
    ) {}
}

/**
 * Immutable result returned by {@see AddHotelToGroupAction}.
 */
final readonly class AddHotelResult
{
    public function __construct(
        public Group $group,
        public Establishment $establishment,
        public Subscription $subscription,
        public Plan $plan,
    ) {}
}
