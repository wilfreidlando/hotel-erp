<?php

declare(strict_types=1);

namespace App\Domain\Notification\Enums;

/**
 * Notification type — drives UI rendering (icon, color) and routing
 * (deep link to the right back-office page).
 */
enum NotificationType: string
{
    case RESERVATION_CREATED = 'RESERVATION_CREATED';
    case RESERVATION_CONFIRMED = 'RESERVATION_CONFIRMED';
    case RESERVATION_CANCELLED = 'RESERVATION_CANCELLED';
    case CHECK_IN_COMPLETED = 'CHECK_IN_COMPLETED';
    case CHECK_OUT_COMPLETED = 'CHECK_OUT_COMPLETED';
    case PAYMENT_RECEIVED = 'PAYMENT_RECEIVED';
    case FOLIO_CLOSED = 'FOLIO_CLOSED';
    case MAINTENANCE_OPENED = 'MAINTENANCE_OPENED';
    case MAINTENANCE_RESOLVED = 'MAINTENANCE_RESOLVED';
    case STOCK_LOW = 'STOCK_LOW';
    case STOCK_OUT = 'STOCK_OUT';
    case HOUSEKEEPING_TASK_ASSIGNED = 'HOUSEKEEPING_TASK_ASSIGNED';
    case HOUSEKEEPING_TASK_COMPLETED = 'HOUSEKEEPING_TASK_COMPLETED';
    case GUARANTEE_TAKEN = 'GUARANTEE_TAKEN';
    case GUARANTEE_FAILED = 'GUARANTEE_FAILED';
    case SUPPORT_TICKET_REPLY = 'SUPPORT_TICKET_REPLY';
    case INVITATION_RECEIVED = 'INVITATION_RECEIVED';
    case CHECK_OUT_SURVEY_REQUEST = 'CHECK_OUT_SURVEY_REQUEST'; // Sprint M2-T8
    case NO_SHOW_PENALTY_POSTED = 'NO_SHOW_PENALTY_POSTED'; // Sprint M2-T6
    case EARLY_CHECKIN_FEE_POSTED = 'EARLY_CHECKIN_FEE_POSTED'; // Sprint M2-T5
    case LATE_CHECKOUT_FEE_POSTED = 'LATE_CHECKOUT_FEE_POSTED'; // Sprint M2-T5
    case ESTABLISHMENT_VALIDATED = 'ESTABLISHMENT_VALIDATED'; // SA-É2, 11 août
    case ESTABLISHMENT_REJECTED = 'ESTABLISHMENT_REJECTED'; // SA-É2, 11 août

    public function label(): string
    {
        return match ($this) {
            self::RESERVATION_CREATED => 'Nouvelle réservation',
            self::RESERVATION_CONFIRMED => 'Réservation confirmée',
            self::RESERVATION_CANCELLED => 'Réservation annulée',
            self::CHECK_IN_COMPLETED => 'Client arrivé',
            self::CHECK_OUT_COMPLETED => 'Client parti',
            self::PAYMENT_RECEIVED => 'Paiement reçu',
            self::FOLIO_CLOSED => 'Folio soldé',
            self::MAINTENANCE_OPENED => 'Ticket maintenance ouvert',
            self::MAINTENANCE_RESOLVED => 'Ticket maintenance résolu',
            self::STOCK_LOW => 'Stock bas',
            self::STOCK_OUT => 'Rupture de stock',
            self::HOUSEKEEPING_TASK_ASSIGNED => 'Tâche housekeeping assignée',
            self::HOUSEKEEPING_TASK_COMPLETED => 'Tâche housekeeping terminée',
            self::GUARANTEE_TAKEN => 'Garantie prise',
            self::GUARANTEE_FAILED => 'Garantie refusée',
            self::SUPPORT_TICKET_REPLY => 'Réponse support',
            self::INVITATION_RECEIVED => 'Invitation reçue',
            self::CHECK_OUT_SURVEY_REQUEST => 'Sondage satisfaction',
            self::NO_SHOW_PENALTY_POSTED => 'Pénalité no-show appliquée',
            self::EARLY_CHECKIN_FEE_POSTED => 'Supplément early check-in',
            self::LATE_CHECKOUT_FEE_POSTED => 'Supplément late check-out',
            self::ESTABLISHMENT_VALIDATED => 'Établissement validé',
            self::ESTABLISHMENT_REJECTED => 'Établissement refusé',
        };
    }
}