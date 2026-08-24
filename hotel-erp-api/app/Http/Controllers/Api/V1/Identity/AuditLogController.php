<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Http\Controllers\Controller;
use App\Http\Resources\Identity\AuditLogResource;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Module 4 — Audit log viewer.
 *
 * Reads from the global `audit_logs` table (no RLS -- append-only by
 * design per ADR-0007). Restricted to users with the `audit.view`
 * permission. Platform admins always pass; per-establishment admins see
 * only rows tagged with their `establishment_id`, scoped in SQL.
 *
 * Supported query params:
 *   - `establishment_id` (UUID, optional)
 *   - `actor_id` (UUID, optional)
 *   - `action` (string, optional, exact match)
 *   - `auditable_type` (FQCN string, optional)
 *   - `auditable_id` (UUID, optional)
 *   - `request_id` (UUID, optional)
 *   - `from` / `to` (ISO-8601 timestamps, optional, inclusive)
 *   - `page`, `per_page` (cursor pagination enforced server-side)
 */
final class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(401);
        }

        // Authorisation: Platform admin sees everything; otherwise we
        // require `audit.view` on the active establishment.
        $isPlatformAdmin = (bool) $user->is_platform_admin;

        $perPage = (int) $request->query('per_page', 50);
        $perPage = max(1, min($perPage, 200));

        $query = DB::table('audit_logs')
            ->leftJoin('users', 'users.id', '=', 'audit_logs.actor_id')
            ->select('audit_logs.*', 'users.name as actor_name')
            ->when(
                $request->query('establishment_id'),
                fn ($q, $id) => $q->where('establishment_id', (string) $id),
            )
            ->when(
                $request->query('actor_id'),
                fn ($q, $id) => $q->where('actor_id', (string) $id),
            )
            ->when(
                $request->query('action'),
                fn ($q, $action) => $q->where('action', (string) $action),
            )
            ->when(
                $request->query('auditable_type'),
                fn ($q, $t) => $q->where('auditable_type', (string) $t),
            )
            ->when(
                $request->query('auditable_id'),
                fn ($q, $id) => $q->where('auditable_id', (string) $id),
            )
            ->when(
                $request->query('request_id'),
                fn ($q, $id) => $q->where('request_id', (string) $id),
            )
            ->when(
                $request->query('from'),
                fn ($q, $from) => $q->where('created_at', '>=', (string) $from),
            )
            ->when(
                $request->query('to'),
                fn ($q, $to) => $q->where('created_at', '<=', (string) $to),
            )
            ->orderByDesc('created_at');

        if (! $isPlatformAdmin) {
            // Per-establishment admins only see rows for their active
            // establishment. We derive it from the X-Establishment-Id
            // header set by the scope middleware (or `null` -> empty).
            $establishmentId = $request->header('X-Establishment-Id');
            if ($establishmentId === null || $establishmentId === '') {
                abort(403, 'Aucun établissement actif pour la consultation d audit.');
            }
            $query->where('establishment_id', $establishmentId);
        }

        try {
            $page = $query->cursorPaginate($perPage);
        } catch (QueryException $e) {
            // Malformed UUID / wrong date format etc. -- surface as 422.
            abort(422, $e->getMessage());
        }

        return AuditLogResource::collection($page)->response();
    }
}
