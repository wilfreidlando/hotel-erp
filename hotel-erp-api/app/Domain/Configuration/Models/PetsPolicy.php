<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pets policy.
 *
 * Vol.1 §Module 6:
 *   "Politique animaux (pets policy) : acceptation, supplément,
 *    catégories de chambres éligibles."
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property bool   $pets_allowed
 * @property string $pet_supplement
 * @property string $pet_deposit
 * @property int    $max_pets_per_room
 * @property string|null $max_pet_weight_kg
 * @property array<int>|null $eligible_categories        list of room category ids
 * @property bool   $is_active
 */
class PetsPolicy extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'pets_policies';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'pets_allowed',
        'pet_supplement',
        'pet_deposit',
        'max_pets_per_room',
        'max_pet_weight_kg',
        'eligible_categories',
        'is_active',
    ];

    protected $casts = [
        'pets_allowed' => 'boolean',
        'pet_supplement' => 'decimal:2',
        'pet_deposit' => 'decimal:2',
        'max_pets_per_room' => 'integer',
        'max_pet_weight_kg' => 'decimal:2',
        'eligible_categories' => 'array',
        'is_active' => 'boolean',
    ];
}
