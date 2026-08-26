<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Group booking policy (M6-1) — un allotement (bloc de chambres pour
 * un groupe/événement), un concept hôtelier. **Sans rapport** avec le
 * niveau Groupe du SaaS (le tenant reste toujours l'établissement,
 * glossaire) — nommé `GroupBookingPolicy` plutôt que `GroupPolicy`
 * précisément pour ne jamais laisser cette ambiguïté s'installer.
 *
 * Vol.1 §Module 6 : « Effectif minimal déclenchant un allotement,
 * conditions de paiement spécifiques. »
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property int    $min_rooms_for_group_rate
 * @property string|null $group_rate_discount_percent
 * @property string $deposit_required_percent
 * @property int    $payment_terms_days
 * @property bool   $is_active
 */
class GroupBookingPolicy extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'group_booking_policies';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'min_rooms_for_group_rate',
        'group_rate_discount_percent',
        'deposit_required_percent',
        'payment_terms_days',
        'is_active',
    ];

    protected $casts = [
        'min_rooms_for_group_rate' => 'integer',
        'group_rate_discount_percent' => 'decimal:2',
        'deposit_required_percent' => 'decimal:2',
        'payment_terms_days' => 'integer',
        'is_active' => 'boolean',
    ];
}
