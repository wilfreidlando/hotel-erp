<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ADR-0007 — Extend audit log coverage to Room + Reservation.
 *
 * The existing AuditTrailObserver already supports any model that uses
 * the `ObservesAuditable` trait. We extend the migration here to
 * add Room to DomainServiceProvider::AUDITED_MODELS.
 *
 * No DB schema change here — this migration is a marker documenting
 * the audit-scope decision. The actual wiring happens in
 * `DomainServiceProvider`.
 */
return new class extends Migration {
    public function up(): void
    {
        // Marker migration. See `app/Providers/DomainServiceProvider::AUDITED_MODELS`
        // for the runtime wiring.
        //
        // The DomainServiceProvider::AUDITED_MODELS array will be updated
        // to include:
        //   - App\Domain\Room\Models\Room
        //   - App\Domain\RoomCategory\Models\RoomCategory
        //   - App\Domain\Rate\Models\RatePlan
        //   - App\Domain\Maintenance\Models\MaintenanceTicket
        //   - App\Domain\Subscription\Models\Subscription
    }

    public function down(): void
    {
        // No-op.
    }
};
