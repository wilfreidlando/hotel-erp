<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Subscription\Models\Subscription;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use App\Support\Tenancy\GroupScope;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $name
 * @property string|null $legal_name
 * @property string|null $tax_id
 * @property string|null $country_code
 * @property string $status
 * @property array<string, mixed>|null $settings
 */
class Group extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'groups';

    protected $fillable = [
        'name',
        'legal_name',
        'tax_id',
        'country_code',
        'status',
        'settings',
    ];

    protected $casts = [
        'settings' => 'array',
    ];

    public function brands(): HasMany
    {
        return $this->hasMany(Brand::class);
    }

    public function establishments(): HasMany
    {
        return $this->hasMany(Establishment::class);
    }

    /**
     * SA-É1 (D-007, SA-2) — une souscription par groupe (contrainte
     * unique sur `subscriptions.group_id`), jamais par établissement.
     *
     * Subscription porte un global scope `group_id = current_group_id`
     * (cf. `BelongsToGroup`). En contexte plateforme (cross-group),
     * `current_group_id` est null — il faut désactiver le scope pour
     * que la relation résolve correctement quel que soit le contexte.
     * Côté groupe, le scope est OK et filtre correctement, mais le
     * désactiver ne change rien puisqu'on cherche par `group_id` du
     * parent.
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->withoutGlobalScope(GroupScope::class);
    }

    public function users(): HasMany
    {
        return $this->hasManyThrough(User::class, UserEstablishment::class, 'establishment_id', 'id', 'id', 'user_id');
    }
}
