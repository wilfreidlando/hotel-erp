<?php

declare(strict_types=1);

use function Pest\Laravel\actingAs;

/**
 * Chantier 16 — Outillage M1 — bug runtime `add-hotel`.
 *
 * L'endpoint `POST /group/establishments/add-hotel` n'était branché à
 * aucune route avant le 17 août 2026 — l'UI appelait un chemin mort.
 * Référence ADR-0043 §3.2.
 */

it('routes POST /group/establishments/add-hotel to EstablishmentController::addHotel', function (): void {
    $user = actingAs('group_admin');

    $response = $this->postJson('/api/v1/group/establishments/add-hotel', [
        'group_id' => 'grp-1',
        'name' => 'Hôtel test',
        'country_code' => 'CM',
        'currency' => 'XAF',
        'timezone' => 'Africa/Douala',
        'star_rating' => 4,
    ]);

    // On accepte 201 (succès) ou 422 (validation) — mais on ne veut
    // **jamais** un 404 « méthode non trouvée », qui était le bug
    // d'origine.
    expect($response->status())->not->toBe(404);
    expect($response->status())->not->toBe(405);
});
