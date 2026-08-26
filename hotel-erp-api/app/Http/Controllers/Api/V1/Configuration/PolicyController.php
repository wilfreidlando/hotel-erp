<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Domain\Configuration\Models\AgePolicy;
use App\Domain\Configuration\Models\CancellationPolicy;
use App\Domain\Configuration\Models\ChildrenPolicy;
use App\Domain\Configuration\Models\DamageDepositPolicy;
use App\Domain\Configuration\Models\EarlyLatePolicy;
use App\Domain\Configuration\Models\GroupBookingPolicy;
use App\Domain\Configuration\Models\GuaranteePolicy;
use App\Domain\Configuration\Models\ModificationPolicy;
use App\Domain\Configuration\Models\NoShowPolicy;
use App\Domain\Configuration\Models\OverbookingPolicy;
use App\Domain\Configuration\Models\PaymentMethod;
use App\Domain\Configuration\Models\PetsPolicy;
use App\Domain\Configuration\Models\PublicHoliday;
use App\Domain\Configuration\Models\RefundPolicy;
use App\Domain\Configuration\Models\SupportedLanguage;
use App\Http\Controllers\Controller;
use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vol.1 §Module 6 — Configuration & Paramétrage avancé.
 *
 * This controller is the entry point for the establishment admin
 * to manage the named, reusable "policies" that the rest of the
 * application (Module 8 Tarification, Module 9 Réservations,
 * Module 30 Facturation) consumes.
 *
 * Each policy type maps to a sub-route (see routes/api.php).
 * The 15-year-hotel-manager view: one endpoint per business rule,
 * named so the operational team can pick "Flexible 48h" or
 * "Non-remboursable" without re-typing parameters.
 */
final class PolicyController extends Controller
{
    /**
     * Dispatch table: route key => [model class, validation rules, friendly name].
     *
     * @var array<string, array{0: class-string, 1: array<string, mixed>, 2: string}>
     */
    private const POLICY_TYPES = [
        'cancellation' => [
            CancellationPolicy::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:64'],
                'name' => ['required', 'string', 'min:2', 'max:128'],
                'description' => ['nullable', 'string', 'max:1024'],
                'free_cancellation_hours' => ['required', 'integer', 'min:0', 'max:8760'],
                'penalty_type' => ['required', 'string', 'in:none,percent,fixed,nights'],
                'penalty_value' => ['nullable', 'numeric', 'min:0'],
                'is_refundable' => ['nullable', 'boolean'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'cancellation_policies',
        ],
        'guarantee' => [
            GuaranteePolicy::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:64'],
                'name' => ['required', 'string', 'min:2', 'max:128'],
                'description' => ['nullable', 'string', 'max:1024'],
                'guarantee_type' => ['required', 'string', 'in:none,deposit_percent,deposit_fixed,card_imprint'],
                'amount_value' => ['nullable', 'numeric', 'min:0'],
                'take_guarantee_after_hours' => ['nullable', 'integer', 'min:0', 'max:720'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'guarantee_policies',
        ],
        'no-show' => [
            NoShowPolicy::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:64'],
                'name' => ['required', 'string', 'min:2', 'max:128'],
                'description' => ['nullable', 'string', 'max:1024'],
                'qualification_delay_hours' => ['nullable', 'integer', 'min:0', 'max:48'],
                'penalty_type' => ['required', 'string', 'in:none,percent,fixed,first_night'],
                'penalty_value' => ['nullable', 'numeric', 'min:0'],
                'release_room_for_resale' => ['nullable', 'boolean'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'no_show_policies',
        ],
        'modification' => [
            ModificationPolicy::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:64'],
                'name' => ['required', 'string', 'min:2', 'max:128'],
                'description' => ['nullable', 'string', 'max:1024'],
                'allow_date_change' => ['nullable', 'boolean'],
                'allow_room_change' => ['nullable', 'boolean'],
                'allow_category_change' => ['nullable', 'boolean'],
                'fee_on_modification' => ['nullable', 'boolean'],
                'modification_fee' => ['nullable', 'numeric', 'min:0'],
                'min_hours_before_checkin' => ['nullable', 'integer', 'min:0', 'max:720'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'modification_policies',
        ],
        'children' => [
            ChildrenPolicy::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:64'],
                'name' => ['required', 'string', 'min:2', 'max:128'],
                'description' => ['nullable', 'string', 'max:1024'],
                'free_age_threshold' => ['nullable', 'integer', 'min:0', 'max:17'],
                'child_age_max' => ['nullable', 'integer', 'min:0', 'max:17'],
                'child_rate_percent' => ['nullable', 'numeric', 'min:0', 'max:200'],
                'max_extra_beds_per_room' => ['nullable', 'integer', 'min:0', 'max:4'],
                'extra_bed_cost' => ['nullable', 'numeric', 'min:0'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'children_policies',
        ],
        'pets' => [
            PetsPolicy::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:64'],
                'name' => ['required', 'string', 'min:2', 'max:128'],
                'description' => ['nullable', 'string', 'max:1024'],
                'pets_allowed' => ['nullable', 'boolean'],
                'pet_supplement' => ['nullable', 'numeric', 'min:0'],
                'pet_deposit' => ['nullable', 'numeric', 'min:0'],
                'max_pets_per_room' => ['nullable', 'integer', 'min:0', 'max:4'],
                'max_pet_weight_kg' => ['nullable', 'numeric', 'min:0', 'max:200'],
                'eligible_categories' => ['nullable', 'array'],
                'eligible_categories.*' => ['string', 'uuid'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'pets_policies',
        ],
        'age' => [
            AgePolicy::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:64'],
                'name' => ['required', 'string', 'min:2', 'max:128'],
                'description' => ['nullable', 'string', 'max:1024'],
                'min_checkin_age' => ['nullable', 'integer', 'min:16', 'max:25'],
                'min_sole_occupancy_age' => ['nullable', 'integer', 'min:16', 'max:25'],
                'require_guardian_for_minors' => ['nullable', 'boolean'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'age_policies',
        ],
        'early-late' => [
            EarlyLatePolicy::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:64'],
                'name' => ['required', 'string', 'min:2', 'max:128'],
                'description' => ['nullable', 'string', 'max:1024'],
                'standard_checkin_time' => ['required', 'date_format:H:i'],
                'standard_checkout_time' => ['required', 'date_format:H:i'],
                'early_checkin_grace_hours' => ['nullable', 'integer', 'min:0', 'max:24'],
                'early_checkin_fee' => ['nullable', 'numeric', 'min:0'],
                'late_checkout_grace_hours' => ['nullable', 'integer', 'min:0', 'max:24'],
                'late_checkout_fee_per_hour' => ['nullable', 'numeric', 'min:0'],
                'late_checkout_fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'early_late_policies',
        ],
        'damage-deposit' => [
            DamageDepositPolicy::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:64'],
                'name' => ['required', 'string', 'min:2', 'max:128'],
                'description' => ['nullable', 'string', 'max:1024'],
                'standard_deposit' => ['required', 'numeric', 'min:0'],
                'withholding_procedure_days' => ['nullable', 'integer', 'min:1', 'max:60'],
                'require_damage_report' => ['nullable', 'boolean'],
                'photo_evidence_required' => ['nullable', 'boolean'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'damage_deposit_policies',
        ],
        // Chantier 30 (25 août 2026) — M6-É1 : quatre politiques
        // attendues depuis l'origine de la fiche M06, jamais
        // construites. Ajoutées ici même patron que les neuf autres,
        // jamais créées par défaut (M6-1 : objet nommé que
        // l'opérateur crée quand il en a besoin).
        //
        // D-082 (25 août 2026) — clarification du porteur produit :
        // « transfert » et « suspension » ne sont pas des concepts de
        // politique distincts. Le transfert est un changement de
        // chambre au sein du même établissement, déjà gouverné par
        // `ModificationPolicy` via `TransferRoomAction` (M9-É25). La
        // suspension est un départ anticipé décidé avant le check-out,
        // symétrique de la prolongation, également gouverné par
        // `ModificationPolicy` via la nouvelle `ShortenStayAction`
        // (M9-É29bis). `TransferSuspensionPolicy` retirée — voir
        // migration `2026_08_25_140000_drop_transfer_suspension_policies`.
        'overbooking' => [
            OverbookingPolicy::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:64'],
                'name' => ['required', 'string', 'min:2', 'max:128'],
                'description' => ['nullable', 'string', 'max:1024'],
                'max_overbooking_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'effective_from' => ['nullable', 'date'],
                'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'overbooking_policies',
        ],
        'group-booking' => [
            GroupBookingPolicy::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:64'],
                'name' => ['required', 'string', 'min:2', 'max:128'],
                'description' => ['nullable', 'string', 'max:1024'],
                'min_rooms_for_group_rate' => ['nullable', 'integer', 'min:1', 'max:1000'],
                // ADR-0063 — remise automatique dès le seuil atteint, absente = permissif.
                'group_rate_discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'deposit_required_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:365'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'group_booking_policies',
        ],
        'refund' => [
            RefundPolicy::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:64'],
                'name' => ['required', 'string', 'min:2', 'max:128'],
                'description' => ['nullable', 'string', 'max:1024'],
                'processing_delay_days' => ['nullable', 'integer', 'min:0', 'max:90'],
                'allowed_refund_methods' => ['nullable', 'array'],
                'allowed_refund_methods.*' => ['string', 'max:64'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'refund_policies',
        ],
        'payment-method' => [
            PaymentMethod::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:32'],
                'name' => ['required', 'string', 'min:2', 'max:64'],
                'description' => ['nullable', 'string', 'max:1024'],
                'is_active' => ['nullable', 'boolean'],
                'is_default' => ['nullable', 'boolean'],
                'display_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
                'settings' => ['nullable', 'array'],
            ],
            'payment_methods',
        ],
        'language' => [
            SupportedLanguage::class,
            [
                'code' => ['required', 'string', 'min:2', 'max:5'],
                'name' => ['required', 'string', 'min:2', 'max:64'],
                'is_default' => ['nullable', 'boolean'],
                'is_active' => ['nullable', 'boolean'],
                'display_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
            ],
            'supported_languages',
        ],
        'public-holiday' => [
            PublicHoliday::class,
            [
                'date' => ['required', 'date'],
                'name' => ['required', 'string', 'min:2', 'max:128'],
                'country_code' => ['nullable', 'string', 'size:2'],
                'is_recurring' => ['nullable', 'boolean'],
                'surcharge_percent' => ['nullable', 'numeric', 'min:0', 'max:200'],
            ],
            'public_holidays',
        ],
    ];

    /**
     * GET /api/v1/configuration/policies/{type}
     * List all policies of a given type for the current establishment.
     */
    public function index(string $type, Request $request, TenancyContext $tenancy): JsonResponse
    {
        $establishmentId = $tenancy->currentEstablishmentId();
        if ($establishmentId === null) {
            abort(403, 'No establishment bound to the current request.');
        }
        $this->authorizePolicy('policies.read', $establishmentId);
        [$modelClass] = $this->resolveType($type);
        // `public_holidays` n'a pas de colonne `code` (contrairement
        // aux 11 autres types) — trouvé en 500 par un test utilisateur
        // réel : `orderBy('code')` était appliqué sans distinction à
        // tous les types.
        $orderColumn = $type === 'public-holiday' ? 'date' : 'code';
        $rows = $modelClass::query()
            ->where('establishment_id', $establishmentId)
            ->orderBy($orderColumn)
            ->get();

        return response()->json(['data' => $rows]);
    }

    /**
     * POST /api/v1/configuration/policies/{type}
     * Create a new policy of the given type.
     */
    public function store(string $type, Request $request, TenancyContext $tenancy): JsonResponse
    {
        $establishmentId = $tenancy->currentEstablishmentId();
        if ($establishmentId === null) {
            abort(403, 'No establishment bound to the current request.');
        }
        $this->authorizePolicy('policies.write', $establishmentId, $type);
        [$modelClass, $rules] = $this->resolveType($type);
        $data = $request->validate($rules);
        $data['establishment_id'] = $establishmentId;

        $row = $modelClass::create($data);
        return response()->json(['data' => $row], 201);
    }

    /**
     * GET /api/v1/configuration/policies/{type}/{id}
     */
    public function show(string $type, string $id, TenancyContext $tenancy): JsonResponse
    {
        $establishmentId = $tenancy->currentEstablishmentId();
        if ($establishmentId === null) {
            abort(403, 'No establishment bound to the current request.');
        }
        $this->authorizePolicy('policies.read', $establishmentId, $type);
        [$modelClass] = $this->resolveType($type);
        $row = $this->findScoped($modelClass, $id, $tenancy);
        return response()->json(['data' => $row]);
    }

    /**
     * PUT /api/v1/configuration/policies/{type}/{id}
     */
    public function update(string $type, string $id, Request $request, TenancyContext $tenancy): JsonResponse
    {
        $establishmentId = $tenancy->currentEstablishmentId();
        if ($establishmentId === null) {
            abort(403, 'No establishment bound to the current request.');
        }
        $this->authorizePolicy('policies.write', $establishmentId, $type);
        [$modelClass, $rules] = $this->resolveType($type);
        $row = $this->findScoped($modelClass, $id, $tenancy);
        $data = $request->validate($rules);
        $row->update($data);
        return response()->json(['data' => $row]);
    }

    /**
     * DELETE /api/v1/configuration/policies/{type}/{id}
     */
    public function destroy(string $type, string $id, TenancyContext $tenancy): JsonResponse
    {
        $establishmentId = $tenancy->currentEstablishmentId();
        if ($establishmentId === null) {
            abort(403, 'No establishment bound to the current request.');
        }
        $this->authorizePolicy('policies.delete', $establishmentId, $type);
        [$modelClass] = $this->resolveType($type);
        $row = $this->findScoped($modelClass, $id, $tenancy);
        $row->delete();
        return response()->json(null, 204);
    }

    /**
     * Resolve the model and assert the row belongs to the current tenant.
     *
     * Without this guard a leaked UUID from another tenant would let an
     * operator read/update/delete another establishment's policies —
     * the very thing the BelongsToTenant global scope + RLS policies
     * are supposed to prevent.
     *
     * @param  class-string  $modelClass
     */
    private function findScoped(string $modelClass, string $id, TenancyContext $tenancy): \Illuminate\Database\Eloquent\Model
    {
        $establishmentId = $tenancy->currentEstablishmentId();
        if ($establishmentId === null) {
            abort(403, 'No establishment bound to the current request.');
        }

        $row = $modelClass::query()
            ->where('id', $id)
            ->where('establishment_id', $establishmentId)
            ->first();

        if ($row === null) {
            abort(404);
        }

        return $row;
    }

    /**
     * Run a Gate::authorize check on the policy.
     *
     * The policies are registered by the DomainServiceProvider on the
     * `policies` ability. Platform admins always pass; everyone else
     * needs the matching permission slug.
     *
     * HOTFIX-CHECKLIST Sprint HF1ter CONF-T3:
     *   Permission slug is now derived from the actual policy type, so a
     *   user with only `configuration.policy.cancellation.write` can
     *   edit cancellation policies but not pets. Previously every write
     *   ability was mapped to `configuration.tax.manage` regardless of
     *   the entity being edited.
     *
     * @param  string $ability          One of: policies.read, policies.write,
     *                                  policies.delete.
     * @param  string $establishmentId  Tenant scope.
     * @param  string|null $policyType  The slug of the policy being
     *                                  acted on (e.g. 'cancellation',
     *                                  'pets'). Required for writes.
     */
    private function authorizePolicy(string $ability, string $establishmentId, ?string $policyType = null): void
    {
        $user = auth()->user();
        if ($user === null) {
            abort(401, 'Unauthenticated.');
        }

        if ($user->isPlatformAdmin()) {
            return;
        }

        // Même passe-droit que `ConfigurationPolicy::isManager()` (M6
        // — Chantier 30) : un administrateur ou un directeur
        // d'établissement gère toute la configuration métier sans
        // dépendre d'une permission RBAC granulaire jamais accordée
        // par le catalogue par défaut. Absent ici jusqu'au 25 août
        // 2026 : cet écran (12 types de politique + moyens de
        // paiement) refusait l'accès en lecture à tout administrateur
        // réel — trouvé par test utilisateur réel.
        if (
            $user->hasRoleOnEstablishment('administrator', $establishmentId)
            || $user->hasRoleOnEstablishment('director', $establishmentId)
        ) {
            return;
        }

        $permission = $this->resolvePermission($ability, $policyType);

        if (! $user->hasPermissionOnEstablishment($permission, $establishmentId)) {
            abort(403, sprintf(
                'Permission required: %s.',
                $permission,
            ));
        }
    }

    private function resolvePermission(string $ability, ?string $policyType): string
    {
        // Generic abilities — read across all policies, manage all.
        if ($ability === 'policies.read') {
            return 'configuration.view';
        }
        if ($ability === 'policies.manage_all') {
            return 'configuration.policy.manage';
        }

        // Type-scoped abilities — require the type to derive the slug.
        if ($policyType === null) {
            abort(422, sprintf(
                'Ability "%s" requires a policy type to derive the permission slug.',
                $ability,
            ));
        }

        $operation = match ($ability) {
            'policies.write' => 'write',
            'policies.delete' => 'delete',
            default => abort(422, sprintf('Unknown policy ability: %s', $ability)),
        };

        return sprintf('configuration.policy.%s.%s', $policyType, $operation);
    }

    /**
     * @return array{0: class-string, 1: array<string, mixed>}
     */
    private function resolveType(string $type): array
    {
        if (! isset(self::POLICY_TYPES[$type])) {
            abort(404, "Unknown policy type: {$type}");
        }
        return [self::POLICY_TYPES[$type][0], self::POLICY_TYPES[$type][1]];
    }
}
