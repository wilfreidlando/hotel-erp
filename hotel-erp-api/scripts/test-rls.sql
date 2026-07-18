SET app.bypass_rls = 'true';
BEGIN;
INSERT INTO groups (id, name, country_code, status, created_at, updated_at)
VALUES ('00000000-0000-0000-0000-00000000e007', 'TEST_7', 'FR', 'active', NOW(), NOW())
ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name;
SELECT 'in-tx=' || COUNT(*) AS c FROM groups WHERE name = 'TEST_7';
COMMIT;
SELECT 'post-tx=' || COUNT(*) AS c FROM groups WHERE name = 'TEST_7';
