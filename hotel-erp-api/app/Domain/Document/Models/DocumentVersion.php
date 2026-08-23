<?php

declare(strict_types=1);

namespace App\Domain\Document\Models;

use App\Domain\Document\Exceptions\DocumentVersionImmutableException;
use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Version immuable d'un document (ADR-0054).
 *
 * Toute tentative de `update()` ou `delete()` via Eloquent lève
 * `DocumentVersionImmutableException` — le REVOKE/Trigger PostgreSQL
 * transforme la permission denied en exception métier parlante.
 *
 * Les colonnes sensibles (PII optionnelle) sont protégées par le cast
 * `encrypted` (ADR-0055).
 *
 * Chantier 6 (23 août 2026) — `use BelongsToTenant` a été retiré :
 * `document_versions` n'a **jamais** eu de colonne `establishment_id`
 * (la migration 000003 pose délibérément l'isolation via une policy
 * RLS qui rejoint `documents.establishment_id`, pour éviter de
 * dénormaliser une colonne redondante sur cette table enfant). Le
 * trait injecte pourtant `establishment_id` sur tout `create()` et
 * l'ajoute au `WHERE` de toute requête (`TenantScope`) — un
 * `500 column "establishment_id" does not exist` systématique sur le
 * tout premier dépôt de document réellement exercé (aucun test Pest
 * ne passe par le contrôleur HTTP réel). L'isolation reste garantie,
 * à la fois par la policy RLS ci-dessus et par le fait qu'aucune
 * lecture de `DocumentVersion` ne se fait hors du contexte d'un
 * `Document` déjà scopé par son propre `BelongsToTenant`.
 */
class DocumentVersion extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'document_versions';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'document_id',
        'version_number',
        'storage_key',
        'checksum_sha256',
        'mime_type',
        'size_bytes',
        'encryption_key_id',
        'is_encrypted',
        'is_anonymised',
        'pii_payload_encrypted',
        'created_by',
        'created_at',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'size_bytes' => 'integer',
        'is_encrypted' => 'boolean',
        'is_anonymised' => 'boolean',
        'pii_payload_encrypted' => 'encrypted:array',
        'created_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Bloqué — `document_versions` est append-only (ADR-0054).
     *
     * Le REVOKE PostgreSQL sur `app_user` rejette l'UPDATE avant que
     * Eloquent n'envoie la requête ; on capture l'erreur SQLSTATE
     * 42501 et on lève l'exception métier parlante.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $options
     *
     * @throws DocumentVersionImmutableException
     */
    public function update(array $attributes = [], array $options = []): bool
    {
        try {
            return parent::update($attributes, $options);
        } catch (\Throwable $e) {
            if ($this->isImmutableViolation($e)) {
                throw DocumentVersionImmutableException::forOperation('UPDATE');
            }
            throw $e;
        }
    }

    /**
     * Bloqué — `document_versions` est append-only (ADR-0054).
     *
     * @throws DocumentVersionImmutableException
     */
    public function delete(): ?bool
    {
        try {
            return parent::delete();
        } catch (\Throwable $e) {
            if ($this->isImmutableViolation($e)) {
                throw DocumentVersionImmutableException::forOperation('DELETE');
            }
            throw $e;
        }
    }

    private function isImmutableViolation(\Throwable $e): bool
    {
        // SQLSTATE 42501 = insufficient_privilege (REVOKE) ; message du trigger ADR-0054.
        return str_contains($e->getMessage(), 'document_versions is append-only')
            || str_contains($e->getMessage(), 'permission denied for table document_versions')
            || (DB::connection()->getPdo()->getAttribute(\PDO::ATTR_ERRMODE) !== null
                && str_contains($e->getMessage(), '42501'));
    }
}
