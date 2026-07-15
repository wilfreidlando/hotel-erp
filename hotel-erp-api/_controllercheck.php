<?php
require __DIR__ . '/vendor/autoload.php';

$controllers = [
    'App\\Http\\Controllers\\Api\\V1\\RoomController',
    'App\\Http\\Controllers\\Api\\V1\\Configuration\\ConfigurationController',
    'App\\Http\\Controllers\\Api\\V1\\Establishment\\EstablishmentController',
    'App\\Http\\Controllers\\Api\\V1\\Identity\\UserController',
    'App\\Http\\Controllers\\Api\\V1\\Identity\\AuthController',
    'App\\Http\\Controllers\\Api\\V1\\Identity\\RoleController',
    'App\\Http\\Controllers\\Api\\V1\\Identity\\InvitationController',
    'App\\Http\\Controllers\\Api\\V1\\Identity\\SessionController',
];

foreach ($controllers as $c) {
    $short = substr($c, strrpos($c, '\\') + 1);
    echo str_pad($short, 30) . " => " . (class_exists($c) ? 'OK' : 'FAIL') . PHP_EOL;
}
