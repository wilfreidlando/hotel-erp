<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Transfer & suspension policy (M6-1).
 *
 * Vol.1 §Module 6 : « Conditions de transfert vers un autre
 * établissement du groupe, durée maximale de suspension d'un
 * séjour. »
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property bool   $allow_cross_establishment_transfer
 * @property int    $max_suspension_days
 * @property bool   $suspension_requires_reason
 * @property bool   $is_active
 */
class TransferSuspensionPolicy extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'transfer_suspension_policies';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'allow_cross_establishment_transfer',
        'max_suspension_days',
        'suspension_requires_reason',
        'is_active',
    ];

    protected $casts = [
        'allow_cross_establishment_transfer' => 'boolean',
        'max_suspension_days' => 'integer',
        'suspension_requires_reason' => 'boolean',
        'is_active' => 'boolean',
    ];
}
