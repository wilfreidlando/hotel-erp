<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;

use App\Domain\Establishment\Actions\Inputs\CreateEstablishmentInput;
use App\Domain\Establishment\Events\EstablishmentIncomplete;
use App\Domain\Establishment\Models\Establishment;

use function Pest\Laravel\actingAs;

/**
 * Chantier 16 — Outillage M1 (M1-12 : devise + taxes obligatoires
 * avant l'activation, signalées à la création par
 * `EstablishmentIncomplete`). Référence ADR-0043 §3.1.
 */

it('emits EstablishmentIncomplete when an establishment is created without currency', function (): void {
    Event::fake([EstablishmentIncomplete::class]);

    $user = actingAs('admin');

    $action = app(\App\Domain\Establishment\Actions\CreateEstablishmentAction::class);

    $input = new \App\Domain\Establishment\Actions\Inputs\CreateEstablishmentInput(
        group_id: 'grp-1',
        brand_id: null,
        name: 'Hôtel test',
        legal_name: null,
        tax_id: 'TAX-123',
        country_code: 'CM',
        timezone: 'Africa/Douala',
        currency: null,
        star_rating: null,
        category: null,
        address: null,
        coordinates: null,
        check_in_time: '14:00',
        check_out_time: '11:00',
        settings: null,
        actor_id: $user->id,
    );

    $establishment = $action->execute($input);

    expect($establishment->status)->toBe(Establishment::STATUS_DRAFT);

    Event::assertDispatched(
        EstablishmentIncomplete::class,
        fn (EstablishmentIncomplete $event): bool => in_array('currency', $event->missingRequirements, true),
    );
});

it('emits EstablishmentIncomplete when an establishment is created without tax_id', function (): void {
    Event::fake([EstablishmentIncomplete::class]);

    $user = actingAs('admin');

    $action = app(\App\Domain\Establishment\Actions\CreateEstablishmentAction::class);

    $input = new \App\Domain\Establishment\Actions\Inputs\CreateEstablishmentInput(
        group_id: 'grp-2',
        brand_id: null,
        name: 'Hôtel test 2',
        legal_name: null,
        tax_id: null,
        country_code: 'CM',
        timezone: 'Africa/Douala',
        currency: 'XAF',
        star_rating: null,
        category: null,
        address: null,
        coordinates: null,
        check_in_time: '14:00',
        check_out_time: '11:00',
        settings: null,
        actor_id: $user->id,
    );

    $establishment = $action->execute($input);

    expect($establishment->status)->toBe(Establishment::STATUS_ACTIVE);

    Event::assertDispatched(
        EstablishmentIncomplete::class,
        fn (EstablishmentIncomplete $event): bool => in_array('tax_id', $event->missingRequirements, true),
    );
});

it('does not emit EstablishmentIncomplete when currency and tax_id are provided', function (): void {
    Event::fake([EstablishmentIncomplete::class]);

    $user = actingAs('admin');

    $action = app(\App\Domain\Establishment\Actions\CreateEstablishmentAction::class);

    $input = new \App\Domain\Establishment\Actions\Inputs\CreateEstablishmentInput(
        group_id: 'grp-3',
        brand_id: null,
        name: 'Hôtel test 3',
        legal_name: null,
        tax_id: 'TAX-999',
        country_code: 'CM',
        timezone: 'Africa/Douala',
        currency: 'XAF',
        star_rating: 4,
        category: null,
        address: null,
        coordinates: null,
        check_in_time: '14:00',
        check_out_time: '11:00',
        settings: null,
        actor_id: $user->id,
    );

    $action->execute($input);

    Event::assertNotDispatched(EstablishmentIncomplete::class);
});
