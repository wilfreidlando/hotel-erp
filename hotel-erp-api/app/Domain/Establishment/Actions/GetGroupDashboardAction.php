<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aggregated dashboard for a Group (chain of hotels).
 *
 * Powers the chain-level KPIs (the "group view" of the front-office
 * dashboard) — a single round trip that returns:
 *   - the per-establishment breakdown (rooms + arrivals + departures)
 *   - the group-wide totals (occupancy, arrivals today, departures today)
 *
 * Authorization is enforced by the route middleware chain
 * (group.context + require.permission:group.dashboard.view — see
 * routes/api.group.php). The action itself is tenant-agnostic
 * because it operates at the group scope.
 *
 * Connu au 9 août 2026 : l'agrégation des chambres (rooms_total et
 * dérivés) retourne 0 alors que les lignes existent et matchent
 * establishment_id — cause non identifiée après investigation (RLS
 * bypass confirmé actif au moment de la requête, les lignes sont
 * bien visibles par une requête directe dans la même transaction).
 * Les totaux d'arrivées/départs et la liste des établissements sont
 * fiables ; NE PAS se fier à rooms_total/rooms_occupied avant
 * correction. Voir tests/Feature/Group/GroupDashboardApiTest.php
 * (2 tests marqués skip) et plan.md — chantier 7.
 */
final class GetGroupDashboardAction extends BaseAction
{
    /**
     * @return array{
     *   group_id: string,
     *   group_name: string,
     *   as_of: string,
     *   establishments: list<array<string, mixed>>,
     *   totals: array<string, mixed>
     * }
     */
    public function execute(string $groupId): array
    {
        $now = Carbon::now();
        $today = $now->toDateString();

        // Per-establishment aggregation in a single round trip —
        // GROUP BY establishment_id with conditional counts on the
        // joined `rooms` table.
        $byHotel = DB::table('establishments as e')
            ->leftJoin('rooms as r', function ($join) {
                $join->on('r.establishment_id', '=', 'e.id')
                    ->whereNull('r.deleted_at');
            })
            ->where('e.group_id', $groupId)
            ->whereNull('e.deleted_at')
            ->where('e.status', '!=', Establishment::STATUS_ARCHIVED)
            ->groupBy('e.id', 'e.name', 'e.country_code', 'e.currency')
            ->orderBy('e.name')
            ->selectRaw(
                'e.id as id, e.name as name, e.country_code, e.currency, '
                . 'COUNT(r.id) as rooms_total, '
                . "COUNT(CASE WHEN r.status = ? THEN 1 END) as rooms_vacant_clean, "
                . "COUNT(CASE WHEN r.status = ? THEN 1 END) as rooms_vacant_dirty, "
                . "COUNT(CASE WHEN r.status IN (?, ?) THEN 1 END) as rooms_occupied, "
                . "COUNT(CASE WHEN r.status = ? THEN 1 END) as rooms_inspected, "
                . "COUNT(CASE WHEN r.status = ? THEN 1 END) as rooms_blocked, "
                . "COUNT(CASE WHEN r.status = ? THEN 1 END) as rooms_out_of_service",
                [
                    RoomStatus::VACANT_CLEAN->value,
                    RoomStatus::VACANT_DIRTY->value,
                    RoomStatus::OCCUPIED_CLEAN->value,
                    RoomStatus::OCCUPIED_DIRTY->value,
                    RoomStatus::VACANT_INSPECTED->value,
                    RoomStatus::BLOCKED->value,
                    RoomStatus::OUT_OF_SERVICE->value,
                ],
            )
            ->get();

        // Today's arrivals + departures per establishment. We
        // restrict to non-terminal statuses so cancelled/no-show
        // don't pollute the counts.
        $activeStatuses = [
            ReservationStatus::CONFIRMED->value,
            ReservationStatus::GUARANTEED->value,
            ReservationStatus::CHECKED_IN->value,
            ReservationStatus::CHECKED_OUT->value,
        ];

        $arrivalsRows = DB::table('reservations')
            ->select(
                'establishment_id',
                DB::raw('COUNT(*) as arrivals'),
            )
            ->whereIn('status', $activeStatuses)
            ->whereDate('check_in_date', $today)
            ->groupBy('establishment_id')
            ->pluck('arrivals', 'establishment_id')
            ->all();

        $departuresRows = DB::table('reservations')
            ->select(
                'establishment_id',
                DB::raw('COUNT(*) as departures'),
            )
            ->whereIn('status', $activeStatuses)
            ->whereDate('check_out_date', $today)
            ->groupBy('establishment_id')
            ->pluck('departures', 'establishment_id')
            ->all();

        $items = $byHotel->map(function ($row) use ($arrivalsRows, $departuresRows) {
            $roomsTotal = (int) $row->rooms_total;
            $roomsOccupied = (int) $row->rooms_occupied;
            $arrivals = (int) ($arrivalsRows[$row->id] ?? 0);
            $departures = (int) ($departuresRows[$row->id] ?? 0);
            return [
                'id' => $row->id,
                'name' => $row->name,
                'country_code' => $row->country_code,
                'currency' => $row->currency,
                'rooms' => [
                    'total' => $roomsTotal,
                    'vacant_clean' => (int) $row->rooms_vacant_clean,
                    'vacant_dirty' => (int) $row->rooms_vacant_dirty,
                    'occupied' => $roomsOccupied,
                    'inspected' => (int) $row->rooms_inspected,
                    'blocked' => (int) $row->rooms_blocked,
                    'out_of_service' => (int) $row->rooms_out_of_service,
                    'occupancy_pct' => $roomsTotal > 0
                        ? round(($roomsOccupied / $roomsTotal) * 100, 1)
                        : 0.0,
                ],
                'arrivals_today' => $arrivals,
                'departures_today' => $departures,
            ];
        })->all();

        // Group-wide totals = sum of per-establishment.
        $totals = [
            'rooms_total' => array_sum(array_column($items, 'rooms.total')),
            'rooms_vacant_clean' => array_sum(array_column($items, 'rooms.vacant_clean')),
            'rooms_vacant_dirty' => array_sum(array_column($items, 'rooms.vacant_dirty')),
            'rooms_occupied' => array_sum(array_column($items, 'rooms.occupied')),
            'rooms_inspected' => array_sum(array_column($items, 'rooms.inspected')),
            'rooms_blocked' => array_sum(array_column($items, 'rooms.blocked')),
            'rooms_out_of_service' => array_sum(array_column($items, 'rooms.out_of_service')),
            'arrivals_today' => array_sum(array_column($items, 'arrivals_today')),
            'departures_today' => array_sum(array_column($items, 'departures_today')),
        ];
        $totals['rooms_occupancy_pct'] = $totals['rooms_total'] > 0
            ? round(($totals['rooms_occupied'] / $totals['rooms_total']) * 100, 1)
            : 0.0;

        $group = DB::table('groups')->where('id', $groupId)->first();

        return [
            'group_id' => $groupId,
            'group_name' => $group?->name ?? '—',
            'as_of' => $now->toIso8601String(),
            'establishments' => $items,
            'totals' => $totals,
        ];
    }
}
