<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

final readonly class CreateSmsTemplateInput
{
    public function __construct(
        public string $establishment_id,
        public string $name,
        public string $trigger,
        public string $content,
        public string $language = 'en',
        public ?array $variables = null,
        public ?array $conditions = null,
        public bool $is_default = false,
        public ?array $settings = null,
        public string $actor_id = '',
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: $data['establishment_id']
                ?? throw new \InvalidArgumentException('establishment_id is required'),
            name: $data['name']
                ?? throw new \InvalidArgumentException('name is required'),
            trigger: $data['trigger']
                ?? throw new \InvalidArgumentException('trigger is required'),
            content: $data['content']
                ?? throw new \InvalidArgumentException('content is required'),
            language: $data['language'] ?? 'en',
            variables: $data['variables'] ?? null,
            conditions: $data['conditions'] ?? null,
            is_default: (bool) ($data['is_default'] ?? false),
            settings: $data['settings'] ?? null,
            actor_id: $data['actor_id'] ?? '',
        );
    }
}
