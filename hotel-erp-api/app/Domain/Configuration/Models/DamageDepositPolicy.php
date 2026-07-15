<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Damage deposit policy.
 *
 * Vol.1 §Module 6:
 *   "Politique de caution et dommages : montant de caution standard,
 *    procédure de retenue en cas de dégât constaté."
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property string $standard_deposit
 * @property int    $withholding_procedure_days
 * @property bool   $require_damage_report
 * @property bool   $photo_evidence_required
 * @property bool   $is_active
 */
class DamageDepositPolicy extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'damage_deposit_policies';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'standard_deposit',
        'withholding_procedure_days',
        'require_damage_report',
        'photo_evidence_required',
        'is_active',
    ];

    protected $casts = [
        'standard_deposit' => 'decimal:2',
        'withholding_procedure_days' => 'integer',
        'require_damage_report' => 'boolean',
        'photo_evidence_required' => 'boolean',
        'is_active' => 'boolean',
    ];
}
