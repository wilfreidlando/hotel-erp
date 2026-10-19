<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Configuration\Models\RoleThreshold;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seede les **seuils de validation M6** (`RoleThreshold`) pour **tous**
 * les établissements présents en base.
 *
 * Trois seuils (cf. M6-C5, D-080, D-081) :
 *   1. SERVER / `establishment.pos.apply_adjustment` / percentage / 10 %
 *      → escalade vers `pos_lead` au-delà du seuil
 *   2. SERVER / `establishment.pos.apply_adjustment` / amount / 25 000
 *      → escalade vers `pos_lead` au-delà du seuil (uniquement en
 *      mode COMP — converti en devise de l'établissement si EUR/USD)
 *   3. CASHIER / `establishment.cashier.close_session` / amount / 5 000
 *      → escalade vers `director` au-delà du seuil d'écart de caisse
 *
 * Les seuils sont **dérivés de `establishment.currency`** — un
 * établissement EUR ne reçoit pas 25 000 XAF mais 25 EUR. Cohérent
 * avec la règle P9 (la personnalisation est de la donnée, jamais du
 * code en dur).
 *
 * Idempotent : `updateOrCreate` sur la clé
 * `(establishment_id, role_code, permission, resource_type, threshold_type)`.
 */
final class RoleThresholdsSeeder extends Seeder
{
    /**
     * Trois seuils canoniques par défaut, en devise de référence XAF.
     * Convertis à la volée selon `establishment.currency` — voir
     * {@see convertFromXaf()}.
     */
    private const CANONICAL_THRESHOLDS = [
        // SERVER / remise ou gratuité en pourcentage → escalade POS_LEAD
        [
            'role_code' => 'server',
            'permission' => 'establishment.pos.apply_adjustment',
            'resource_type' => null,
            'threshold_type' => 'percentage',
            'threshold_value' => '10.00',
            'threshold_min' => null,
            'context' => null,
            'approval_required_above' => 'pos_lead',
        ],
        // SERVER / remise en montant → escalade POS_LEAD
        [
            'role_code' => 'server',
            'permission' => 'establishment.pos.apply_adjustment',
            'resource_type' => 'COMP',
            'threshold_type' => 'amount',
            'threshold_value' => '25000.00', // XAF
            'threshold_min' => null,
            'context' => null,
            'approval_required_above' => 'pos_lead',
        ],
        // CASHIER / écart de caisse → escalade DIRECTOR
        [
            'role_code' => 'cashier',
            'permission' => 'establishment.cashier.close_session',
            'resource_type' => null,
            'threshold_type' => 'amount',
            'threshold_value' => '5000.00', // XAF
            'threshold_min' => null,
            'context' => null,
            'approval_required_above' => 'director',
        ],
    ];

    public function run(): void
    {
        $bypassed = false;
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SET app.bypass_rls = 'true'");
            $bypassed = true;
        }

        try {
            $establishments = Establishment::withoutTenancy()
                ->orderBy('name')
                ->get();

            $this->command->info(sprintf(
                '[RoleThresholdsSeeder] %d établissement(s) à traiter.',
                $establishments->count(),
            ));

            foreach ($establishments as $establishment) {
                foreach (self::CANONICAL_THRESHOLDS as $row) {
                    $value = $this->convertFromXaf(
                        (float) $row['threshold_value'],
                        (string) $establishment->currency,
                    );

                    RoleThreshold::withoutTenancy()->updateOrCreate(
                        [
                            'establishment_id' => $establishment->id,
                            'role_code' => $row['role_code'],
                            'permission' => $row['permission'],
                            'resource_type' => $row['resource_type'],
                            'threshold_type' => $row['threshold_type'],
                        ],
                        [
                            'threshold_value' => number_format($value, 4, '.', ''),
                            'threshold_min' => $row['threshold_min'],
                            'currency' => (string) $establishment->currency,
                            'context' => $row['context'],
                            'approval_required_above' => $row['approval_required_above'],
                            'status' => RoleThreshold::STATUS_ACTIVE,
                        ],
                    );
                }

                $this->command->line('  ✓ '.$establishment->name);
            }

            $this->command->info('[RoleThresholdsSeeder] Terminé.');
        } finally {
            if ($bypassed) {
                DB::statement('RESET app.bypass_rls');
            }
        }
    }

    /**
     * Conversion **indicative** depuis XAF vers la devise cible.
     *
     * On NE pose PAS de taux de change — la tarification multidevises
     * est gérée par M8 via `rate_plans.currency` et les transactions
     * sont stockées dans leur devise d'origine (D-027). Les seuils
     * ici sont des valeurs **de départ** que l'opérateur ajustera.
     *
     * Pour EUR / USD, on divise par ~650 (taux indicatif XAF/EUR connu
     * et stable, ordre de grandeur public). Pour XOF (même parité
     * historique que XAF), on garde la valeur. Pour toute autre
     * devise, on conserve la valeur XAF — l'opérateur l'ajustera.
     */
    private function convertFromXaf(float $xafAmount, string $currency): float
    {
        return match (strtoupper($currency)) {
            'XAF', 'XOF' => $xafAmount,
            'EUR' => $xafAmount / 650.0, // ~656 XAF / 1 EUR (taux indicatif public)
            'USD' => $xafAmount / 600.0, // ~600 XAF / 1 USD (taux indicatif public)
            default => $xafAmount, // opérateur ajustera
        };
    }
}
