<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Group;

use App\Domain\Establishment\Actions\DesignateDirectorAction;
use App\Domain\Establishment\Actions\Inputs\DesignateDirectorInput;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Désignation d'un directeur d'établissement — vue portail groupe.
 *
 * Équivalent de la closure inline qui vivait dans
 * `routes/api.group.php` (lignes 113-152 avant refactor E-1).
 *
 * La permission `group.establishment.designate_director` est portée
 * par la chaîne de middleware de la route (cf. ADR-0032 §rôle
 * `responsable_groupe`) — le contrôleur ne fait que valider, déléguer
 * à `DesignateDirectorAction`, restituer.
 *
 * L'action applique elle-même la règle G4-D-020 : l'établissement
 * ciblé doit appartenir au groupe courant. Sans cette vérification
 * serveur, un rattachement groupe permettrait de viser un
 * établissement d'un autre groupe (cf. audit du 9 août 2026, E-3).
 */
final class GroupDirectorController extends Controller
{
    public function designate(
        Request $request,
        string $establishmentId,
        DesignateDirectorAction $action,
    ): JsonResponse {
        $input = DesignateDirectorInput::fromRequest($request, $establishmentId);

        $pivot = $action->execute($input);

        return response()->json(['data' => $pivot], 201);
    }
}
