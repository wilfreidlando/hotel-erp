<?php
require __DIR__ . '/vendor/autoload.php';

$classes = [
    'App\\Domain\\Identity\\Models\\Role',
    'App\\Domain\\Identity\\Models\\Permission',
    'App\\Domain\\Identity\\Models\\UserRole',
    'App\\Domain\\Identity\\Models\\UserInvitation',
    'App\\Domain\\Identity\\Models\\UserSession',
    'App\\Domain\\Identity\\Models\\User',
    'App\\Domain\\Identity\\Actions\\CreateUserAction',
    'App\\Domain\\Identity\\Actions\\UpdateUserAction',
    'App\\Domain\\Identity\\Actions\\DeleteUserAction',
    'App\\Domain\\Identity\\Actions\\AssignRoleAction',
    'App\\Domain\\Identity\\Actions\\RevokeRoleAction',
    'App\\Domain\\Identity\\Actions\\InviteUserAction',
    'App\\Domain\\Identity\\Actions\\AcceptInvitationAction',
    'App\\Domain\\Identity\\Actions\\LoginAction',
    'App\\Domain\\Identity\\Actions\\LogoutAction',
    'App\\Domain\\Identity\\Actions\\RefreshAuthTokenAction',
    'App\\Domain\\Identity\\Actions\\ChangePasswordAction',
    'App\\Domain\\Identity\\Actions\\RequestPasswordResetAction',
    'App\\Domain\\Identity\\Actions\\ResetPasswordAction',
    'App\\Domain\\Identity\\Actions\\RevokeSessionAction',
    'App\\Domain\\Identity\\Events\\UserCreated',
    'App\\Domain\\Identity\\Events\\UserUpdated',
    'App\\Domain\\Identity\\Events\\UserDeleted',
    'App\\Domain\\Identity\\Events\\UserInvited',
    'App\\Domain\\Identity\\Events\\UserInvitationAccepted',
    'App\\Domain\\Identity\\Events\\UserLoggedIn',
    'App\\Domain\\Identity\\Events\\UserLoggedOut',
    'App\\Domain\\Identity\\Events\\UserSessionRevoked',
    'App\\Domain\\Identity\\Events\\PasswordChanged',
    'App\\Domain\\Identity\\Events\\PasswordResetRequested',
    'App\\Domain\\Identity\\Events\\PasswordResetCompleted',
    'App\\Domain\\Identity\\Events\\RoleAssigned',
    'App\\Domain\\Identity\\Events\\RoleRevoked',
    'App\\Domain\\Identity\\Policies\\UserPolicy',
    'App\\Domain\\Identity\\Policies\\RolePolicy',
    'App\\Domain\\Identity\\Policies\\InvitationPolicy',
    'App\\Http\\Middleware\\CheckRole',
    'App\\Http\\Middleware\\CheckPermission',
    'App\\Http\\Resources\\Identity\\UserResource',
    'App\\Http\\Resources\\Identity\\RoleResource',
    'App\\Http\\Resources\\Identity\\PermissionResource',
    'App\\Http\\Resources\\Identity\\InvitationResource',
    'App\\Http\\Resources\\Identity\\SessionResource',
    'App\\Http\\Requests\\Api\\V1\\Identity\\LoginRequest',
    'App\\Http\\Requests\\Api\\V1\\Identity\\CreateUserRequest',
    'App\\Http\\Requests\\Api\\V1\\Identity\\UpdateUserRequest',
    'App\\Http\\Requests\\Api\\V1\\Identity\\InviteUserRequest',
    'App\\Http\\Requests\\Api\\V1\\Identity\\AcceptInvitationRequest',
    'App\\Http\\Requests\\Api\\V1\\Identity\\ChangePasswordRequest',
    'App\\Http\\Requests\\Api\\V1\\Identity\\RequestPasswordResetRequest',
    'App\\Http\\Requests\\Api\\V1\\Identity\\ResetPasswordRequest',
    'App\\Http\\Requests\\Api\\V1\\Identity\\AssignRoleRequest',
    'App\\Http\\Requests\\Api\\V1\\Identity\\RevokeRoleRequest',
    'Database\\Factories\\RoleFactory',
    'Database\\Factories\\PermissionFactory',
    'Database\\Factories\\UserRoleFactory',
    'Database\\Factories\\UserInvitationFactory',
    'Database\\Factories\\UserSessionFactory',
];

$ok = 0; $fail = 0;
foreach ($classes as $c) {
    $short = substr($c, strrpos($c, '\\') + 1);
    if (class_exists($c)) {
        echo "OK   $short" . PHP_EOL;
        $ok++;
    } else {
        echo "FAIL $short" . PHP_EOL;
        $fail++;
    }
}
echo PHP_EOL . "Total: $ok OK, $fail FAIL" . PHP_EOL;
