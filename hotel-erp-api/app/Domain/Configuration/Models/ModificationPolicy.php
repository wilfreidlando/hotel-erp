<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modification policy.
 *
 * Vol.1 §Module 6:
 *   "Politique de modification : conditions de changement de dates,
 *    de chambre ou de catégorie, avec ou sans frais, délai minimal."
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property bool   $allow_date_change
 * @property bool   $allow_room_change
 * @property bool   $allow_category_change
 * @property bool   $fee_on_modification
 * @property string $modification_fee
 * @property int    $min_hours_before_checkin
 * @property bool   $is_active
 */
class ModificationPolicy extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'modification_policies';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'allow_date_change',
        'allow_room_change',
        'allow_category_change',
        'fee_on_modification',
        'modification_fee',
        'min_hours_before_checkin',
        'is_active',
    ];

    protected $casts = [
        'allow_date_change' => 'boolean',
        'allow_room_change' => 'boolean',
        'allow_category_change' => 'boolean',
        'fee_on_modification' => 'boolean',
        'modification_fee' => 'decimal:2',
        'min_hours_before_checkin' => 'integer',
        'is_active' => 'boolean',
    ];
}
