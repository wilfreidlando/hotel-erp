<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module 6 — Policies (Vol.1 §Module 6).
 *
 * The "policies" are the named, reusable business rules of a
 * hotel that other modules (Rate, Reservation, Billing) consume
 * via foreign key. Eight policy types land here:
 *
 *   - cancellation_policies     : free-cancel deadline, penalty
 *   - guarantee_policies        : deposit / card imprint / deadline
 *   - no_show_policies          : qualification delay, penalty
 *   - modification_policies     : date/room change, with/without fees
 *   - children_policies         : free age, child rate, extra beds
 *   - pets_policies             : acceptance, surcharge, categories
 *   - age_policies              : minimum check-in age
 *   - early_late_policies       : early-in / late-out fees
 *   - damage_deposit_policies   : standard deposit, withholding
 *
 * Each table is tenant-scoped (establishment_id) and points to a
 * single base `policies` row (or we just use the policy table
 * itself; we picked separate tables because the rule shape is
 * very different per policy type).
 */
return new class extends Migration
{
    public function up(): void
    {
        // ─── cancellation_policies ───────────────────────────────────
        Schema::create('cancellation_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);                          // e.g. FLEXIBLE_48H
            $table->string('name', 128);                         // human label
            $table->text('description')->nullable();
            $table->unsignedInteger('free_cancellation_hours');  // before check-in
            $table->string('penalty_type', 32);                  // none | percent | fixed | nights
            $table->decimal('penalty_value', 12, 2)->default(0);
            $table->boolean('is_refundable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── guarantee_policies ──────────────────────────────────────
        Schema::create('guarantee_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->string('guarantee_type', 32);                // none | deposit_percent | deposit_fixed | card_imprint
            $table->decimal('amount_value', 12, 2)->default(0); // % or fixed
            $table->unsignedInteger('take_guarantee_after_hours')->default(24);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── no_show_policies ────────────────────────────────────────
        Schema::create('no_show_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->unsignedInteger('qualification_delay_hours')->default(3); // after check-in
            $table->string('penalty_type', 32);                  // none | percent | fixed | first_night
            $table->decimal('penalty_value', 12, 2)->default(0);
            $table->boolean('release_room_for_resale')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── modification_policies ──────────────────────────────────
        Schema::create('modification_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->boolean('allow_date_change')->default(true);
            $table->boolean('allow_room_change')->default(true);
            $table->boolean('allow_category_change')->default(true);
            $table->boolean('fee_on_modification')->default(false);
            $table->decimal('modification_fee', 12, 2)->default(0);
            $table->unsignedInteger('min_hours_before_checkin')->default(24);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── children_policies ──────────────────────────────────────
        Schema::create('children_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('free_age_threshold')->default(3);
            $table->unsignedTinyInteger('child_age_max')->default(11);
            $table->decimal('child_rate_percent', 5, 2)->default(50);  // % of adult rate
            $table->unsignedTinyInteger('max_extra_beds_per_room')->default(1);
            $table->decimal('extra_bed_cost', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── pets_policies ──────────────────────────────────────────
        Schema::create('pets_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->boolean('pets_allowed')->default(false);
            $table->decimal('pet_supplement', 12, 2)->default(0);
            $table->decimal('pet_deposit', 12, 2)->default(0);
            $table->unsignedSmallInteger('max_pets_per_room')->default(1);
            $table->decimal('max_pet_weight_kg', 6, 2)->nullable();
            $table->jsonb('eligible_categories')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── age_policies ───────────────────────────────────────────
        Schema::create('age_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('min_checkin_age')->default(18);
            $table->unsignedTinyInteger('min_sole_occupancy_age')->default(18);
            $table->boolean('require_guardian_for_minors')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── early_late_policies ────────────────────────────────────
        Schema::create('early_late_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->time('standard_checkin_time')->default('15:00:00');
            $table->time('standard_checkout_time')->default('11:00:00');
            $table->unsignedInteger('early_checkin_grace_hours')->default(0);
            $table->decimal('early_checkin_fee', 12, 2)->default(0);
            $table->unsignedInteger('late_checkout_grace_hours')->default(0);
            $table->decimal('late_checkout_fee_per_hour', 12, 2)->default(0);
            $table->decimal('late_checkout_fee_percent', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── damage_deposit_policies ────────────────────────────────
        Schema::create('damage_deposit_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->decimal('standard_deposit', 12, 2)->default(0);
            $table->unsignedInteger('withholding_procedure_days')->default(7);
            $table->boolean('require_damage_report')->default(true);
            $table->boolean('photo_evidence_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── document_sequences (Vol.1 "Numérotation personnalisable")
        // Each establishment can define its own per-document-type
        // numbering: prefix, format, year-rollover strategy.
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('document_type', 32);  // invoice, contract, registration_card, credit_note, quote
            $table->string('prefix', 8)->default('');
            $table->unsignedInteger('padding')->default(6);  // zero-pad width
            $table->string('reset_strategy', 16)->default('yearly'); // yearly | continuous
            $table->unsignedBigInteger('last_value')->default(0);
            $table->unsignedInteger('last_year')->default(0);
            $table->timestamps();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'document_type']);
        });

        // ─── payment_methods (Vol.1 "Gestion des moyens de paiement")
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 32);                          // cash, card, mobile_money, transfer, check
            $table->string('name', 64);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('display_order')->default(0);
            $table->jsonb('settings')->nullable();               // provider-specific config
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── supported_languages (Vol.1 "Gestion des langues")
        Schema::create('supported_languages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 5);                           // ISO 639-1 (e.g. fr, en, es)
            $table->string('name', 64);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── public_holidays (Vol.1) — surcharge price / occupancy
        Schema::create('public_holidays', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->date('date');
            $table->string('name', 128);
            $table->string('country_code', 2)->nullable();
            $table->boolean('is_recurring')->default(false);   // same MM-DD every year
            $table->decimal('surcharge_percent', 5, 2)->default(0);
            $table->timestamps();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'date', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_holidays');
        Schema::dropIfExists('supported_languages');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('damage_deposit_policies');
        Schema::dropIfExists('early_late_policies');
        Schema::dropIfExists('age_policies');
        Schema::dropIfExists('pets_policies');
        Schema::dropIfExists('children_policies');
        Schema::dropIfExists('modification_policies');
        Schema::dropIfExists('no_show_policies');
        Schema::dropIfExists('guarantee_policies');
        Schema::dropIfExists('cancellation_policies');
    }
};
