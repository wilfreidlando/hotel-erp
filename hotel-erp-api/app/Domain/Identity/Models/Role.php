<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Role (Module 4 — Administration & Sécurité des accès).
 *
 * A role is a stable, named bundle of permissions (see
 * `role_permissions` pivot). The catalogue is global; assignment
 * to a user is tenant-scoped (see `user_roles`).
 *
 * Built-in role slugs (seeded by the application):
 *   - super_admin           → platform-wide, bypasses tenant
 *   - group_admin           → group-level
 *   - establishment_admin   → establishment-level
 *   - manager               → department manager
 *   - director              → revenue / GM
 *   - receptionist          → front desk
 *   - housekeeper           → housekeeping staff
 *   - accountant            → back-office accounting
 *   - rate_manager          → revenue management
 *   - maintenance           → maintenance staff
 *   - night_auditor         → night audit
 *
 * @property string $id
 * @property string $slug
 * @property string $name
 * @property string|null $description
 * @property bool $is_system
 * @property int $priority
 * @property array<string, mixed>|null $metadata
 */
class Role extends Model
{
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'roles';

    protected $fillable = [
        'slug',
        'name',
        'description',
        'is_system',
        'priority',
        'metadata',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'priority' => 'integer',
        'metadata' => 'array',
    ];

    // ─── Built-in role catalogue (constant) ─────────────────────────────────
    public const SLUG_SUPER_ADMIN = 'super_admin';
    public const SLUG_GROUP_ADMIN = 'group_admin';
    public const SLUG_ESTABLISHMENT_ADMIN = 'establishment_admin';
    public const SLUG_MANAGER = 'manager';
    public const SLUG_DIRECTOR = 'director';
    public const SLUG_RECEPTIONIST = 'receptionist';
    public const SLUG_HOUSEKEEPER = 'housekeeper';
    public const SLUG_ACCOUNTANT = 'accountant';
    public const SLUG_RATE_MANAGER = 'rate_manager';
    public const SLUG_MAINTENANCE = 'maintenance';
    public const SLUG_NIGHT_AUDITOR = 'night_auditor';

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'role_permissions',
            'role_id',
            'permission_id',
        )->withPivot(['granted_at']);
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'role_id');
    }

    /**
     * Find a role by its stable slug. Returns null if not found.
     */
    public static function findBySlug(string $slug): ?self
    {
        return static::query()->where('slug', $slug)->first();
    }

    /**
     * @return array<int, string> permission slugs
     */
    public function permissionSlugs(): array
    {
        return $this->permissions()->pluck('slug')->all();
    }
}
