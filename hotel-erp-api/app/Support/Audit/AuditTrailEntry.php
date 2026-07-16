<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Database\Eloquent\Model;

/**
 * Append-only audit log entry. Inserted by the AuditTrail observer
 * for any model that uses the ObservesAuditable trait.
 *
 * The audit log itself is never updated, never deleted. RGPD right
 * -to-be-forgotten jobs anonymize actor references when the actor's
 * own record is anonymized, but the action history remains.
 */
final class AuditTrailEntry
{
    public static function record(
        string $action,
        Model $model,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): void {
        $context = app(TenancyContext::class);

        // `establishment_id` may come from the TenancyContext (set by
        // the request middleware) OR from the audited model's own
        // attribute (for tenant-scoped models that carry it directly).
        // Models that are NOT tenant-scoped (e.g. `User`,
        // `Subscription`, `Plan`) are global — `getAttribute()` would
        // throw under strict mode. We therefore check existence first.
        $modelEstablishmentId = array_key_exists('establishment_id', $model->getAttributes())
            ? $model->getAttribute('establishment_id')
            : null;

        \DB::table('audit_logs')->insert([
            'id' => (string) \Str::uuid(),
            'action' => $action, // created, updated, deleted, restored, or domain-specific
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'establishment_id' => $context->currentEstablishmentId() ?? $modelEstablishmentId,
            'actor_id' => $context->currentUserId(),
            'terminal_id' => $context->currentTerminalId(),
            'old_values' => $oldValues !== null ? json_encode($oldValues, JSON_THROW_ON_ERROR) : null,
            'new_values' => $newValues !== null ? json_encode($newValues, JSON_THROW_ON_ERROR) : null,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'request_id' => request()?->headers->get('X-Request-Id'),
            'created_at' => now(),
        ]);
    }
}
