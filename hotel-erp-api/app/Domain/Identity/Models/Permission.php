<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Permission (Module 4 — fine-grained capabilities).
 *
 * A permission is a stable identifier (`slug`) such as
 * `users.manage`, `roles.manage`, `configuration.manage`, etc.
 * Permissions are global; assignment to a role is global
 * (see `role_permissions`).
 *
 * Permission groups are advisory (`group` column) — they drive
 * the admin UI's grouping, not the access control logic.
 *
 * @property string $id
 * @property string $slug
 * @property string $name
 * @property string $group
 * @property string|null $description
 * @property bool $is_system
 */
class Permission extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'permissions';

    protected $fillable = [
        'slug',
        'name',
        'group',
        'description',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    // ─── Built-in permission catalogue (constant) ──────────────────────────
    public const USERS_MANAGE = 'users.manage';
    public const USERS_VIEW = 'users.view';
    public const ROLES_MANAGE = 'roles.manage';
    public const ROLES_VIEW = 'roles.view';
    public const INVITATIONS_MANAGE = 'invitations.manage';
    public const INVITATIONS_VIEW = 'invitations.view';
    public const SESSIONS_MANAGE = 'sessions.manage';
    public const SESSIONS_VIEW = 'sessions.view';
    public const AUDIT_VIEW = 'audit.view';

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'role_permissions',
            'permission_id',
            'role_id',
        )->withPivot(['granted_at']);
    }

    public static function findBySlug(string $slug): ?self
    {
        return static::query()->where('slug', $slug)->first();
    }
}
