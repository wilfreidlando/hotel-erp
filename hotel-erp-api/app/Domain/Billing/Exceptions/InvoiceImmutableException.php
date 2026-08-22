<?php

declare(strict_types=1);

namespace App\Domain\Billing\Exceptions;

use RuntimeException;

/**
 * Chantier 4 — M30-8/M30-É5 : « une facture émise est immuable. Une
 * correction passe par un avoir. »
 */
final class InvoiceImmutableException extends RuntimeException
{
    public function __construct(public readonly string $invoiceId, public readonly string $status)
    {
        parent::__construct(sprintf(
            "Invoice '%s' is '%s', not draft — its financial content is immutable. "
            . 'Correct it with a credit note (avoir), never by editing it in place.',
            $invoiceId,
            $status,
        ));
    }
}
