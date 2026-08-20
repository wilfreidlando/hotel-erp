<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Document\Models;

use App\Domain\Document\Enums\DocumentCategoryCode;
use App\Domain\Document\Models\DocumentCategory;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentCategory>
 */
final class DocumentCategoryFactory extends Factory
{
    protected $model = DocumentCategory::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => DocumentCategoryCode::IDENTITY_DOCUMENT->value,
            'label_fr' => 'Pièce d\'identité',
            'label_en' => 'Identity document',
            'retention_days' => null,
            'is_anonymisable' => true,
            'requires_signature' => false,
            'contains_pii' => true,
            'default_rights' => null,
        ];
    }

    public function invoice(): self
    {
        return $this->state(fn (): array => [
            'code' => DocumentCategoryCode::INVOICE->value,
            'label_fr' => 'Facture',
            'label_en' => 'Invoice',
            'is_anonymisable' => false,
            'contains_pii' => false,
        ]);
    }
}
