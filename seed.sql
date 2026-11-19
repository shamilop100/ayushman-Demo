-- DEMO seed for `ayushman_demo`. All text below is synthetic placeholder content.
-- Expects schema.sql to be loaded first.
--
-- USERS: password hashes are NOT stored in this file. setup.ps1 must set two
-- variables IN THE SAME mysql SESSION that sources this file (user variables do
-- not survive across separate mysql invocations):
--     SET @admin_hash      = SHA2('<random admin password>', 256);
--     SET @subscriber_hash = SHA2('<random subscriber password>', 256);
-- (login_user_credential.PASSWORD must hold sha256(plain); see backend_login.php.)
-- PASSWORD is NOT NULL, so unset variables make the user INSERT fail loudly.

SELECT IF(DATABASE() <=> 'ayushman_demo', 1, (SELECT 1 UNION ALL SELECT 2)) AS guard_database_is_ayushman_demo;

SET NAMES utf8mb4;

-- ------------------------------------------------------------------ users --
INSERT INTO login_user_profile_data (id, name, adress, place, district, phone_1, phone_2, e_mail, remark, `MASTER`, status) VALUES
 (1, 'Demo Admin',      'Demo address', 'Demo place', 'Demo district', '0000000000', '', 'admin@demo.invalid',      'Demo admin (synthetic)',      1, 'Active'),
 (2, 'Demo Subscriber', 'Demo address', 'Demo place', 'Demo district', '0000000000', '', 'subscriber@demo.invalid', 'Demo subscriber (synthetic)', 0, 'Active');

INSERT INTO login_user_credential (id, user_id, login_id, `PASSWORD`, status) VALUES
 (1, 1, 'demo_admin',      @admin_hash,      'Active'),
 (2, 2, 'demo_subscriber', @subscriber_hash, 'Active');

INSERT INTO login_user_role (user_credential_id, role_id, status) VALUES
 (1, 1, 'Active'),   -- ADMIN
 (2, 2, 'Active');   -- SUBSCRIBER

-- ------------------------------------------------------------ part lookup --
INSERT INTO drug___part (id, part) VALUES
 (1,'Root'),(2,'Stem'),(3,'Leaf'),(4,'Fruit'),(5,'Seed'),(6,'Flower'),(7,'Bark'),(8,'Whole plant');

INSERT INTO efficency_set (id, efficency_indicator) VALUES
 (1,'Traditional use'),(2,'Preclinical evidence'),(3,'Clinical evidence');

-- ------------------------------------------------- stub drugs (list/pager) --
-- Name, family and origin only (+ scientific-name row for duplicate checks).
INSERT INTO drug___single_drug (id, drug_Name, icon_Image, origin, family_Name, image_tag, strength) VALUES
 ( 2,'Ashwagandha',  NULL,'Plant','Solanaceae',     NULL,NULL),
 ( 3,'Tulsi',        NULL,'Plant','Lamiaceae',      NULL,NULL),
 ( 4,'Neem',         NULL,'Plant','Meliaceae',      NULL,NULL),
 ( 5,'Guduchi',      NULL,'Plant','Menispermaceae', NULL,NULL),
 ( 6,'Brahmi',       NULL,'Plant','Plantaginaceae', NULL,NULL),
 ( 7,'Amalaki',      NULL,'Plant','Phyllanthaceae', NULL,NULL),
 ( 8,'Haritaki',     NULL,'Plant','Combretaceae',   NULL,NULL),
 ( 9,'Bibhitaki',    NULL,'Plant','Combretaceae',   NULL,NULL),
 (10,'Shatavari',    NULL,'Plant','Asparagaceae',   NULL,NULL),
 (11,'Haridra',      NULL,'Plant','Zingiberaceae',  NULL,NULL),
 (12,'Arjuna',       NULL,'Plant','Combretaceae',   NULL,NULL),
 (13,'Kalmegh',      NULL,'Plant','Acanthaceae',    NULL,NULL),
 (14,'Shankhpushpi', NULL,'Plant','Convolvulaceae', NULL,NULL),
 (15,'Vasa',         NULL,'Plant','Acanthaceae',    NULL,NULL),
 (16,'Pippali',      NULL,'Plant','Piperaceae',     NULL,NULL),
 (17,'Shunthi',      NULL,'Plant','Zingiberaceae',  NULL,NULL),
 (18,'Yashtimadhu',  NULL,'Plant','Fabaceae',       NULL,NULL),
 (19,'Punarnava',    NULL,'Plant','Nyctaginaceae',  NULL,NULL),
 (20,'Bhumyamalaki', NULL,'Plant','Phyllanthaceae', NULL,NULL),
 (21,'Kutki',        NULL,'Plant','Plantaginaceae', NULL,NULL),
 (22,'Gokshura',     NULL,'Plant','Zygophyllaceae', NULL,NULL),
 (23,'Bala',         NULL,'Plant','Malvaceae',      NULL,NULL),
 (24,'Ashoka',       NULL,'Plant','Fabaceae',       NULL,NULL),
 (25,'Lodhra',       NULL,'Plant','Symplocaceae',   NULL,NULL);

INSERT INTO drug___single_drug_names (drug_id, language, name) VALUES
 ( 2,1,'Withania somnifera'),   ( 3,1,'Ocimum tenuiflorum'),     ( 4,1,'Azadirachta indica'),
 ( 5,1,'Tinospora cordifolia'), ( 6,1,'Bacopa monnieri'),        ( 7,1,'Phyllanthus emblica'),
 ( 8,1,'Terminalia chebula'),   ( 9,1,'Terminalia bellirica'),   (10,1,'Asparagus racemosus'),
 (11,1,'Curcuma longa'),        (12,1,'Terminalia arjuna'),      (13,1,'Andrographis paniculata'),
 (14,1,'Convolvulus prostratus'),(15,1,'Justicia adhatoda'),     (16,1,'Piper longum'),
 (17,1,'Zingiber officinale'),  (18,1,'Glycyrrhiza glabra'),     (19,1,'Boerhavia diffusa'),
 (20,1,'Phyllanthus niruri'),   (21,1,'Picrorhiza kurroa'),      (22,1,'Tribulus terrestris'),
 (23,1,'Sida cordifolia'),      (24,1,'Saraca asoca'),           (25,1,'Symplocos racemosa');

-- ------------------------------------------- sample drug: Manjista (id 1) --
INSERT INTO drug___single_drug (id, drug_Name, icon_Image, origin, family_Name, image_tag, strength) VALUES
 (1, 'Manjista', 'images/demo_placeholder_plant.png', 'Plant', 'Rubiaceae', 'Manjista plant (demo placeholder)', 'Demo strength: placeholder');

INSERT INTO drug___single_drug_names (drug_id, language, name) VALUES
 (1,0,'Indian Madder'), (1,0,'Madder (demo)'),
 (1,1,'Rubia cordifolia'),
 (1,2,'Manjishtha'),
 (1,3,'Manjith'),
 (1,4,'Majeeth'),
 (1,5,'Manjitti'),
 (1,6,'Manjetti');

INSERT INTO drug___part_used (id, single_drug_id, part_used_id, name_of_partUsed, property_partUsed) VALUES
 (1, 1, 1, 'Root', 'Placeholder property text for the root (demo).'),
 (2, 1, 2, 'Stem', 'Placeholder property text for the stem (demo).');

-- Natural contents: type 0 = Major Nutrients/Chemicals, 1 = Major Phyto Chemical
INSERT INTO drug___natural_content (id, single_drug_id, type, category, sub_category, phyto_chemical, parts_used, range_of_value) VALUES
 (1, 1, 0, 'Carbohydrates',       'Sugars',        'Demo sugar compound A',     'Root',  '1.0 - 2.0 %'),
 (2, 1, 0, 'Micro Nutrients',     'Trace elements','Demo mineral B',            'Root',  '0.1 - 0.3 %'),
 (3, 1, 1, 'Anthraquinone',       'Glycosides',    'Demo anthraquinone C',      'Root',  '0.5 - 1.5 %'),
 (4, 1, 1, 'Naphtho hydroquinone','Aglycones',     'Demo naphthoquinone D',     'Stem',  'Trace');
-- The full category vocabulary (for the Category suggestions) is added by
-- natural_content_categories.sql, which setup.ps1 runs right after this file.

-- Medical uses: medical_use_Type 0 = Classical, 1 = Pharmacological Study
INSERT INTO drug___medical_uses (id, single_drug_id, medical_use_Type, type, diseases, disease_condition, part_used_id, ROA, dosage_form, dosage, referene) VALUES
 (1, 1, 0, 0, 'Therapeutic action (demo) A', 'Demo condition one', 1, 'Oral',    'Powder',  '1 - 3 g (demo)',  'Demo reference 1'),
 (2, 1, 0, 1, 'Demo disease B',              'Demo condition two', 1, 'Oral',    'Decoction','30 ml (demo)',   'Demo reference 2'),
 (3, 1, 1, 0, 'Pharmacological action (demo) C','Demo condition three',1,'Topical','Paste',  'q.s. (demo)',    'Demo reference 3'),
 (4, 1, 1, 2, 'Demo sign or symptom D',      'Demo condition four',2, 'Oral',    'Tablet',  '500 mg (demo)',  'Demo reference 4');

INSERT INTO efficency_set_map (ref_id, efficency_id, ref_tableName, context) VALUES
 (1, 1, 'drug___medical_uses', 'MEDICAL USERS'),
 (2, 1, 'drug___medical_uses', 'MEDICAL USERS'),
 (3, 2, 'drug___medical_uses', 'MEDICAL USERS'),
 (4, 3, 'drug___medical_uses', 'MEDICAL USERS');

INSERT INTO drug___experimental_pharmacology (id, single_drug_id, main_heading) VALUES
 (1, 1, 'Demo experimental heading: antioxidant activity'),
 (2, 1, 'Demo experimental heading: anti-inflammatory activity');

INSERT INTO drug___basic_pharmacology (id, single_drug_id, main__heading, index_sort) VALUES
 (1, 1, 'General Details (demo)', 1),
 (2, 1, 'Dosage (demo)',          2);

INSERT INTO drug___pharmacodynamics (id, single_drug_id, main_heading, index_sort, sub_heading) VALUES
 (1, 1, 'Mechanism of Action',        0, NULL),
 (2, 1, 'Dose-Response Relationship', 4, NULL);

INSERT INTO drug___pharmacovigilance (id, single_drug_id, main_heading, index_sort, sub_heading) VALUES
 (1, 1, 'Side Effects',                               0, NULL),
 (2, 1, 'Toxicity / Over dose',                       2, NULL),
 (3, 1, 'Precautions/Warning (in Diseases)',          5, NULL);

INSERT INTO drug___dosage_form (id, single_drug_id, part_used, brand_name, content_specification, company, dosage_form, form_used_inside, roa, dosage, uses) VALUES
 (1, 1, 'Root', 'Demo Brand', 'Demo content specification', 'Demo Company Pvt Ltd', 'Capsule', 'Gelatin capsule', 'Oral', '1 capsule twice daily (demo)', 'Demo uses text');

INSERT INTO drug___food_form_used (id, single_drug_id, food_form_used, name_of_product, parts_used, company_name) VALUES
 (1, 1, 'Herbal tea (demo)', 'Demo Herbal Tea', 'Root', 'Demo Foods Ltd');

INSERT INTO drug___lab_values (id, single_drug_id, type, part_used, test_for, test_name, refrence_value, index_sort) VALUES
 (1, 1, 'Physical Test',      'Root', 'Moisture',   'Loss on drying',          'Not more than 10 % (demo)', 1),
 (2, 1, 'Physical Test',      'Root', 'Ash',        'Total ash',               'Not more than 8 % (demo)',  2),
 (3, 1, 'Microscopic Test',   'Root', 'Identity',   'Quantitative Microscopy', 'Demo reference value',      3);

INSERT INTO drug___legal_status (id, single_drug_id, legal_status, refrence, parts_used) VALUES
 (1, 1, 'Demo status A', 'CAMP',  'Root'),
 (2, 1, 'Demo status B', 'IUCN',  'Root'),
 (3, 1, 'Demo status C', 'CITES', 'Root');

-- ---------------------------------------------------------------- notes ----
-- Free text lives in `notes`, attached through (ref_tableName, ref_id) + context.
-- link/link_word feed the "Link 1/2/3" rendering. photo = image under images/ (placeholder; file added later).
INSERT INTO notes (heading, notes, link, link_word, photo, photo_tag, ref_tableName, ref_id, context) VALUES
 -- General details narrative (ref_id = drug id)
 ('Description', '<p>Placeholder narrative paragraph about Manjista (demo). This text is synthetic and is not production content.</p>',
  'https://example.invalid/demo-link-1', 'Link 1', NULL, NULL, 'drug___single_drug', 1, 'SINGLE DRUG NOTES'),
 -- Parts used notes
 ('Parts used', '<p>Placeholder note on parts used (demo).</p>', NULL, NULL, NULL, NULL, 'drug___part_used', 1, 'PARTS USED NOTES'),
 ('Parts used', '<p>Placeholder note on parts used, row 2 (demo).</p>', NULL, NULL, NULL, NULL, 'drug___part_used', 2, 'PARTS USED NOTES'),
 -- Natural contents notes (one per row)
 ('Note', '<p>Demo note for natural content row 1.</p>', NULL, NULL, NULL, NULL, 'drug___natural_content', 1, 'NATURAL CONTENT'),
 ('Note', '<p>Demo note for natural content row 2.</p>', NULL, NULL, NULL, NULL, 'drug___natural_content', 2, 'NATURAL CONTENT'),
 ('Note', '<p>Demo note for natural content row 3.</p>', NULL, NULL, NULL, NULL, 'drug___natural_content', 3, 'NATURAL CONTENT'),
 ('Note', '<p>Demo note for natural content row 4.</p>', NULL, NULL, NULL, NULL, 'drug___natural_content', 4, 'NATURAL CONTENT'),
 -- Medical uses per-row note
 ('Note', '<p>Demo note for a medical use row.</p>', NULL, NULL, NULL, NULL, 'drug___medical_uses', 1, 'MEDICAL USERS'),
 -- Medical uses notes (ref_id = drug id), grouped by heading
 ('Unani',        '<p>Placeholder Unani note (demo).</p>',        NULL, NULL, NULL, NULL, 'drug___medical_uses', 1, 'MEDICAL USES NOTES'),
 ('Practical use','<p>Placeholder practical-use note (demo).</p>', NULL, NULL, NULL, NULL, 'drug___medical_uses', 1, 'MEDICAL USES NOTES'),
 ('Ayurveda',     '<p>Placeholder Ayurveda note (demo).</p>',      NULL, NULL, NULL, NULL, 'drug___medical_uses', 1, 'MEDICAL USES NOTES'),
 -- Experimental pharmacology (with thumbnail)
 ('Antioxidant activity', '<p>Placeholder experimental finding with <sup>superscript</sup> text (demo).</p>',
  NULL, NULL, 'images/demo_placeholder_plant.png', 'demo thumbnail', 'drug___experimental_pharmacology', 1, 'EXPERIMENTAL PHARMACOLOGY'),
 ('Anti-inflammatory activity', '<p>Placeholder experimental finding (demo).</p>',
  NULL, NULL, NULL, NULL, 'drug___experimental_pharmacology', 2, 'EXPERIMENTAL PHARMACOLOGY'),
 -- Basic pharmacology
 ('General Details', '<p>Placeholder basic pharmacology text (demo).</p>',
  'https://example.invalid/demo-link-2', 'Link 2', NULL, NULL, 'drug___basic_pharmacology', 1, 'BASIC PHARMACOLOGY'),
 ('Dosage', '<p>Placeholder dosage text (demo).</p>',
  'https://example.invalid/demo-link-3', 'Link 3', NULL, NULL, 'drug___basic_pharmacology', 2, 'BASIC PHARMACOLOGY'),
 -- Pharmacodynamics
 ('Mechanism of Action', '<p>Placeholder mechanism of action (demo).</p>', NULL, NULL, NULL, NULL, 'drug___pharmacodynamics', 1, 'PHARMACODYNAMICS'),
 ('Dose-Response Relationship', '<p>Placeholder dose-response text (demo).</p>', NULL, NULL, NULL, NULL, 'drug___pharmacodynamics', 2, 'PHARMACODYNAMICS'),
 -- Pharmacovigilance
 ('Side Effects', '<p>Placeholder side-effect text (demo).</p>', NULL, NULL, NULL, NULL, 'drug___pharmacovigilance', 1, 'PHARMACOVIGILANCE'),
 ('Toxicity / Over dose', '<p>Placeholder toxicity text (demo).</p>', NULL, NULL, NULL, NULL, 'drug___pharmacovigilance', 2, 'PHARMACOVIGILANCE'),
 ('Precautions/Warning (in Diseases)', '<p>Placeholder precaution text (demo).</p>', NULL, NULL, NULL, NULL, 'drug___pharmacovigilance', 3, 'PHARMACOVIGILANCE'),
 -- Dosage forms / food forms / lab values / legal status
 ('Note', '<p>Demo dosage-form note.</p>',   NULL, NULL, NULL, NULL, 'drug___dosage_form',   1, 'DOSAGE FORM'),
 ('Note', '<p>Demo food-form note.</p>',     NULL, NULL, NULL, NULL, 'drug___food_form_used',1, 'FOOD FORM USED'),
 ('Note', '<p>Demo lab-value note 1.</p>',  NULL, NULL, NULL, NULL, 'drug___lab_values',    1, 'LAB VALUES'),
 ('Note', '<p>Demo lab-value note 2.</p>',  NULL, NULL, NULL, NULL, 'drug___lab_values',    2, 'LAB VALUES'),
 ('Note', '<p>Demo lab-value note 3.</p>',  NULL, NULL, NULL, NULL, 'drug___lab_values',    3, 'LAB VALUES'),
 ('Note', '<p>Demo legal-status note 1.</p>', NULL, NULL, NULL, NULL, 'drug___legal_status', 1, 'LEGAL STATUS'),
 ('Note', '<p>Demo legal-status note 2.</p>', NULL, NULL, NULL, NULL, 'drug___legal_status', 2, 'LEGAL STATUS'),
 ('Note', '<p>Demo legal-status note 3.</p>', NULL, NULL, NULL, NULL, 'drug___legal_status', 3, 'LEGAL STATUS');
