<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 30 (25 août 2026) — M6-É1 : quatre politiques attendues
 * par la fiche M06 depuis l'origine n'avaient jamais été construites
 * (Transfert et suspension, Overbooking, Groupe, Remboursement).
 * Comblé sur demande explicite du porteur produit, même patron que
 * les neuf autres politiques (`2026_07_14_000005_create_module6_
 * policies_and_config_tables.php`) : objet nommé et réutilisable
 * (M6-1), rattaché à l'établissement, jamais créé par défaut —
 * l'opérateur en crée une depuis l'écran Politiques quand il en a
 * besoin, exactement comme Animaux/Âge minimum/Caution aujourd'hui.
 *
 * RLS posée dans le même lot (contrairement au patron d'origine, où
 * elle avait été retrofit après coup — un cloisonnement qui n'est
 * pas prouvé par un test n'est pas acquis) : quatre nouvelles tables
 * jamais sans RLS, même une seconde.
 *
 * « Groupe » (glossaire hôtelier — une réservation de groupe, un
 * allotement) n'a **aucun rapport** avec le niveau Groupe du SaaS
 * (le tenant reste l'établissement). Nommé `group_booking_policies`
 * plutôt que `group_policies`, précisément pour ne jamais laisser
 * cette ambiguïté s'installer dans le code (glossaire, terme banni :
 * confondre les deux sens de « groupe »).
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const TABLES = [
        'transfer_suspension_policies',
        'overbooking_policies',
        'group_booking_policies',
        'refund_policies',
    ];

    public function up(): void
    {
        // ─── transfer_suspension_policies ────────────────────────────
        // M06-configuration.md : « Conditions de transfert vers un
        // autre établissement du groupe, durée maximale de suspension
        // d'un séjour. »
        Schema::create('transfer_suspension_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->boolean('allow_cross_establishment_transfer')->default(false);
            $table->unsignedInteger('max_suspension_days')->default(30);
            $table->boolean('suspension_requires_reason')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── overbooking_policies ─────────────────────────────────────
        // « Taux maximal autorisé par établissement et par période. »
        // `effective_from`/`effective_until` portent la notion de
        // période — nullable = valable en continu, même patron que
        // `taxes.effective_from/until`.
        Schema::create('overbooking_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->decimal('max_overbooking_percent', 5, 2)->default(0);
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── group_booking_policies ───────────────────────────────────
        // « Effectif minimal déclenchant un allotement, conditions de
        // paiement spécifiques. » Voir note de fichier sur le nommage.
        Schema::create('group_booking_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('min_rooms_for_group_rate')->default(10);
            $table->decimal('deposit_required_percent', 5, 2)->default(0);
            $table->unsignedInteger('payment_terms_days')->default(30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── refund_policies ──────────────────────────────────────────
        // « Délai de traitement, moyens autorisés. »
        Schema::create('refund_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->unsignedInteger('processing_delay_days')->default(14);
            $table->jsonb('allowed_refund_methods')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ─── RLS — dans le même lot, jamais après coup ────────────────
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("DROP POLICY IF EXISTS tenant_isolation ON {$table}");
            DB::statement(<<<SQL
                CREATE POLICY tenant_isolation ON {$table}
                    FOR ALL
                    USING (
                        establishment_id = current_setting('app.current_establishment_id', true)::uuid
                        OR current_setting('app.bypass_rls', true) = 'true'
                    )
                    WITH CHECK (
                        establishment_id = current_setting('app.current_establishment_id', true)::uuid
                        OR current_setting('app.bypass_rls', true) = 'true'
                    );
            SQL);
            DB::statement("GRANT SELECT, INSERT, UPDATE, DELETE ON {$table} TO app_user");
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
    }
};
