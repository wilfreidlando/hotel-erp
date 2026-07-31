<?php

declare(strict_types=1);

use Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');

/*
| Architecture tests run as a dedicated suite — they don't extend
| TestCase (they're pure static analysis). We register the directory
| here so `vendor/bin/pest --arch` picks them up.
*/
uses()->in('Architecture');

/*
|--------------------------------------------------------------------------
| Pest hooks
|--------------------------------------------------------------------------
| Reseed isolation between tests, ensure RLS bypass is set, and apply
| any cross-cutting fixtures (auth, tenancy) that the whole suite needs.
*/

beforeEach(function (): void {
    // Tests run with RLS bypassed at the DB role level (see phpunit.xml).
    // The application trait is left enabled to verify scope behavior,
    // but tests should opt in explicitly when they care.
})->in('Feature', 'Unit');
