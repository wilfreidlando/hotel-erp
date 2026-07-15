<?php

declare(strict_types=1);

use Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');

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
