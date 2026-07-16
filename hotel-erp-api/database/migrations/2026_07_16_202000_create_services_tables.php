<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modules 17/18/20/21/22/23 — Hotel services consolidated migration.
 *
 * All services converge to the folio (Module 30) via `folio_id` once
 * the order is posted. They share the same `ServiceOrder` shape with
 * source-specific extensions.
 */
return new class extends Migration {
    public function up(): void
    {
        // ===== Module 20 — Room Service =====
        Schema::create('room_service_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('section', 64)->nullable()->index();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('image_url', 512)->nullable();
            $table->decimal('price', 12, 2);
            $table->decimal('tax_rate', 5, 4)->default(0);
            $table->json('allergens')->nullable();
            $table->time('available_from')->nullable();
            $table->time('available_until')->nullable();
            $table->unsignedSmallInteger('prep_minutes')->default(15);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
        });

        // ===== Module 17 — Minibar =====
        Schema::create('minibar_inventory_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('room_category_id')->nullable()->index();
            $table->string('sku', 64);
            $table->string('product_name', 128);
            $table->decimal('unit_price', 12, 2);
            $table->unsignedTinyInteger('expected_quantity')->default(1);
            $table->string('image_url', 512)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->unique(['establishment_id', 'room_category_id', 'sku']);
        });

        Schema::create('minibar_consumptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('reservation_id')->nullable()->index();
            $table->uuid('room_id')->index();
            $table->uuid('folio_id')->nullable()->index();
            $table->uuid('declared_by_user_id');
            $table->timestamp('declared_at')->useCurrent();
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->timestamp('posted_to_folio_at')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
        });

        Schema::create('minibar_consumption_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('consumption_id')->index();
            $table->uuid('inventory_item_id')->index();
            $table->string('product_name', 128);
            $table->unsignedTinyInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->timestamps();

            $table->foreign('consumption_id')
                ->references('id')->on('minibar_consumptions')
                ->cascadeOnDelete();
        });

        // ===== Service orders — common table for room service + laundry =====
        Schema::create('service_orders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('reference', 32)->index(); // RS-2026-000123
            $table->string('source', 24)->index();       // ROOM_SERVICE | LAUNDRY | MINIBAR | SPA | CONFERENCE | EVENT | OTHER
            $table->uuid('folio_id')->nullable()->index();
            $table->uuid('reservation_id')->nullable();
            $table->uuid('guest_id')->nullable();
            $table->string('guest_name', 128)->nullable();
            $table->uuid('room_id')->nullable();
            $table->string('room_number', 32)->nullable();
            $table->string('status', 24)->default('draft')->index(); // draft|submitted|accepted|in_progress|ready|delivered|cancelled
            $table->string('priority', 16)->default('NORMAL')->index(); // NORMAL | EXPRESS | URGENT
            $table->string('channel', 16)->default('STAFF'); // STAFF | CLIENT_SELF_SERVICE
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->text('notes')->nullable();
            $table->timestamp('requested_for')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->uuid('created_by_user_id')->nullable();
            $table->uuid('assigned_to_user_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->index(['establishment_id', 'status']);
        });

        Schema::create('service_order_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('order_id')->index();
            $table->uuid('item_id')->nullable();
            $table->string('item_name', 128);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('quantity', 8, 2)->default(1);
            $table->decimal('amount', 12, 2);
            $table->json('modifiers')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('order_id')
                ->references('id')->on('service_orders')
                ->cascadeOnDelete();
        });

        // ===== Module 21 — Spa =====
        Schema::create('spa_resources', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('name');
            $table->string('kind', 24)->index(); // MASSAGE_ROOM | FACIAL_ROOM | POOL | GYM | YOGA_STUDIO
            $table->unsignedSmallInteger('capacity')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
        });

        Schema::create('spa_practitioners', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('user_id')->nullable()->index();
            $table->string('name');
            $table->string('role', 24); // MASSEUR | ESTHETICIEN | COACH | MAITRE_NAGEUR
            $table->time('available_from')->nullable();
            $table->time('available_until')->nullable();
            $table->json('off_days')->nullable(); // [0..6]
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
        });

        Schema::create('spa_services', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('resource_kind', 24)->index();
            $table->string('required_role', 24)->index();
            $table->decimal('price', 12, 2);
            $table->decimal('tax_rate', 5, 4)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
        });

        Schema::create('spa_bookings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('service_id')->index();
            $table->uuid('practitioner_id')->index();
            $table->uuid('resource_id')->nullable();
            $table->uuid('reservation_id')->nullable();
            $table->uuid('guest_id')->index();
            $table->string('guest_name', 128);
            $table->timestamp('scheduled_at')->index();
            $table->timestamp('scheduled_end_at');
            $table->string('status', 24)->default('scheduled')->index(); // scheduled|confirmed|in_progress|completed|cancelled|no_show
            $table->uuid('folio_id')->nullable()->index();
            $table->decimal('total', 12, 2);
            $table->string('currency', 3)->default('EUR');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->index(['practitioner_id', 'scheduled_at']);
            $table->index(['resource_id', 'scheduled_at']);
        });

        // ===== Module 22 — Conference =====
        Schema::create('conference_rooms', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('name');
            $table->string('layout', 32)->default('theatre'); // theatre | u | classroom | banquet
            $table->unsignedSmallInteger('capacity')->default(20);
            $table->decimal('surface_sqm', 8, 2)->nullable();
            $table->json('equipment')->nullable();
            $table->decimal('hourly_rate', 12, 2);
            $table->decimal('daily_rate', 12, 2)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
        });

        Schema::create('conference_bookings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('room_id')->index();
            $table->uuid('reservation_id')->nullable();
            $table->uuid('event_id')->nullable();
            $table->uuid('company_id')->nullable();
            $table->string('company_name', 255);
            $table->string('status', 24)->default('provisional')->index(); // provisional|confirmed|in_progress|completed|cancelled
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at')->index();
            $table->unsignedSmallInteger('expected_attendees')->default(0);
            $table->string('layout', 32)->nullable();
            $table->json('catering_package_ids')->nullable();
            $table->uuid('folio_id')->nullable();
            $table->decimal('total', 12, 2)->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->index(['room_id', 'starts_at']);
        });

        // ===== Module 23 — Events =====
        Schema::create('events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('name');
            $table->string('kind', 24)->index(); // WEDDING | SEMINAR | BANQUET | RECEPTION | CONFERENCE
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at')->index();
            $table->json('conference_room_ids')->nullable();
            $table->uuid('company_id')->nullable();
            $table->json('resource_ids')->nullable();
            $table->uuid('contact_user_id')->nullable();
            $table->string('status', 24)->default('draft')->index(); // draft|confirmed|in_progress|completed|cancelled
            $table->text('notes')->nullable();
            $table->decimal('total', 12, 2)->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
        Schema::dropIfExists('conference_bookings');
        Schema::dropIfExists('conference_rooms');
        Schema::dropIfExists('spa_bookings');
        Schema::dropIfExists('spa_services');
        Schema::dropIfExists('spa_practitioners');
        Schema::dropIfExists('spa_resources');
        Schema::dropIfExists('service_order_lines');
        Schema::dropIfExists('service_orders');
        Schema::dropIfExists('minibar_consumption_lines');
        Schema::dropIfExists('minibar_consumptions');
        Schema::dropIfExists('minibar_inventory_items');
        Schema::dropIfExists('room_service_items');
    }
};
