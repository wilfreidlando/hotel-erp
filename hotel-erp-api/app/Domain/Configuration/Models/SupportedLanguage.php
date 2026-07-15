<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Languages supported on the establishment's client and back-
 * office interfaces.
 *
 * Vol.1 §Module 6:
 *   "Gestion des langues disponibles sur les interfaces client
 *    et back-office."
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code                              ISO 639-1 (fr, en, es, de, it, pt, ar, …)
 * @property string $name
 * @property bool   $is_default
 * @property bool   $is_active
 * @property int    $display_order
 */
class SupportedLanguage extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'supported_languages';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'is_default',
        'is_active',
        'display_order',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];
}
