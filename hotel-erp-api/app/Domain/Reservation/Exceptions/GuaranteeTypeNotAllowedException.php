<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Exceptions;

use RuntimeException;

/**
 * Chantier 30 — raised when the guarantee type captured on a
 * reservation does not match what the establishment's active
 * `GuaranteePolicy` accepts (e.g. a card guarantee taken while the
 * policy requires a deposit). Maps to HTTP 422 with the stable code
 * `GUARANTEE_TYPE_NOT_ALLOWED`.
 */
final class GuaranteeTypeNotAllowedException extends RuntimeException
{
    public function __construct(
        public readonly string $guaranteeType,
        public readonly string $policyGuaranteeType,
        ?string $message = null,
    ) {
        parent::__construct($message ?? sprintf(
            "Guarantee type '%s' is not accepted by this establishment's guarantee policy ('%s').",
            $guaranteeType,
            $policyGuaranteeType,
        ));
    }
}
