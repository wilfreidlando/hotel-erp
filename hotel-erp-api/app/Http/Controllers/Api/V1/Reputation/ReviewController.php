<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Reputation;

use App\Domain\Reputation\Enums\ReviewSource;
use App\Domain\Reputation\Models\Review;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * M27 — Réputation controller.
 *
 *   GET /reviews?source=...&from=...&to=...
 *   GET /reviews/aggregate  (avg score per source + 12mo sparkline data)
 *   POST /reviews/{id}/respond  (manager's public reply)
 *   POST /reviews (record a single review — used by the NPS auto-email
 *                  cron and by the OTA webhook handler).
 */
final class ReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $reviews = Review::query()
            ->when($request->query('source'), fn ($q, $s) => $q->where('source', $s))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('posted_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('posted_at', '<=', $d))
            ->when(
                $request->query('min_score'),
                fn ($q, $s) => $q->where('score', '>=', (int) $s),
            )
            ->orderByDesc('posted_at')
            ->get();
        return ReviewResource::collection($reviews)->response();
    }

    public function aggregate(Request $request): JsonResponse
    {
        // Vol.1 §Module 27 — average score per source + month-over-month.
        $rows = Review::query()
            ->selectRaw('source, AVG(score) AS avg_score, COUNT(*) AS n')
            ->groupBy('source')
            ->get();

        // 12-month rolling average.
        $trend = Review::query()
            ->selectRaw("DATE_TRUNC('month', posted_at) AS month, AVG(score) AS avg_score")
            ->where('posted_at', '>=', now()->subMonths(12))
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return response()->json(['data' => [
            'by_source' => $rows,
            'trend_12mo' => $trend,
            'nps' => $this->computeNps(),
        ]]);
    }

    public function respond(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'response_text' => ['required', 'string', 'max:2048'],
        ]);

        $review = Review::findOrFail($id);
        $review->update([
            'response_text' => $validated['response_text'],
            'responded_at' => now(),
            'responded_by_user_id' => (string) $request->user()?->getAuthIdentifier(),
        ]);

        return (new ReviewResource($review->fresh()))->response();
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'establishment_id' => ['required', 'uuid'],
            'guest_id' => ['required', 'uuid'],
            'reservation_id' => ['nullable', 'uuid'],
            'source' => ['required', 'string'],
            'language' => ['nullable', 'string', 'max:8'],
            'score' => ['required', 'integer', 'between:1,10'],
            'comment' => ['nullable', 'string'],
            'posted_at' => ['nullable', 'date'],
            'external_id' => ['nullable', 'string', 'max:128'],
        ]);

        $review = Review::firstOrCreate(
            [
                'source' => $validated['source'],
                'external_id' => $validated['external_id'] ?? null,
            ],
            $validated + [
                'posted_at' => $validated['posted_at'] ?? now(),
            ],
        );

        return (new ReviewResource($review->fresh()))->response();
    }

    /**
     * Net Promoter Score (NPS) = %promoters - %detractors.
     * Promoters = 9-10, Passives = 7-8, Detractors = 0-6.
     * Computed over the last 90 days to give a meaningful baseline.
     */
    private function computeNps(): array
    {
        $reviews = Review::query()
            ->where('posted_at', '>=', now()->subDays(90))
            ->selectRaw('score, COUNT(*) AS n')
            ->groupBy('score')
            ->get();

        if ($reviews->isEmpty()) {
            return ['score' => null, 'sample' => 0];
        }

        $total = $reviews->sum('n');
        $promoters = $reviews->where('score', '>=', 9)->sum('n');
        $detractors = $reviews->where('score', '<=', 6)->sum('n');

        $nps = $total > 0 ? (int) round((($promoters - $detractors) / $total) * 100) : 0;

        return [
            'score' => $nps,
            'sample' => $total,
            'promoters' => $promoters,
            'detractors' => $detractors,
        ];
    }
}