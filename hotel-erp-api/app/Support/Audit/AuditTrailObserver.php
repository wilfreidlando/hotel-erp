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
        // Sprint A3 — HOTFIX: filter out enum cast values that compare
        // as different instances (PHP `===` semantics) but are the
        // same value. `array_diff_assoc` uses `===` which fails for
        // separate enum instances of the same value (cf. PHP enum
        // semantics). Without this filter, every UPDATE writes the
        // enum to the diff and downstream stringification fails.
        $changed = [];
        foreach ($new as $key => $newValue) {
            $oldValue = $old[$key] ?? null;
            if ($oldValue instanceof \BackedEnum && $newValue instanceof \BackedEnum) {
                if ($oldValue->value === $newValue->value) {
                    continue;
                }
            } elseif ($oldValue === $newValue) {
                continue;
            }
            $changed[$key] = $newValue;
        }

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
