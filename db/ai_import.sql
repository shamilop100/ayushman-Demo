-- DEMO migration for `ayushman_demo`: tables and flag used by tools/ai/import_drugs.py.
--
--   drug___single_drug.ai_generated  1 = Drug created by an Import batch (GLOSSARY: AI-generated)
--   ai_import_batch                  one row per real import run (undone_at set by --undo)
--   ai_import_drug                   outcome of each Drug JSON file in a batch (undone_at set by --undo ... --drug);
--                                    'repaired': a --repair batch changed the Drug's AI rows (decision record 0002, E1)
--   ai_import_row                    every row a batch inserted; --undo deletes exactly these
--   ai_import_replaced               every demo placeholder a batch removed (decision record 0002); --undo restores them
--   drug___pharmacodynamics          phytochemical, effect, mechanism, severity: the table columns of Site Therapeutic
--                                    Action (1) and Drug / Food Interactions (6, 7) (decision record 0002, E14.6);
--                                    model: Preclinical Pharmacological Findings (13) (E15.4)
--   drug___important_formulations    classification, classification_source, relationship (E15.6); quantity (0003)
--   drug___pharmacovigilance         phytochemical, severity, advice, category, trimester, exposure: the table columns of
--                                    headings 0, 1, 3-6 and Pregnancy / Breast Feeding (7, 8) (decision record 0002, E14.6)
--
-- Safe to run more than once: adds only what is missing, never drops or changes data.
-- Run by setup.ps1 after seed.sql. To patch an existing demo database without resetting it:
--   .venv\Scripts\python tools\ai\migrate.py

SELECT IF(DATABASE() <=> 'ayushman_demo', 1, (SELECT 1 UNION ALL SELECT 2)) AS guard_database_is_ayushman_demo;

SET NAMES utf8mb4;

-- MySQL 8.0 has no ADD COLUMN IF NOT EXISTS
SET @ai_has_flag = (SELECT COUNT(*) FROM information_schema.columns
                    WHERE table_schema = DATABASE() AND table_name = 'drug___single_drug' AND column_name = 'ai_generated');
SET @ai_sql = IF(@ai_has_flag = 0,
                 'ALTER TABLE drug___single_drug ADD COLUMN ai_generated TINYINT(1) NOT NULL DEFAULT 0',
                 'DO 0');
PREPARE ai_stmt FROM @ai_sql;
EXECUTE ai_stmt;
DEALLOCATE PREPARE ai_stmt;

CREATE TABLE IF NOT EXISTS ai_import_batch (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  started_at DATETIME NOT NULL,
  source_dir VARCHAR(255) NOT NULL,
  undone_at  DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_import_drug (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_id        INT UNSIGNED NOT NULL,
  file            VARCHAR(255) NOT NULL,
  scientific_name VARCHAR(255) NOT NULL,
  drug_id         INT UNSIGNED NULL,
  outcome         ENUM('imported','filled','skipped-existing','skipped-complete','maybe-duplicate','not-enough-evidence','invalid','failed','repaired') NOT NULL,
  message         TEXT NULL,
  PRIMARY KEY (id),
  KEY idx_ai_import_drug_batch (batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_import_row (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_id   INT UNSIGNED NOT NULL,
  drug_id    INT UNSIGNED NOT NULL,
  table_name VARCHAR(64) NOT NULL,
  row_id     INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_ai_import_row_batch (batch_id),
  KEY idx_ai_import_row_table (table_name, row_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- per-Drug undo (--undo <batch> --drug <id>) marks the Drug's row; MySQL 8.0 has no ADD COLUMN IF NOT EXISTS
SET @ai_has_drug_undone = (SELECT COUNT(*) FROM information_schema.columns
                           WHERE table_schema = DATABASE() AND table_name = 'ai_import_drug' AND column_name = 'undone_at');
SET @ai_sql = IF(@ai_has_drug_undone = 0, 'ALTER TABLE ai_import_drug ADD COLUMN undone_at DATETIME NULL', 'DO 0');
PREPARE ai_stmt FROM @ai_sql;
EXECUTE ai_stmt;
DEALLOCATE PREPARE ai_stmt;

-- outcome values grow with the importer; MODIFY to the full list is a no-op when it is already current
ALTER TABLE ai_import_drug MODIFY outcome ENUM('imported','filled','skipped-existing','skipped-complete','maybe-duplicate','not-enough-evidence','invalid','failed','repaired') NOT NULL;

-- decision record 0002, E1: a demo placeholder the importer deleted (a row or note) or blanked (a cell or link) on an
-- existing Drug, or a value --repair stored again as the Admin stores it; --undo puts it back exactly (old_row: the
-- deleted row, or the changed columns' old values, as JSON)
CREATE TABLE IF NOT EXISTS ai_import_replaced (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_id   INT UNSIGNED NOT NULL,
  drug_id    INT UNSIGNED NOT NULL,
  table_name VARCHAR(64) NOT NULL,
  row_id     INT UNSIGNED NOT NULL,
  action     ENUM('deleted','updated') NOT NULL,
  old_row    LONGTEXT NOT NULL,
  PRIMARY KEY (id),
  KEY idx_ai_import_replaced_batch (batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- decision record 0002, E14.6: Site Therapeutic Action (index_sort 1), Drug Interactions (6) and Food Interaction (7) are
-- tables. sub_heading stays the first column (Site, Interacting drug, Food) and the note stays Notes; Evidence is the
-- row's source (the note's link), never stored. Nullable: existing rows and the other headings keep NULL.
--   phytochemical  Compound (1) / Phytochemical (6, 7): "Whole drug" or the compound
--   effect         Effect (1)
--   mechanism      Mechanism (6, 7)
--   severity       Severity (6, 7): Mild, Moderate, Severe or Not stated
SET @ai_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
                  AND table_name = 'drug___pharmacodynamics' AND column_name = 'phytochemical') = 0,
                 'ALTER TABLE drug___pharmacodynamics ADD COLUMN phytochemical VARCHAR(255) NULL, ADD COLUMN effect TEXT NULL, ADD COLUMN mechanism TEXT NULL, ADD COLUMN severity VARCHAR(20) NULL',
                 'DO 0');
PREPARE ai_stmt FROM @ai_sql;
EXECUTE ai_stmt;
DEALLOCATE PREPARE ai_stmt;

-- decision record 0002, E15.4 (ticket 17): Preclinical Pharmacological Findings (index_sort 13) is a table too: Finding
-- (sub_heading), Phytochemical or preparation (phytochemical), Model, Effect (effect), Evidence (the note's link) and
-- Notes. Nullable: existing rows and the other headings keep NULL.
--   model          Model (13): "In vitro" or the animal and species
SET @ai_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
                  AND table_name = 'drug___pharmacodynamics' AND column_name = 'model') = 0,
                 'ALTER TABLE drug___pharmacodynamics ADD COLUMN model VARCHAR(255) NULL',
                 'DO 0');
PREPARE ai_stmt FROM @ai_sql;
EXECUTE ai_stmt;
DEALLOCATE PREPARE ai_stmt;

-- decision record 0003, section 13 (ai_research/decisions/0003-context/pharmacokinetics.md, replacing E14.15
-- "Pharmacokinetics stays heading + notes"): the section is one table, each of the ten parameters a row of it:
-- Parameter (main_heading / index_sort), Whole drug or phytochemical (subject), Finding (the note), Evidence
-- (evidence_level) and Reference (the note's link). Nullable: the Admin's own rows keep NULL in both.
--   subject         "Whole drug", or the phytochemical in full ("Glycyrrhizin (GZ)"), one per row
--   evidence_level  the OCEBM label of the row's evidence, "(RCT, Level 1b)"
SET @ai_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
                  AND table_name = 'drug___pharmacokinetics' AND column_name = 'subject') = 0,
                 'ALTER TABLE drug___pharmacokinetics ADD COLUMN subject VARCHAR(255) NULL, ADD COLUMN evidence_level VARCHAR(40) NULL',
                 'DO 0');
PREPARE ai_stmt FROM @ai_sql;
EXECUTE ai_stmt;
DEALLOCATE PREPARE ai_stmt;

-- decision record 0002, E15.6 (ticket 19): a formulation is Main, Minor or Unclassified, and apart from that Named after
-- the Drug or Contains it as an ingredient. Nullable: Admin rows keep NULL until the admins set them (they are listed on
-- the Admin fixes report, E3); import_drugs.py --repair sets the AI rows imported before (undoable).
--   classification         Main, Minor or Unclassified; Main or Minor only when a source states it
--   classification_source  that source, "Label (url)" as refrence holds the row's source
--   relationship           Named after the Drug, or Contains it as an ingredient
SET @ai_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
                  AND table_name = 'drug___important_formulations' AND column_name = 'classification') = 0,
                 'ALTER TABLE drug___important_formulations ADD COLUMN classification VARCHAR(20) NULL, ADD COLUMN classification_source VARCHAR(1000) NULL, ADD COLUMN relationship VARCHAR(40) NULL',
                 'DO 0');
PREPARE ai_stmt FROM @ai_sql;
EXECUTE ai_stmt;
DEALLOCATE PREPARE ai_stmt;

-- decision record 0003, Important formulations (ai_research/decisions/0003-context/important_formulations.md): the Drug's
-- quantity in the formulation, the AFI ingredient list's amount ("4.800 kg"), which the order of the rows follows. Not
-- shown on the page. Nullable: Admin rows and the formulations of the other systems keep NULL.
SET @ai_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
                  AND table_name = 'drug___important_formulations' AND column_name = 'quantity') = 0,
                 'ALTER TABLE drug___important_formulations ADD COLUMN quantity VARCHAR(100) NULL',
                 'DO 0');
PREPARE ai_stmt FROM @ai_sql;
EXECUTE ai_stmt;
DEALLOCATE PREPARE ai_stmt;

-- decision record 0002, E14.6: Side Effects (index_sort 0), Other ADR (1), Contraindicated in / with (3, 4), Precautions
-- in diseases / with other medicines (5, 6), Pregnancy (7) and Breast Feeding (8) are tables. sub_heading stays the first
-- column (Item, or Classification system at 7 and 8) and the note stays Notes; Evidence is the row's source (the note's
-- link), never stored. Nullable: existing rows, Toxicity (2) and Elderly/Pediatric Use (9) keep NULL.
--   phytochemical  Phytochemical or whole drug (0, 1, 3-6)
--   severity       Severity (0, 1, 3-6): Mild, Moderate, Severe or Not stated
--   advice         Advice (3-8): Avoid, Caution or Monitor
--   category       Category (7, 8), as a source states it
--   trimester      Trimester (7)
--   exposure       Exposure / preparation (7, 8)
SET @ai_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
                  AND table_name = 'drug___pharmacovigilance' AND column_name = 'phytochemical') = 0,
                 'ALTER TABLE drug___pharmacovigilance ADD COLUMN phytochemical VARCHAR(255) NULL, ADD COLUMN severity VARCHAR(20) NULL, ADD COLUMN advice VARCHAR(20) NULL, ADD COLUMN category VARCHAR(255) NULL, ADD COLUMN trimester VARCHAR(100) NULL, ADD COLUMN exposure TEXT NULL',
                 'DO 0');
PREPARE ai_stmt FROM @ai_sql;
EXECUTE ai_stmt;
DEALLOCATE PREPARE ai_stmt;

-- decision record 0003, Medical uses (ai_research/decisions/0003-context/medical_uses.md, M6): the Evidence Level is a
-- column of its own (it was the "RCT · " start of the reference, ticket 20). Nullable: Admin rows keep NULL, and the
-- page then shows their Reliability (efficency_set_map).
--   evidence_level  "(RCT, Level 1b)" (a human study type and its OCEBM level) or "Classical"
SET @ai_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
                  AND table_name = 'drug___medical_uses' AND column_name = 'evidence_level') = 0,
                 'ALTER TABLE drug___medical_uses ADD COLUMN evidence_level VARCHAR(40) NULL',
                 'DO 0');
PREPARE ai_stmt FROM @ai_sql;
EXECUTE ai_stmt;
DEALLOCATE PREPARE ai_stmt;

-- decision record 0003, Lab values (ai_research/decisions/0003-context/lab_values.md): the type holds one of five
-- Headings (index_sort 8 to 12) and each row a Subheading; column 2 is Name of Drug / Signature Phytochemical. Nullable:
-- Admin rows keep NULL (the page shows the Drug's name and one table under the old type).
--   sub_heading    the Subheading (ai_research/wording.json lab_subheadings)
--   phytochemical  the signature phytochemical the test is on; NULL or empty for the whole drug
SET @ai_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
                  AND table_name = 'drug___lab_values' AND column_name = 'sub_heading') = 0,
                 'ALTER TABLE drug___lab_values ADD COLUMN sub_heading VARCHAR(255) NULL, ADD COLUMN phytochemical VARCHAR(255) NULL',
                 'DO 0');
PREPARE ai_stmt FROM @ai_sql;
EXECUTE ai_stmt;
DEALLOCATE PREPARE ai_stmt;

-- decision record 0003, section 10 (ai_research/decisions/0003-context/experimental_pharmacology.md): the section is a
-- table: Activity (main_heading), Model, Preparation, Dose, Result (the note), Evidence level, Conclusion and Reference
-- (the note's link). Nullable: the Admin's own rows keep NULL.
--   model           in vitro (the cells or tissue), or the animal and species
--   preparation     the extract or compound tested
--   dose            with its unit; an animal dose in mg/kg stays apart from a human dose
--   evidence_level  the OCEBM label, "(Animal, Level 5)" or "(In vitro, Level 5)"
--   conclusion      one sentence the source supports
SET @ai_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
                  AND table_name = 'drug___experimental_pharmacology' AND column_name = 'model') = 0,
                 'ALTER TABLE drug___experimental_pharmacology ADD COLUMN model VARCHAR(255) NULL, ADD COLUMN preparation VARCHAR(500) NULL, ADD COLUMN dose VARCHAR(255) NULL, ADD COLUMN evidence_level VARCHAR(40) NULL, ADD COLUMN conclusion TEXT NULL',
                 'DO 0');
PREPARE ai_stmt FROM @ai_sql;
EXECUTE ai_stmt;
DEALLOCATE PREPARE ai_stmt;

-- decision record 0003, section 11 (ai_research/decisions/0003-context/clinical_pharmacology.md): the section is a
-- table: Condition / outcome (main_heading), Subject, Preparation, Route, Evidence base, Summary of findings (the note),
-- Evidence grade, Basis for grade, Conclusion and Reference (the note's link). Nullable: Admin rows keep NULL.
--   subject         who was studied
--   evidence_base   the study design and size
--   evidence_level  the OCEBM label of the human study, "(RCT, Level 1b)"
--   grade_basis     why that level
SET @ai_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
                  AND table_name = 'drug___clinical_pharmacology' AND column_name = 'subject') = 0,
                 'ALTER TABLE drug___clinical_pharmacology ADD COLUMN subject VARCHAR(500) NULL, ADD COLUMN preparation VARCHAR(500) NULL, ADD COLUMN route VARCHAR(255) NULL, ADD COLUMN evidence_base VARCHAR(500) NULL, ADD COLUMN evidence_level VARCHAR(40) NULL, ADD COLUMN grade_basis VARCHAR(500) NULL, ADD COLUMN conclusion TEXT NULL',
                 'DO 0');
PREPARE ai_stmt FROM @ai_sql;
EXECUTE ai_stmt;
DEALLOCATE PREPARE ai_stmt;

-- decision record 0003, section 20 (ai_research/decisions/0003-context/legal_status.md): Classification Name (IUCN
-- Conservation Status, CITES Trade Regulation, CAMP, Schedule E(1) ...); legal_status stays the Classification Status
-- (two or three words), refrence its reference. Nullable: Admin rows keep NULL.
SET @ai_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
                  AND table_name = 'drug___legal_status' AND column_name = 'classification_name') = 0,
                 'ALTER TABLE drug___legal_status ADD COLUMN classification_name VARCHAR(255) NULL',
                 'DO 0');
PREPARE ai_stmt FROM @ai_sql;
EXECUTE ai_stmt;
DEALLOCATE PREPARE ai_stmt;

-- ticket 13: a note's further sources (the first stays the note's link / link_word, where the Admin keeps it). The
-- importer writes one row per source after the first, in order (position 2, 3, ...), records each in ai_import_row,
-- and undo removes them. The NOTES pop-up shows them under the note as "Sources (N)". Drug notes (table notes) only.
CREATE TABLE IF NOT EXISTS ai_note_source (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  note_id  INT UNSIGNED NOT NULL,
  position SMALLINT UNSIGNED NOT NULL,
  url      VARCHAR(2048) NOT NULL DEFAULT '',
  label    VARCHAR(1024) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY idx_ai_note_source_note (note_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- decision record 0003, section 7 (ai_research/decisions/0003-context/parts_used.md): the Adulterants table under Parts
-- Used, one adulterant per row (SL No is the page's row number). Admin rows: none exist; the Admin adds them
-- (Adulterants section of the Drug page). Created only when missing.
--   adulterant_name         Adulterant drug name
--   scientific_name         Scientific name
--   common_name             Common name
--   part_used               Part used: the part of the adulterant that is mixed in
--   adulterant_description  Description (under 200 words)
CREATE TABLE IF NOT EXISTS drug___adulterants (
  id                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  single_drug_id         INT UNSIGNED NOT NULL,
  adulterant_name        VARCHAR(255) DEFAULT NULL,
  scientific_name        VARCHAR(255) DEFAULT NULL,
  common_name            VARCHAR(255) DEFAULT NULL,
  part_used              VARCHAR(255) DEFAULT NULL,
  adulterant_description TEXT DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
