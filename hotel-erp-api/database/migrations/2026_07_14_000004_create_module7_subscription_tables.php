<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module 7 — Gestion des abonnements SaaS (Vol.1 §Module 7).
 *
 * Creates the four core tables of the subscription bounded context:
 *   - plans                       : the commercial catalog
 *                                   (Starter / Pro / Enterprise …)
 *   - subscriptions                : per-establishment subscription
 *                                   (the only tenant that can pay)
 *   - subscription_quota_usages   : per-period usage tracking
 *                                   (notifications, storage)
 *   - subscription_invoices       : recurring billing history
 *
 * All tables are platform-level (SaaS) — they are NOT tenant-scoped.
 * A super admin is the only role that can CRUD plan rows; the
 * subscriber can view their own subscription and invoices.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ─── plans ───────────────────────────────────────────────────────
        Schema::create('plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 32)->unique();               // starter, pro, enterprise
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->string('status', 32)->default('active');    // active, archived
            $table->string('billing_period', 16)->default('monthly'); // monthly, yearly
            $table->decimal('price', 12, 2);                    // EUR by default; multi-currency later
            $table->string('currency', 3)->default('EUR');
            // Included quotas per billing period.
            $table->unsignedInteger('included_notifications_per_period')->default(0);
            $table->unsignedBigInteger('included_storage_bytes')->default(0);
            $table->unsignedInteger('included_users')->default(0);
            $table->unsignedInteger('included_establishments')->default(0);
            // Overage policy.
            $table->string('overage_policy', 32)->default('block'); // block, charge
            $table->decimal('overage_unit_price', 12, 4)->default(0);
            $table->jsonb('features')->nullable();               // toggles per feature
            $table->unsignedInteger('trial_days')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // ─── subscriptions ─────────────────────────────────────────────
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('plan_id');
            $table->uuid('establishment_id');
            $table->string('status', 32)->default('trialing'); // trialing, active, suspended, cancelled
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_starts_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->string('suspension_reason', 256)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            // Pending downgrade — only applied at current_period_ends_at.
            $table->uuid('pending_plan_id')->nullable();
            $table->timestamp('pending_change_at')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('plan_id')->references('id')->on('plans')->restrictOnDelete();
            $table->unique('establishment_id'); // one active subscription per establishment
            $table->index(['status', 'current_period_ends_at']);
        });

        // ─── subscription_quota_usages ─────────────────────────────────
        Schema::create('subscription_quota_usages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('subscription_id');
            $table->string('metric', 32); // notifications_email, notifications_sms, storage_bytes
            $table->date('period_start');   // first day of billing period
            $table->date('period_end');
            $table->unsignedBigInteger('used')->default(0);
            $table->unsignedBigInteger('included')->default(0);
            $table->unsignedBigInteger('overage')->default(0);
            $table->timestamp('last_recorded_at')->nullable();
            $table->timestamps();

            $table->foreign('subscription_id')->references('id')->on('subscriptions')->cascadeOnDelete();
            $table->unique(['subscription_id', 'metric', 'period_start'], 'quota_usage_unique_period');
            $table->index(['metric', 'period_end']);
        });

        // ─── subscription_invoices ─────────────────────────────────────
        Schema::create('subscription_invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('subscription_id');
            $table->string('number', 32)->unique();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->string('currency', 3)->default('EUR');
            $table->string('status', 32)->default('pending'); // pending, paid, overdue, void
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method', 32)->nullable();
            $table->jsonb('line_items')->nullable();
            $table->timestamps();

            $table->foreign('subscription_id')->references('id')->on('subscriptions')->cascadeOnDelete();
            $table->index(['status', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_invoices');
        Schema::dropIfExists('subscription_quota_usages');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
    }
};
