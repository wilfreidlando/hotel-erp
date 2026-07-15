<?php

declare(strict_types=1);

namespace App\Support\Audit;

use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent observer that writes to the audit log for any model that
 * uses the ObservesAuditable trait. Captures the user, terminal,
 * establishment, and a JSON diff of old vs new values.
 *
 * Sensitive models (Establishment, Reservation, Payment, Folio, Terminal)
 * are registered against this observer in the DomainServiceProvider.
 */
final class AuditTrailObserver
{
    public function created(Model $model): void
    {
        if (! $this->shouldAudit($model)) {
            return;
        }

        AuditTrailEntry::record('created', $model, null, $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        if (! $this->shouldAudit($model)) {
            return;
        }

        $old = $model->getOriginal();
        $new = $model->getAttributes();
        $changed = array_diff_assoc($new, $old);

        if (empty($changed)) {
            return;
        }

        AuditTrailEntry::record('updated', $model, array_intersect_key($old, $changed), $changed);
    }

    public function deleted(Model $model): void
    {
        if (! $this->shouldAudit($model)) {
            return;
        }

        AuditTrailEntry::record('deleted', $model, $model->getOriginal());
    }

    public function restored(Model $model): void
    {
        if (! $this->shouldAudit($model)) {
            return;
        }

        AuditTrailEntry::record('restored', $model, null, $model->getAttributes());
    }

    private function shouldAudit(Model $model): bool
    {
        return in_array(ObservesAuditable::class, class_uses_recursive($model), true);
    }
}
