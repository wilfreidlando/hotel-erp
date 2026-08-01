<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Models;

use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 1 — Building (bâtiment).
 *
 * Vol.1 §Module 1: structure physique d'un établissement.
 * Building → Wings → Floors → Rooms (cascade).
 */
class Building extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'buildings';

    protected $fillable = [
        'establishment_id', 'code', 'name',
        'floors_above_ground', 'floors_below_ground',
        'build_year', 'notes',
    ];

    protected $casts = [
        'floors_above_ground' => 'integer',
        'floors_below_ground' => 'integer',
        'build_year' => 'integer',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    public function wings(): HasMany
    {
        return $this->hasMany(Wing::class);
    }

    public function floors(): HasMany
    {
        return $this->hasMany(Floor::class);
    }

    public function totalFloors(): int
    {
        return $this->floors_above_ground + $this->floors_below_ground;
    }
}