<?php

declare(strict_types=1);

namespace App\Domain\Reputation\Enums;

/**
 * Source of a review — internal NPS email vs external OTA aggregator.
 *
 *   INTERNAL : NPS survey sent after check-out (Vol.1 §Module 27)
 *   BOOKING  : Booking.com guest review (aggregated via webhook)
 *   GOOGLE   : Google Business review
 *   TRIPADVISOR : TripAdvisor review
 *   EXPEDIA  : Expedia guest review
 *   AIRBNB   : Airbnb guest review
 *   DIRECT   : Survey filled at the front desk
 */
enum ReviewSource: string
{
    case INTERNAL = 'INTERNAL';
    case BOOKING = 'BOOKING';
    case GOOGLE = 'GOOGLE';
    case TRIPADVISOR = 'TRIPADVISOR';
    case EXPEDIA = 'EXPEDIA';
    case AIRBNB = 'AIRBNB';
    case DIRECT = 'DIRECT';
}