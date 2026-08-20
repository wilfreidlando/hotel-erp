<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Subscription\Actions\RenewSubscriptionAction;
use App\Domain\Subscription\Models\Subscription;
use Illuminate\Console\Command;

/**
 * Chantier 15 (lot 6) — renouvelle chaque souscription dont la
 * période en cours est terminée, et génère sa facture SaaS (M7 :
 * « en fin de période, une facture d'abonnement SaaS est générée
 * automatiquement »).
 *
 * `RenewSubscriptionAction` existait déjà, complète et correcte
 * (report de période, application d'un changement de plan différé,
 * génération de facture) — mais n'était appelée **nulle part** :
 * code mort. Cette commande est le point d'entrée manquant.
 *
 * Résilience au cron (pas de dépendance à une exécution parfaitement
 * ponctuelle) : le filtre est `current_period_ends_at <= maintenant`,
 * pas une égalité sur la date du jour — un cron qui saute une
 * exécution rattrape tout à la suivante, sans facture manquée ni
 * double facture (`GenerateInvoiceAction` est idempotente par
 * période). Aucune autre partie du produit ne dépend d'une
 * exécution ponctuelle de cette commande : le statut d'accès d'une
 * souscription (actif/suspendu) est un champ à part, jamais déduit
 * de l'existence d'une facture.
 */
final class RenewDueSubscriptionsCommand extends Command
{
    protected $signature = 'subscriptions:renew-due
        {--dry-run : Liste les souscriptions qui seraient renouvelées sans les toucher}';

    protected $description = "Renouvelle les souscriptions dont la période est terminée et génère la facture SaaS correspondante.";

    public function handle(RenewSubscriptionAction $action): int
    {
        $query = Subscription::withoutGroupScope()
            ->whereIn('status', [Subscription::STATUS_TRIALING, Subscription::STATUS_ACTIVE])
            ->whereNotNull('current_period_ends_at')
            ->where('current_period_ends_at', '<=', now());

        if ($this->option('dry-run')) {
            $rows = $query->with('plan')->get(['id', 'group_id', 'plan_id', 'status', 'current_period_ends_at']);
            $this->table(
                ['ID', 'Groupe', 'Plan', 'Statut', 'Fin de période'],
                $rows->map(fn (Subscription $s) => [
                    $s->id,
                    $s->group_id,
                    $s->plan?->code,
                    $s->status,
                    $s->current_period_ends_at?->toDateTimeString(),
                ])->toArray(),
            );
            return self::SUCCESS;
        }

        $count = 0;
        $query->chunkById(100, function ($subscriptions) use ($action, &$count): void {
            foreach ($subscriptions as $subscription) {
                $action->execute($subscription);
                $count++;
            }
        }, 'id');

        $this->info(sprintf('%d souscription(s) renouvelée(s), facture(s) générée(s).', $count));
        return self::SUCCESS;
    }
}
