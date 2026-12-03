-- DEMO migration for `ayushman_demo`: hide unfinished Drugs from the public User site.
--
--   drug___single_drug.demo_hidden  1 = Drug is left out of every User (public) page:
--                                   the Drug list, the Drug page, and all Drug/Disease/Formula searches.
--                                   0 = shown (the default, so newly added Drugs are visible).
--
-- Hidden Drugs are NOT deleted: the Admin panel (admin/Admin/) still lists and edits every Drug,
-- and tools/ai/ (importer duplicate checks, exporter) and tests/ still see them.
--
-- The owner wants only the completed Drugs on the public site (3 Dec 2026): every AI-imported Drug
-- (ai_generated = 1: Musta, Almond, Amalaki, Nirgundi ...) and the two seed Drugs the AI pipeline filled,
-- 1 Manjista and 24 Ashoka (seed ids, the same after a setup.ps1 reset). Every other Drug gets demo_hidden = 1;
-- Drugs imported afterwards stay visible (DEFAULT 0, and ai_generated = 1).
--
-- Safe to run more than once: adds the column only when it is missing, and the UPDATE only
-- sets the flag (no rows are deleted). To un-hide a Drug: UPDATE drug___single_drug SET demo_hidden = 0 WHERE id = ...;
-- Run by setup.ps1 after seed.sql and ai_import.sql. To patch an existing demo database without
-- resetting it, stream this file into mysql connected to ayushman_demo.

SELECT IF(DATABASE() <=> 'ayushman_demo', 1, (SELECT 1 UNION ALL SELECT 2)) AS guard_database_is_ayushman_demo;

SET NAMES utf8mb4;

-- MySQL 8.0 has no ADD COLUMN IF NOT EXISTS
SET @dh_has_flag = (SELECT COUNT(*) FROM information_schema.columns
                    WHERE table_schema = DATABASE() AND table_name = 'drug___single_drug' AND column_name = 'demo_hidden');
SET @dh_sql = IF(@dh_has_flag = 0,
                 'ALTER TABLE drug___single_drug ADD COLUMN demo_hidden TINYINT(1) NOT NULL DEFAULT 0',
                 'DO 0');
PREPARE dh_stmt FROM @dh_sql;
EXECUTE dh_stmt;
DEALLOCATE PREPARE dh_stmt;

-- Show only the completed Drugs; hide the rest.
UPDATE drug___single_drug SET demo_hidden = 1 WHERE ai_generated = 0 AND id NOT IN (1, 24) AND demo_hidden <> 1;
UPDATE drug___single_drug SET demo_hidden = 0 WHERE (ai_generated = 1 OR id IN (1, 24)) AND demo_hidden <> 0;
