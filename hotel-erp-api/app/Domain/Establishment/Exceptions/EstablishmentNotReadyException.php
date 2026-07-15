<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Exceptions;

use RuntimeException;

/**
 * Thrown when an establishment cannot be activated because it is
 * missing regulatory fields required by the Vol.1 §Module 1 business
 * rule (devise + taxes).
 */
final class EstablishmentNotReadyException extends RuntimeException
{
    /**
     * @param list<string> $missingFields
     */
    public function __construct(
        public readonly string $establishmentId,
        public readonly array $missingFields,
        string $message = 'Establishment is not ready for activation.',
    ) {
        parent::__construct(
            $message . ' Establishment ' . $establishmentId
            . ' is missing: ' . implode(', ', $missingFields) . '.'
        );
    }
}
