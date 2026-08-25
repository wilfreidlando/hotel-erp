<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Overbooking policy (M6-1).
 *
 * Vol.1 §Module 6 : « Taux maximal autorisé par établissement et par
 * période. » `effective_from`/`effective_until` portent la notion de
 * période — nullable, valable en continu.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property string $max_overbooking_percent
 * @property \Illuminate\Support\Carbon|null $effective_from
 * @property \Illuminate\Support\Carbon|null $effective_until
 * @property bool   $is_active
 */
class OverbookingPolicy extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'overbooking_policies';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'max_overbooking_percent',
        'effective_from',
        'effective_until',
        'is_active',
    ];

    protected $casts = [
        'max_overbooking_percent' => 'decimal:2',
        'effective_from' => 'date',
        'effective_until' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Vrai si la politique s'applique à la date donnée — même
     * sémantique que `Tax::isEffectiveOn()`.
     */
    public function isEffectiveOn(\DateTimeInterface $date): bool
    {
        if ($this->effective_from && $date < $this->effective_from) {
            return false;
        }
        if ($this->effective_until && $date > $this->effective_until) {
            return false;
        }

        return true;
    }
}
