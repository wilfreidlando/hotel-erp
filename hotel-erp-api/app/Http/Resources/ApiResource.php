<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Standard JSON envelope for every API response, per Volume 3 §9.3.
 *
 *   {
 *     "data": { ...resource... },
 *     "meta": { "request_id": "..." }
 *   }
 *
 * Resources are never returned raw. Controllers always return a
 * Resource (or ResourceCollection), and this base class shapes the
 * envelope.
 */
class ApiResource extends JsonResource
{
    /**
     * The "data" wrapper that should be applied.
     */
    public static $wrap = 'data';

    /**
     * Create a new resource instance.
     */
    public function __construct(mixed $resource)
    {
        parent::__construct($resource);
    }

    /**
     * Transform the resource into an array.
     */
    public function toArray($request): array
    {
        return parent::toArray($request);
    }

    /**
     * Customize the outgoing response for the resource.
     */
    public function with($request): array
    {
        return [
            'meta' => [
                'request_id' => $request->headers->get('X-Request-Id'),
            ],
        ];
    }
}
