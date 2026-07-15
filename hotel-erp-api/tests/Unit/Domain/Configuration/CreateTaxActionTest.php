<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Configuration;

use App\Domain\Configuration\Actions\CreateTaxAction;
use App\Domain\Configuration\Actions\Inputs\CreateTaxInput;
use App\Domain\Configuration\Models\Tax;
use App\Domain\Establishment\Models\Establishment;
use Tests\TestCase;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function (): void {
    $this->establishment = Establishment::factory()->create();
});

describe('CreateTaxAction', function (): void {
    it('creates a tax with correct attributes', function (): void {
        $input = new CreateTaxInput(
            name: 'TVA 20%',
            code: 'VAT20',
            type: Tax::TYPE_VAT,
            rate: 0.2000,
            min_amount: null,
            max_amount: null,
            applies_to: 'total',
            is_inclusive: false,
            effective_from: null,
            effective_until: null,
            settings: null,
            establishment_id: $this->establishment->id,
            actor_id: 'test-actor',
        );

        $action = new CreateTaxAction();
        $tax = $action->execute($input);

        expect($tax)->toBeInstanceOf(Tax::class)
            ->and($tax->name)->toBe('TVA 20%')
            ->and($tax->code)->toBe('VAT20')
            ->and($tax->type)->toBe(Tax::TYPE_VAT)
            ->and($tax->rate)->toBe('0.2000')
            ->and($tax->establishment_id)->toBe($this->establishment->id)
            ->and($tax->status)->toBe(Tax::STATUS_ACTIVE);
    });

    it('throws when tax code is duplicated within establishment', function (): void {
        Tax::factory()->for($this->establishment)->create(['code' => 'DUPE']);

        $input = new CreateTaxInput(
            name: 'Tax 2',
            code: 'DUPE',
            type: Tax::TYPE_LOCAL,
            rate: 0.05,
            min_amount: null,
            max_amount: null,
            applies_to: 'room_rate',
            is_inclusive: false,
            effective_from: null,
            effective_until: null,
            settings: null,
            establishment_id: $this->establishment->id,
            actor_id: 'test-actor',
        );

        $action = new CreateTaxAction();

        expect(fn () => $action->execute($input))->toThrow(\Illuminate\Database\QueryException::class);
    });
});
