<?php

declare(strict_types=1);

namespace App\Support\Tenancy\Contracts;

/**
 * Holds the current tenant context for the request lifecycle.
 *
 * The ScopeToCurrentEstablishment middleware sets this at the start
 * of every authenticated request. The BelongsToTenant trait reads
 * from it on every Eloquent query. The PostgreSQL RLS policy reads
 * the same value via current_setting('app.current_establishment_id').
 *
 * One source of truth, three enforcement layers.
 */
interface TenancyContext
{
    /**
     * The establishment ID this request is bound to, or null if the
     * request is a platform-level admin call.
     */
    public function currentEstablishmentId(): ?string;

    /**
     * The terminal ID that originated the request (for offline-sync
     * requests), or null for back-office requests.
     */
    public function currentTerminalId(): ?string;

    /**
     * The authenticated user (back-office) or null for terminal-only requests.
     */
    public function currentUserId(): ?string;

    /**
     * Set the current context. Called by the middleware.
     */
    public function set(?string $establishmentId, ?string $terminalId, ?string $userId): void;

    /**
     * Reset the context (between async jobs / console commands).
     */
    public function reset(): void;
}
