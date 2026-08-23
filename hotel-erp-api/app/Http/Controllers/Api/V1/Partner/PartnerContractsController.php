<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Partner;

use App\Domain\Partner\Actions\CreatePartnerContractAction;
use App\Domain\Partner\Actions\Inputs\CreatePartnerContractInput;
use App\Domain\Partner\Actions\Inputs\UpdatePartnerContractInput;
use App\Domain\Partner\Actions\UpdatePartnerContractAction;
use App\Domain\Partner\Models\Partner;
use App\Domain\Partner\Models\PartnerContract;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Partner\CreatePartnerContractRequest;
use App\Http\Requests\Api\V1\Partner\UpdatePartnerContractRequest;
use Illuminate\Http\JsonResponse;

/**
 * M12-2/M12-3 — CRUD des contrats (conditions négociées, commission,
 * validité) rattachés à un partenaire.
 */
final class PartnerContractsController extends Controller
{
    public function index(string $partnerId): JsonResponse
    {
        $partner = Partner::findOrFail($partnerId);

        $contracts = $partner->contracts()
            ->with('ratePlan')
            ->orderByDesc('valid_from')
            ->get();

        return response()->json(['data' => $contracts]);
    }

    public function store(
        CreatePartnerContractRequest $request,
        string $partnerId,
        CreatePartnerContractAction $action,
    ): JsonResponse {
        Partner::findOrFail($partnerId);

        $input = CreatePartnerContractInput::fromRequest($request, $partnerId);
        $contract = $action->execute($input);

        return response()->json(['data' => $contract], 201);
    }

    public function update(
        UpdatePartnerContractRequest $request,
        string $partnerId,
        string $contractId,
        UpdatePartnerContractAction $action,
    ): JsonResponse {
        $contract = PartnerContract::where('partner_id', $partnerId)->findOrFail($contractId);

        $input = UpdatePartnerContractInput::fromRequest($request);
        $updated = $action->execute($contract, $input);

        return response()->json(['data' => $updated]);
    }
}
