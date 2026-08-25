<?php

declare(strict_types=1);

namespace App\Http\Resources\Group;

use App\Domain\Configuration\Models\CancellationPolicy;
use App\Domain\Configuration\Models\DocumentSequence;
use App\Domain\Configuration\Models\GuaranteePolicy;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Room\Models\Room;

/**
 * Chantier 16 — Vague 3 (UI premium).
 *
 * Ressource qui compose la vue agrégée de mise en exploitation :
 * identité de l'établissement + checklist des six pré-requis P1 avec
 * leur état et leurs compteurs saillants.
 *
 * Chaque pré-requis porte :
 *  - un identifiant court (`structure`, `currency_taxes`, …)
 *  - un numéro d'étape (`01`..`06`) — affiché en chasse fixe côté UI
 *  - un état calculé (`complete` / `incomplete` / `blocked`)
 *  - des compteurs en langage métier
 *  - un lien direct vers l'écran de configuration
 *
 * Référence : ADR-0043 §3.3.
 */
final class EstablishmentSetupResource
{
    /**
     * @return array<string,mixed>
     */
    public function build(Establishment $e): array
    {
        return [
            'establishment' => [
                'id' => $e->id,
                'name' => $e->name,
                'legal_name' => $e->legal_name,
                'country_code' => $e->country_code,
                'currency' => $e->currency,
                'star_rating' => $e->star_rating,
                'status' => $e->status,
                'validated_at' => $e->validated_at?->toIso8601String(),
                'paused_reason' => $e->paused_reason,
                'reopen_at' => $e->reopen_at?->toIso8601String(),
            ],
            'checklist' => $this->checklist($e),
            'fetched_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function checklist(Establishment $e): array
    {
        // Bypass RLS légitime pour les agrégations inter-tables au
        // sein d'un même tenant. L'endpoint est scopé par middleware
        // à l'établissement courant, donc l'opération reste isolée.
        if (\DB::getDriverName() === 'pgsql') {
            \DB::statement("SET LOCAL app.bypass_rls = 'true'");
        }

        // Compteurs P1 — agrégations SQL directes (pas d'hydratation
        // complète de modèle, source de vérité = COUNT).
        $buildingCount = (int) \DB::table('buildings')->where('establishment_id', $e->id)->count();
        $floorCount = (int) \DB::table('floors')->where('establishment_id', $e->id)->count();
        $roomCount = (int) Room::query()->where('establishment_id', $e->id)->count();
        $activeCancellationPolicies = (int) CancellationPolicy::query()
            ->where('establishment_id', $e->id)
            ->where('is_active', true)
            ->count();
        $activeGuaranteePolicies = (int) GuaranteePolicy::query()
            ->where('establishment_id', $e->id)
            ->where('is_active', true)
            ->count();
        $publishedRatePlans = (int) RatePlan::query()
            ->where('establishment_id', $e->id)
            ->where('status', RatePlan::STATUS_ACTIVE)
            ->count();
        $configuredSequences = (int) DocumentSequence::query()
            ->where('establishment_id', $e->id)
            ->whereIn('document_type', [
                DocumentSequence::TYPE_INVOICE,
                DocumentSequence::TYPE_CREDIT_NOTE,
                DocumentSequence::TYPE_REGISTRATION_CARD,
            ])
            ->count();
        $adminUsers = (int) \DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('roles.slug', 'administrator')
            ->where('user_roles.establishment_id', $e->id)
            ->whereNull('user_roles.revoked_at')
            ->count();

        $structureComplete = $buildingCount > 0 && $floorCount > 0 && $roomCount > 0;
        $currencyTaxesComplete = !empty($e->currency) && !empty($e->tax_id);
        $policiesComplete = $activeCancellationPolicies > 0 && $activeGuaranteePolicies > 0;
        $sequencesComplete = $configuredSequences >= 3;
        $ratePlansComplete = $publishedRatePlans > 0;
        $organisationComplete = $adminUsers > 0;

        return [
            [
                'id' => 'structure',
                'stepNumber' => '01',
                'title' => 'Structure physique',
                'description' => 'Bâtiments, ailes et étages déclarés. Les chambres se créent au sein de cette structure.',
                'state' => $structureComplete ? 'complete' : 'incomplete',
                'counters' => [
                    ['label' => 'Bâtiments', 'value' => (string) $buildingCount, 'hint' => $buildingCount >= 1 ? '' : 'minimum 1'],
                    ['label' => 'Étages', 'value' => (string) $floorCount],
                    ['label' => 'Chambres', 'value' => (string) $roomCount],
                ],
                'actionHref' => "/establishments/{$e->id}/buildings",
                'actionLabel' => 'Configurer la structure',
            ],
            [
                'id' => 'currency_taxes',
                'stepNumber' => '02',
                'title' => 'Devise et taxes',
                'description' => 'La devise de référence et les taxes locales (TVA, taxe de séjour) sont définies.',
                'state' => $currencyTaxesComplete ? 'complete' : 'incomplete',
                'counters' => [
                    ['label' => 'Devise', 'value' => $e->currency ?? '—'],
                    ['label' => 'N° fiscal', 'value' => $e->tax_id ?? '—', 'hint' => $e->tax_id ? '' : 'requis'],
                ],
                'actionHref' => '/configuration?tab=taxes',
                'actionLabel' => 'Configurer la fiscalité',
            ],
            [
                'id' => 'policies',
                'stepNumber' => '03',
                'title' => 'Politiques d\'annulation et de garantie',
                'description' => 'Au moins une politique d\'annulation et une politique de garantie actives — exigées pour publier un tarif.',
                'state' => $policiesComplete ? 'complete' : 'incomplete',
                'counters' => [
                    ['label' => 'Annulation', 'value' => (string) $activeCancellationPolicies, 'hint' => $activeCancellationPolicies >= 1 ? 'active' : 'manquant'],
                    ['label' => 'Garantie', 'value' => (string) $activeGuaranteePolicies, 'hint' => $activeGuaranteePolicies >= 1 ? 'active' : 'manquant'],
                ],
                'actionHref' => '/configuration?tab=policies',
                'actionLabel' => 'Configurer les politiques',
            ],
            [
                'id' => 'sequences',
                'stepNumber' => '04',
                'title' => 'Numérotation des documents',
                'description' => 'Séquences pour les factures, les avoirs et les fiches de police.',
                'state' => $sequencesComplete ? 'complete' : 'incomplete',
                'counters' => [
                    ['label' => 'Configurées', 'value' => "{$configuredSequences}/3", 'hint' => $sequencesComplete ? '✓' : 'incomplet'],
                ],
                'actionHref' => '/configuration?tab=sequences',
                'actionLabel' => 'Configurer la numérotation',
            ],
            [
                'id' => 'rate_plans',
                'stepNumber' => '05',
                'title' => 'Premier tarif publié',
                'description' => 'Au moins une grille tarifaire publiée. Nécessite les politiques ci-dessus.',
                'state' => $ratePlansComplete ? 'complete' : ($policiesComplete ? 'incomplete' : 'blocked'),
                'counters' => [
                    ['label' => 'Tarifs publiés', 'value' => (string) $publishedRatePlans],
                ],
                'actionHref' => '/pricing',
                'actionLabel' => 'Voir les tarifs',
            ],
            [
                'id' => 'organisation',
                'stepNumber' => '06',
                'title' => 'Organisation interne',
                'description' => 'Au moins un administrateur d\'établissement habilité.',
                'state' => $organisationComplete ? 'complete' : 'incomplete',
                'counters' => [
                    ['label' => 'Administrateurs', 'value' => (string) $adminUsers, 'hint' => $adminUsers >= 1 ? '' : 'au moins 1'],
                ],
                'actionHref' => '/identity',
                'actionLabel' => 'Voir les utilisateurs',
            ],
        ];
    }
}
