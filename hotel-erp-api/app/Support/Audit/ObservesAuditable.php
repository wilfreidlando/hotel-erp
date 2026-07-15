<?php

declare(strict_types=1);

namespace App\Support\Audit;

/**
 * Marker trait. Any model that uses this trait will have its
 * create/update/delete events recorded in the audit_logs table
 * by the AuditTrailObserver.
 */
trait ObservesAuditable
{
}
