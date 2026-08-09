<?php

declare(strict_types=1);

namespace App\Support\Tenancy\Contracts;

/**
 * Holds the current group context for the request lifecycle.
 *
 * Symmetric counterpart to {@see TenancyContext}: where
 * TenancyContext tracks the *establishment* the request acts on,
 * GroupContext tracks the *group* the request acts on. Both are
 * populated by the HTTP middleware stack at the start of every
 * authenticated request.
 *
 * The BelongsToGroup trait reads from this context on every query;
 * the PostgreSQL RLS policy reads the same value via
 * current_setting('app.current_group_id').
 *
 * ADR-0033 — §2.1 (contexte thread-local) et §2.2 (GroupScope).
 */
interface GroupContext
{
    /**
     * The group ID this request is bound to, or null if the request
     * is a platform-level admin call (no group scope).
     */
    public function currentGroupId(): ?string;

    /**
     * Set the current group context. Called by EnsureGroupContext
     * middleware.
     */
    public function set(?string $groupId): void;

    /**
     * Reset the context (between async jobs / console commands).
     */
    public function reset(): void;
}
