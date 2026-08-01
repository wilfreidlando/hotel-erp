<?php

declare(strict_types=1);

namespace App\Domain\Complaint\Models;

use App\Domain\Complaint\Enums\ComplaintSeverity;
use App\Domain\Complaint\Enums\ComplaintStatus;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use RuntimeException;

/**
 * M28 — Complaint (Réclamation).
 *
 * Vol.1 §Module 28. State machine:
 *   OPEN → INVESTIGATING → RESOLVED → CLOSED
 * Reversions (RESOLVED → INVESTIGATING) are allowed (operator
 * reopens when the guest pushes back). Direct CLOSED skips the
 * RESOLVED step (escape hatch when the complaint is trivial).
 */
class Complaint extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'complaints';

    protected $fillable = [
        'establishment_id', 'guest_id', 'reservation_id',
        'category', 'severity', 'description', 'status',
        'assigned_to_user_id', 'sla_deadline_at',
        'resolved_at', 'resolution_notes',
    ];

    protected $casts = [
        'severity' => ComplaintSeverity::class,
        'status' => ComplaintStatus::class,
        'sla_deadline_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Guest\Models\Guest::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Reservation\Models\Reservation::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Identity\Models\User::class, 'assigned_to_user_id');
    }

    /**
     * Apply a state transition with full validation. Throws on
     * illegal transitions (CLOSED is terminal; can't go back to
     * OPEN without a forced re-open).
     */
    public function transitionTo(ComplaintStatus $next): void
    {
        $current = $this->status;
        if ($current === $next) {
            return; // idempotent
        }
        $allowed = match ($current) {
            ComplaintStatus::OPEN => [ComplaintStatus::INVESTIGATING, ComplaintStatus::RESOLVED, ComplaintStatus::CLOSED],
            ComplaintStatus::INVESTIGATING => [ComplaintStatus::RESOLVED, ComplaintStatus::CLOSED],
            ComplaintStatus::RESOLVED => [ComplaintStatus::INVESTIGATING, ComplaintStatus::CLOSED],
            ComplaintStatus::CLOSED => [],
            default => [],
        };
        if (! in_array($next, $allowed, true)) {
            throw new RuntimeException(
                "Cannot transition complaint from {$current->value} to {$next->value}.",
            );
        }
        $this->status = $next;
        if ($next === ComplaintStatus::RESOLVED || $next === ComplaintStatus::CLOSED) {
            $this->resolved_at = now();
        }
        $this->save();
    }
}