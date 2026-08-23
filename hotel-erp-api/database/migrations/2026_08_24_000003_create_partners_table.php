<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 14 (M12) — le module de gestion commerciale B2B n'existait
 * pas du tout : `city_ledger_accounts.partner_id` référence déjà un
 * partenaire, sans qu'aucune table ne le porte (M12-É1) — le compte
 * débiteur est structurellement orphelin depuis sa création.
 *
 * D-073 (23 août 2026, arbitrage porteur produit) : un seul objet
 * `Partner`, typé (agence de voyage / tour-opérateur / entreprise
 * cliente) — les conditions et la commission portent la différence,
 * pas la structure. Une fiche par établissement (même modèle que le
 * client hébergé, D-009) — pas de `group_id` ici ; un contrat-cadre
 * groupe (M12-6) reste un objet distinct, non construit dans ce lot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('type', 20); // travel_agency | tour_operator | corporate
            $table->string('name', 200);
            $table->string('legal_name', 200)->nullable();
            $table->string('tax_id', 64)->nullable();
            $table->string('contact_name', 200)->nullable();
            $table->string('email', 200)->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();

            $table->index(['establishment_id', 'type']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE partners
            ADD CONSTRAINT partners_type_check
            CHECK (type IN ('travel_agency', 'tour_operator', 'corporate'))
        SQL);

        DB::statement('ALTER TABLE partners ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE partners FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON partners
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
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON partners TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON partners');
        Schema::dropIfExists('partners');
    }
};
