<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Events;

use App\Domain\Subscription\Models\Subscription;
use App\Domain\Subscription\Models\SubscriptionQuotaUsage;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a quota is exceeded (or approaches the limit).
 *
 * Vol.1 §Module 7:
 *   "À l'approche ou au dépassement d'un quota, une alerte est
 *    envoyée au client et une option de mise à niveau de forfait
 *    lui est proposée."
 */
final class QuotaExceeded extends DomainEvent
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly SubscriptionQuotaUsage $usage,
        public readonly string $metric,
        public readonly int $overage,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
