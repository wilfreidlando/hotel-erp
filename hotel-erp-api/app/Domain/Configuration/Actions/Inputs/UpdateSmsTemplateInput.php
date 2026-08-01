<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

final readonly class UpdateSmsTemplateInput
{
    public function __construct(
        public ?string $name = null,
        public ?string $trigger = null,
        public ?string $content = null,
        public ?string $language = null,
        public ?string $status = null,
        public ?array $variables = null,
        public ?array $conditions = null,
        public ?bool $is_default = null,
        public ?array $settings = null,
        public string $actor_id = '',
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            trigger: $data['trigger'] ?? null,
            content: $data['content'] ?? null,
            language: $data['language'] ?? null,
            status: $data['status'] ?? null,
            variables: $data['variables'] ?? null,
            conditions: $data['conditions'] ?? null,
            is_default: isset($data['is_default']) ? (bool) $data['is_default'] : null,
            settings: $data['settings'] ?? null,
            actor_id: $data['actor_id'] ?? '',
        );
    }
}
