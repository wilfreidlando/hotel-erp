<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    /**
     * Boot the testing environment.
     *
     * Reduced to a minimum so unit tests don't drag the full app when
     * they only need the container. Feature tests extend the full app.
     */
    public function createApplication(): \Illuminate\Foundation\Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

        return $app;
    }

    /**
     * Disable RLS for the test connection so factory writes (User::factory(),
     * Group::factory(), etc.) succeed without each test having to set
     * `app.current_establishment_id` / `app.current_group_id` first.
     *
     * The RLS policies all include the clause
     *   `OR current_setting('app.bypass_rls', true) = 'true'`
     * so flipping this on for the test connection is enough.
     *
     * Also binds `tenancy.disabled = true` so the BelongsToTenant global
     * scope is a no-op for unit tests that don't bootstrap a full
     * TenancyContext (e.g. model-level tests, factory-driven tests).
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SET app.bypass_rls = 'true'");
        }

        app()->instance('tenancy.disabled', true);
    }
}

