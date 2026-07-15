<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Models;

use App\Domain\Establishment\Models\Brand;
use App\Domain\Establishment\Models\Department;
use App\Domain\Establishment\Models\Group;
use App\Domain\Establishment\Models\Terminal;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An operational unit: one hotel, one residence, one resort. The
 * primary tenant unit. Every operational table carries
 * `establishment_id`; this row is what makes that tenant a tenant.
 *
 * UUID v7 primary key (ADR-0003), soft deletes, audited.
 *
 * @property string $id
 * @property string $group_id
 * @property string|null $brand_id
 * @property string $name
 * @property string|null $legal_name
 * @property string|null $tax_id
 * @property string $country_code
 * @property string $timezone
 * @property string $currency
 * @property int|null $star_rating
 * @property string|null $category
 * @property string $status
 * @property array<string, mixed>|null $address
 * @property array<string, mixed>|null $coordinates
 * @property string $check_in_time
 * @property string $check_out_time
 * @property array<string, mixed>|null $settings
 */
class Establishment extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'establishments';

    protected $fillable = [
        'group_id',
        'brand_id',
        'name',
        'legal_name',
        'tax_id',
        'country_code',
        'timezone',
        'currency',
        'star_rating',
        'category',
        'status',
        'address',
        'coordinates',
        'check_in_time',
        'check_out_time',
        'settings',
    ];

    protected $casts = [
        'address' => 'array',
        'coordinates' => 'array',
        'settings' => 'array',
        'star_rating' => 'integer',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_ARCHIVED = 'archived';

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function terminals(): HasMany
    {
        return $this->hasMany(Terminal::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(UserEstablishment::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
