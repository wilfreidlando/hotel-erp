<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Configuration\Models\NoShowPolicy;
use App\Domain\Establishment\Support\NightHoursResolver;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Reservation\Actions\MarkNoShowAction;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Chantier 30 — M9, `NoShowPolicy.qualification_delay_hours`.
 *
 * Jusqu'ici ce champ existait en configuration sans jamais être lu :
 * la requalification en no-show était toujours un geste manuel de la
 * réception. Cette commande, planifiée (cf. `routes/console.php`),
 * requalifie automatiquement toute réservation CONFIRMED/GUARANTEED
 * dont l'heure d'arrivée prévue (date d'arrivée + heure de check-in
 * de l'établissement) plus le délai de la politique est dépassée.
 *
 * Une réservation déjà CHECKED_IN n'est jamais concernée — le client
 * est arrivé, ce n'est plus un no-show automatisable, une éventuelle
 * requalification tardive reste un geste manuel et volontaire.
 *
 * Aucune action si l'établissement n'a pas de `NoShowPolicy` active,
 * ou si `qualification_delay_hours` est à 0 (pas de requalification
 * automatique voulue — reste manuel par choix).
 */
final class RequalifyOverdueNoShowsCommand extends \Illuminate\Console\Command
{
    protected $signature = 'reservations:requalify-overdue-no-shows
        {--dry-run : Liste les réservations qui seraient requalifiées sans les toucher}
        {--now= : Override l\'instant courant (format YYYY-MM-DD HH:MM), utile en test}';

    protected $description = 'Requalifie automatiquement en no-show les réservations dont le délai configuré est dépassé.';

    public function handle(MarkNoShowAction $markNoShow, NightHoursResolver $nightHours): int
    {
        $now = $this->option('now')
            ? Carbon::parse($this->option('now'))
            : Carbon::now();

        $policies = NoShowPolicy::query()
            ->where('is_active', true)
            ->where('qualification_delay_hours', '>', 0)
            ->get()
            ->keyBy('establishment_id');

        if ($policies->isEmpty()) {
            $this->info('Aucun établissement avec une politique de no-show active à délai positif.');
            return self::SUCCESS;
        }

        $candidates = Reservation::query()
            ->whereIn('establishment_id', $policies->keys())
            ->whereIn('status', [ReservationStatus::CONFIRMED->value, ReservationStatus::GUARANTEED->value])
            ->whereDate('check_in_date', '<=', $now->toDateString())
            ->get();

        $toRequalify = [];
        foreach ($candidates as $reservation) {
            $policy = $policies->get($reservation->establishment_id);
            if ($policy === null) {
                continue;
            }

            $hours = $nightHours->resolve($reservation->establishment_id);
            $expectedArrival = Carbon::parse($reservation->check_in_date->toDateString().' '.$hours['check_in_time']);
            $deadline = $expectedArrival->copy()->addHours($policy->qualification_delay_hours);

            if ($now->greaterThanOrEqualTo($deadline)) {
                $toRequalify[] = $reservation;
            }
        }

        if ($this->option('dry-run')) {
            $this->table(
                ['ID', 'Établissement', 'Arrivée prévue', 'Statut'],
                array_map(fn (Reservation $r) => [
                    $r->id,
                    $r->establishment_id,
                    $r->check_in_date->toDateString(),
                    $r->status->value,
                ], $toRequalify),
            );
            return self::SUCCESS;
        }

        $count = 0;
        foreach ($toRequalify as $reservation) {
            $actorId = $this->resolveSystemActorId($reservation->establishment_id);
            if ($actorId === null) {
                Log::warning('Requalification no-show automatique ignorée : aucun utilisateur actif sur l\'établissement pour porter l\'action.', [
                    'reservation_id' => $reservation->id,
                    'establishment_id' => $reservation->establishment_id,
                ]);
                continue;
            }

            $markNoShow->execute(
                $reservation,
                actorId: $actorId,
                reason: 'Requalification automatique — délai de la politique de no-show dépassé',
            );
            $count++;
        }

        $this->info(sprintf('%d réservation(s) requalifiée(s) en no-show.', $count));
        return self::SUCCESS;
    }

    /**
     * `Reservation.cancelled_by_user_id` et `folio_charges.posted_by_user_id`
     * (posté en cascade par `MarkNoShowAction`) sont des colonnes `uuid`,
     * la seconde avec contrainte FK vers `users` — aucun littéral type
     * "system:..." ne passe (vérifié : Postgres rejette un uuid mal
     * formé avant même la contrainte FK). Faute d'un compte système
     * dédié dans ce dépôt, l'action automatique est attribuée à un
     * administrateur d'établissement actif (rôle `director` en
     * priorité, sinon tout rôle actif) — traçable, réel, jamais un
     * artefact technique inventé.
     */
    private function resolveSystemActorId(string $establishmentId): ?string
    {
        $directorRoleId = Role::query()->where('slug', 'director')->value('id');

        if ($directorRoleId !== null) {
            $userId = UserRole::query()
                ->where('establishment_id', $establishmentId)
                ->where('role_id', $directorRoleId)
                ->whereNull('revoked_at')
                ->value('user_id');

            if ($userId !== null) {
                return $userId;
            }
        }

        return UserRole::query()
            ->where('establishment_id', $establishmentId)
            ->whereNull('revoked_at')
            ->value('user_id');
    }
}
