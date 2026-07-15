<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Str;

/**
 * Trivial feature test that hits the public health endpoint to prove
 * the HTTP stack is wired correctly end-to-end. This MUST stay green.
 */
it('exposes a public health endpoint', function (): void {
    $response = $this->getJson('/api/v1/health');

    $response->assertOk()
        ->assertJsonPath('data.status', 'ok')
        ->assertJsonPath('data.service', 'hotel-erp-api');

    expect($response->json('meta.request_id'))
        ->toBeString()
        ->not->toBeEmpty();
});

it('returns a request_id ULID on every response', function (): void {
    $response = $this->getJson('/api/v1/health');

    $requestId = $response->json('meta.request_id');

    expect(Str::isUlid($requestId))->toBeTrue();
});
