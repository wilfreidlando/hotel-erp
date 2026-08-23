<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 14 (M12-2/M12-3/M12-7) — un contrat porte les conditions
 * négociées, la grille de commission et une durée de validité
 * (M12-2) ; un tarif négocié n'est applicable que pendant cette
 * période (M12-3).
 *
 * `rate_plan_id` référence un `rate_plans` existant, typé
 * `NEGOTIATED`/`CORPORATE` (`RatePlanType`, déjà exclu du booking
 * public — `isPubliclyBookable()` retourne `false` pour ces deux
 * types) : c'est ce mécanisme déjà en place qui fait « primer » le
 * tarif négocié sur le tarif public (M12-5), pas une nouvelle règle
 * de priorité à inventer.
 *
 * D-073 : commission portée par le contrat, pas par le partenaire —
 * `commission_mode` (`deducted` = le partenaire encaisse et reverse
 * net ; `invoiced` = l'hôtel encaisse et facture la commission),
 * `commission_rate` en pourcentage. Le calcul effectif des
 * commissions dues (M12-8/M12-9) reste hors de ce lot — seule la
 * donnée contractuelle est posée ici.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_contracts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('partner_id');
            $table->uuid('rate_plan_id')->nullable();
            $table->string('reference', 64)->nullable();
            $table->string('commission_mode', 20)->nullable(); // deducted | invoiced
            $table->decimal('commission_rate', 5, 2)->nullable(); // percentage, e.g. 10.00
            $table->date('valid_from');
            $table->date('valid_until');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('partner_id')
                ->references('id')->on('partners')
                ->cascadeOnDelete();
            $table->foreign('rate_plan_id')
                ->references('id')->on('rate_plans')
                ->nullOnDelete();

            $table->index(['establishment_id', 'partner_id']);
            $table->index(['partner_id', 'valid_from', 'valid_until']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE partner_contracts
            ADD CONSTRAINT partner_contracts_commission_mode_check
            CHECK (commission_mode IS NULL OR commission_mode IN ('deducted', 'invoiced'))
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE partner_contracts
            ADD CONSTRAINT partner_contracts_validity_check
            CHECK (valid_until >= valid_from)
        SQL);

        DB::statement('ALTER TABLE partner_contracts ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE partner_contracts FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON partner_contracts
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
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON partner_contracts TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON partner_contracts');
        Schema::dropIfExists('partner_contracts');
    }
};
