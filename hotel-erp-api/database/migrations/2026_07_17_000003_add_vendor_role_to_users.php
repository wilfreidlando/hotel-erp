<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the `vendor_role` column to the `users` table.
 *
 * Vendor staff (the Maison team) are users with
 * `is_platform_admin = true` AND a non-null `vendor_role`. The role
 * is one of:
 *   - `super_admin`   — full access to every /platform/* page
 *   - `sales`         — pipeline, leads, demos
 *   - `support`       — tickets, customer impersonation
 *   - `finance`       — subscriptions, invoices, dunning
 *   - `engineering`   — audit log, feature flags, errors
 *
 * The column is nullable: regular hotel owners leave it null and
 * keep `is_platform_admin = false`. The pair is the source of truth
 * for vendor access control.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('vendor_role', 32)
                ->nullable()
                ->after('is_platform_admin');
            $table->index('vendor_role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['vendor_role']);
            $table->dropColumn('vendor_role');
        });
    }
};
