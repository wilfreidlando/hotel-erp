-- Owner data fix (final attempt — using the proper file with -f)
-- Run with: docker cp scripts/fix-owner.sql hotel-erp-postgres:/tmp/ && \
--   docker exec hotel-erp-postgres psql -U app_user -d hotel_erp -f /tmp/fix-owner.sql

SET app.bypass_rls = 'true';

-- 1. Group
INSERT INTO groups (id, name, legal_name, country_code, status, settings, created_at, updated_at)
VALUES ('00000000-0000-0000-0000-000000000001', 'Sunrise Hospitality', 'Sunrise Hospitality SAS', 'FR', 'active', NULL, NOW(), NOW())
ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name;

-- 2. Establishment
INSERT INTO establishments (id, group_id, name, country_code, timezone, currency, star_rating, category, status, check_in_time, check_out_time, created_at, updated_at)
VALUES ('00000000-0000-0000-0000-000000000002', '00000000-0000-0000-0000-000000000001', 'Hôtel Sunrise Étoile', 'FR', 'Europe/Paris', 'EUR', 4, 'RESORT', 'active', '15:00', '11:00', NOW(), NOW())
ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name;

-- 3. Owner user (use forceFill, set ID directly to bypass fillable)
UPDATE users SET deleted_at = NOW() WHERE email IN ('owner@hotel-erp.local', 'reception@hotel-erp.local') AND deleted_at IS NULL;
DELETE FROM user_establishment WHERE user_id IN (SELECT id FROM users WHERE email IN ('owner@hotel-erp.local', 'reception@hotel-erp.local'));
DELETE FROM user_roles WHERE user_id IN (SELECT id FROM users WHERE email IN ('owner@hotel-erp.local', 'reception@hotel-erp.local'));
DELETE FROM users WHERE email IN ('owner@hotel-erp.local', 'reception@hotel-erp.local');

INSERT INTO users (id, email, name, password, locale, is_platform_admin, vendor_role, mfa_enabled, email_verified_at, created_at, updated_at)
VALUES
  ('00000000-0000-0000-0000-000000000003', 'owner@hotel-erp.local', 'Hélène Martin', '$2y$10$30B3DPuc.p8d4XEQHm8P.uvSnWE3tn2q38Thw1JXnvthap3TsJyI2', 'fr', false, NULL, false, NOW(), NOW(), NOW()),
  ('00000000-0000-0000-0000-000000000004', 'reception@hotel-erp.local', 'Réceptionniste Demo', '$2y$10$KhU1eHEAoSwVVcRUX3atiuYivd7zrAORjZTlwWDN1Z0NId57S/vN2', 'fr', false, NULL, false, NOW(), NOW(), NOW());

-- 4. user_establishment pivots
INSERT INTO user_establishment (user_id, establishment_id, role, department_id, active, joined_at, left_at, created_at, updated_at)
VALUES
  ('00000000-0000-0000-0000-000000000003', '00000000-0000-0000-0000-000000000002', 'owner', NULL, true, NOW(), NULL, NOW(), NOW()),
  ('00000000-0000-0000-0000-000000000004', '00000000-0000-0000-0000-000000000002', 'receptionist', NULL, true, NOW(), NULL, NOW(), NOW());

-- 5. user_roles
INSERT INTO user_roles (id, user_id, role_id, establishment_id, department_id, granted_by, granted_at, expires_at, revoked_at, revoked_by, created_at, updated_at)
SELECT gen_random_uuid(), '00000000-0000-0000-0000-000000000003', r.id, '00000000-0000-0000-0000-000000000002', NULL, NULL, NOW(), NULL, NULL, NULL, NOW(), NOW()
FROM roles r WHERE r.slug = 'group_admin';

INSERT INTO user_roles (id, user_id, role_id, establishment_id, department_id, granted_by, granted_at, expires_at, revoked_at, revoked_by, created_at, updated_at)
SELECT gen_random_uuid(), '00000000-0000-0000-0000-000000000003', r.id, '00000000-0000-0000-0000-000000000002', NULL, NULL, NOW(), NULL, NULL, NULL, NOW(), NOW()
FROM roles r WHERE r.slug = 'establishment_admin';

INSERT INTO user_roles (id, user_id, role_id, establishment_id, department_id, granted_by, granted_at, expires_at, revoked_at, revoked_by, created_at, updated_at)
SELECT gen_random_uuid(), '00000000-0000-0000-0000-000000000004', r.id, '00000000-0000-0000-0000-000000000002', NULL, NULL, NOW(), NULL, NULL, NULL, NOW(), NOW()
FROM roles r WHERE r.slug = 'receptionist';

-- Final state
SELECT 'groups' AS t, COUNT(*)::text AS n FROM groups
UNION ALL SELECT 'estabs', COUNT(*)::text FROM establishments
UNION ALL SELECT 'user_establishment', COUNT(*)::text FROM user_establishment
UNION ALL SELECT 'user_roles', COUNT(*)::text FROM user_roles
UNION ALL SELECT 'users', COUNT(*)::text FROM users;
