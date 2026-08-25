<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions\Inputs;

use App\Support\Tenancy\Contracts\TenancyContext;

final readonly class CreateYieldRuleInput
{
    public function __construct(
        public string $establishment_id,
        public string $name,
        public string $condition_kind,
        public string $condition_threshold,
        public string $adjustment_kind,
        public string $adjustment_value,
        /** @var string[]|null */
        public array|null $room_category_ids = null,
        public int $priority = 100,
        public bool $is_active = true,
    ) {}

    /**
     * Chantier 28 — M8-É11 : cette fabrique référençait
     * `$data['establishment']` (une instance `Establishment`) que
     * `$request->validated()` ne fournit jamais — le seul appelant,
     * `YieldRuleController::create()`, passait directement
     * `$request->validated()`. `YieldRule::create()` n'avait donc
     * jamais pu être atteinte via l'API réelle. Corrigé en résolvant
     * l'établissement depuis le `TenancyContext`, jamais depuis
     * l'entrée cliente — même patron que `CreateRatePlanAction`
     * (`establishment_id` n'est plus un champ que le client peut
     * fournir : un `establishment_id` arbitraire dans le corps de la
     * requête aurait pu écrire une règle pour un autre établissement,
     * `BelongsToTenant::creating()` ne s'auto-remplit que si
     * l'attribut est absent).
     */
    public static function fromArray(array $data): self
    {
        $establishmentId = app(TenancyContext::class)->currentEstablishmentId();
        if ($establishmentId === null) {
            throw new \RuntimeException('CreateYieldRuleInput requires an active TenancyContext establishment_id.');
        }

        return new self(
            establishment_id: $establishmentId,
            name: (string) $data['name'],
            condition_kind: (string) $data['condition_kind'],
            condition_threshold: (string) $data['condition_threshold'],
            adjustment_kind: (string) $data['adjustment_kind'],
            adjustment_value: (string) $data['adjustment_value'],
            room_category_ids: $data['room_category_ids'] ?? null,
            priority: (int) ($data['priority'] ?? 100),
            is_active: (bool) ($data['is_active'] ?? true),
        );
    }
}
