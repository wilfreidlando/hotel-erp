<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Support\Audit\ObservesAuditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

/**
 * Back-office human user (Module 4).
 *
 * Note: this model has NO `establishment_id` column. Users can belong
 * to one or more establishments via either:
 *   - `user_establishment` pivot (legacy / free-form role+department)
 *   - `user_roles` (formal RBAC; Module 4 — preferred path)
 *
 * The `ScopeToCurrentEstablishment` middleware binds the active
 * establishment_id from one of these pivots to the TenancyContext
 * at request time.
 *
 * @property string $id
 * @property string $email
 * @property string $name
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property string $password
 * @property string $locale
 * @property bool $is_platform_admin
 * @property bool $mfa_enabled
 * @property string|null $mfa_secret
 * @property \Illuminate\Support\Carbon|null $last_login_at
 * @property string|null $last_login_ip
 */
class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasUuids;
    use Notifiable;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'users';

    protected $fillable = [
        'email',
        'name',
        'password',
        'locale',
        'is_platform_admin',
        'vendor_role',
        'mfa_enabled',
        'last_login_at',
        'last_login_ip',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
            'vendor_role' => \App\Domain\Identity\Enums\VendorRole::class,
        ];
    }

    public function establishments(): BelongsToMany
    {
        return $this->belongsToMany(Establishment::class, 'user_establishment')
            ->using(UserEstablishment::class)
            ->withPivot(['role', 'department_id', 'active', 'joined_at', 'left_at'])
            ->withTimestamps();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(UserEstablishment::class);
    }

    /**
     * Module 4 — formal RBAC. A user holds 0..N roles, each
     * scoped to an establishment.
     */
    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'user_id');
    }

    /**
     * Active role assignments (revoked_at is null, not expired).
     */
    public function activeUserRoles(?string $establishmentId = null): HasMany
    {
        $query = $this->userRoles()
            ->whereNull('revoked_at')
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });

        if ($establishmentId !== null) {
            $query->where('establishment_id', $establishmentId);
        }

        return $query;
    }

    /**
     * Invitations created by this user.
     */
    public function invitationsCreated(): HasMany
    {
        return $this->hasMany(UserInvitation::class, 'invited_by');
    }

    /**
     * Active sessions for this user.
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(UserSession::class, 'user_id')->whereNull('revoked_at');
    }

    public function isPlatformAdmin(): bool
    {
        return $this->is_platform_admin === true;
    }

    /**
     * Résout le group_id actif pour le portail groupe.
     *
     * Stratégie : on retourne le group_id du premier rattachement
     * utilisateur-groupe actif. Si l'utilisateur est rattaché à
     * plusieurs groupes (multi-groupe), il faudra trancher — pour
     * l'instant on prend le premier, et le contrôleur peut affiner.
     *
     * Source : ADR-0031 (séparation structurelle des trois niveaux).
     */
    public function groupContextId(): ?string
    {
        // Écart trouvé le 9 août 2026 (session parcours-portails) :
        // la RLS de `user_groups` filtre par
        // `group_id = current_setting('app.current_group_id')`. Or
        // CETTE méthode sert justement à RÉSOUDRE ce group_id avant
        // qu'il existe dans la session (login, /group/auth/me) —
        // sans bypass, la requête est fermée par construction et ne
        // voit jamais le rattachement de l'utilisateur à lui-même.
        // Un utilisateur doit toujours pouvoir lire SES PROPRES
        // rattachements ; c'est le même principe que le bypass déjà
        // posé dans EnsureEstablishmentActive pour la
        // même raison (pas de contexte tenant avant résolution).
        // Voir M-EX-05 (backlog synthèse 8.5) pour la question plus
        // large : ces trois tables pivot (user_establishment,
        // user_roles, user_groups) devraient-elles être lisibles par
        // `user_id = utilisateur courant` plutôt que par périmètre ?
        return DB::transaction(function (): ?string {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("SET LOCAL app.bypass_rls = 'true'");
            }

            $pivot = UserEstablishmentGroup::query()
                ->where('user_id', $this->id)
                ->where('active', true)
                ->whereNull('left_at')
                ->whereNull('revoked_at')
                ->first();

            return $pivot?->group_id !== null ? (string) $pivot->group_id : null;
        });
    }

    /**
     * Vérifie si l'utilisateur a un rôle de périmètre groupe sur un
     * group_id donné.
     */
    public function hasGroupRoleOn(string $groupId, string $roleSlug): bool
    {
        return UserEstablishmentGroup::query()
            ->where('user_id', $this->id)
            ->where('group_id', $groupId)
            ->where('role_slug', $roleSlug)
            ->where('active', true)
            ->whereNull('left_at')
            ->whereNull('revoked_at')
            ->exists();
    }

    /**
     * Check if the user has a given role on a specific establishment
     * (formal RBAC path — Module 4).
     */
    public function hasRoleOnEstablishment(string $roleSlug, string $establishmentId): bool
    {
        return $this->userRoles()
            ->where('establishment_id', $establishmentId)
            ->whereNull('revoked_at')
            ->whereHas('role', fn ($q) => $q->where('slug', $roleSlug))
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();
    }

    /**
     * Return all permission slugs the user has on a given
     * establishment.
     *
     * M4-É11 (fermé) : délègue désormais à `PermissionChecker`, la
     * seule source de vérité pour les permissions effectives — elle
     * soustrait les retraits actifs (`UserRolePermissionOverride`),
     * ce que l'ancien calcul indépendant ici ne faisait pas. Un
     * retrait de permission (ESTABLISHMENT_PERMISSION_OVERRIDE) est
     * désormais opposable à TOUT appelant, y compris les Policies
     * (RoomPolicy, RoomCategoryPolicy, ConfigurationPolicy, etc.) qui
     * passent par ce chemin plutôt que par `RequirePermission`.
     *
     * @return array<int, string>
     */
    public function permissionSlugsOnEstablishment(string $establishmentId): array
    {
        return app(\App\Domain\Identity\Services\PermissionChecker::class)
            ->effectivePermissions($this, $establishmentId, \App\Domain\Identity\Enums\RoleScope::ESTABLISHMENT);
    }

    /**
     * Check if the user has a given permission slug on a specific
     * establishment.
     *
     * M4-É11 (fermé) : le bypass `is_platform_admin` a été retiré —
     * il contredisait D-045 (« l'éditeur n'a aucun mécanisme d'accès
     * à l'exploitation d'un établissement, encadré ou non »). Un
     * membre de l'équipe plateforme n'a désormais un droit
     * d'exploitation que s'il détient réellement un rôle établissement
     * (cas d'amorçage/support explicite, tracé comme tout autre
     * rattachement), jamais du seul fait de `is_platform_admin`.
     */
    public function hasPermissionOnEstablishment(string $permissionSlug, string $establishmentId): bool
    {
        return in_array($permissionSlug, $this->permissionSlugsOnEstablishment($establishmentId), true);
    }

    /**
     * Legacy permission helper — checks the user_establishment
     * pivot role for a coarse permission. Retained for backward
     * compatibility with existing call sites.
     */
    public function hasLegacyRoleOnEstablishment(string $role, string $establishmentId): bool
    {
        return $this->establishments()
            ->wherePivot('establishment_id', $establishmentId)
            ->wherePivot('role', $role)
            ->wherePivotNull('left_at')
            ->exists();
    }

    // Note: We don't override tokens() — Sanctum's HasApiTokens trait already
    // returns a morphMany() relation that auto-fills tokenable_id + tokenable_type.
    // An earlier override used hasMany() with a where() clause on tokenable_type,
    // which silently dropped tokenable_type from INSERTs and broke token creation.
}
