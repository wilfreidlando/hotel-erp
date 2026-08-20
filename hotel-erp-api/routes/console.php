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

