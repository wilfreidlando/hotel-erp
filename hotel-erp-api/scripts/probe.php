<?php
/**
 * Headless HTTP probe — calls the running api container's endpoints
 * using curl with the same headers and prints what comes back. This
 * avoids bash / PowerShell escaping issues.
 *
 * Run: docker exec hotel-erp-api php scripts/probe.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// SQL superuser for CLI lookups
app()->instance('tenancy.disabled', true);
\DB::statement("SET app.bypass_rls = 'true'");

$establishment = \App\Domain\Establishment\Models\Establishment::first();
if (! $establishment) { fwrite(STDERR, "no establishment\n"); exit(1); }
$estabId = $establishment->id;

$token = \App\Domain\Identity\Models\User::where('email', 'admin@hotel-erp.local')
    ->first()
    ->createToken('probe-' . time())
    ->plainTextToken;

echo "Establishment: $estabId\n";
echo "Token: " . substr($token, 0, 12) . "...\n\n";

function curl_(string $method, string $url, ?string $token, ?string $estab, array $json = null): array
{
    $ch = curl_init($url);
    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    if ($token) $headers[] = "Authorization: Bearer $token";
    if ($estab) $headers[] = "X-Establishment-Id: $estab";
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_VERBOSE => true,
    ]);
    if ($json !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($json, JSON_THROW_ON_ERROR));
    }
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => $body];
}

echo "=== /users/me ===\n";
$r = curl_('GET', 'http://localhost:8000/api/v1/users/me', $token, $estabId);
echo "Status: " . $r['status'] . "\n";
echo "Body: " . substr($r['body'], 0, 500) . "\n\n";

echo "=== /reservations/availability ===\n";
$r = curl_('GET', 'http://localhost:8000/api/v1/reservations/availability?establishment_id=' . urlencode($estabId) . '&check_in_date=2027-01-15&check_out_date=2027-01-18&adults=2', $token, $estabId);
echo "Status: " . $r['status'] . "\n";
echo "Body: " . substr($r['body'], 0, 500) . "\n\n";

echo "=== /reservations ===\n";
$idemp = \Illuminate\Support\Str::uuid()->toString();
$r = curl_('POST', 'http://localhost:8000/api/v1/reservations', $token, $estabId, [
    'establishment_id' => $estabId,
    'reference' => 'PROBE-' . substr($idemp, 0, 8),
    'check_in_date' => '2027-01-15',
    'check_out_date' => '2027-01-18',
    'adults' => 2,
    'children' => 0,
    'guest_full_name' => 'Probe Doe',
    'guest_email' => 'probe@example.com',
    'guest_phone' => '+33612345678',
    'guest_locale' => 'fr-FR',
    'guest_country_code' => 'FR',
    'idempotency_key' => $idemp,
]);
echo "Status: " . $r['status'] . "\n";
echo "Body: " . substr($r['body'], 0, 800) . "\n\n";
