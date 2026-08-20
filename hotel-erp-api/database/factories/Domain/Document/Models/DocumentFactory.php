<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Document\Models;

use App\Domain\Document\Enums\OwnerEntityType;
use App\Domain\Document\Models\Document;
use App\Domain\Document\Models\DocumentCategory;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Document>
 */
final class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'category_id' => DocumentCategory::factory(),
            'owner_type' => OwnerEntityType::GUEST->value,
            'owner_id' => (string) Str::uuid(),
            'title' => $this->faker->sentence(3),
            'status' => 'active',
            'is_anonymised' => false,
        ];
    }
}
