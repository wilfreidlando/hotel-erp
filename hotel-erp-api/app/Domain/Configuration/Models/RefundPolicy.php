<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Refund policy (M6-1).
 *
 * Vol.1 §Module 6 : « Délai de traitement, moyens autorisés. »
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property int    $processing_delay_days
 * @property array<int, string>|null $allowed_refund_methods
 * @property bool   $is_active
 */
class RefundPolicy extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'refund_policies';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'processing_delay_days',
        'allowed_refund_methods',
        'is_active',
    ];

    protected $casts = [
        'processing_delay_days' => 'integer',
        'allowed_refund_methods' => 'array',
        'is_active' => 'boolean',
    ];
}
