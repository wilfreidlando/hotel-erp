<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Age policy.
 *
 * Vol.1 §Module 6:
 *   "Politique d'âge minimum pour réserver ou pour occuper seul
 *    une chambre."
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property int    $min_checkin_age                    minimum age to make a booking
 * @property int    $min_sole_occupancy_age             minimum age to occupy a room alone
 * @property bool   $require_guardian_for_minors        ID / authorization required at check-in
 * @property bool   $is_active
 */
class AgePolicy extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'age_policies';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'min_checkin_age',
        'min_sole_occupancy_age',
        'require_guardian_for_minors',
        'is_active',
    ];

    protected $casts = [
        'min_checkin_age' => 'integer',
        'min_sole_occupancy_age' => 'integer',
        'require_guardian_for_minors' => 'boolean',
        'is_active' => 'boolean',
    ];
}
