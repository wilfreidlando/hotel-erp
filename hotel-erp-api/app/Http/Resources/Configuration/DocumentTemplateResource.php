<?php

declare(strict_types=1);

namespace App\Http\Resources\Configuration;

use App\Domain\Configuration\Models\DocumentTemplate;
use App\Http\Resources\ApiResource;

/**
 * @mixin DocumentTemplate
 */
final class DocumentTemplateResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var DocumentTemplate $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'name' => $this->name,
            'type' => $this->type,
            'language' => $this->language,
            'content' => $this->content,
            'format' => $this->format,
            'is_default' => $this->is_default,
            'status' => $this->status,
            'variables' => $this->variables,
            'settings' => $this->settings,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
