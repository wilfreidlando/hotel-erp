<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Reputation\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Review
 */
final class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'guest_id' => $this->guest_id,
            'reservation_id' => $this->reservation_id,
            'source' => $this->source?->value ?? (string) $this->source,
            'language' => $this->language,
            'score' => $this->score,
            'is_promoter' => $this->isPromoter(),
            'is_passive' => $this->isPassive(),
            'is_detractor' => $this->isDetractor(),
            'comment' => $this->comment,
            'posted_at' => $this->posted_at?->toIso8601String(),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'response_text' => $this->response_text,
            'responded_by_user_id' => $this->responded_by_user_id,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}