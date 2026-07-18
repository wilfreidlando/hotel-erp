SET app.bypass_rls = 'true';

-- 1. Group
INSERT INTO groups (id, name, legal_name, country_code, status, settings, created_at, updated_at)
VALUES ('00000000-0000-0000-0000-000000000001', 'Sunrise Hospitality', 'Sunrise Hospitality SAS', 'FR', 'active', NULL, NOW(), NOW())
ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name;

-- 2. Establishment
INSERT INTO establishments (id, group_id, name, country_code, timezone, currency, star_rating, category, status, check_in_time, check_out_time, created_at, updated_at)
VALUES ('00000000-0000-0000-0000-000000000002', '00000000-0000-0000-0000-000000000001', 'Hôtel Sunrise Étoile', 'FR', 'Europe/Paris', 'EUR', 4, 'RESORT', 'active', '15:00', '11:00', NOW(), NOW())
ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name;
