<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Domain\Configuration\Actions\NextDocumentNumberAction;
use App\Domain\Configuration\Models\DocumentSequence;
use App\Http\Controllers\Controller;
use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Vol.1 §Module 6 — Document numbering.
 *
 *   "Numérotation personnalisable des documents (facturier, bons
 *    de commande, avoirs) : préfixe, format, remise à zéro annuelle
 *    ou continue."
 *
 * Endpoints:
 *   - GET    /configuration/document-sequences        list
 *   - POST   /configuration/document-sequences        create
 *   - PATCH  /configuration/document-sequences/{id}   update
 *   - POST   /configuration/document-sequences/next   generate next number
 */
final class DocumentSequenceController extends Controller
{
    public function index(Request $request, TenancyContext $tenancy): JsonResponse
    {
        $establishmentId = $tenancy->currentEstablishmentId();
        if ($establishmentId === null) {
            abort(403, 'No establishment bound to the current request.');
        }
        $this->authorizeSequenceAction('document_sequences.read', $establishmentId);
        $rows = DocumentSequence::query()
            ->where('establishment_id', $establishmentId)
            ->orderBy('document_type')
            ->get();
        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, TenancyContext $tenancy): JsonResponse
    {
        $establishmentId = $tenancy->currentEstablishmentId();
        if ($establishmentId === null) {
            abort(403, 'No establishment bound to the current request.');
        }
        $this->authorizeSequenceAction('document_sequences.write', $establishmentId);
        $data = $request->validate([
            'document_type' => ['required', 'string', 'in:invoice,credit_note,quote,contract,registration_card'],
            'prefix' => ['required', 'string', 'min:0', 'max:8'],
            'padding' => ['nullable', 'integer', 'min:3', 'max:10'],
            'reset_strategy' => ['nullable', 'string', 'in:yearly,continuous'],
        ]);
        $data['establishment_id'] = $establishmentId;
        $row = DocumentSequence::create($data);
        return response()->json(['data' => $row], 201);
    }

    public function update(string $id, Request $request, TenancyContext $tenancy): JsonResponse
    {
        $establishmentId = $tenancy->currentEstablishmentId();
        if ($establishmentId === null) {
            abort(403, 'No establishment bound to the current request.');
        }
        $this->authorizeSequenceAction('document_sequences.write', $establishmentId);
        $row = DocumentSequence::query()
            ->where('id', $id)
            ->where('establishment_id', $establishmentId)
            ->firstOrFail();
        $data = $request->validate([
            'prefix' => ['sometimes', 'string', 'min:0', 'max:8'],
            'padding' => ['sometimes', 'integer', 'min:3', 'max:10'],
            'reset_strategy' => ['sometimes', 'string', 'in:yearly,continuous'],
        ]);
        $row->update($data);
        return response()->json(['data' => $row]);
    }

    public function next(Request $request, TenancyContext $tenancy, NextDocumentNumberAction $action): JsonResponse
    {
        $establishmentId = $tenancy->currentEstablishmentId();
        if ($establishmentId === null) {
            abort(403, 'No establishment bound to the current request.');
        }
        $this->authorizeSequenceAction('document_sequences.read', $establishmentId);
        $data = $request->validate([
            'document_type' => ['required', 'string', 'in:invoice,credit_note,quote,contract,registration_card'],
        ]);

        $number = $action->execute(
            $establishmentId,
            $data['document_type'],
        );

        return response()->json(['data' => ['number' => $number]]);
    }

    /**
     * Trouvé hors périmètre (Chantier 2, 22 août 2026), corrigé au
     * passage : cette méthode s'appelait `authorize()` et masquait
     * `AuthorizesRequests::authorize()` (public, hérité de `Controller`)
     * avec une visibilité `private` — violation LSP fatale au chargement
     * de la classe. Invisible en usage HTTP normal (la classe n'est
     * chargée que si une de ses routes est dispatchée) mais fatale à
     * `php artisan route:list`/`route:cache`, qui doivent résoudre
     * toutes les routes. Renommée, comportement inchangé.
     */
    private function authorizeSequenceAction(string $ability, string $establishmentId): void
    {
        $user = auth()->user();
        if ($user === null) {
            abort(401, 'Unauthenticated.');
        }
        if ($user->isPlatformAdmin()) {
            return;
        }
        // Même passe-droit que `ConfigurationPolicy::isManager()` et
        // `PolicyController::authorizePolicy()` (M6 — Chantier 30,
        // 25 août 2026) : administrateur/directeur gèrent toute la
        // configuration sans dépendre d'une permission RBAC jamais
        // accordée par le catalogue par défaut.
        if (
            $user->hasRoleOnEstablishment('administrator', $establishmentId)
            || $user->hasRoleOnEstablishment('director', $establishmentId)
        ) {
            return;
        }
        $permission = match ($ability) {
            'document_sequences.read' => 'configuration.view',
            'document_sequences.write' => 'configuration.tax.manage',
            default => $ability,
        };
        if (! $user->hasPermissionOnEstablishment($permission, $establishmentId)) {
            abort(403, sprintf('Permission required: %s.', $permission));
        }
    }
}
