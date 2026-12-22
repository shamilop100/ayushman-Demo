-- DEMO schema for database `ayushman_demo` (Drugs module + login + logs).
-- Column NAMES come from the PHP queries (typos preserved on purpose).
-- Column TYPES are guesses: every one is marked "-- inferred" until confirmed
-- against a real SHOW CREATE TABLE export.
-- All non-key columns are NULLable with DEFAULT NULL because several INSERTs in the
-- code omit columns (e.g. strength), which would fail under MySQL 8 strict mode.
-- Run only against `ayushman_demo` (setup.ps1 does the USE).

-- Safety guard: abort the whole script unless the connected database is exactly
-- ayushman_demo (the subquery returns two rows -> error -> mysql stops).
SELECT IF(DATABASE() <=> 'ayushman_demo', 1, (SELECT 1 UNION ALL SELECT 2)) AS guard_database_is_ayushman_demo;

SET NAMES utf8mb4;

-- ---------------------------------------------------------------- login ----
DROP TABLE IF EXISTS login_user_profile_data;
CREATE TABLE login_user_profile_data (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,            -- inferred (= login_user_credential.user_id)
  name      VARCHAR(255) DEFAULT NULL,                       -- inferred
  adress    VARCHAR(500) DEFAULT NULL,                       -- inferred (typo is original)
  place     VARCHAR(255) DEFAULT NULL,                       -- inferred
  district  VARCHAR(255) DEFAULT NULL,                       -- inferred
  phone_1   VARCHAR(50)  DEFAULT NULL,                       -- inferred
  phone_2   VARCHAR(50)  DEFAULT NULL,                       -- inferred
  e_mail    VARCHAR(255) DEFAULT NULL,                       -- inferred
  remark    TEXT         DEFAULT NULL,                       -- inferred
  `MASTER`  TINYINT      DEFAULT 0,                          -- inferred (code compares ['master']===1, so numeric)
  status    VARCHAR(20)  DEFAULT 'Active',                   -- inferred
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS login_user_credential;
CREATE TABLE login_user_credential (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,            -- inferred
  user_id   INT UNSIGNED DEFAULT NULL,                       -- inferred (FK login_user_profile_data.id)
  login_id  VARCHAR(100) DEFAULT NULL,                       -- inferred
  `PASSWORD` VARCHAR(255) NOT NULL,                          -- inferred; holds sha256(plain) (see backend_login.php); NOT NULL so an unset seed variable fails loudly
  status    VARCHAR(20)  DEFAULT 'Active',                   -- inferred
  PRIMARY KEY (id),
  UNIQUE KEY uq_login_id (login_id),
  KEY idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS login_user_role;
CREATE TABLE login_user_role (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,   -- inferred
  user_credential_id INT UNSIGNED DEFAULT NULL,              -- inferred (FK login_user_credential.id)
  role_id            INT DEFAULT NULL,                       -- inferred: 1 ADMIN, 2 SUBSCRIBER, 3 STAFF
  status             VARCHAR(20) DEFAULT 'Active',           -- inferred
  PRIMARY KEY (id),
  KEY idx_user_credential_id (user_credential_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AI import tracking (created by ai_import.sql). Dropped on reset: it describes rows that no longer exist.
DROP TABLE IF EXISTS ai_import_replaced;
DROP TABLE IF EXISTS ai_note_source;
DROP TABLE IF EXISTS ai_import_row;
DROP TABLE IF EXISTS ai_import_drug;
DROP TABLE IF EXISTS ai_import_batch;

-- ----------------------------------------------------------------- audit ----
DROP TABLE IF EXISTS logs;
CREATE TABLE logs (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,       -- inferred
  user_id        INT DEFAULT NULL,                           -- inferred
  user_name      VARCHAR(100) DEFAULT NULL,                  -- inferred
  logged_id      INT DEFAULT NULL,                           -- inferred
  module         VARCHAR(100) DEFAULT NULL,                  -- inferred
  section        VARCHAR(100) DEFAULT NULL,                  -- inferred
  action         VARCHAR(50)  DEFAULT NULL,                  -- inferred
  table_effected VARCHAR(100) DEFAULT NULL,                  -- inferred
  id_of_table    INT DEFAULT NULL,                           -- inferred
  created_at     TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,   -- inferred (not written by code; demo convenience)
  PRIMARY KEY (id),
  KEY idx_logs_table (table_effected, id_of_table)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS database_backup;
CREATE TABLE database_backup (                               -- real table: Settings code INSERTs/DROPs it
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,        -- inferred
  backup_path   VARCHAR(500) DEFAULT NULL,                   -- inferred
  database_name VARCHAR(100) DEFAULT NULL,                   -- inferred
  action        VARCHAR(100) DEFAULT NULL,                   -- inferred
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,    -- inferred
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- shared ----
DROP TABLE IF EXISTS notes;
CREATE TABLE notes (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,        -- inferred
  heading       VARCHAR(500) DEFAULT NULL,                   -- inferred
  notes         LONGTEXT     DEFAULT NULL,                   -- inferred (HTML)
  link          TEXT         DEFAULT NULL,                   -- inferred
  link_word     TEXT         DEFAULT NULL,                   -- inferred
  photo         VARCHAR(500) DEFAULT NULL,                   -- inferred (path under images/)
  photo_tag     VARCHAR(500) DEFAULT NULL,                   -- inferred
  ref_tableName VARCHAR(100) DEFAULT NULL,                   -- inferred
  ref_id        INT UNSIGNED DEFAULT NULL,                   -- inferred
  context       VARCHAR(100) DEFAULT NULL,                   -- inferred
  PRIMARY KEY (id),
  KEY idx_notes_ref (ref_tableName, ref_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS efficency_set;
CREATE TABLE efficency_set (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,  -- inferred
  efficency_indicator VARCHAR(255) DEFAULT NULL,             -- inferred
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS efficency_set_map;
CREATE TABLE efficency_set_map (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,        -- inferred
  ref_id        INT UNSIGNED DEFAULT NULL,                   -- inferred
  efficency_id  INT UNSIGNED DEFAULT NULL,                   -- inferred (FK efficency_set.id)
  ref_tableName VARCHAR(100) DEFAULT NULL,                   -- inferred
  context       VARCHAR(100) DEFAULT NULL,                   -- inferred
  PRIMARY KEY (id),
  KEY idx_esm_ref (ref_tableName, ref_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ drug core ----
DROP TABLE IF EXISTS drug___single_drug;
CREATE TABLE drug___single_drug (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,           -- inferred
  drug_Name  VARCHAR(255) NOT NULL,                          -- inferred
  icon_Image VARCHAR(500) DEFAULT NULL,                      -- inferred (path "images/...")
  origin     VARCHAR(100) DEFAULT NULL,                      -- inferred (e.g. Plant)
  family_Name VARCHAR(255) DEFAULT NULL,                     -- inferred
  image_tag  VARCHAR(500) DEFAULT NULL,                      -- inferred
  strength   VARCHAR(255) DEFAULT NULL,                      -- inferred
  PRIMARY KEY (id),
  UNIQUE KEY uq_drug_name (drug_Name)                        -- supports scientific/duplicate-name check (not in the real DB as far as known)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___single_drug_names;
CREATE TABLE drug___single_drug_names (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,             -- inferred
  drug_id  INT UNSIGNED NOT NULL,                            -- inferred (FK drug___single_drug.id)
  language TINYINT UNSIGNED DEFAULT NULL,                    -- inferred: 0 Common,1 Scientific,2 Sanskrit,3 Hindi,4 Urdu,5 Tamil,6 Malayalam (confirmed from section_general_drugs.php)
  name     VARCHAR(500) DEFAULT NULL,                        -- inferred
  PRIMARY KEY (id),
  KEY idx_names_drug (drug_id, language),
  KEY idx_names_name (name(191))                             -- lookup for scientific-name duplicate checks
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___part;
CREATE TABLE drug___part (
  id   INT UNSIGNED NOT NULL AUTO_INCREMENT,                 -- inferred
  part VARCHAR(100) DEFAULT NULL,                            -- inferred
  PRIMARY KEY (id),
  UNIQUE KEY uq_part (part)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- NOTE: no FOREIGN KEY constraints are declared; the "FK" comments are conventions only (as in the original code).

DROP TABLE IF EXISTS drug___part_used;
CREATE TABLE drug___part_used (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,    -- inferred
  single_drug_id    INT UNSIGNED NOT NULL,                   -- inferred
  part_used_id      INT UNSIGNED DEFAULT NULL,               -- inferred (FK drug___part.id)
  name_of_partUsed  VARCHAR(255) DEFAULT NULL,               -- inferred
  property_partUsed TEXT DEFAULT NULL,                       -- inferred
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- decision record 0003, section 7: the Adulterants table under Parts Used (also created by db/ai_import.sql when missing)
DROP TABLE IF EXISTS drug___adulterants;
CREATE TABLE drug___adulterants (
  id                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  single_drug_id         INT UNSIGNED NOT NULL,                   -- FK drug___single_drug.id
  adulterant_name        VARCHAR(255) DEFAULT NULL,
  scientific_name        VARCHAR(255) DEFAULT NULL,
  common_name            VARCHAR(255) DEFAULT NULL,
  part_used              VARCHAR(255) DEFAULT NULL,
  adulterant_description TEXT DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------- drug sections ----
DROP TABLE IF EXISTS drug___natural_content;
CREATE TABLE drug___natural_content (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,       -- inferred
  single_drug_id INT UNSIGNED NOT NULL,                      -- inferred
  type           TINYINT DEFAULT NULL,                       -- inferred: 0 Major Nutrients/Chemicals, 1 Major Phyto Chemical
  category       VARCHAR(255) DEFAULT NULL,                  -- inferred
  sub_category   VARCHAR(255) DEFAULT NULL,                  -- inferred
  phyto_chemical VARCHAR(500) DEFAULT NULL,                  -- inferred
  parts_used     VARCHAR(255) DEFAULT NULL,                  -- inferred
  range_of_value VARCHAR(255) DEFAULT NULL,                  -- inferred
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___medical_uses;
CREATE TABLE drug___medical_uses (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,     -- inferred
  single_drug_id   INT UNSIGNED NOT NULL,                    -- inferred
  medical_use_Type TINYINT DEFAULT NULL,                     -- inferred: 0 Classical Indications, 1 Pharmacological Study
  type             TINYINT DEFAULT NULL,                     -- inferred: 0 Therapeutic action, 1 In diseases, 2 In signs & symptoms
  diseases         VARCHAR(500) DEFAULT NULL,                -- inferred
  disease_condition VARCHAR(500) DEFAULT NULL,               -- inferred
  part_used_id     INT UNSIGNED DEFAULT NULL,                -- inferred (FK drug___part.id)
  ROA              VARCHAR(100) DEFAULT NULL,                -- inferred
  dosage_form      VARCHAR(255) DEFAULT NULL,                -- inferred
  dosage           VARCHAR(255) DEFAULT NULL,                -- inferred
  referene         VARCHAR(500) DEFAULT NULL,                -- inferred (typo is original); the SOM-Reference (0003)
  evidence_level   VARCHAR(40) DEFAULT NULL,                 -- Evidence Level (0003, Medical uses): "(RCT, Level 1b)", "Classical"
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___experimental_pharmacology;
CREATE TABLE drug___experimental_pharmacology (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,       -- inferred
  single_drug_id INT UNSIGNED NOT NULL,                      -- inferred
  main_heading   TEXT DEFAULT NULL,                          -- inferred
  -- decision record 0003, section 10 (db/ai_import.sql adds them to an existing database); Admin rows keep NULL
  model          VARCHAR(255) DEFAULT NULL,                  -- in vitro, or the animal and species
  preparation    VARCHAR(500) DEFAULT NULL,                  -- the extract or compound tested
  dose           VARCHAR(255) DEFAULT NULL,                  -- with its unit
  evidence_level VARCHAR(40) DEFAULT NULL,                   -- the OCEBM label, "(Animal, Level 5)"
  conclusion     TEXT DEFAULT NULL,                          -- one sentence
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___basic_pharmacology;
CREATE TABLE drug___basic_pharmacology (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,       -- inferred
  single_drug_id INT UNSIGNED NOT NULL,                      -- inferred
  main__heading  TEXT DEFAULT NULL,                          -- inferred (double underscore is original)
  index_sort     INT DEFAULT NULL,                           -- inferred
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___clinical_pharmacology;
CREATE TABLE drug___clinical_pharmacology (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,       -- inferred
  single_drug_id INT UNSIGNED NOT NULL,                      -- inferred
  main_heading   TEXT DEFAULT NULL,                          -- inferred
  -- decision record 0003, section 11 (db/ai_import.sql adds them to an existing database); Admin rows keep NULL
  subject        VARCHAR(500) DEFAULT NULL,                  -- who was studied
  preparation    VARCHAR(500) DEFAULT NULL,                  -- the preparation given
  route          VARCHAR(255) DEFAULT NULL,                  -- the route
  evidence_base  VARCHAR(500) DEFAULT NULL,                  -- the study design and size
  evidence_level VARCHAR(40) DEFAULT NULL,                   -- the OCEBM label, "(RCT, Level 1b)"
  grade_basis    VARCHAR(500) DEFAULT NULL,                  -- why that level
  conclusion     TEXT DEFAULT NULL,                          -- one sentence
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___pharmacokinetics;
CREATE TABLE drug___pharmacokinetics (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,       -- inferred
  single_drug_id INT UNSIGNED NOT NULL,                      -- inferred
  main_heading   TEXT DEFAULT NULL,                          -- inferred
  index_sort     INT DEFAULT NULL,                           -- inferred
  -- decision record 0003, section 13 (also added by ai_import.sql): the columns of the one table this section is
  subject        VARCHAR(255) DEFAULT NULL,                  -- Whole drug or phytochemical
  evidence_level VARCHAR(40) DEFAULT NULL,                   -- the OCEBM label, "(RCT, Level 1b)"
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___pharmacodynamics;
CREATE TABLE drug___pharmacodynamics (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,       -- inferred
  single_drug_id INT UNSIGNED NOT NULL,                      -- inferred
  main_heading   TEXT DEFAULT NULL,                          -- inferred
  index_sort     INT DEFAULT NULL,                           -- inferred
  sub_heading    TEXT DEFAULT NULL,                          -- inferred
  -- decision record 0002, E14.6 (also added by ai_import.sql): columns of the tables at index_sort 1, 6 and 7
  phytochemical  VARCHAR(255) DEFAULT NULL,                  -- Compound (1) / Phytochemical (6, 7)
  effect         TEXT DEFAULT NULL,                          -- Effect (1)
  mechanism      TEXT DEFAULT NULL,                          -- Mechanism (6, 7)
  severity       VARCHAR(20) DEFAULT NULL,                   -- Severity (6, 7): Mild, Moderate, Severe, Not stated
  -- decision record 0002, E15.4 (also added by ai_import.sql): the Model column of index_sort 13
  model          VARCHAR(255) DEFAULT NULL,                  -- Model (13, Preclinical Pharmacological Findings)
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___pharmacovigilance;
CREATE TABLE drug___pharmacovigilance (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,       -- inferred
  single_drug_id INT UNSIGNED NOT NULL,                      -- inferred
  main_heading   TEXT DEFAULT NULL,                          -- inferred
  index_sort     INT DEFAULT NULL,                           -- inferred: 0..9 fixed headings (see docs/drugs-schema-reconstructed.md)
  sub_heading    TEXT DEFAULT NULL,                          -- inferred
  -- decision record 0002, E14.6 (also added by ai_import.sql): columns of the tables at index_sort 0, 1, 3-8
  phytochemical  VARCHAR(255) DEFAULT NULL,                  -- Phytochemical or whole drug (0, 1, 3-6)
  severity       VARCHAR(20) DEFAULT NULL,                   -- Severity (0, 1, 3-6): Mild, Moderate, Severe, Not stated
  advice         VARCHAR(20) DEFAULT NULL,                   -- Advice (3-8): Avoid, Caution, Monitor
  category       VARCHAR(255) DEFAULT NULL,                  -- Category (7, 8), as a source states it
  trimester      VARCHAR(100) DEFAULT NULL,                  -- Trimester (7)
  exposure       TEXT DEFAULT NULL,                          -- Exposure / preparation (7, 8)
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___dosage_form;
CREATE TABLE drug___dosage_form (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT, -- inferred
  single_drug_id        INT UNSIGNED NOT NULL,               -- inferred
  part_used             VARCHAR(255) DEFAULT NULL,           -- inferred
  brand_name            VARCHAR(255) DEFAULT NULL,           -- inferred
  content_specification VARCHAR(500) DEFAULT NULL,           -- inferred
  company               VARCHAR(255) DEFAULT NULL,           -- inferred
  dosage_form           VARCHAR(255) DEFAULT NULL,           -- inferred
  form_used_inside      VARCHAR(255) DEFAULT NULL,           -- inferred
  roa                   VARCHAR(100) DEFAULT NULL,           -- inferred
  dosage                VARCHAR(255) DEFAULT NULL,           -- inferred
  uses                  TEXT DEFAULT NULL,                   -- inferred
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___food_form_used;
CREATE TABLE drug___food_form_used (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,      -- inferred
  single_drug_id  INT UNSIGNED NOT NULL,                     -- inferred
  food_form_used  VARCHAR(255) DEFAULT NULL,                 -- inferred
  name_of_product VARCHAR(255) DEFAULT NULL,                 -- inferred
  parts_used      VARCHAR(255) DEFAULT NULL,                 -- inferred
  company_name    VARCHAR(255) DEFAULT NULL,                 -- inferred
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___important_formulations;
CREATE TABLE drug___important_formulations (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,    -- inferred
  single_drug_id    INT UNSIGNED NOT NULL,                   -- inferred
  formulation       VARCHAR(500) DEFAULT NULL,               -- inferred
  parts_used        VARCHAR(255) DEFAULT NULL,               -- inferred
  system_of_medicine VARCHAR(255) DEFAULT NULL,              -- inferred
  dosage_form_under VARCHAR(255) DEFAULT NULL,               -- inferred
  dosage_form_som   VARCHAR(255) DEFAULT NULL,               -- inferred
  refrence          VARCHAR(500) DEFAULT NULL,               -- inferred (typo is original)
  -- decision record 0002, E15.6 (also added by ai_import.sql): Main, Minor or Unclassified, its source, and the relationship
  classification    VARCHAR(20) DEFAULT NULL,                -- Main, Minor or Unclassified
  classification_source VARCHAR(1000) DEFAULT NULL,          -- "Label (url)" of the source that states Main or Minor
  relationship      VARCHAR(40) DEFAULT NULL,                -- Named after the Drug, or Contains it as an ingredient
  -- decision record 0003, Important formulations (db/ai_import.sql adds it to an existing database); Admin rows keep NULL
  quantity          VARCHAR(100) DEFAULT NULL,               -- the Drug's quantity in the formulation (AFI amount), orders the rows
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___lab_values;
CREATE TABLE drug___lab_values (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,       -- inferred
  single_drug_id INT UNSIGNED NOT NULL,                      -- inferred
  type           VARCHAR(100) DEFAULT NULL,                  -- inferred (Physical / Chemical / Microscopic / ... Test)
  part_used      VARCHAR(255) DEFAULT NULL,                  -- inferred
  test_for       VARCHAR(255) DEFAULT NULL,                  -- inferred
  test_name      VARCHAR(255) DEFAULT NULL,                  -- inferred
  refrence_value VARCHAR(500) DEFAULT NULL,                  -- inferred (typo is original)
  index_sort     INT DEFAULT NULL,                           -- inferred
  -- decision record 0003, Lab values (db/ai_import.sql adds them to an existing database); Admin rows keep NULL
  sub_heading    VARCHAR(255) DEFAULT NULL,                  -- the Subheading under the Heading (type)
  phytochemical  VARCHAR(255) DEFAULT NULL,                  -- Name of Drug / Signature Phytochemical; NULL: the Drug
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS drug___legal_status;
CREATE TABLE drug___legal_status (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,       -- inferred
  single_drug_id INT UNSIGNED NOT NULL,                      -- inferred
  legal_status   VARCHAR(255) DEFAULT NULL,                  -- inferred
  refrence       VARCHAR(500) DEFAULT NULL,                  -- inferred: CAMP / IUCN / CITES (typo is original)
  parts_used     VARCHAR(255) DEFAULT NULL,                  -- inferred
  -- decision record 0003, section 20 (db/ai_import.sql adds it to an existing database); Admin rows keep NULL
  classification_name VARCHAR(255) DEFAULT NULL,             -- IUCN Conservation Status, CITES, CAMP, Schedule E(1) ...
  PRIMARY KEY (id),
  KEY idx_single_drug_id (single_drug_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Formula-module table that the Drugs "Important Formulations" modal also reads
-- (SELECT DISTINCT name,id FROM for___general). Created empty; Formula is out of demo scope.
DROP TABLE IF EXISTS for___general;
CREATE TABLE for___general (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,    -- inferred
  name              VARCHAR(500) DEFAULT NULL,               -- inferred
  division          VARCHAR(255) DEFAULT NULL,               -- inferred
  dosage_form       VARCHAR(255) DEFAULT NULL,               -- inferred
  dosage_form_under VARCHAR(255) DEFAULT NULL,               -- inferred
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
