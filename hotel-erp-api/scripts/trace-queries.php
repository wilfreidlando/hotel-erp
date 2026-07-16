<?php
/**
 * Patch the ScopeToCurrentEstablishment middleware to log the resolved
 * establishment_id. Run: docker exec hotel-erp-api php scripts/patch-debug.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Enable query log at GLOBAL scope so it captures all queries during the request
\DB::listen(function ($query) {
    // Print any query that mentions the suspect tables
    if (preg_match('/(user_roles|room_categories|reservations)\b/i', $query->sql)) {
        file_put_contents('/tmp/query-trace.log',
            "[" . date('H:i:s') . "] " . $query->sql . "\n  bindings: " . json_encode($query->bindings) . "\n",
            FILE_APPEND
        );
    }
});

echo "Query listener registered. Now call /users/me.\n";

// Spoof the HTTP request — make a real curl call.
$estabId = '019f687e-1eda-719b-985a-1279c65ac4c3';
$token = \App\Domain\Identity\Models\User::where('email', 'admin@hotel-erp.local')
    ->first()
    ->createToken('trace-' . time())
    ->plainTextToken;
echo "Token: " . substr($token, 0, 12) . "...\n";

// Clear trace log
file_put_contents('/tmp/query-trace.log', '');

$ch = curl_init('http://localhost:8000/api/v1/users/me');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        "Accept: application/json",
        "Authorization: Bearer $token",
        "X-Establishment-Id: $estabId",
    ],
    CURLOPT_TIMEOUT => 5,
]);
$body = curl_exec($ch);
$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "Status: $code\n";

echo "\n=== Queries that touched user_roles / room_categories / reservations ===\n";
echo file_get_contents('/tmp/query-trace.log') ?: "(none captured — the listener needs to run in the FPM process)\n";
