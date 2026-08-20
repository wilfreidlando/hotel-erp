<?php

declare(strict_types=1);

namespace App\Domain\Media\Models;

use App\Domain\Document\Services\DocumentStorageService;
use App\Domain\Identity\Models\User;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * M39 + tous modules — Média polymorphique (volet présentation).
 *
 * Une SEULE table pour toutes les images de la plateforme :
 *  - M2 Room photos et floor plans
 *  - M3 RoomCategory photos (migration depuis `room_category_photos`)
 *  - M34 Product photos
 *  - M16 MaintenanceTicket photos (evidence)
 *  - M39 Document scans
 *  - M4 User avatars
 *  - M1 Establishment logos
 *  - n'importe quel futur module
 *
 * Le `subject_type` est un FQCN PHP en VARCHAR — aucun CHECK, aucune
 * enum. Le `kind` est un VARCHAR libre. Le code applicatif utilise
 * `MediaAttachmentService` qui valide ces valeurs au niveau du
 * modèle (FQCN existant, kind non vide).
 *
 * RLS sur `establishment_id` (même pattern que `document_*`).
 *
 * Stockage S3 via {@see DocumentStorageService}.
 * Pas de duplication — un blob, un service, un bucket.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $subject_type
 * @property string $subject_id
 * @property string $kind
 * @property string $storage_key
 * @property string $checksum_sha256
 * @property string $mime_type
 * @property int $size_bytes
 * @property int|null $width
 * @property int|null $height
 * @property string|null $caption
 * @property int $display_order
 * @property bool $is_primary
 * @property array<string,mixed>|null $metadata
 * @property string $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $superseded_at
 * @property Carbon|null $deleted_at
 * @property string|null $deleted_by
 * @property Carbon|null $anonymised_at
 * @property string|null $anonymised_by
 */
class MediaAttachment extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'media_attachments';

    public $timestamps = false; // seul created_at existe

    protected $fillable = [
        'id',
        'establishment_id',
        'subject_type',
        'subject_id',
        'kind',
        'storage_key',
        'checksum_sha256',
        'mime_type',
        'size_bytes',
        'width',
        'height',
        'caption',
        'display_order',
        'is_primary',
        'metadata',
        'created_by',
        'created_at',
        'superseded_at',
        'deleted_at',
        'deleted_by',
        'anonymised_at',
        'anonymised_by',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'display_order' => 'integer',
        'is_primary' => 'boolean',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'superseded_at' => 'datetime',
        'deleted_at' => 'datetime',
        'anonymised_at' => 'datetime',
    ];

    /**
     * Validation applicative : `subject_type` doit être un class_exists
     * (FQCN valide). Le `kind` est libre — toute chaîne non vide.
     */
    protected static function booted(): void
    {
        static::saving(function (self $media): void {
            if (empty($media->subject_type)) {
                throw new \RuntimeException('MediaAttachment: subject_type requis.');
            }
            if (! class_exists($media->subject_type)) {
                throw new \RuntimeException(
                    "MediaAttachment: subject_type '{$media->subject_type}' n'est pas une classe valide."
                );
            }
            if (empty($media->kind)) {
                throw new \RuntimeException('MediaAttachment: kind requis.');
            }
            if (empty($media->created_at)) {
                $media->created_at = now();
            }
        });
    }

    public function isAnonymised(): bool
    {
        return $this->anonymised_at !== null;
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }

    public function isSuperseded(): bool
    {
        return $this->superseded_at !== null;
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
