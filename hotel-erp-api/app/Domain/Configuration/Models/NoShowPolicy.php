<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * No-show policy.
 *
 * Vol.1 §Module 6:
 *   "Politique de no-show : délai avant requalification automatique,
 *    pénalité appliquée."
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property int    $qualification_delay_hours         after expected check-in
 * @property string $penalty_type                      none | percent | fixed | first_night
 * @property string $penalty_value
 * @property bool   $release_room_for_resale           auto-release room to inventory after the delay
 * @property bool   $is_active
 */
class NoShowPolicy extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'no_show_policies';

    public const PENALTY_NONE = 'none';
    public const PENALTY_PERCENT = 'percent';
    public const PENALTY_FIXED = 'fixed';
    public const PENALTY_FIRST_NIGHT = 'first_night';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'qualification_delay_hours',
        'penalty_type',
        'penalty_value',
        'release_room_for_resale',
        'is_active',
    ];

    protected $casts = [
        'qualification_delay_hours' => 'integer',
        'penalty_value' => 'decimal:2',
        'release_room_for_resale' => 'boolean',
        'is_active' => 'boolean',
    ];
}
