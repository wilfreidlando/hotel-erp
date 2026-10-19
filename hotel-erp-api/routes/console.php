<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Chantier 16 — M1-15 : réouverture automatique des établissements en
// pause dont `reopen_at <= today`. Lancée chaque nuit à 02:15 heure
// locale — un horaire creux qui minimise le risque de chevauchement
// avec la facturation ou les snapshots BI. Sans sortie console
// (`withoutOverlapping` pour éviter qu'une longue exécution ne se
// chevauche avec la suivante, `runInBackground` pour ne pas bloquer
// la boucle du scheduler).
Schedule::command('establishments:reactivate-paused')
    ->dailyAt('02:15')
    ->withoutOverlapping()
    ->runInBackground();

// Chantier 30 — M9, `NoShowPolicy.qualification_delay_hours`. Cadence
// horaire : assez réactif pour qu'une chambre non honorée libère sa
// pénalité et (si configuré) sa disponibilité dans l'heure suivant le
// délai, sans scanner en continu.
Schedule::command('reservations:requalify-overdue-no-shows')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground();

// ADR-0063 — une facture rattachée à un compte débiteur au-delà de
// son échéance devient une créance à relancer. Cadence quotidienne
// (une échéance se mesure en jours, pas en heures) — après la
// réouverture des établissements (02:15), avant l'audit BI (04:00).
Schedule::command('billing:flag-overdue-receivables')
    ->dailyAt('03:30')
    ->withoutOverlapping()
    ->runInBackground();

// M34.4 — péremption & rappels (M34 audit, lot "péremption et rappels").
// Scan quotidien : lots arrivant à péremption (J-30, J-15, J-7) et lots
// déjà périmés. Émet `StockLotExpiringSoon` / `StockLotExpired` qu'un
// listener dédié relaie vers l'email et le canal Reverb du portail.
// Lancée à 03:00, après la nuit d'audit (02:15) et avant l'audit BI (04:00).
Schedule::command('inventory:scan-expiry')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->runInBackground();

// D-086 — purge des tokens Sanctum expirés. Sanctum vérifie déjà
// l'expiration à chaque requête (vendor/laravel/sanctum/src/Guard.php:129),
// mais sans purge les tokens morts s'accumulent. Lancée à 04:00,
// après tous les autres scans quotidiens, pour ne pas perturber
// l'audit BI s'il a été déplacé à 03:30.
Schedule::command('tokens:prune-expired')
    ->dailyAt('04:00')
    ->withoutOverlapping()
    ->runInBackground();

