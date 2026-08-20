<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Establishment\Actions\ReactivateEstablishmentAction;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Console\Command;

/**
 * Chantier 16 — Outillage M1 (M1-15 : réouverture automatique).
 *
 * Réouvre les établissements `STATUS_PAUSED` dont la date
 * `reopen_at` est atteinte. Planifiée quotidiennement (cf.
 * `routes/console.php` ou `bootstrap/app.php`). Conçue pour les
 * fermetures saisonnières — un hôtel qui ferme en basse saison
 * rouvre automatiquement à la date déclarée par l'opérateur.
 *
 * Aucune action sur les établissements `STATUS_ARCHIVED` — l'archivage
 * est une décision explicite, pas un état saisonnier.
 *
 * Référence : M1-15, ADR-0043 §3.1.
 */
final class ReactivatePausedEstablishmentsCommand extends Command
{
    protected $signature = 'establishments:reactivate-paused
        {--dry-run : Liste les établissements qui seraient réactivés sans les toucher}
        {--today= : Override la date courante (format YYYY-MM-DD), utile en test}';

    protected $description = 'Réouvre automatiquement les établissements en pause dont la date de réouverture est atteinte.';

    public function handle(ReactivateEstablishmentAction $action): int
    {
        $today = $this->option('today')
            ? \Carbon\Carbon::parse($this->option('today'))
            : today();

        $query = Establishment::query()
            ->where('status', Establishment::STATUS_PAUSED)
            ->whereNotNull('reopen_at')
            ->where('reopen_at', '<=', $today);

        if ($this->option('dry-run')) {
            $rows = $query->get(['id', 'name', 'reopen_at', 'paused_reason']);
            $this->table(
                ['ID', 'Nom', 'Réouverture prévue', 'Motif de pause'],
                $rows->map(fn ($e) => [
                    $e->id,
                    $e->name,
                    $e->reopen_at?->toDateString(),
                    \Illuminate\Support\Str::limit((string) $e->paused_reason, 60),
                ])->toArray(),
            );
            return self::SUCCESS;
        }

        $count = 0;
        $query->chunkById(100, function ($establishments) use ($action, &$count): void {
            foreach ($establishments as $establishment) {
                $action->execute($establishment);
                $count++;
            }
        }, 'id');

        $this->info(sprintf('%d établissement(s) réactivé(s).', $count));
        return self::SUCCESS;
    }
}
