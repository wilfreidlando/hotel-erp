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
 * Module 1 — Wing (aile d'un bâtiment).
 *
 * Vol.1 §Module 1: sous-structure d'un bâtiment. Un wing appartient
 * à un building ; un floor peut appartenir à un wing OU être sur
 * le "main core" du building (wing_id nullable).
 */
class Wing extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'wings';

    protected $fillable = [
        'establishment_id', 'building_id', 'code', 'name', 'notes',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    public function floors(): HasMany
    {
        return $this->hasMany(Floor::class);
    }
}