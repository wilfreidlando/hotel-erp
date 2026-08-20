<?php

declare(strict_types=1);

namespace App\Domain\Document\Models;

use App\Domain\Document\Enums\DocumentStatus;
use App\Domain\Document\Enums\OwnerEntityType;
use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Méta-enregistrement d'un document (M39).
 *
 * Les colonnes mutables — statut, version courante, anonymisation — vivent
 * ici. Le **contenu** vit dans `document_versions` et est immuable
 * (ADR-0054).
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $category_id
 * @property string $owner_type
 * @property string $owner_id
 * @property string $title
 * @property string $status
 * @property string|null $current_version_id
 * @property bool $is_anonymised
 * @property Carbon|null $anonymised_at
 * @property string|null $anonymisation_reason
 * @property string|null $anonymised_by
 */
class Document extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'documents';

    protected $fillable = [
        'establishment_id',
        'category_id',
        'owner_type',
        'owner_id',
        'title',
        'status',
        'current_version_id',
        'is_anonymised',
        'anonymised_at',
        'anonymisation_reason',
        'anonymised_by',
    ];

    protected $casts = [
        'is_anonymised' => 'boolean',
        'anonymised_at' => 'datetime',
        'status' => DocumentStatus::class,
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'category_id');
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'current_version_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('version_number');
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(DocumentAccessLog::class)->orderByDesc('created_at');
    }

    public function ownerTypeEnum(): OwnerEntityType
    {
        return OwnerEntityType::from($this->owner_type);
    }
}
