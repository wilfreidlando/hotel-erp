<?php
/**
 * End-to-end API smoke test.
 *
 * Boots the Laravel kernel, gets a Sanctum token, exercises the
 * Reservations lifecycle (login → availability → create → cancel).
 *
 * Run: docker exec hotel-erp-api php scripts/smoke-test-api.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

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
        return ['status' => 0, 'body' => null];
    }
    return [
        'status' => $status,
        'body' => json_decode($response, true),
        'raw' => $response,
    ];
}

// Pull the token and the establishment_id from the DB directly.
// In CLI we use Postgres superuser (DB_USERNAME = app_admin in dev)
// so we can read tenant data without going through the middleware.
// The HTTP requests run in php-fpm workers which have their own
// connections, so we don't worry about session-level leaks.
app()->instance('tenancy.disabled', true);
\DB::statement("SET app.bypass_rls = 'true'");

$establishment = \App\Domain\Establishment\Models\Establishment::first();
if ($establishment === null) {
    fwrite(STDERR, "No establishment found — run `php artisan migrate:fresh --seed` first.\n");
    exit(1);
}
$estabId = $establishment->id;

$token = \App\Domain\Identity\Models\User::where('email', 'admin@hotel-erp.local')
    ->first()
    ->createToken('smoke-test-' . time())
    ->plainTextToken;

echo "Established={$estabId}\n";
echo "Token=" . substr($token, 0, 12) . "...\n\n";

echo "=== 1. GET /users/me (auth + tenancy) ===\n";
$r = http('GET', "$base/users/me", null, $token, $estabId);
echo "  status={$r['status']}\n";
echo "  body=" . json_encode(array_intersect_key($r['body']['data'] ?? [], array_flip(['id', 'email', 'name']))) . "\n\n";

echo "=== 2. GET /reservations/availability ===\n";
$r = http(
    'GET',
    "$base/reservations/availability?" . http_build_query([
        'establishment_id' => $estabId,
        'check_in_date' => '2027-01-15',
        'check_out_date' => '2027-01-18',
        'adults' => 2,
    ]),
    null,
    $token,
    $estabId,
);
echo "  status={$r['status']}\n";
echo "  body=" . json_encode($r['body'], JSON_PRETTY_PRINT) . "\n\n";

echo "=== 3. POST /reservations ===\n";
$idemp = \Illuminate\Support\Str::uuid()->toString();
$r = http('POST', "$base/reservations", [
    'establishment_id' => $estabId,
    'reference' => 'TEST-' . substr($idemp, 0, 8),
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
echo "  status={$r['status']}\n";
echo "  body=" . json_encode($r['body'], JSON_PRETTY_PRINT) . "\n\n";

if ($r['status'] === 200 || $r['status'] === 201) {
    $reservationId = $r['body']['data']['id'];

    echo "=== 4. POST /reservations/{$reservationId}/cancel ===\n";
    $r = http('POST', "$base/reservations/{$reservationId}/cancel", [
        'reason' => 'smoke-test',
    ], $token, $estabId);
    echo "  status={$r['status']}\n";
    echo "  body=" . json_encode($r['body'], JSON_PRETTY_PRINT) . "\n\n";
}

echo "=== 5. GET /reservations (list) ===\n";
$r = http('GET', "$base/reservations?per_page=5", null, $token, $estabId);
echo "  status={$r['status']}\n";
echo "  count=" . count($r['body']['data'] ?? []) . "\n";
if (isset($r['body']['data'][0])) {
    echo "  first.reference=" . $r['body']['data'][0]['reference'] . "\n";
}

echo "\n=== DONE ===\n";

