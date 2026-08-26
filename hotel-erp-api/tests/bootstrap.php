<?php

declare(strict_types=1);

/**
 * Chantier 30 (25 août 2026) — trouvé en essayant de prouver
 * `ShortenStayAction` par un vrai test Pest : la suite de tests
 * s'exécutait contre la base de **développement** (`hotel_erp`), pas
 * `hotel_erp_test`, malgré `phpunit.xml` déclarant explicitement
 * cette dernière. Chaque lancement de `RefreshDatabase` reconstruisait
 * donc le schéma de la base partagée par les développeurs — perte de
 * données silencieuse à chaque run.
 *
 * Cause : `DB_DATABASE=hotel_erp` (et `APP_ENV=local`) sont des
 * variables d'environnement **réelles** du conteneur Docker. Le
 * mécanisme `<env name="..." force="true">` de PHPUnit 11 force bien
 * `putenv()`/`$_ENV`, mais **pas** `$_SERVER` — et la résolution
 * `env()` de Laravel, ici, lit `$_SERVER` en priorité. Le `force`
 * XML était donc silencieusement sans effet sur `$_SERVER`.
 *
 * Ce bootstrap s'exécute avant l'autoload Composer (avant tout
 * chargement de Laravel) et pose directement `$_SERVER` — le seul
 * point que `force="true"` ne couvrait pas.
 */
foreach ([
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'pgsql',
    'DB_HOST' => 'hotel-erp-local-postgres',
    'DB_PORT' => '5432',
    'DB_DATABASE' => 'hotel_erp_test',
    'DB_USERNAME' => 'app_user',
    'DB_PASSWORD' => 'dev_app_user',
] as $key => $value) {
    $_SERVER[$key] = $value;
    $_ENV[$key] = $value;
    putenv("{$key}={$value}");
}

require __DIR__.'/../vendor/autoload.php';
