<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Partner;

use App\Domain\Partner\Actions\CreatePartnerAction;
use App\Domain\Partner\Actions\Inputs\CreatePartnerInput;
use App\Domain\Partner\Actions\Inputs\UpdatePartnerInput;
use App\Domain\Partner\Actions\UpdatePartnerAction;
use App\Domain\Partner\Models\Partner;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Partner\CreatePartnerRequest;
use App\Http\Requests\Api\V1\Partner\UpdatePartnerRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * M12-1 — CRUD des partenaires B2B (agences, tours-opérateurs,
 * entreprises clientes) de l'établissement courant. Les permissions
 * (RBAC, ADR-0032) sont vérifiées via le middleware
 * `require.permission`, déclaré sur chaque route.
 */
final class PartnersController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $partners = Partner::query()
            ->when($request->boolean('active_only'), fn ($q) => $q->where('is_active', true))
            ->with('contracts')
            ->orderBy('name')
            ->paginate(min((int) $request->query('per_page', 20), 100));

        return response()->json($partners);
    }

    public function show(string $id): JsonResponse
    {
        $partner = Partner::with('contracts.ratePlan')->findOrFail($id);

        return response()->json(['data' => $partner]);
    }

    public function store(CreatePartnerRequest $request, CreatePartnerAction $action): JsonResponse
    {
        $input = CreatePartnerInput::fromRequest($request);
        $partner = $action->execute($input);

        return response()->json(['data' => $partner], 201);
    }

    public function update(UpdatePartnerRequest $request, string $id, UpdatePartnerAction $action): JsonResponse
    {
        $partner = Partner::findOrFail($id);
        $input = UpdatePartnerInput::fromRequest($request);
        $updated = $action->execute($partner, $input);

        return response()->json(['data' => $updated]);
    }
}
