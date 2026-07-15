<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Establishment\Models\Department;
use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * UserRole (Module 4 — tenant-scoped role assignment).
 *
 * A user holds zero or more roles, each scoped to a specific
 * establishment. Optional department scope narrows the role to a
 * subset of the establishment (e.g. a manager of the restaurant
 * department).
 *
 * Soft-revocation: `revoked_at` is set when the role is taken
 * away. The row is kept for audit; the policy layer filters out
 * revoked rows when computing current roles.
 *
 * Implements the `BelongsToTenant` contract via establishment_id
 * so the standard RLS / global-scope isolation applies.
 *
 * @property string $id
 * @property string $user_id
 * @property string $role_id
 * @property string $establishment_id
 * @property string|null $department_id
 * @property string|null $granted_by
 * @property \Illuminate\Support\Carbon $granted_at
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property \Illuminate\Support\Carbon|null $revoked_at
 * @property string|null $revoked_by
 * @property string|null $revoked_reason
 * @property array<string, mixed>|null $metadata
 */
class UserRole extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'user_roles';

    protected $fillable = [
        'user_id',
        'role_id',
        'establishment_id',
        'department_id',
        'granted_by',
        'granted_at',
        'expires_at',
        'revoked_at',
        'revoked_by',
        'revoked_reason',
        'metadata',
    ];

    protected $casts = [
        'granted_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class, 'establishment_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function granter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    /**
     * Is this assignment currently active (not revoked, not expired)?
     */
    public function isActive(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }
}
