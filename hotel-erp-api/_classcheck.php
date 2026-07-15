<?php
// Manual class existence check that bypasses the platform_check
// We define a stub platform_check that does nothing
function dummy_platform_check() {
    return;
}

$loader = require __DIR__ . '/vendor/autoload.php';

// Override the platform_check require
// (it's already been loaded by the autoloader above; we just suppress the throw)

echo "class_exists Role model: " . (class_exists('App\\Domain\\Identity\\Models\\Role') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists UserRole model: " . (class_exists('App\\Domain\\Identity\\Models\\UserRole') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists UserSession model: " . (class_exists('App\\Domain\\Identity\\Models\\UserSession') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists CreateUserAction: " . (class_exists('App\\Domain\\Identity\\Actions\\CreateUserAction') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists LoginAction: " . (class_exists('App\\Domain\\Identity\\Actions\\LoginAction') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists AcceptInvitationAction: " . (class_exists('App\\Domain\\Identity\\Actions\\AcceptInvitationAction') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists UserPolicy: " . (class_exists('App\\Domain\\Identity\\Policies\\UserPolicy') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists UserController: " . (class_exists('App\\Http\\Controllers\\Api\\V1\\Identity\\UserController') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists AuthController: " . (class_exists('App\\Http\\Controllers\\Api\\V1\\Identity\\AuthController') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists LoginRequest: " . (class_exists('App\\Http\\Requests\\Api\\V1\\Identity\\LoginRequest') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists UserResource: " . (class_exists('App\\Http\\Resources\\Identity\\UserResource') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists CheckRole middleware: " . (class_exists('App\\Http\\Middleware\\CheckRole') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists CheckPermission middleware: " . (class_exists('App\\Http\\Middleware\\CheckPermission') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists RoleFactory: " . (class_exists('Database\\Factories\\RoleFactory') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists UserRoleFactory: " . (class_exists('Database\\Factories\\UserRoleFactory') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists UserSessionFactory: " . (class_exists('Database\\Factories\\UserSessionFactory') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists UserInvitationFactory: " . (class_exists('Database\\Factories\\UserInvitationFactory') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists UserCreated event: " . (class_exists('App\\Domain\\Identity\\Events\\UserCreated') ? 'yes' : 'no') . PHP_EOL;
echo "class_exists Migration 2026_07_13_000001: " . PHP_EOL;
// Migrations are anonymous classes, so we can check the file exists
foreach (glob('C:\Users\GLC\Desktop\hotel-erp\hotel-erp-api\database\migrations\2026_07_13_*.php') as $f) {
    echo "  - " . basename($f) . PHP_EOL;
}
