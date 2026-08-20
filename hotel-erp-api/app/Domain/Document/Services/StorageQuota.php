<?php

declare(strict_types=1);

namespace App\Domain\Document\Services;

/**
 * Vue immuable du quota de stockage d'un établissement.
 *
 * Calculé par `StorageQuotaService::for()`. Toujours informatif — aucun
 * consommateur n'est autorisé à refuser une opération sur la base de
 * cette valeur (cf. décision porteur produit 19 août 2026).
 *
 * @param  list<array{code:string,label:string,document_count:int,bytes:int}>  $byCategory
 */
final readonly class StorageQuota
{
    public function __construct(
        public string $establishmentId,
        public int $documentCount,
        public int $versionCount,
        public int $totalBytes,
        public array $byCategory,
    ) {}
}
