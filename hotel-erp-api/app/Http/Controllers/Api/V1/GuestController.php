<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reservation\Models\Reservation;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Module 24 — Guest profile (Vol.1 §Module 24).
 *
 * The full guest profile (CDP, preferences, blacklist, RGPD-aware
 * deletion) is not yet implemented. For the reservation workflow we
 * need ONE thing right now: a "have we seen this guest before?"
 * search keyed on email / phone / name — used during booking to dedupe
 * before opening a new profile.
 *
 * Source of truth for now is the reservations table itself: the
 * guest fields are denormalised on each row so we can search without
 * a separate `guests` table. When Module 24 lands, the controller
 * will switch to that table and the reservation `guest_id` FK will
 * be filled in.
 */
final class GuestController extends Controller
{
    /**
     * GET /api/v1/guests/search?q=...
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:200'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $needle = (string) $request->query('q');
        $limit = (int) $request->query('limit', 20);

        $rows = Reservation::query()
            ->select(
                'guest_id',
                'guest_full_name',
                'guest_email',
                'guest_phone',
                'guest_country_code',
                DB::raw('COUNT(*) as reservation_count'),
                DB::raw('MAX(check_in_date) as last_seen_at'),
            )
            ->where(function ($q) use ($needle): void {
                $q->where('guest_email', 'ILIKE', '%'.$needle.'%')
                    ->orWhere('guest_phone', 'ILIKE', '%'.$needle.'%')
                    ->orWhere('guest_full_name', 'ILIKE', '%'.$needle.'%');
            })
            ->groupBy('guest_id', 'guest_full_name', 'guest_email', 'guest_phone', 'guest_country_code')
            ->orderByDesc('last_seen_at')
            ->limit($limit)
            ->get();

        return response()->json([
            'data' => $rows,
            'meta' => [
                'count' => $rows->count(),
            ],
        ]);
    }
}
