<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions\Inputs;

use Illuminate\Http\Request;

/**
 * Transport DTO for the editor's "update group identity" action.
 *
 * The platform editor can change **all five** identity fields — including
 * `status`, which is reserved to the editor (the portal groupe cannot
 * touch its own status — that is a commercial decision of the SaaS
 * vendor).
 */
final readonly class UpdatePlatformGroupInput
{
    public function __construct(
        public string $group_id,
        /** @var array{name?: string, legal_name?: string|null, tax_id?: string|null, country_code?: string|null, status?: string} */
        public array $changes,
        public string $actor_id,
    ) {}

    public static function fromRequest(Request $request, string $groupId): self
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:128'],
            'legal_name' => ['sometimes', 'nullable', 'string', 'max:128'],
            'tax_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'country_code' => ['sometimes', 'nullable', 'string', 'size:2'],
            'status' => ['sometimes', 'string', 'in:active,suspended,archived'],
        ]);

        return new self(
            group_id: $groupId,
            changes: $data,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
