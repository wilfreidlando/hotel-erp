<?php

declare(strict_types=1);

namespace App\Domain\Support\Actions\Inputs;

use App\Domain\Support\Enums\SupportTicketCategory;
use App\Domain\Support\Enums\SupportTicketPriority;
use App\Http\Requests\Api\V1\Support\CreateSupportTicketRequest;

final readonly class CreateSupportTicketInput
{
    public function __construct(
        public string $group_id,
        public ?string $establishment_id,
        public string $created_by_user_id,
        public string $subject,
        public string $body,
        public SupportTicketCategory $category,
        public SupportTicketPriority $priority,
    ) {}

    public static function fromRequest(CreateSupportTicketRequest $request): self
    {
        $data = $request->validated();
        $user = $request->user();

        return new self(
            group_id: (string) ($data['group_id'] ?? $user?->establishments()
                ->wherePivot('active', true)
                ->value('group_id')),
            establishment_id: $data['establishment_id'] ?? null,
            created_by_user_id: (string) $user->getAuthIdentifier(),
            subject: trim((string) $data['subject']),
            body: trim((string) $data['body']),
            category: \App\Domain\Support\Enums\SupportTicketCategory::from((string) $data['category']),
            priority: \App\Domain\Support\Enums\SupportTicketPriority::from((string) ($data['priority'] ?? 'normal')),
        );
    }
}
