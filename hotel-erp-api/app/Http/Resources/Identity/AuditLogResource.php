<?php

declare(strict_types=1);

namespace App\Http\Resources\Identity;

use App\Http\Resources\ApiResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use stdClass;

/**
 * Read-only resource for a single audit_logs row.
 *
 * Mirrors the table created in
 * `2026_07_12_000001_create_audit_logs_table.php` -- append-only, no
 * `updated_at` / `deleted_at` by design (ADR-0007).
 *
 * Casts:
 *   - `old_values` / `new_values` are JSONB. Exposed as decoded arrays
 *     (null when empty).
 *   - `created_at` is normalised to ISO-8601 UTC.
 */
final class AuditLogResource extends ApiResource
{
    public function toArray($request): array
    {
        $row = $this->resource;

        return [
            'id' => $row->id ?? null,
            'action' => $row->action ?? null,
            'auditable_type' => $row->auditable_type ?? null,
            'auditable_id' => $row->auditable_id ?? null,
            'establishment_id' => $row->establishment_id ?? null,
            'actor_id' => $row->actor_id ?? null,
            // Chantier 27 — l'écran ne doit jamais afficher un UUID brut
            // pour désigner une personne (règle « aucun élément
            // technique visible »). `null` quand l'acteur est le
            // système (pas d'utilisateur) ou un compte supprimé depuis.
            'actor_name' => $row->actor_name ?? null,
            'terminal_id' => $row->terminal_id ?? null,
            'old_values' => $this->decodeJson($row->old_values ?? null),
            'new_values' => $this->decodeJson($row->new_values ?? null),
            'ip_address' => $row->ip_address ?? null,
            'user_agent' => $row->user_agent ?? null,
            'request_id' => $row->request_id ?? null,
            'created_at' => $this->isoDate($row->created_at ?? null),
        ];
    }

    private function decodeJson(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : null;
        }
        return null;
    }

    private function isoDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if ($value instanceof Carbon) {
            return $value->toIso8601String();
        }
        try {
            return Carbon::parse((string) $value)->toIso8601String();
        } catch (\Throwable) {
            return null;
        }
    }
}
