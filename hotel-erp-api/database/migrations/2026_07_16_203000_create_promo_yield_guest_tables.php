<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module 8 — Tarification: PromoCodes + YieldRules.
 * Module 24 — CRM/CDP: Guests + Preferences + Blacklist + Profile + Segment.
 * RatePlan contract alignment with the frontend.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ===== Module 8 — Promo codes =====
        Schema::create('promo_codes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('code', 64);
            $table->text('description')->nullable();
            $table->string('discount_kind', 16); // PERCENT | FIXED_AMOUNT
            $table->decimal('discount_value', 12, 2);
            $table->string('currency', 3)->default('EUR');
            $table->unsignedSmallInteger('min_nights')->default(0);
            $table->decimal('min_total', 12, 2)->nullable();
            $table->date('valid_from');
            $table->date('valid_until');
            $table->unsignedSmallInteger('max_uses_per_booking')->nullable();
            $table->unsignedInteger('max_total_uses')->nullable();
            $table->unsignedInteger('current_uses')->default(0);
            $table->json('room_category_ids')->nullable();
            $table->json('rate_plan_ids')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        Schema::create('promo_code_redemptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('promo_code_id')->index();
            $table->uuid('reservation_id')->index();
            $table->uuid('folio_id')->nullable();
            $table->decimal('discount_amount', 12, 2);
            $table->decimal('reservation_total_before', 12, 2);
            $table->decimal('reservation_total_after', 12, 2);
            $table->uuid('guest_id')->nullable();
            $table->timestamp('redeemed_at')->useCurrent();

            $table->foreign('promo_code_id')->references('id')->on('promo_codes')->cascadeOnDelete();
        });

        // ===== Module 8 — Yield rules =====
        Schema::create('yield_rules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('name');
            $table->json('room_category_ids')->nullable();
            $table->string('condition_kind', 32); // OCCUPANCY_ABOVE | OCCUPANCY_BELOW | DAYS_BEFORE_ARRIVAL_BELOW | DAYS_BEFORE_ARRIVAL_ABOVE | LOS_ABOVE
            $table->decimal('condition_threshold', 5, 2);
            $table->string('adjustment_kind', 32); // PERCENT_INCREASE | PERCENT_DECREASE | AMOUNT_INCREASE | AMOUNT_DECREASE
            $table->decimal('adjustment_value', 12, 2);
            $table->unsignedSmallInteger('priority')->default(100);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
        });

        // ===== Module 24 — Guests (CDP) =====
        Schema::create('guests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('external_id', 64)->nullable()->index(); // CDP cross-establishment link
            $table->string('first_name', 64);
            $table->string('last_name', 64)->index();
            $table->string('email', 128)->nullable()->index();
            $table->string('phone', 32)->nullable();
            $table->string('nationality', 3)->nullable(); // ISO-3166-1 alpha-3
            $table->string('language', 8)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('vip_status', 16)->nullable(); // SILVER | GOLD | PLATINUM | null
            $table->string('blacklist_status', 16)->nullable(); // ACTIVE | LIFTED | null
            $table->text('blacklist_reason')->nullable();
            $table->timestamp('blacklist_since')->nullable();
            $table->uuid('blacklist_authorized_by')->nullable();
            // Encrypted PII — never logged.
            $table->text('id_document_encrypted')->nullable();
            $table->string('id_document_last4', 4)->nullable();
            $table->boolean('marketing_consent')->default(false);
            $table->boolean('data_processing_consent')->default(true);
            $table->timestamp('consent_updated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('guest_emails', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('guest_id')->index();
            $table->string('email', 128);
            $table->string('kind', 16)->default('PERSONAL'); // PERSONAL | BUSINESS
            $table->boolean('is_primary')->default(false);
            $table->boolean('marketing_consent')->default(false);
            $table->timestamps();

            $table->foreign('guest_id')->references('id')->on('guests')->cascadeOnDelete();
        });

        Schema::create('guest_phones', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('guest_id')->index();
            $table->string('phone', 32);
            $table->string('kind', 16)->default('MOBILE'); // MOBILE | LANDLINE | BUSINESS
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->foreign('guest_id')->references('id')->on('guests')->cascadeOnDelete();
        });

        Schema::create('guest_establishment_profiles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('guest_id')->index();
            $table->uuid('establishment_id')->index();
            // Behavioral profile — computed aggregates, refreshed on stay completion.
            $table->unsignedInteger('stays_count')->default(0);
            $table->decimal('total_revenue', 12, 2)->default(0);
            $table->decimal('avg_stay_value', 12, 2)->default(0);
            $table->decimal('avg_los_nights', 5, 2)->default(0);
            $table->string('preferred_room_category_id')->nullable();
            $table->string('preferred_language', 8)->nullable();
            // ML scoring.
            $table->decimal('propensity_rebook', 5, 4)->nullable();
            $table->decimal('propensity_upsell', 5, 4)->nullable();
            $table->timestamp('last_stay_at')->nullable();
            $table->timestamps();

            $table->foreign('guest_id')->references('id')->on('guests')->cascadeOnDelete();
            $table->unique(['guest_id', 'establishment_id']);
        });

        Schema::create('guest_preferences', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('guest_id')->index();
            $table->uuid('establishment_id')->nullable()->index();
            $table->string('category', 32); // PILLOW | BEDDING | ROOM_TEMPERATURE | SMOKING | DIETARY | ACCESSIBILITY | FLOOR | TRANSPORT | COMMUNICATION | OTHER
            $table->text('value');
            $table->string('origin', 16)->default('OBSERVED'); // DECLARED | OBSERVED | INFERRED
            $table->uuid('recorded_by_user_id')->nullable();
            $table->timestamps();

            $table->foreign('guest_id')->references('id')->on('guests')->cascadeOnDelete();
        });

        Schema::create('segments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('criteria'); // [{field, op, value}, ...]
            $table->unsignedInteger('member_count_cache')->default(0);
            $table->timestamp('last_computed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
        });

        // ===== RatePlan contract alignment (frontend ↔ backend) =====
        // The existing rate_plans table is too restrictive.
        // We add new columns without breaking the existing data.
        Schema::table('rate_plans', function (Blueprint $table): void {
            $table->string('description')->nullable()->after('name');
            $table->boolean('is_public')->default(true)->after('is_publicly_bookable');
            $table->boolean('is_sellable_on_ota')->default(true)->after('is_public');
            $table->boolean('includes_breakfast')->default(false)->after('is_sellable_on_ota');
            $table->uuid('cancellation_policy_id')->nullable()->after('includes_breakfast');
            $table->uuid('guarantee_policy_id')->nullable()->after('cancellation_policy_id');
            $table->unsignedSmallInteger('booking_window_days')->nullable()->after('guarantee_policy_id');
            $table->json('channel_ids')->nullable()->after('booking_window_days');
            // Status aligned with frontend "draft | active | archived".
            // Existing `is_active: bool` is kept for backward compat;
            // `status` is the new canonical source of truth.
            $table->string('status', 16)->default('active')->index()->after('is_active');
            // base_rate kept (legacy) but flagged for migration to daily_rates.
            $table->decimal('base_rate', 12, 4)->nullable()->change();
        });

        Schema::table('rate_periods', function (Blueprint $table): void {
            // Already exists from previous migration. Just ensure new fields.
            $table->string('color', 16)->nullable()->after('multiplier');
        });

        Schema::create('rate_plan_policies', function (Blueprint $table): void {
            // Junction table: which cancellation/guarantee policies apply per plan.
            $table->uuid('id')->primary();
            $table->uuid('rate_plan_id')->index();
            $table->uuid('policy_id')->index();
            $table->string('policy_kind', 24); // CANCELLATION | GUARANTEE
            $table->timestamps();
            $table->foreign('rate_plan_id')->references('id')->on('rate_plans')->cascadeOnDelete();
            $table->unique(['rate_plan_id', 'policy_id', 'policy_kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rate_plan_policies');
        Schema::table('rate_periods', function (Blueprint $table): void {
            $table->dropColumn('color');
        });
        Schema::table('rate_plans', function (Blueprint $table): void {
            $table->dropColumn(['description', 'is_public', 'is_sellable_on_ota', 'includes_breakfast',
                'cancellation_policy_id', 'guarantee_policy_id', 'booking_window_days', 'channel_ids', 'status']);
        });
        Schema::dropIfExists('segments');
        Schema::dropIfExists('guest_preferences');
        Schema::dropIfExists('guest_establishment_profiles');
        Schema::dropIfExists('guest_phones');
        Schema::dropIfExists('guest_emails');
        Schema::dropIfExists('guests');
        Schema::dropIfExists('yield_rules');
        Schema::dropIfExists('promo_code_redemptions');
        Schema::dropIfExists('promo_codes');
    }
};
