<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions\Inputs;

use App\Domain\Establishment\Models\Group;
use App\Http\Requests\Api\V1\Establishment\CreateBrandRequest;

/**
 * Transport DTO for "create a new brand under a group".
 *
 * Le `group_id` n'est jamais pris tel quel dans le corps de la
 * requête : c'est le **contexte** qui fait autorité, exactement comme
 * `CreateEstablishmentInput::fromRequest()` (même fichier, dossier
 * `Inputs/`) — header `X-Group-Id` ou rattachement actif de
 * l'utilisateur. Le `group_id` du body n'est un repli que si ce
 * contexte n'a rien résolu (aucun appelant connu n'en dépend
 * aujourd'hui ; on garde la porte ouverte à un futur chemin Super
 * Admin qui gérerait plusieurs groupes).
 */
final readonly class CreateBrandInput
{
    public function __construct(
        public string $group_id,
        public string $name,
        public ?string $code,
        public ?string $description,
        public ?array $charter,
        public string $actor_id,
    ) {}

    /**
     * @throws GroupContextRequiredException
     * @throws GroupNotFoundException
     */
    public static function fromRequest(CreateBrandRequest $request): self
    {
        $data = $request->validated();

        $groupId = $request->header('X-Group-Id')
            ?? $request->user()?->groupContextId()
            ?? $data['group_id'] ?? null;

        if (! $groupId) {
            throw new GroupContextRequiredException('to create a brand');
        }

        // Vérifie l'existence avant de la transmettre à l'action — elle
        // peut ensuite faire confiance à son entrée.
        if (! Group::query()->withoutTenancy()->whereKey($groupId)->exists()) {
            throw new GroupNotFoundException($groupId);
        }

        return new self(
            group_id: $groupId,
            name: $data['name'],
            code: $data['code'] ?? null,
            description: $data['description'] ?? null,
            charter: $data['charter'] ?? null,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
