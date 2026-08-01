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
 * Module 1 — Floor (étage).
 *
 * Vol.1 §Module 1: chaque chambre est rattachée à un floor (qui
 * peut ou non appartenir à un wing). Le level est signé : -1 pour
 * les sous-sols, 0 pour le RDC, +1/+2/etc. pour les étages.
 */
class Floor extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'floors';

    protected $fillable = [
        'establishment_id', 'building_id', 'wing_id',
        'level', 'name', 'notes',
    ];

    protected $casts = [
        'level' => 'integer',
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

    public function wing(): BelongsTo
    {
        return $this->belongsTo(Wing::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(\App\Domain\Room\Models\Room::class);
    }

    public function label(): string
    {
        $prefix = match (true) {
            $this->level < 0 => 'Sous-sol',
            $this->level === 0 => 'Rez-de-chaussée',
            default => "Étage {$this->level}",
        };
        return $this->name ? "{$prefix} · {$this->name}" : $prefix;
    }
}