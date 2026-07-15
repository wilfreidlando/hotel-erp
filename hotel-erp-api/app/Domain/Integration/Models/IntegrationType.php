<?php

declare(strict_types=1);

namespace App\Domain\Integration\Models;

/**
 * Canonical list of integration types supported by the platform.
 */
enum IntegrationType: string
{
    case PAYMENT_STRIPE = 'payment_stripe';
    case PAYMENT_PAYPAL = 'payment_paypal';
    case SMARTLOCK_SALTO = 'smartlock_salto';
    case SMARTLOCK_ONITY = 'smartlock_onity';
    case IPTV = 'iptv';
    case PMS_EXTERNAL = 'pms_external';
    case GENERIC = 'generic';

    /**
     * Human-readable label for UI display.
     */
    public function label(): string
    {
        return match ($this) {
            self::PAYMENT_STRIPE => 'Stripe',
            self::PAYMENT_PAYPAL => 'PayPal',
            self::SMARTLOCK_SALTO => 'Salto KS',
            self::SMARTLOCK_ONITY => 'Onity',
            self::IPTV => 'IPTV',
            self::PMS_EXTERNAL => 'PMS Externe',
            self::GENERIC => 'Générique',
        };
    }

    /**
     * Category grouping for catalog display.
     */
    public function category(): string
    {
        return match ($this) {
            self::PAYMENT_STRIPE, self::PAYMENT_PAYPAL => 'payment',
            self::SMARTLOCK_SALTO, self::SMARTLOCK_ONITY => 'smartlock',
            self::IPTV => 'iptv',
            self::PMS_EXTERNAL => 'pms',
            self::GENERIC => 'generic',
        };
    }
}
