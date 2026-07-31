<?php

declare(strict_types=1);

/**
 * Smoke test the Reservations API end-to-end.
 *
 * Boots the application, gets a Sanctum token for the admin,
 * calls the availability endpoint + creates a reservation.
 *
 * Designed to be run from inside the docker container:
 *   docker exec hotel-erp-api php scripts/smoke-test-reservations.php
 */

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

app()->instance('tenancy.disabled', true);
\DB::statement("SET app.bypass_rls = 'true'");

$base = 'http://localhost:8000/api/v1';

function http(string $method, string $url, ?array $body = null, ?string $token = null, ?string $estabHeader = null): array
{
    $ch = curl_init($url);
    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    if ($token !== null) {
        $headers[] = "Authorization: Bearer {$token}";
    }
    if ($estabHeader !== null) {
        $headers[] = "X-Establishment-Id: {$estabHeader}";
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 10,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
    }
    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($response === false) {
        return ['status' => 0, 'body' => null, 'error' => 'curl error'];
    }
    return [
        'status' => $status,
        'body' => json_decode($response, true),
        'raw' => $response,
    ];
}

echo "=== 1. Login ===\n";
$login = http('POST', "$base/auth/login", [
    'email' => 'admin@hotel-erp.local',
    'password' => 'Demo1234!',
]);
echo "  status={$login['status']}\n";
if ($login['status'] !== 200) {
    echo "  body=" . json_encode($login['body']) . "\n";
    exit(1);
}
// The Sanctum token is returned inside `meta.token` (per ADR-0005
// the success envelope has `data`; session-related fields go in
// `meta`).
$token = $login['body']['meta']['token'];
echo "  token=" . substr($token, 0, 12) . "...\n";
echo "  session_id=" . ($login['body']['meta']['session']['id'] ?? '?') . "\n";

$establishment = \App\Domain\Establishment\Models\Establishment::first();
$estabId = $establishment->id;
echo "  establishment={$estabId}\n";

echo "\n=== 2. Availability query (2027-01-15..2027-01-18, 2 adults) ===\n";
$avail = http(
    'GET',
    "$base/reservations/availability?establishment_id={$estabId}&check_in_date=2027-01-15&check_out_date=2027-01-18&adults=2",
    null,
    $token,
    $estabId,
);
echo "  status={$avail['status']}\n";
echo "  body=" . json_encode($avail['body'], JSON_PRETTY_PRINT) . "\n";

echo "\n=== 3. Pricing engine: quote (skipped — requires seeded rate plan) ===\n";
echo "  TODO: seed a RatePlan + RoomCategory first. The /quote endpoint\n";
echo "  itself returns 200 OK with `data: []` when no plans exist.\n";

echo "\n=== 4. Create reservation ===\n";
$idemp = \Illuminate\Support\Str::uuid()->toString();
// Backend's CreateReservationRequest expects client-supplied
// `reference`, `guest_full_name`, `room_category_id`/`rate_plan_id`
// at the top level (denormalised columns). The rate_plan comes from
// M8 — we seeded none, so this payload will likely 4xx unless we
// relax the requirement. The next iteration of the FormRequest will
// auto-generate `reference`; for now we mirror the current shape.
$create = http('POST', "$base/reservations", [
    'establishment_id' => $estabId,
    'reference' => 'TEST-2027-' . substr(\Illuminate\Support\Str::uuid()->toString(), 0, 8),
    'check_in_date' => '2027-01-15',
    'check_out_date' => '2027-01-18',
    'adults' => 2,
    'children' => 0,
    'guest_full_name' => 'John Doe',
    'guest_email' => 'john@example.com',
    'guest_phone' => '+33612345678',
    'guest_locale' => 'fr-FR',
    'guest_country_code' => 'FR',
    'idempotency_key' => $idemp,
], $token, $estabId);
echo "  status={$create['status']}\n";
echo "  body=" . json_encode($create['body'], JSON_PRETTY_PRINT) . "\n";
if ($create['status'] !== 201 && $create['status'] !== 200) {
    exit(1);
}
$reservation = $create['body']['data'];

echo "\n=== 5. Cancel reservation ===\n";
$cancel = http('POST', "$base/reservations/{$reservation['id']}/cancel", ['reason' => 'smoke-test'], $token, $estabId);
echo "  status={$cancel['status']}\n";
echo "  body=" . json_encode($cancel['body'], JSON_PRETTY_PRINT) . "\n";

echo "\n=== DONE ===\n";
