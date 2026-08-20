<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 15 (lot 6) — numérotation sans trou ni doublon pour les
 * factures SaaS (M7, règle argent du dépôt).
 *
 * Corrige `GenerateInvoiceAction::nextInvoiceNumber()` qui générait
 * `INV-{année}-{aléatoire}` — jamais garanti sans collision, jamais
 * séquentiel — avec un commentaire explicite « à remplacer par un
 * compteur monotone ». Même mécanisme que `document_sequences`
 * (Module 6, `NextDocumentNumberAction` — verrou de ligne
 * `SELECT ... FOR UPDATE`), mais **une seule série globale** :
 * contrairement aux documents hôteliers (par établissement), la
 * facturation SaaS est la comptabilité propre de l'éditeur — un
 * seul livre séquentiel, tous groupes clients confondus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_invoice_sequences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // 'invoice' | 'credit_note' — une série par type de
            // document, sur le même modèle que `document_sequences`.
            $table->string('document_type', 16)->default('invoice');
            $table->string('prefix', 8)->default('INV');
            $table->unsignedInteger('padding')->default(6);
            $table->string('reset_strategy', 16)->default('yearly'); // yearly | continuous
            $table->unsignedBigInteger('last_value')->default(0);
            $table->unsignedInteger('last_year')->default(0);
            $table->timestamps();

            $table->unique('document_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_invoice_sequences');
    }
};
