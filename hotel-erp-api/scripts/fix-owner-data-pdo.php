<?php
/**
 * Sprint 6B-1.3 — Owner data fix (raw PDO, manual SELECT-then-INSERT).
 *
 * WHY THIS VERSION EXISTS:
 *   The Laravel IdentitySeeder's seedOwner() has been silently
 *   failing (RLS bypass + nested transaction savepoints don't
 *   survive `migrate:fresh --seed`). Result: 0 groups, 0
 *   establishments, 0 user_establishment, 0 user_roles even
 *   though the seeder reports DONE.
 *
 *   This script bypasses the seeder entirely with raw PDO +
 *   autocommit ON. It does SELECT-then-INSERT (not
 *   ON CONFLICT) because the groups table has no unique
 *   constraint on the name column.
 *
 * Idempotent: re-running is safe.
 *
 * Run with:
 *   docker compose -f docker-compose.api.yml exec -T -w /var/www/html api \
 *     php scripts/fix-owner-data-pdo.php
 */

require __DIR__ . '/../vendor/autoload.php';

$pdo = new PDO(
    'pgsql:host=infra-postgres;port=5432;dbname=hotel_erp',
    'app_user',
    'app_user_password',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);

// RLS bypass for the session
$pdo->exec("SET app.bypass_rls = 'true'");

$now = date('Y-m-d H:i:s');
$uuid = fn() => (string) \Illuminate\Support\Str::uuid();

function upsert($pdo, string $table, array $cols, array $where, callable $exists): array {
    $existsSql = $exists($where);
    $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE {$existsSql} LIMIT 1");
    $stmt->execute(array_values($where));
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        return $row;
    }
    $placeholders = implode(',', array_fill(0, count($cols), '?'));
    $colList = implode(',', array_map(fn($c) => "\"{$c}\"", $cols));
    $stmt = $pdo->prepare("INSERT INTO {$table} ({$colList}) VALUES ({$placeholders}) RETURNING *");
    $stmt->execute(array_values($cols));
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// 1. Group
$group = upsert(
    $pdo, 'groups',
    [
        'id' => $uuid(),
        'name' => 'Sunrise Hospitality',
        'legal_name' => 'Sunrise Hospitality SAS',
        'country_code' => 'FR',
        'status' => 'active',
        'settings' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ],
    ['name' => 'Sunrise Hospitality'],
    fn($w) => 'name = ?',
);
echo "Group: {$group['id']} ({$group['name']})\n";
$groupId = $group['id'];

// 2. Establishment
$est = upsert(
    $pdo, 'establishments',
    [
        'id' => $uuid(),
        'group_id' => $groupId,
        'name' => 'Hôtel Sunrise Étoile',
        'country_code' => 'FR',
        'timezone' => 'Europe/Paris',
        'currency' => 'EUR',
        'star_rating' => 4,
        'category' => 'RESORT',
        'status' => 'active',
        'check_in_time' => '15:00:00',
        'check_out_time' => '11:00:00',
        'created_at' => $now,
        'updated_at' => $now,
    ],
    ['name' => 'Hôtel Sunrise Étoile', 'group_id' => $groupId],
    fn($w) => 'name = ? AND group_id = ?',
);
echo "Establishment: {$est['id']} ({$est['name']})\n";
$estId = $est['id'];

// 3. Owner user
$owner = upsert(
    $pdo, 'users',
    [
        'id' => $uuid(),
        'email' => 'owner@hotel-erp.local',
        'name' => 'Hélène Martin',
        'password' => password_hash('owner', PASSWORD_BCRYPT),
        'locale' => 'fr',
        'is_platform_admin' => false,
        'vendor_role' => null,
        'mfa_enabled' => false,
        'email_verified_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ],
    ['email' => 'owner@hotel-erp.local'],
    fn($w) => 'email = ?',
);
echo "Owner: {$owner['id']} ({$owner['email']})\n";
$ownerId = $owner['id'];

// 4. Reception user
$reception = upsert(
    $pdo, 'users',
    [
        'id' => $uuid(),
        'email' => 'reception@hotel-erp.local',
        'name' => 'Réceptionniste Demo',
        'password' => password_hash('reception', PASSWORD_BCRYPT),
        'locale' => 'fr',
        'is_platform_admin' => false,
        'vendor_role' => null,
        'mfa_enabled' => false,
        'email_verified_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ],
    ['email' => 'reception@hotel-erp.local'],
    fn($w) => 'email = ?',
);
echo "Reception: {$reception['id']} ({$reception['email']})\n";
$receptionId = $reception['id'];

// 5. user_establishment pivots
$pdo->prepare(
    'INSERT INTO user_establishment (user_id, establishment_id, role, department_id, active, joined_at, left_at, created_at, updated_at)
     VALUES (?, ?, ?, NULL, true, ?, NULL, ?, ?)'
)->execute([$ownerId, $estId, 'owner', $now, $now, $now]);
echo "owner user_establishment inserted\n";

$pdo->prepare(
    'INSERT INTO user_establishment (user_id, establishment_id, role, department_id, active, joined_at, left_at, created_at, updated_at)
     VALUES (?, ?, ?, NULL, true, ?, NULL, ?, ?)'
)->execute([$receptionId, $estId, 'receptionist', $now, $now, $now]);
echo "reception user_establishment inserted\n";

// 6. user_roles — get role ids
$groupAdminId = $pdo->query("SELECT id FROM roles WHERE slug = 'group_admin'")->fetchColumn();
$estAdminId = $pdo->query("SELECT id FROM roles WHERE slug = 'establishment_admin'")->fetchColumn();
$recepRoleId = $pdo->query("SELECT id FROM roles WHERE slug = 'receptionist'")->fetchColumn();

if (! $groupAdminId || ! $estAdminId || ! $recepRoleId) {
    echo "ERROR: roles missing (re-run migrate:fresh --seed first)\n";
    exit(1);
}

// Owner gets BOTH roles
foreach ([
    ['role_id' => $groupAdminId, 'who' => $ownerId, 'label' => 'group_admin'],
    ['role_id' => $estAdminId, 'who' => $ownerId, 'label' => 'establishment_admin'],
    ['role_id' => $recepRoleId, 'who' => $receptionId, 'label' => 'receptionist'],
] as $g) {
    // Check if the row already exists
    $exists = $pdo->prepare(
        'SELECT 1 FROM user_roles WHERE user_id = ? AND role_id = ? AND establishment_id = ?',
    );
    $exists->execute([$g['who'], $g['role_id'], $estId]);
    if (! $exists->fetchColumn()) {
        $pdo->prepare(
            'INSERT INTO user_roles (id, user_id, role_id, establishment_id, department_id, granted_by, granted_at, expires_at, revoked_at, revoked_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, NULL, NULL, ?, NULL, NULL, NULL, ?, ?)',
        )->execute([$uuid(), $g['who'], $g['role_id'], $estId, $now, $now, $now]);
        echo "user_role ({$g['label']}) inserted\n";
    } else {
        echo "user_role ({$g['label']}) already exists\n";
    }
}

echo "\n--- DONE ---\n";
echo "groups:                  " . $pdo->query("SELECT COUNT(*) FROM groups")->fetchColumn() . "\n";
echo "establishments:          " . $pdo->query("SELECT COUNT(*) FROM establishments")->fetchColumn() . "\n";
echo "user_establishment:      " . $pdo->query("SELECT COUNT(*) FROM user_establishment")->fetchColumn() . "\n";
echo "user_roles:              " . $pdo->query("SELECT COUNT(*) FROM user_roles")->fetchColumn() . "\n";
echo "plans:                   " . $pdo->query("SELECT COUNT(*) FROM plans")->fetchColumn() . "\n";
echo "users:                   " . $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() . "\n";
