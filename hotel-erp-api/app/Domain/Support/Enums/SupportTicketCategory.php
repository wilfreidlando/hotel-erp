<?php

declare(strict_types=1);

namespace App\Domain\Support\Enums;

/** Why was this ticket opened? Drives the vendor routing. */
enum SupportTicketCategory: string
{
    case BUG = 'bug';
    case QUESTION = 'question';
    case BILLING = 'billing';
    case FEATURE_REQUEST = 'feature_request';
    case ONBOARDING = 'onboarding';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::BUG => 'Bug',
            self::QUESTION => 'Question',
            self::BILLING => 'Facturation',
            self::FEATURE_REQUEST => 'Demande de fonctionnalité',
            self::ONBOARDING => 'Onboarding',
            self::OTHER => 'Autre',
        };
    }
}
