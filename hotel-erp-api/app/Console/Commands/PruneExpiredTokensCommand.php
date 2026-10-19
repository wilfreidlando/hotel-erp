<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * D-086 — Purge les Sanctum tokens expirés (`expires_at < now()`)
 * et les `user_sessions` orphelines correspondantes.
 *
 * Pourquoi cette commande existe :
 *
 *   - Avant D-086, `config/sanctum.php` avait `expiration => null`,
 *     donc `expires_at` n'était jamais posé. Les tokens vivaient
 *     pour toujours s'ils n'étaient pas révoqués manuellement.
 *     La commande Sanctum standard `sanctum:prune-expired`
 *     (`vendor/laravel/sanctum/src/Console/Commands/PruneExpired.php`)
 *     ne trouve rien à supprimer.
 *
 *   - Cette commande fait un travail équivalent sur Sanctum +
 *     `user_sessions` : elle supprime en une transaction les tokens
 *     et leurs sessions rattachées, pour éviter les orphelins.
 *
 *   - Idempotente : relancer immédiatement ne fait rien si rien
 *     n'a expiré. Planifiée chaque nuit à 02:30 (cf.
 *     `routes/console.php`).
 *
 *   - Sécurité : un token expiré est déjà refusé par Sanctum
 *     (`vendor/laravel/sanctum/src/Guard.php:129` vérifie
 *     `expires_at->isPast()`), donc cette commande est purement
 *     cosmétique du point de vue de l'API — mais elle évite
 *     l'accumulation de lignes mortes en base.
 */
final class PruneExpiredTokensCommand extends Command
{
    protected $signature = 'tokens:prune-expired {--hours=24}';

    protected $description = 'Supprime les Sanctum tokens expirés (par défaut > 24h) et leurs user_sessions orphelines.';

    public function handle(): int
    {
        $hours = (int) $this->option('hours');
        $cutoff = Carbon::now()->subHours($hours);

        $expiredTokenIds = DB::table('personal_access_tokens')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $cutoff)
            ->pluck('id');

        if ($expiredTokenIds->isEmpty()) {
            $this->info(sprintf(
                'Aucun token expiré depuis plus de %d h.',
                $hours,
            ));
            return self::SUCCESS;
        }

        $tokenCount = $expiredTokenIds->count();
        $sessionCount = DB::table('user_sessions')
            ->whereIn('token_id', $expiredTokenIds)
            ->count();

        DB::transaction(function () use ($expiredTokenIds): void {
            // Nettoyage en deux temps pour respecter la FK.
            DB::table('user_sessions')
                ->whereIn('token_id', $expiredTokenIds)
                ->update(['revoked_at' => Carbon::now(), 'revoked_reason' => 'token_expired_prune']);

            DB::table('personal_access_tokens')
                ->whereIn('id', $expiredTokenIds)
                ->delete();
        });

        $this->info(sprintf(
            'Prune effectué : %d token(s) Sanctum expiré(s) supprimé(s), %d session(s) marquée(s) révoquée(s) (cutoff : %s).',
            $tokenCount,
            $sessionCount,
            $cutoff->toIso8601String(),
        ));

        return self::SUCCESS;
    }
}
