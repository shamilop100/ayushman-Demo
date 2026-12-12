-- DEMO natural-content categories for `ayushman_demo`. Synthetic placeholder rows.
--
-- Why: the Natural Content "Category" suggestions (<datalist id="category_nc"> in the
-- add/edit modals) list every distinct category already saved in
-- drug___natural_content. The demo seed had only a handful of rows, so the list was
-- nearly empty. These rows give it the same category vocabulary as the live site.
--
-- Safe to run more than once, and on a database that already has user edits:
--   * a category is only added when no row has it yet (compared after TRIM, using the
--     column's case-insensitive collation, so an existing "glycoside" covers "Glycoside");
--   * each added row gets its 'NATURAL CONTENT' note (the drug page INNER JOINs notes,
--     so a row without one would not show), and rows that already have one are skipped.
-- Insert-only: never updates or deletes existing data.
--
-- Run by setup.ps1 after seed.sql. To patch an existing demo database without
-- resetting it, stream this file into mysql connected to ayushman_demo.
-- Checked by tests/check_natural_content_categories.php.

SELECT IF(DATABASE() <=> 'ayushman_demo', 1, (SELECT 1 UNION ALL SELECT 2)) AS guard_database_is_ayushman_demo;

SET NAMES utf8mb4;

DROP TEMPORARY TABLE IF EXISTS demo_nc_categories;
CREATE TEMPORARY TABLE demo_nc_categories (
  single_drug_id INT UNSIGNED NOT NULL,
  type           TINYINT      NOT NULL,   -- 0 Major Nutrients/Chemicals, 1 Major Phyto Chemical
  category       VARCHAR(255) NOT NULL,
  phyto_chemical VARCHAR(500) NOT NULL,   -- unique per row; used to find the row again for its note
  parts_used     VARCHAR(255) NOT NULL,
  range_of_value VARCHAR(255) NOT NULL
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO demo_nc_categories (single_drug_id, type, category, phyto_chemical, parts_used, range_of_value) VALUES
 ( 2, 0, 'Proteins',             'Demo proteins compound', 'Root', 'Demo value'),
 ( 3, 1, 'Aldehydes',            'Demo aldehydes compound', 'Leaf', 'Demo value'),
 ( 4, 1, 'Alkaloid',             'Demo alkaloid compound', 'Seed', 'Demo value'),
 ( 5, 1, 'Alkaloids',            'Demo alkaloids compound', 'Bark', 'Demo value'),
 ( 6, 1, 'Anthocyanins',         'Demo anthocyanins compound', 'Fruit', 'Demo value'),
 ( 8, 1, 'Anthraquinone',        'Demo anthraquinone compound', 'Stem', 'Demo value'),
 ( 9, 1, 'Benzodioxoles',        'Demo benzodioxoles compound', 'Flower', 'Demo value'),
 (10, 0, 'Carbohydrates',        'Demo carbohydrates compound', 'Root', 'Demo value'),
 (11, 1, 'Coumarins',            'Demo coumarins compound', 'Leaf', 'Demo value'),
 (12, 1, 'Essential oil',        'Demo essential oil compound', 'Seed', 'Demo value'),
 (13, 0, 'Fat',                  'Demo fat compound', 'Bark', 'Demo value'),
 (14, 0, 'Fats and oils',        'Demo fats and oils compound', 'Fruit', 'Demo value'),
 (15, 0, 'Fatty acids',          'Demo fatty acids compound', 'Stem', 'Demo value'),
 (16, 1, 'Flavan-3-ols',         'Demo flavan-3-ols compound', 'Flower', 'Demo value'),
 (17, 1, 'flavone glycosides',   'Demo flavone glycosides compound', 'Root', 'Demo value'),
 (18, 1, 'Flavonoid',            'Demo flavonoid compound', 'Leaf', 'Demo value'),
 (19, 1, 'Flavonoids',           'Demo flavonoids compound', 'Seed', 'Demo value'),
 (20, 1, 'Flavonols',            'Demo flavonols compound', 'Bark', 'Demo value'),
 (21, 1, 'Glycoside',            'Demo glycoside compound', 'Fruit', 'Demo value'),
 (22, 1, 'Iridoid',              'Demo iridoid compound', 'Stem', 'Demo value'),
 (23, 1, 'Isoflavones',          'Demo isoflavones compound', 'Flower', 'Demo value'),
 (24, 0, 'Lectin',               'Demo lectin compound', 'Root', 'Demo value'),
 (25, 1, 'Lignan glycosides',    'Demo lignan glycosides compound', 'Leaf', 'Demo value'),
 ( 2, 0, 'Micro Nutrients',      'Demo micro nutrients compound', 'Seed', 'Demo value'),
 ( 3, 1, 'Mono terpenes',        'Demo mono terpenes compound', 'Bark', 'Demo value'),
 ( 4, 1, 'Naphtho hydroquinone', 'Demo naphtho hydroquinone compound', 'Fruit', 'Demo value'),
 ( 5, 1, 'Phenolic acid',        'Demo phenolic acid compound', 'Stem', 'Demo value'),
 ( 6, 1, 'Phenolic acids',       'Demo phenolic acids compound', 'Flower', 'Demo value'),
 ( 8, 1, 'Phenolic Compounds',   'Demo phenolic compounds compound', 'Root', 'Demo value'),
 ( 9, 1, 'Poly phenol',          'Demo poly phenol compound', 'Leaf', 'Demo value'),
 (10, 0, 'Protein',              'Demo protein compound', 'Seed', 'Demo value'),
 (11, 1, 'Saponin',              'Demo saponin compound', 'Bark', 'Demo value'),
 (12, 1, 'Sesqui terpenes',      'Demo sesqui terpenes compound', 'Fruit', 'Demo value'),
 (13, 1, 'Sterols',              'Demo sterols compound', 'Stem', 'Demo value'),
 (14, 1, 'Tannins',              'Demo tannins compound', 'Flower', 'Demo value'),
 (15, 1, 'Terpenes',             'Demo terpenes compound', 'Root', 'Demo value'),
 (16, 1, 'Terpenoids',           'Demo terpenoids compound', 'Leaf', 'Demo value'),
 (17, 1, 'Triterpenoid',         'Demo triterpenoid compound', 'Seed', 'Demo value'),
 (18, 0, 'Vitamins',             'Demo vitamins compound', 'Bark', 'Demo value');

-- 1) one row per category that is not in the table yet
INSERT INTO drug___natural_content (single_drug_id, type, category, sub_category, phyto_chemical, parts_used, range_of_value)
SELECT s.single_drug_id, s.type, s.category, NULL, s.phyto_chemical, s.parts_used, s.range_of_value
FROM demo_nc_categories s
WHERE NOT EXISTS (
  SELECT 1 FROM drug___natural_content nc
  WHERE TRIM(REPLACE(REPLACE(REPLACE(nc.category, '	', ' '), '', ' '), '
', ' ')) = s.category
);

-- 2) the 'NATURAL CONTENT' note for each row added above (or by an earlier run)
INSERT INTO notes (heading, notes, link, link_word, photo, photo_tag, ref_tableName, ref_id, context)
SELECT 'Note', CONCAT('<p>Demo note for natural content: ', s.category, '.</p>'), NULL, NULL, NULL, NULL,
       'drug___natural_content', nc.id, 'NATURAL CONTENT'
FROM demo_nc_categories s
JOIN drug___natural_content nc
  ON nc.single_drug_id = s.single_drug_id AND nc.category = s.category AND nc.phyto_chemical = s.phyto_chemical
WHERE NOT EXISTS (
  SELECT 1 FROM notes n
  WHERE n.ref_tableName = 'drug___natural_content' AND n.context = 'NATURAL CONTENT' AND n.ref_id = nc.id
);

DROP TEMPORARY TABLE demo_nc_categories;
