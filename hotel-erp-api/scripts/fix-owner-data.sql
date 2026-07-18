-- Sprint 6B-1.3 — Owner data fix (direct SQL, idempotent).
-- Run with:
--   cat .../fix-owner-data.sql | docker compose -f ... exec -T infra-postgres \
--     psql -U app_user -d hotel_erp

-- This script must run AFTER `migrate:fresh --seed` because it
-- relies on the roles + plans seeded by IdentitySeeder /
-- PlatformSeeder.

-- 1. Bypass RLS for the session
SET app.bypass_rls = 'true';

-- 2. Group (idempotent)
INSERT INTO groups (id, name, legal_name, country_code, status, settings, created_at, updated_at)
VALUES ('00000000-0000-0000-0000-00000000a001', 'Sunrise Hospitality', 'Sunrise Hospitality SAS', 'FR', 'active', NULL, NOW(), NOW())
ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name, updated_at = NOW();

-- 3. Establishment (check_in_time is varchar(5), so omit it)
INSERT INTO establishments (id, group_id, name, country_code, timezone, currency, star_rating, category, status, created_at, updated_at)
VALUES ('00000000-0000-0000-0000-00000000a002', '00000000-0000-0000-0000-00000000a001', 'Hôtel Sunrise Étoile', 'FR', 'Europe/Paris', 'EUR', 4, 'RESORT', 'active', NOW(), NOW())
ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name, updated_at = NOW();

-- 4. Owner user (password = bcrypt of "owner")
-- 4a. First, clean up any stale pivots for the legacy UUIDs
DELETE FROM user_establishment
WHERE user_id IN (
    SELECT id FROM users WHERE email IN ('owner@hotel-erp.local', 'reception@hotel-erp.local')
);
DELETE FROM user_roles
WHERE user_id IN (
    SELECT id FROM users WHERE email IN ('owner@hotel-erp.local', 'reception@hotel-erp.local')
);
DELETE FROM users WHERE email IN ('owner@hotel-erp.local', 'reception@hotel-erp.local');

INSERT INTO users (id, email, name, password, locale, is_platform_admin, vendor_role, mfa_enabled, email_verified_at, created_at, updated_at)
VALUES ('00000000-0000-0000-0000-00000000b001', 'owner@hotel-erp.local', 'Hélène Martin',
       '$2y$10$30B3DPuc.p8d4XEQHm8P.uvSnWE3tn2q38Thw1JXnvthap3TsJyI2',
       'fr', false, NULL, false, NOW(), NOW(), NOW())
ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name, updated_at = NOW();

-- 5. Reception user (password = bcrypt of "reception")
INSERT INTO users (id, email, name, password, locale, is_platform_admin, vendor_role, mfa_enabled, email_verified_at, created_at, updated_at)
VALUES ('00000000-0000-0000-0000-00000000b002', 'reception@hotel-erp.local', 'Réceptionniste Demo',
       '$2y$10$KhU1eHEAoSwVVcRUX3atiuYivd7zrAORjZTlwWDN1Z0NId57S/vN2',
       'fr', false, NULL, false, NOW(), NOW(), NOW())
ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name, updated_at = NOW();

-- 6. user_establishment pivots
INSERT INTO user_establishment (user_id, establishment_id, role, department_id, active, joined_at, left_at, created_at, updated_at)
VALUES
  ('00000000-0000-0000-0000-00000000b001', '00000000-0000-0000-0000-00000000a002', 'owner', NULL, true, NOW(), NULL, NOW(), NOW()),
  ('00000000-0000-0000-0000-00000000b002', '00000000-0000-0000-0000-00000000a002', 'receptionist', NULL, true, NOW(), NULL, NOW(), NOW())
ON CONFLICT (user_id, establishment_id) DO NOTHING;

-- 7. user_roles — owner gets BOTH group_admin and establishment_admin
INSERT INTO user_roles (id, user_id, role_id, establishment_id, department_id, granted_by, granted_at, expires_at, revoked_at, revoked_by, created_at, updated_at)
SELECT gen_random_uuid(), '00000000-0000-0000-0000-00000000b001', r.id, '00000000-0000-0000-0000-00000000a002', NULL, NULL, NOW(), NULL, NULL, NULL, NOW(), NOW()
FROM roles r WHERE r.slug = 'group_admin';

INSERT INTO user_roles (id, user_id, role_id, establishment_id, department_id, granted_by, granted_at, expires_at, revoked_at, revoked_by, created_at, updated_at)
SELECT gen_random_uuid(), '00000000-0000-0000-0000-00000000b001', r.id, '00000000-0000-0000-0000-00000000a002', NULL, NULL, NOW(), NULL, NULL, NULL, NOW(), NOW()
FROM roles r WHERE r.slug = 'establishment_admin';

INSERT INTO user_roles (id, user_id, role_id, establishment_id, department_id, granted_by, granted_at, expires_at, revoked_at, revoked_by, created_at, updated_at)
SELECT gen_random_uuid(), '00000000-0000-0000-0000-00000000b002', r.id, '00000000-0000-0000-0000-00000000a002', NULL, NULL, NOW(), NULL, NULL, NULL, NOW(), NOW()
FROM roles r WHERE r.slug = 'receptionist';

-- 8. First rate plan
INSERT INTO rate_plans (id, establishment_id, code, name, description, type, currency, is_public, is_sellable_on_ota, is_active, valid_from, created_at, updated_at)
VALUES ('00000000-0000-0000-0000-00000000c001', '00000000-0000-0000-0000-00000000a002', 'BAR', 'Best Available Rate', 'Plan tarifaire par défaut', 'BAR', 'EUR', true, true, true, CURRENT_DATE, NOW(), NOW())
ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name, updated_at = NOW();

-- 9. Room categories (no `code` column — just name)
INSERT INTO room_categories (id, establishment_id, name, description, standard_capacity, base_rate, status, max_occupancy, max_adults, max_children, view_types, created_at, updated_at)
VALUES
  ('00000000-0000-0000-0000-00000000d001', '00000000-0000-0000-0000-00000000a002', 'Standard', 'Chambre standard confortable', 2, 120.00, 'active', 2, 2, 1, '["city"]', NOW(), NOW()),
  ('00000000-0000-0000-0000-00000000d002', '00000000-0000-0000-0000-00000000a002', 'Deluxe', 'Chambre deluxe avec vue', 3, 220.00, 'active', 3, 3, 2, '["sea"]', NOW(), NOW())
ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name, updated_at = NOW();

-- 10. Rooms per category (6 rooms: 3 STD, 3 DLX)
DELETE FROM rooms WHERE establishment_id = '00000000-0000-0000-0000-00000000a002';

INSERT INTO rooms (id, establishment_id, room_category_id, number, floor, max_occupancy, bed_type, status, view_type, created_at, updated_at)
SELECT gen_random_uuid(), '00000000-0000-0000-0000-00000000a002', '00000000-0000-0000-0000-00000000d001', n, 1, 2, 'DOUBLE', 'vacant_clean', 'city', NOW(), NOW()
FROM (VALUES ('101'::text), ('102'), ('103')) AS r(n);

INSERT INTO rooms (id, establishment_id, room_category_id, number, floor, max_occupancy, bed_type, status, view_type, created_at, updated_at)
SELECT gen_random_uuid(), '00000000-0000-0000-0000-00000000a002', '00000000-0000-0000-0000-00000000d002', n, 2, 3, 'KING', 'vacant_clean', 'sea', NOW(), NOW()
FROM (VALUES ('201'::text), ('202'), ('203')) AS r(n);

-- Final state
SELECT 'groups' AS t, COUNT(*)::text AS n FROM groups
UNION ALL SELECT 'establishments', COUNT(*)::text FROM establishments
UNION ALL SELECT 'user_establishment', COUNT(*)::text FROM user_establishment
UNION ALL SELECT 'user_roles', COUNT(*)::text FROM user_roles
UNION ALL SELECT 'plans', COUNT(*)::text FROM plans
UNION ALL SELECT 'users', COUNT(*)::text FROM users
UNION ALL SELECT 'rate_plans', COUNT(*)::text FROM rate_plans
UNION ALL SELECT 'room_categories', COUNT(*)::text FROM room_categories
UNION ALL SELECT 'rooms', COUNT(*)::text FROM rooms;
