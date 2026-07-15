<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Models;

use App\Domain\Identity\Models\User;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    public function users(): HasMany
    {
        return $this->hasManyThrough(User::class, UserEstablishment::class, 'establishment_id', 'id', 'id', 'user_id');
    }
}
