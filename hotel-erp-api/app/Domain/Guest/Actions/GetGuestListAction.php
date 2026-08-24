<?php

declare(strict_types=1);

namespace App\Domain\Guest\Actions;

use App\Domain\Guest\Models\Guest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Retourne une liste paginée et filtrable des clients de
 * l'établissement courant (isolation par `BelongsToTenant` sur
 * `Guest`, M24-1).
 */
final class GetGuestListAction
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function execute(
        array $filters = [],
        int $perPage = 20,
    ): LengthAwarePaginator {
        $query = Guest::query()
            ->with('blacklists')
            ->orderBy('last_name')
            ->orderBy('first_name');

        if (! empty($filters['search'])) {
            $term = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($term): void {
                $q->where('first_name', 'ILIKE', $term)
                    ->orWhere('last_name', 'ILIKE', $term)
                    ->orWhere('email', 'ILIKE', $term)
                    ->orWhere('phone', 'ILIKE', $term);
            });
        }

        if (array_key_exists('blacklisted', $filters) && $filters['blacklisted'] !== null) {
            $blacklisted = filter_var($filters['blacklisted'], FILTER_VALIDATE_BOOLEAN);
            $activeBlacklist = function ($q): void {
                $q->whereNull('lifted_at');
            };
            $blacklisted
                ? $query->whereHas('blacklists', $activeBlacklist)
                : $query->whereDoesntHave('blacklists', $activeBlacklist);
        }

        if (array_key_exists('vip', $filters) && $filters['vip'] !== null) {
            $vip = filter_var($filters['vip'], FILTER_VALIDATE_BOOLEAN);
            $vip ? $query->whereNotNull('vip_status') : $query->whereNull('vip_status');
        }

        return $query->paginate(min($perPage, 100));
    }
}
