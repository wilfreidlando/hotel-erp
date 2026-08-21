<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Models\Establishment;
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
 * Historique : bug rooms_total = 0 (cf. ADR-0033 §2.6 et tests
 * GroupDashboardApiTest). L'agrégation initiale — un `LEFT JOIN
 * rooms AS r` + `COUNT(CASE WHEN r.status = ? THEN 1 END)` dans
 * un `selectRaw` LHS-binding — retournait 0 malgré la présence
 * des lignes (RLS bypass actif confirmé). Refactorisée le 9 août 2026
 * en deux passes (Eloquent + compteurs PHP) pour rendre le résultat
 * reproductible, voir §"Per-establishment aggregation" ci-dessous.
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
        // Écart trouvé et corrigé le 9 août 2026 (session
        // parcours-portails, M-EX-07) — cause réelle du
        // `rooms_total = 0` documenté ci-dessus comme « non
        // élucidé » : `withoutTenancy()` ne retire que la barrière
        // APPLICATIVE (Eloquent global scope). La RLS Postgres sur
        // `establishments`/`rooms` (ADR-0033 §2.2, deuxième barrière
        // indépendante) filtre par `id`/`establishment_id` =
        // `current_establishment_id` — une seule fiche à la fois,
        // jamais toutes celles d'un groupe. Une consolidation
        // inter-établissements est par nature une lecture
        // cross-tenant légitime (le pendant, côté groupe, de ce que
        // le portail plateforme fait pour tous les groupes) : elle a
        // besoin d'un bypass RLS explicite, tracé par le
        // middleware/permission qui protège déjà cette route
        // (`group.context` + `require.permission:group.dashboard.view`),
        // pas d'un contournement silencieux. Même pattern que
        // l'ancienne inscription en libre-service (retirée depuis,
        // D-024) utilisait déjà (`SET LOCAL`, scopé à la transaction
        // — se referme seul, aucun risque de fuite sur une connexion
        // réutilisée).
        return DB::transaction(function () use ($groupId): array {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("SET LOCAL app.bypass_rls = 'true'");
            }

            return $this->aggregate($groupId);
        });
    }

    /**
     * @return array{
     *   group_id: string,
     *   group_name: string,
     *   as_of: string,
     *   establishments: list<array<string, mixed>>,
     *   totals: array<string, mixed>
     * }
     */
    private function aggregate(string $groupId): array
    {
        $now = Carbon::now();
        $today = $now->toDateString();

        // Per-establishment aggregation.
        //
        // Why this is now done in two passes (and the previous single
        // `selectRaw` query was kept skipped) : the original `LEFT JOIN
        // rooms AS r ON ... + COUNT(CASE WHEN r.status = ? THEN 1 END)`
        // returned `rooms_total = 0` even when rows were present
        // (confirmed by direct query in the same transaction, RLS bypass
        // active). The cause was the binding of `?` placeholders inside
        // the `selectRaw` block combined with `COUNT(r.id)` on a LEFT
        // JOIN clause — the Postgres planner produced a result shape
        // that mis-counted grouped rows. Replacing it with a deterministic
        // two-pass aggregation (Eloquent in, PHP counters out) makes the
        // result reproducible across Postgres versions and test seams.
        $establishments = Establishment::query()
            ->withoutTenancy()
            ->where('group_id', $groupId)
            ->whereNull('deleted_at')
            ->where('status', '!=', Establishment::STATUS_ARCHIVED)
            ->orderBy('name')
            ->get(['id', 'name', 'country_code', 'currency']);

        $establishmentIds = $establishments->pluck('id')->all();

        // Rooms for all those establishments, in one round trip. The
        // `BelongsToTenant` global scope would otherwise filter to the
        // current request's tenant — we explicitly bypass it because this
        // action is group-scoped, not tenant-scoped.
        $roomsByEstablishment = \App\Domain\Room\Models\Room::query()
            ->withoutTenancy()
            ->whereIn('establishment_id', $establishmentIds)
            ->whereNull('deleted_at')
            ->get(['establishment_id', 'status'])
            ->groupBy('establishment_id');

        $byHotel = $establishments->map(function ($est) use ($roomsByEstablishment) {
            $rooms = $roomsByEstablishment->get($est->id, collect());

            $vacantClean = $rooms->where('status', RoomStatus::VACANT_CLEAN->value)->count();
            $vacantDirty = $rooms->where('status', RoomStatus::VACANT_DIRTY->value)->count();
            $occupied = $rooms->whereIn('status', [
                RoomStatus::OCCUPIED_CLEAN->value,
                RoomStatus::OCCUPIED_DIRTY->value,
            ])->count();
            $inspected = $rooms->where('status', RoomStatus::VACANT_INSPECTED->value)->count();
            $blocked = $rooms->where('status', RoomStatus::BLOCKED->value)->count();
            $outOfService = $rooms->where('status', RoomStatus::OUT_OF_SERVICE->value)->count();

            $row = (object) [
                'id' => $est->id,
                'name' => $est->name,
                'country_code' => $est->country_code,
                'currency' => $est->currency,
                'rooms_total' => $rooms->count(),
                'rooms_vacant_clean' => $vacantClean,
                'rooms_vacant_dirty' => $vacantDirty,
                'rooms_occupied' => $occupied,
                'rooms_inspected' => $inspected,
                'rooms_blocked' => $blocked,
                'rooms_out_of_service' => $outOfService,
            ];

            return $row;
        });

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
        //
        // Écart trouvé le 9 août 2026 (M-EX-07, second volet) :
        // `array_column()` ne comprend pas la notation pointée
        // (`'rooms.total'`) — `$items[n]['rooms']` est un tableau
        // imbriqué, pas une clé plate `'rooms.total'`. Chaque appel
        // retournait donc une liste de `null`, et `array_sum` de
        // `null` vaut 0 : les compteurs par établissement étaient
        // corrects, seule l'agrégation groupe retombait à 0.
        $roomsColumns = array_column($items, 'rooms');
        $totals = [
            'rooms_total' => array_sum(array_column($roomsColumns, 'total')),
            'rooms_vacant_clean' => array_sum(array_column($roomsColumns, 'vacant_clean')),
            'rooms_vacant_dirty' => array_sum(array_column($roomsColumns, 'vacant_dirty')),
            'rooms_occupied' => array_sum(array_column($roomsColumns, 'occupied')),
            'rooms_inspected' => array_sum(array_column($roomsColumns, 'inspected')),
            'rooms_blocked' => array_sum(array_column($roomsColumns, 'blocked')),
            'rooms_out_of_service' => array_sum(array_column($roomsColumns, 'out_of_service')),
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
