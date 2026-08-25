<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Bi;

use App\Domain\Bi\Actions\GenerateKpiSnapshotAction;
use App\Domain\Bi\Models\KpiSnapshot;
use App\Http\Controllers\Controller;
use App\Http\Resources\KpiSnapshotResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * M40 — BI dashboard controller.
 *
 *   GET  /bi/kpis?from=DATE&to=DATE&establishment_id=...
 *   POST /bi/kpis/run                  — generate today's snapshot ad-hoc
 *   GET  /bi/reports/revenue-breakdown  — predefined report (revenue
 *                                          per source — rooms vs F&B vs
 *                                          extras)
 */
final class BiController extends Controller
{
    public function __construct(
        private readonly GenerateKpiSnapshotAction $generateSnapshot,
    ) {}

    public function kpis(Request $request): JsonResponse
    {
        $estId = (string) $request->header('X-Establishment-Id', '');
        $kpis = KpiSnapshot::query()
            ->where('establishment_id', $estId)
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('snapshot_date', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('snapshot_date', '<=', $d))
            ->orderBy('snapshot_date')
            ->get();
        return KpiSnapshotResource::collection($kpis)->response();
    }

    public function runSnapshot(Request $request): JsonResponse
    {
        $estId = (string) $request->header('X-Establishment-Id', '');
        $created = $this->generateSnapshot->execute(
            establishmentId: $estId !== '' ? $estId : null,
            date: $request->query('date'),
        );
        return response()->json(['data' => $created]);
    }

    public function revenueBreakdown(Request $request): JsonResponse
    {
        $estId = (string) $request->header('X-Establishment-Id', '');
        $from = $request->query('from');
        $to = $request->query('to');
        $kpis = KpiSnapshot::query()
            ->where('establishment_id', $estId)
            ->when($from, fn ($q, $d) => $q->whereDate('snapshot_date', '>=', $d))
            ->when($to, fn ($q, $d) => $q->whereDate('snapshot_date', '<=', $d))
            ->get();

        // Aggregate across the period — simple sum (Vol.1 §Module 40
        // §"rapports prédéfinis" — revenue mix per source).
        return response()->json([
            'data' => [
                'period' => [
                    'from' => $from,
                    'to' => $to,
                    'days' => $kpis->count(),
                ],
                'totals' => [
                    'rooms_sold' => (int) $kpis->sum('rooms_sold'),
                    'total_revenue_cents' => (int) $kpis->sum('total_revenue_cents'),
                    'room_revenue_cents' => (int) $kpis->sum('room_revenue_cents'),
                    'fb_revenue_cents' => (int) $kpis->sum('fb_revenue_cents'),
                    'other_revenue_cents' => (int) $kpis->sum('other_revenue_cents'),
                    'check_ins' => (int) $kpis->sum('check_ins'),
                    'check_outs' => (int) $kpis->sum('check_outs'),
                ],
                'averages' => [
                    'occupancy_pct' => $kpis->count() > 0
                        ? round($kpis->avg('occupancy_pct') ?? 0, 2)
                        : 0,
                    // ADR-0005 : un montant ne se cast jamais en float —
                    // chaîne, comme `KpiSnapshotResource::adr_cents`.
                    'adr_cents' => $kpis->count() > 0
                        ? number_format((float) ($kpis->avg('adr_cents') ?? 0), 2, '.', '')
                        : '0.00',
                    'revpar_cents' => $kpis->count() > 0
                        ? number_format((float) ($kpis->avg('revpar_cents') ?? 0), 2, '.', '')
                        : '0.00',
                ],
            ],
        ]);
    }
}