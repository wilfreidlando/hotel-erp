<?php

declare(strict_types=1);

namespace App\Http\Resources\Configuration;

use App\Domain\Configuration\Models\EmailTemplate;
use App\Http\Resources\ApiResource;

/**
 * @mixin EmailTemplate
 */
final class EmailTemplateResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var EmailTemplate $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'name' => $this->name,
            'trigger' => $this->trigger,
            'subject' => $this->subject,
            'body_text' => $this->body_text,
            'body_html' => $this->body_html,
            'language' => $this->language,
            'from_name' => $this->from_name,
            'from_address' => $this->from_address,
            'reply_to' => $this->reply_to,
            'status' => $this->status,
            'variables' => $this->variables,
            'conditions' => $this->conditions,
            'is_default' => $this->is_default,
            'settings' => $this->settings,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
