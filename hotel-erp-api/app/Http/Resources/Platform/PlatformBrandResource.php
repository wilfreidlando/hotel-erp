<?php

declare(strict_types=1);

namespace App\Http\Resources\Platform;

use App\Http\Resources\ApiResource;

/**
 * SA-É6 — wire format for /api/v1/platform/brands. Vue plateforme,
 * lecture seule (aucune action de création/modification/suppression
 * n'est exposée sous /platform/*) : l'éditeur consulte, il ne gère
 * pas les enseignes d'un groupe (AGENTS.md — « le groupe fédère, il
 * ne possède pas », mais réciproquement l'éditeur n'exploite pas ce
 * qui appartient au groupe).
 */
final class PlatformBrandResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var \App\Domain\Establishment\Models\Brand $brand */
        $brand = $this->resource;

        return [
            'id' => $brand->id,
            'group_id' => $brand->group_id,
            'group_name' => $brand->group?->name,
            'name' => $brand->name,
            'code' => $brand->code,
            'description' => $brand->description,
            'charter' => $brand->charter,
            'status' => $brand->status,
            'is_active' => $brand->status === 'active',
            'establishment_count' => $this->when(isset($brand->establishments_count), $brand->establishments_count),
            'created_at' => $brand->created_at?->toIso8601String(),
            'updated_at' => $brand->updated_at?->toIso8601String(),
        ];
    }
}
