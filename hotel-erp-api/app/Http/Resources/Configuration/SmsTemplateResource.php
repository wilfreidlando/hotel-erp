<?php

declare(strict_types=1);

namespace App\Http\Resources\Configuration;

use App\Domain\Configuration\Models\SmsTemplate;
use App\Http\Resources\ApiResource;

/**
 * @mixin SmsTemplate
 */
final class SmsTemplateResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var SmsTemplate $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'name' => $this->name,
            'trigger' => $this->trigger,
            'content' => $this->content,
            'language' => $this->language,
            'status' => $this->status,
            'variables' => $this->variables,
            'conditions' => $this->conditions,
            'is_default' => $this->is_default,
            'settings' => $this->settings,
            'chunk_count' => $this->getChunkCount(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
