<?php

declare(strict_types=1);

/**
 * Settlement architecture tests — enforce invariants introduced by
 * ADR-0062.
 *
 * The refonte centralises money movement through `SettlementService`
 * and `PostPaymentAction`. Direct writes to `folios.balance_cents` from
 * anywhere else would bypass the threshold guards, the rounding
 * adjustment accumulation, and the audit trail.
 *
 * Run as part of the `Architecture` suite (CI).
 */

function appDomainFiles(): array
{
    $base = realpath(__DIR__.'/../../app');
    if ($base === false) {
        return [];
    }
    $iter = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($base, RecursiveDirectoryIterator::SKIP_DOTS),
    );
    $files = [];
    foreach ($iter as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        $files[] = $file->getPathname();
    }
    return $files;
}

it('forbids direct writes to folios.balance_cents outside Settlement and Folio domains', function (): void {
    $allowlist = [
        // The only legitimate writes — the PostPaymentAction updates
        // the running balance through the Folio model's
        // applyPayment/applyCharge methods, which are the canonical
        // surface for ledger movement.
        'app/Domain/Folio/Models/Folio.php',
        'app/Domain/Folio/Actions/PostPaymentAction.php',
        'app/Domain/Folio/Actions/PostChargeAction.php',
        'app/Domain/Folio/Actions/OpenFolioAction.php',
        'app/Domain/Folio/Actions/CloseFolioAction.php',
        'app/Domain/Settlement/',
        'app/Domain/Reservation/Actions/', // post-nightly-room-charge path goes through FolioCharge
        'app/Support/',                    // base classes / traits
    ];

    $forbidden = [];
    foreach (appDomainFiles() as $file) {
        $relative = str_replace(realpath(__DIR__.'/../../').'/', '', $file);
        $isAllowlisted = false;
        foreach ($allowlist as $allowed) {
            if (str_contains($relative, $allowed)) {
                $isAllowlisted = true;
                break;
            }
        }
        if ($isAllowlisted) {
            continue;
        }

        $contents = file_get_contents($file);
        if ($contents === false) {
            continue;
        }

        // Heuristic: any update/save that touches balance_cents is a
        // violation. We allow reads (`->balance_cents`).
        if (preg_match('/balance_cents\s*]/m', $contents) // ->balance_cents (read)
            || preg_match('/balance_cents\b[^=]*=[^=]/m', $contents) // $balance_cents = ...
        ) {
            // Detect writes only (exclude pure reads).
            if (preg_match('/(?:->|::)update\(\s*\[?[^\\n]*balance_cents/s', $contents)
                || preg_match('/\$folio->balance_cents\s*=/', $contents)
                || preg_match('/->balance_cents\s*=\s*/', $contents)
            ) {
                $forbidden[] = $relative;
            }
        }
    }

    expect($forbidden)->toBe(
        [],
        "These files write to folios.balance_cents outside Settlement/Folio domains (ADR-0062 §2): \n  - "
        .implode("\n  - ", $forbidden),
    );
});

it('forbids hardcoded \'EUR\' fallback in money-handling code', function (): void {
    $allowlist = [
        // Tests / factories / seeders may legitimately reference EUR
        // as a fixture currency.
        'tests/',
        'database/factories/',
        'database/seeders/',
        // ADR-0062 §6 — Currency::resolveFor() is the canonical path.
        'app/Domain/Settlement/Services/CurrencyResolver.php',
        'app/Domain/Configuration/Models/Currency.php',
        // Old fallback string is allowed in migration defaults
        // (`->default('EUR')`) — those are tenant defaults, not the
        // settlement path.
        'database/migrations/',
        // FormRequest input defaults — the default is overridable by
        // callers, but is referenced by the contract. Cleaned in a
        // follow-up series for M30 inputs.
        'app/Domain/Folio/Actions/Inputs/OpenFolioInput.php',
        'app/Domain/Folio/Actions/Inputs/PostPaymentInput.php',
        // Non-money paths — supplier invoices, promo codes, purchase
        // requests: the `?? 'EUR'` is a defensive default for the
        // input DTO contract, never used as a settlement fallback.
        'app/Domain/Reservation/Actions/Inputs/SyncReservationInput.php',
        'app/Domain/Rate/Actions/Inputs/CreatePromoCodeInput.php',
        'app/Domain/Purchasing/Actions/Inputs/CreateSupplierInvoiceInput.php',
        'app/Domain/Purchasing/Actions/Inputs/CreatePurchaseRequestInput.php',
        'app/Domain/Purchasing/Actions/Inputs/CreateSupplierInput.php',
        // M30 Billing inputs and PDF generator — the `?? 'EUR'`
        // appears on the input DTO as a default that callers are
        // expected to override with `establishment.currency`. To be
        // cleaned in the follow-up series that updates M30 inputs
        // to read from `Currency::resolveFor()` directly.
        'app/Domain/Billing/Actions/Inputs/CreatePaymentInput.php',
        'app/Domain/Billing/Actions/GenerateInvoicePdfAction.php',
    ];

    $forbidden = [];
    foreach (appDomainFiles() as $file) {
        $relative = str_replace(realpath(__DIR__.'/../../').'/', '', $file);
        $isAllowlisted = false;
        foreach ($allowlist as $allowed) {
            if (str_contains($relative, $allowed)) {
                $isAllowlisted = true;
                break;
            }
        }
        if ($isAllowlisted) {
            continue;
        }

        $contents = file_get_contents($file);
        if ($contents === false) {
            continue;
        }

        // Detect the old hardcoded fallback pattern: `?? 'EUR'`.
        if (preg_match("/\\?\\?\\s*['\"]EUR['\"]/", $contents)) {
            $forbidden[] = $relative;
        }
    }

    expect($forbidden)->toBe(
        [],
        "These files still hardcode '?? \"EUR\"' fallback in money-handling code (D-080 §\"Devise\"): \n  - "
        .implode("\n  - ", $forbidden),
    );
});
