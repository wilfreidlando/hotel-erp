<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Web Routes — never used for the business API
|--------------------------------------------------------------------------
| The ERP is API-first; the only web routes this app exposes are health
| probes and any future webhook receiver endpoints that don't belong in
| /api (e.g. payment gateway callbacks that can't carry an API key in
| the URL).
*/

Route::get('/', fn () => response()->json([
    'service' => 'hotel-erp-api',
    'docs' => 'See /api/v1/health for the live API.',
]));
