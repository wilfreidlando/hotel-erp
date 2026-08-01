<?php

declare(strict_types=1);

namespace App\Listeners\Configuration;

use App\Domain\Configuration\Events\ConfigurationChanged;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T13:
 *   Invalidates the per-tenant configuration cache when any
 *   configuration entity is created/updated/deleted. Keys are
 *   tagged by tenant (establishment) and entity type so a single
 *   patch only flushes what is affected.
 *
 * Tag schema: `config:{entityType}:{establishmentId}`. The
 * TaxResolver and other consumers are expected to remember their
 * reads with these tags.
 */
final class InvalidateConfigurationCacheListener implements ShouldQueue
{
    public function __construct(
        private readonly CacheRepository $cache,
    ) {}

    public function handle(ConfigurationChanged $event): void
    {
        $tag = sprintf('config:%s:%s', $event->entityType, $event->establishmentId);

        try {
            if (method_exists($this->cache, 'tags')) {
                $this->cache->tags($tag)->flush();
            } else {
                // Fallback for cache stores without tag support.
                Log::warning('Cache store does not support tags — skipping selective invalidation', [
                    'tag' => $tag,
                ]);
            }
        } catch (\Throwable $e) {
            // Don't break the write flow if cache is unreachable.
            Log::error('Configuration cache invalidation failed', [
                'tag' => $tag,
                'error' => $e->getMessage(),
            ]);
            report($e);
        }
    }
}