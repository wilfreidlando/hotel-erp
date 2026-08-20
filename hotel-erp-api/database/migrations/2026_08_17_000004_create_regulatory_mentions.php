<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 16 — Outillage M1 (M1-19 — mentions réglementaires par
 * classement hôtelier).
 *
 * Crée la table `regulatory_mentions` indexée par
 * `(country_code, star_rating)`. Les mentions sont des paramètres
 * pays × classement, jamais du code (P9). Gestion de l'historique
 * par `effective_from` / `effective_until` pour absorber les réformes
 * réglementaires sans migration.
 *
 * Pas de RLS : la table n'appartient à aucun établissement (famille B
 * paramètre partagé par tous les établissements d'un même pays et
 * classement). Lecture publique pour les resolvers, écriture restreinte
 * au rôle plateforme (Permission::PLATFORM_CONFIGURATION_MANAGE).
 *
 * Référence : ADR-0045, D-061.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regulatory_mentions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->char('country_code', 2);                  // ISO 3166-1 alpha-2
            $table->unsignedSmallInteger('star_rating');     // 1..5
            $table->string('mention_label', 128);            // libellé court
            $table->text('mention_template');                 // template avec {{variables}}
            $table->boolean('is_active')->default(true);
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->timestamps();

            $table->unique(
                ['country_code', 'star_rating', 'effective_from'],
                'regulatory_mentions_unique_window'
            );
            $table->index(
                ['country_code', 'star_rating', 'is_active'],
                'regulatory_mentions_lookup_idx'
            );
        });

        // Contrainte CHECK posée via SQL brut (Postgres)
        DB::statement(<<<'SQL'
            ALTER TABLE regulatory_mentions
            ADD CONSTRAINT regulatory_mentions_star_rating_check
            CHECK (star_rating BETWEEN 1 AND 5)
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE regulatory_mentions
            ADD CONSTRAINT regulatory_mentions_country_code_check
            CHECK (country_code ~ '^[A-Z]{2}$')
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('regulatory_mentions');
    }
};
