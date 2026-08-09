<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Support\Tenancy\Contracts\GroupContext;

/**
 * Default in-memory implementation of {@see GroupContext}.
 *
 * Singleton-bound by {@see \App\Providers\DomainServiceProvider::register()}
 * alongside {@see RequestTenancyContext}. Both live for the duration of
 * one request (or one console command / job invocation) and are reset
 * by their respective `reset()` methods.
 *
 * ADR-0033 §2.1.
 */
final class RequestGroupContext implements GroupContext
{
    private ?string $groupId = null;

    public function currentGroupId(): ?string
    {
        return $this->groupId;
    }

    public function set(?string $groupId): void
    {
        $this->groupId = $groupId;
    }

    public function reset(): void
    {
        $this->groupId = null;
    }
}
