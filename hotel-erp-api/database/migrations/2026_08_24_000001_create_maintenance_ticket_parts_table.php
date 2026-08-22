<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 9 — M16-7/M16-13 : « l'agent clôture en renseignant [...]
 * les pièces utilisées », « les pièces détachées [...] sont suivies ».
 * Ces règles étaient tranchées (M16-É3) mais aucune structure ne les
 * portait — `ResolveMaintenanceTicketAction` n'acceptait aucune pièce
 * en entrée.
 *
 * Une ligne par pièce consommée, jamais un total sur le ticket — même
 * principe que `stock_movements` (écrire un fait, pas un solde).
 * `unit_cost_snapshot` fige le coût au moment de la résolution : le
 * coût moyen pondéré de l'article peut évoluer après coup, l'historique
 * d'intervention ne doit pas se réécrire silencieusement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_ticket_parts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('maintenance_ticket_id');
            $table->uuid('stock_item_id');
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_cost_snapshot', 12, 4)->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('maintenance_ticket_id')
                ->references('id')->on('maintenance_tickets')
                ->cascadeOnDelete();
            $table->foreign('stock_item_id')
                ->references('id')->on('stock_items')
                ->restrictOnDelete();

            $table->index(['establishment_id', 'maintenance_ticket_id']);
        });

        DB::statement('ALTER TABLE maintenance_ticket_parts ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE maintenance_ticket_parts FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON maintenance_ticket_parts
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
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON maintenance_ticket_parts TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON maintenance_ticket_parts');
        Schema::dropIfExists('maintenance_ticket_parts');
    }
};
