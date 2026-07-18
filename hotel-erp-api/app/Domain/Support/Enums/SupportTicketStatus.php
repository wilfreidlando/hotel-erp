<?php

declare(strict_types=1);

namespace App\Domain\Support\Enums;

/**
 * Lifecycle of a customer support ticket (Sprint 6B-3).
 *
 *   open            — fresh, no vendor reply yet
 *   in_progress     — a vendor staff has replied
 *   waiting_customer — the vendor asked a question, awaiting the customer
 *   resolved        — the customer acknowledged the fix
 *   closed          — archived (no more replies accepted)
 */
enum SupportTicketStatus: string
{
    case OPEN = 'open';
    case IN_PROGRESS = 'in_progress';
    case WAITING_CUSTOMER = 'waiting_customer';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Ouvert',
            self::IN_PROGRESS => 'En cours',
            self::WAITING_CUSTOMER => 'En attente client',
            self::RESOLVED => 'Résolu',
            self::CLOSED => 'Fermé',
        };
    }

    /** Statuses from which a vendor can move to a new status. */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::OPEN => [self::IN_PROGRESS, self::WAITING_CUSTOMER, self::RESOLVED, self::CLOSED],
            self::IN_PROGRESS => [self::WAITING_CUSTOMER, self::RESOLVED, self::CLOSED],
            self::WAITING_CUSTOMER => [self::IN_PROGRESS, self::RESOLVED, self::CLOSED],
            self::RESOLVED => [self::CLOSED, self::IN_PROGRESS],
            self::CLOSED => [self::IN_PROGRESS],
        };
    }
}
