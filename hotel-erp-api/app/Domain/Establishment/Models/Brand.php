<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Models;

use App\Support\Tenancy\BelongsToGroup;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $group_id
 * @property string $name
 * @property string|null $code
 * @property string|null $description
 * @property array<string, mixed>|null $charter
 * @property string $status
 */
class Brand extends Model
{
    use BelongsToGroup;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'brands';

    protected $fillable = [
        'group_id',
        'name',
        'code',
        'description',
        'charter',
        'status',
    ];

    protected $casts = [
        'charter' => 'array',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function establishments(): HasMany
    {
        return $this->hasMany(Establishment::class);
    }
}
