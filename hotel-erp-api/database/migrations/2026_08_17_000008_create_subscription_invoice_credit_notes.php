<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 15 (lot 6) — l'avoir, seul moyen de corriger une facture
 * SaaS émise (règle argent du dépôt : « un document émis est
 * immuable — la correction passe par un avoir »). Même principe que
 * `credit_notes` (Module 30, facturation hôtelière) mais rattaché à
 * `subscription_invoices`, jamais partagé — les deux flux de
 * facturation ne se croisent pas (cf. docblock `SubscriptionInvoice`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_invoice_credit_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('number', 32);
            $table->uuid('subscription_invoice_id');
            $table->text('reason');
            $table->decimal('amount', 12, 4);
            $table->string('currency', 3);
            $table->timestamp('issued_at');
            $table->uuid('issued_by')->nullable();
            $table->timestamps();

            $table->foreign('subscription_invoice_id')
                ->references('id')->on('subscription_invoices')
                ->cascadeOnDelete();
            $table->foreign('issued_by')->references('id')->on('users')->nullOnDelete();
            $table->unique('number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_invoice_credit_notes');
    }
};
