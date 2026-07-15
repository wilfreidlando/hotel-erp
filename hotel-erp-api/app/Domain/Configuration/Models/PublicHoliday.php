<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Public holiday.
 *
 * Used by the Revenue Management module to apply a surcharge on
 * rates falling on a holiday date. The `is_recurring` flag lets
 * a holiday be defined once (e.g. "Bastille Day on July 14") and
 * automatically apply every year.
 *
 * @property string $id
 * @property string $establishment_id
 * @property \Illuminate\Support\Carbon $date
 * @property string $name
 * @property string|null $country_code
 * @property bool   $is_recurring
 * @property string $surcharge_percent
 */
class PublicHoliday extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'public_holidays';

    protected $fillable = [
        'establishment_id',
        'date',
        'name',
        'country_code',
        'is_recurring',
        'surcharge_percent',
    ];

    protected $casts = [
        'date' => 'date',
        'is_recurring' => 'boolean',
        'surcharge_percent' => 'decimal:2',
    ];
}
