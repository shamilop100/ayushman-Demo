"""Every SQL query of the public Drug pages, copied unchanged from the PHP files (decision Q9).

Generated from the PHP sources: each constant is named <PHP file>__<PHP variable>. Queries PHP built by pasting
a value into the SQL text (mysqli_query) are at the end, with "?" placeholders instead.
"""

# sql_querys_drugs.php
SQL_QUERYS_DRUGS__QUERY_SELECT_PARTS_USED = "\nSELECT *,\n/*0. get the part using part_id*/\n(\nSELECT drug___part.part\nFROM drug___part\nWHERE drug___part.id=sdpu.part_used_id) part\nFROM \n/*1. select the parts_used of the choosen single drug*/\n(SELECT * FROM  drug___part_used\nWHERE drug___part_used.single_drug_id = ?) sdpu\nINNER JOIN \n(\n/*2. select the notes that are of the section parts used of every drug*/\nSELECT *\nFROM notes\nWHERE notes.ref_tableName ='drug___part_used' AND notes.context ='PARTS USED NOTES' OR notes.context = 'PARTS USED NOTES ADDITIONAL') nts \n/*3. inner join the results of (1.) and (2.) accordingly*/\nON nts.ref_id = sdpu.id\nORDER BY nts.ref_id, nts.context"

# sql_querys_drugs.php
SQL_QUERYS_DRUGS__QUERY_DRUG___NATURAL_CONTENT = 'SELECT * FROM `drug___natural_content` where single_drug_id=?'

# sql_querys_drugs.php
SQL_QUERYS_DRUGS__QUERY_DRUG___MEDICAL_USES = 'SELECT * FROM `drug___medical_uses` where single_drug_id=?'

# sql_querys_drugs.php
SQL_QUERYS_DRUGS__QUERY_SELECT_EXP = "SELECT * FROM drug___experimental_pharmacology INNER JOIN notes ON notes.ref_id=drug___experimental_pharmacology.id WHERE  drug___experimental_pharmacology.single_drug_id=? AND notes.ref_tableName='drug___experimental_pharmacology' AND notes.context='EXPERIMENTAL PHARMACOLOGY' order by drug___experimental_pharmacology.main_heading,drug___experimental_pharmacology.id"

# sql_querys_drugs.php
SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___CLINICAL_PHARMACOLOGY = "SELECT * FROM drug___clinical_pharmacology INNER JOIN notes ON notes.ref_id=drug___clinical_pharmacology.id WHERE  drug___clinical_pharmacology.single_drug_id=? AND notes.ref_tableName='drug___clinical_pharmacology' AND notes.context='CLINICAL PHARMACOLOGY' order by drug___clinical_pharmacology.main_heading,drug___clinical_pharmacology.id ASC"

# sql_querys_drugs.php
SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___BASIC_PHARMACOLOGY = "SELECT * FROM drug___basic_pharmacology INNER JOIN notes ON notes.ref_id=drug___basic_pharmacology.id WHERE  drug___basic_pharmacology.single_drug_id=? AND notes.ref_tableName='drug___basic_pharmacology' AND notes.context='BASIC PHARMACOLOGY' order by index_sort"

# sql_querys_drugs.php
SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___PHARMACOKINETICS = "SELECT * FROM drug___pharmacokinetics INNER JOIN notes ON notes.ref_id=drug___pharmacokinetics.id WHERE  drug___pharmacokinetics.single_drug_id=? AND notes.ref_tableName='drug___pharmacokinetics' AND notes.context='PHARMACOKINETICS' order by index_sort,drug___pharmacokinetics.id"

# sql_querys_drugs.php
SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___PHARMACODYNAMICS = "SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST\nFROM drug___pharmacodynamics\nINNER JOIN notes ON notes.ref_id=drug___pharmacodynamics.id\nWHERE drug___pharmacodynamics.single_drug_id=? AND notes.ref_tableName='drug___pharmacodynamics' AND notes.context='PHARMACODYNAMICS'\nORDER BY index_sort,drug___pharmacodynamics.id"

# sql_querys_drugs.php
SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___PHARMACOVIGILANCE = "SELECT * FROM drug___pharmacovigilance INNER JOIN notes ON notes.ref_id=drug___pharmacovigilance.id WHERE  drug___pharmacovigilance.single_drug_id=? AND notes.ref_tableName='drug___pharmacovigilance' AND notes.context='PHARMACOVIGILANCE'  order by index_sort,drug___pharmacovigilance.id"

# sql_querys_drugs.php
SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___DOSAGE_FORM = "SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(\nSELECT `drug_Name`\nFROM `drug___single_drug`\nWHERE id=drug___dosage_form.single_drug_id) NAME_DRUG\nFROM `drug___dosage_form`\nINNER JOIN notes ON notes.ref_id=drug___dosage_form.id\nWHERE drug___dosage_form.single_drug_id=? AND notes.ref_tableName='drug___dosage_form' AND notes.context='DOSAGE FORM'\nORDER BY drug___dosage_form.id"

# sql_querys_drugs.php
SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___FOOD_FORM_USED = "  SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(\nSELECT `drug_Name`\nFROM `drug___single_drug`\nWHERE id=drug___food_form_used.single_drug_id) NAME_DRUG\nFROM `drug___food_form_used`\nINNER JOIN notes ON notes.ref_id=drug___food_form_used.id\nWHERE drug___food_form_used.single_drug_id=? AND notes.ref_tableName='drug___food_form_used' AND notes.context='FOOD FORM USED'\nORDER BY drug___food_form_used.id"

# sql_querys_drugs.php; ORDER BY classification added (decision record 0002, E15.6: Main, Unclassified, Minor)
SQL_QUERYS_DRUGS__QUERY_SELECT_IMPORTANT_FORMULATIONS = " SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(\nSELECT `drug_Name`\nFROM `drug___single_drug`\nWHERE id=drug___important_formulations.single_drug_id) NAME_DRUG\nFROM `drug___important_formulations`\nINNER JOIN notes ON notes.ref_id=drug___important_formulations.id\nWHERE drug___important_formulations.single_drug_id=?\n AND notes.ref_tableName='drug___important_formulations' AND notes.context='IMPORTANT FORMULATION'\nORDER BY CASE drug___important_formulations.system_of_medicine WHEN '0' THEN 0 WHEN '2' THEN 1 WHEN '3' THEN 2 WHEN '1' THEN 3 WHEN '8' THEN 4 ELSE 5 END,\ndrug___important_formulations.system_of_medicine,\ndrug___important_formulations.id"

# sql_querys_drugs.php
SQL_QUERYS_DRUGS__QUERY_DRUG___LAB_VALUES = 'SELECT * FROM `drug___lab_values` where single_drug_id=?'

# sql_querys_drugs.php
SQL_QUERYS_DRUGS__QUERY_SELECT_LEGAL_STATUS = " SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(\nSELECT `drug_Name`\nFROM `drug___single_drug`\nWHERE id=drug___legal_status.single_drug_id) NAME_DRUG\nFROM `drug___legal_status`\nINNER JOIN notes ON notes.ref_id=drug___legal_status.id\nWHERE drug___legal_status.single_drug_id=? AND notes.ref_tableName='drug___legal_status' AND notes.context='LEGAL STATUS'\nORDER BY drug___legal_status.id"

# User/Drugs/front_end/General_drugs/section_general_drugs.php
SECTION_GENERAL_DRUGS__STMT_SELCT_GENERAL_NOTES = 'SELECT * FROM notes WHERE ref_tableName=? and ref_id=? and context=? order by heading DESC'

# User/Drugs/front_end/Lab_Values/section_lab_values.php
SECTION_LAB_VALUES__QUERY_SELECT_DRUG___LAB_VALUES = "SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(\nSELECT `drug_Name`\nFROM `drug___single_drug`\nWHERE id=drug___lab_values.single_drug_id) NAME_DRUG\nFROM `drug___lab_values`\nINNER JOIN notes ON notes.ref_id=drug___lab_values.id\nWHERE drug___lab_values.single_drug_id=? AND notes.ref_tableName='drug___lab_values' AND notes.context='LAB VALUES'\nORDER BY index_sort, TYPE, drug___lab_values.id "

# User/Drugs/front_end/Medical_Users/section_medical_users.php
# decision record 0003, Medical uses (M6): evidence_level added (the Evidence Level column)
SECTION_MEDICAL_USERS__QUERY_SELECT_MEDICAL_USERS = "SELECT *, if(NOTES_HEADING = '' AND NOTES_NOTES ='' AND NOTES_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST\nFROM(\nSELECT DMU.single_drug_id DMU_SINGLE_DRUG_ID,DMU.id DMU_ID,DMU.medical_use_Type DMU_USE_TYPE,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,\nDMU.part_used_id DMU_PART_USED_ID,DMU.ROA DMU_ROA,DMU.dosage_form DMU_DOSAGE_FORM,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE,DMU.evidence_level DMU_EVIDENCE_LEVEL\nFROM drug___medical_uses DMU\nWHERE DMU.single_drug_id=? AND DMU.medical_use_Type=0) AS MEDICAL_USES\nLEFT OUTER\nJOIN\n(\nSELECT notes.ID NOTES_ID,notes.link NOTES_LINK,notes.heading NOTES_HEADING,notes.notes NOTES_NOTES,notes.link_word NOTES_LINK_WORD,\nnotes.photo NOTES_PHOTO, notes.photo_tag NOTES_PHOTO_TAG,notes.ref_id NOTES_REF_ID\nFROM notes\nWHERE notes.REF_ID IN (\nSELECT ID\nFROM drug___medical_uses\nWHERE drug___medical_uses.single_drug_id=?) AND notes.context='MEDICAL USERS' AND notes.ref_tableName='drug___medical_uses') AS MEDICAL_USES_NOTES ON MEDICAL_USES.DMU_ID = MEDICAL_USES_NOTES.NOTES_REF_ID\nINNER JOIN drug___part DRUG_PART ON DMU_PART_USED_ID = DRUG_PART.id\nLEFT OUTER\nJOIN\n(\nSELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR ', ') EFF_EFFICENCY\nFROM(\nSELECT *,(\nSELECT efficency_indicator\nFROM efficency_set\nWHERE id=efficency_set_map.efficency_id) AS efficiency\nFROM efficency_set_map\nWHERE ref_id IN (\nSELECT ID\nFROM drug___medical_uses\nWHERE drug___medical_uses.single_drug_id=?) AND context='MEDICAL USERS' AND ref_tableName='drug___medical_uses') AS efficency_set\nGROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID  order by DMU_USE_TYPE"

# User/Drugs/front_end/Medical_Users/section_medical_users.php
SECTION_MEDICAL_USERS__QUERY_SELECT_MEDICAL_USERS_OTHER = "SELECT *, if(NOTES_HEADING = '' AND NOTES_NOTES ='' AND NOTES_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST\nFROM(\nSELECT DMU.single_drug_id DMU_SINGLE_DRUG_ID,DMU.id DMU_ID,DMU.medical_use_Type DMU_USE_TYPE,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,\nDMU.part_used_id DMU_PART_USED_ID,DMU.ROA DMU_ROA,DMU.dosage_form DMU_DOSAGE_FORM,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE,DMU.evidence_level DMU_EVIDENCE_LEVEL\nFROM drug___medical_uses DMU\nWHERE DMU.single_drug_id=? AND DMU.medical_use_Type=1) AS MEDICAL_USES\nLEFT OUTER\nJOIN\n(\nSELECT notes.ID NOTES_ID,notes.link NOTES_LINK,notes.heading NOTES_HEADING,notes.notes NOTES_NOTES,notes.link_word NOTES_LINK_WORD,\nnotes.photo NOTES_PHOTO, notes.photo_tag NOTES_PHOTO_TAG,notes.ref_id NOTES_REF_ID\nFROM notes\nWHERE notes.REF_ID IN (\nSELECT ID\nFROM drug___medical_uses\nWHERE drug___medical_uses.single_drug_id=?) AND notes.context='MEDICAL USERS' AND notes.ref_tableName='drug___medical_uses') AS MEDICAL_USES_NOTES ON MEDICAL_USES.DMU_ID = MEDICAL_USES_NOTES.NOTES_REF_ID\nINNER JOIN drug___part DRUG_PART ON DMU_PART_USED_ID = DRUG_PART.id\nLEFT OUTER\nJOIN\n(\nSELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR ', ') EFF_EFFICENCY\nFROM(\nSELECT *,(\nSELECT efficency_indicator\nFROM efficency_set\nWHERE id=efficency_set_map.efficency_id) AS efficiency\nFROM efficency_set_map\nWHERE ref_id IN (\nSELECT ID\nFROM drug___medical_uses\nWHERE drug___medical_uses.single_drug_id=?) AND context='MEDICAL USERS' AND ref_tableName='drug___medical_uses') AS efficency_set\nGROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID  order by DMU_USE_TYPE"

# User/Drugs/front_end/Medical_Users/section_medical_users.php
SECTION_MEDICAL_USERS__STMT_SELCT_GENERAL_NOTES = 'SELECT * FROM notes WHERE ref_tableName=? and ref_id=? and context=? order by heading DESC'

# User/Drugs/front_end/Natural_contents/section_natural_content.php: the general note above the table (decision
# record 0002, E14.2), selected as the Medical uses notes
SECTION_NATURAL_CONTENT__STMT_SELCT_GENERAL_NOTES = 'SELECT * FROM notes WHERE ref_tableName=? and ref_id=? and context=? order by heading DESC'

# User/Drugs/front_end/Natural_contents/section_natural_content.php
SECTION_NATURAL_CONTENT__QUERY_SELECT_NATURAL_CNSTRENGTH = ' SELECT strength FROM `drug___single_drug` where id=?'

# User/Drugs/front_end/Natural_contents/section_natural_content.php
SECTION_NATURAL_CONTENT__QUERY_SELECT_NATURAL_CN = " SELECT *, if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST\nFROM `drug___natural_content`\nINNER JOIN notes ON notes.ref_id=drug___natural_content.id\nWHERE drug___natural_content.single_drug_id=? AND notes.ref_tableName='drug___natural_content' AND notes.context='NATURAL CONTENT' AND drug___natural_content.`type`=0\nORDER BY drug___natural_content.type"

# User/Drugs/front_end/Natural_contents/section_natural_content.php
SECTION_NATURAL_CONTENT__QUERY_SELECT_NATURAL_ = " SELECT *, if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST\nFROM `drug___natural_content`\nINNER JOIN notes ON notes.ref_id=drug___natural_content.id\nWHERE drug___natural_content.single_drug_id=? AND notes.ref_tableName='drug___natural_content' AND notes.context='NATURAL CONTENT' AND drug___natural_content.`type`=1\nORDER BY drug___natural_content.type"

# User/Drugs/front_end/Pharmacovigilance/section_pharmacovigilance.php
SECTION_PHARMACOVIGILANCE__QUERY_SELECT_EXP = "SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST\nFROM drug___pharmacovigilance\nINNER JOIN notes ON notes.ref_id=drug___pharmacovigilance.id\nWHERE drug___pharmacovigilance.single_drug_id=? AND notes.ref_tableName='drug___pharmacovigilance' AND notes.context='PHARMACOVIGILANCE'\nORDER BY index_sort"

# User/Drugs/front_end/drugs.php
DRUGS__QUERY_VISIBLE_DRUG = 'SELECT id FROM drug___single_drug WHERE id=? AND demo_hidden = 0'

# User/Drugs/front_end/index.php
INDEX__QUERY_SELECT = 'SELECT * FROM drug___single_drug WHERE demo_hidden = 0 '

# User/Drugs/Search/breast_feed.php
BREAST_FEED__QUERY_DRUG___TERAPUTIC = 'SELECT sub_heading,single_drug_id,(\n    SELECT drug_Name\n    FROM drug___single_drug\n    WHERE id=single_drug_id) DRUG_NAME FROM `drug___pharmacovigilance` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) AND `index_sort`=8  '

# User/Drugs/Search/cintra_int.php
CINTRA_INT__QUERY_DRUG___TERAPUTIC = 'SELECT main_heading,sub_heading,single_drug_id,(\n    SELECT drug_Name\n    FROM drug___single_drug\n    WHERE id=single_drug_id) DRUG_NAME FROM `drug___pharmacovigilance` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) AND `index_sort` in (3,4,5,6)  '

# User/Drugs/Search/dosage_form.php
DOSAGE_FORM__QUERY_DRUG___DOSAGE = 'SELECT *,(\n    SELECT `drug_Name`\n    FROM `drug___single_drug`\n    WHERE id=drug___dosage_form.single_drug_id) NAME_DRUG\n    FROM `drug___dosage_form` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) '

# User/Drugs/Search/drug_inraction.php
DRUG_INRACTION__QUERY_DRUG___TERAPUTIC = 'SELECT sub_heading,single_drug_id,(\n    SELECT drug_Name\n    FROM drug___single_drug\n    WHERE id=single_drug_id) DRUG_NAME FROM `drug___pharmacodynamics` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) AND `index_sort`=6  '

# User/Drugs/Search/family.php
FAMILY__QUERY_DRUG___LANGUAG = 'SELECT drug_Name,id,family_Name FROM `drug___single_drug` WHERE demo_hidden = 0'

# User/Drugs/Search/food_form_used.php
FOOD_FORM_USED__QUERY_DRUG___FOOD = 'SELECT *,(\n    SELECT `drug_Name`\n    FROM `drug___single_drug`\n    WHERE id=drug___food_form_used.single_drug_id) NAME_DRUG\n    FROM `drug___food_form_used` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) '

# User/Drugs/Search/food_interaction.php
FOOD_INTERACTION__QUERY_DRUG___TERAPUTIC = 'SELECT sub_heading,single_drug_id,(\n    SELECT drug_Name\n    FROM drug___single_drug\n    WHERE id=single_drug_id) DRUG_NAME FROM `drug___pharmacodynamics` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) AND `index_sort`=7  '

# User/Drugs/Search/lab_values.php
LAB_VALUES__QUERY_DRUG___ = 'SELECT *,(\n    SELECT `drug_Name`\n    FROM `drug___single_drug`\n    WHERE id=drug___lab_values.single_drug_id) NAME_DRUG FROM `drug___lab_values` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0)'

# User/Drugs/Search/langauge.php
LANGAUGE__QUERY_DRUG___LANGUAG = "SELECT drug_id, GROUP_CONCAT(NAME SEPARATOR ', ') AS name, LANGUAGE,(\n    SELECT drug_Name\n    FROM drug___single_drug\n    WHERE id=drug_id) DRUG_NAME\n    FROM drug___single_drug_names WHERE drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0)\n    GROUP BY drug_id, LANGUAGE\n    \n"

# User/Drugs/Search/legal_status.php
LEGAL_STATUS__QUERY_DRUG___ = 'SELECT *,(\n    SELECT `drug_Name`\n    FROM `drug___single_drug`\n    WHERE id=drug___legal_status.single_drug_id) NAME_DRUG FROM `drug___legal_status` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0)'

# User/Drugs/Search/medical_uses.php
# decision record 0003, Medical uses (M6): evidence_level added (the Evidence Level column)
MEDICAL_USES__QUERY_DRUG___MEDICAL_USES = "SELECT *,(SELECT drug_Name FROM drug___single_drug WHERE id=MEDICAL_USES.DMU_SINGLE_DRUG_ID) as DRUG_NAME\nFROM(\nSELECT DMU.single_drug_id DMU_SINGLE_DRUG_ID,DMU.id DMU_ID,DMU.medical_use_Type DMU_USE_TYPE,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,\nDMU.part_used_id DMU_PART_USED_ID,DMU.ROA DMU_ROA,DMU.dosage_form DMU_DOSAGE_FORM,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE,DMU.evidence_level DMU_EVIDENCE_LEVEL\nFROM drug___medical_uses DMU WHERE DMU.single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0)\n ) AS MEDICAL_USES\n \nINNER JOIN drug___part DRUG_PART ON DMU_PART_USED_ID = DRUG_PART.id\nLEFT OUTER\nJOIN\n(\nSELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR ', ') EFF_EFFICENCY\nFROM(\nSELECT *,(\nSELECT efficency_indicator\nFROM efficency_set\nWHERE id=efficency_set_map.efficency_id) AS efficiency\nFROM efficency_set_map\nWHERE ref_id IN (\nSELECT ID\nFROM drug___medical_uses\n ) AND context='MEDICAL USERS' AND ref_tableName='drug___medical_uses') AS efficency_set\nGROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID  order by DMU_USE_TYPE "

# User/Drugs/Search/natural_content.php
NATURAL_CONTENT__QUERY_DRUG__NATURAL = 'SELECT *, (\n    SELECT drug_Name\n    FROM drug___single_drug\n    WHERE id=drug___natural_content.single_drug_id) AS DRUG, (\n    SELECT family_Name\n    FROM drug___single_drug\n    WHERE id=drug___natural_content.single_drug_id) AS FAMILY\n    FROM `drug___natural_content` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0)'

# User/Drugs/Search/origin.php
ORIGIN__QUERY_DRUG___LANGUAG = 'SELECT drug_Name,id,origin FROM `drug___single_drug` WHERE demo_hidden = 0'

# User/Drugs/Search/other_advice.php
OTHER_ADVICE__QUERY_DRUG___TERAPUTIC = 'SELECT sub_heading,single_drug_id,(\n    SELECT drug_Name\n    FROM drug___single_drug\n    WHERE id=single_drug_id) DRUG_NAME FROM `drug___pharmacovigilance` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) AND `index_sort`=1  '

# User/Drugs/Search/part_used.php
PART_USED__QUERY_DRUG___PARTS = 'SELECT *, (\n    SELECT drug_Name\n    FROM drug___single_drug\n    WHERE id=drug___part_used.single_drug_id) AS DRUG_NAME\n    FROM drug___part_used\n    INNER JOIN drug___part ON drug___part.id=drug___part_used.part_used_id WHERE drug___part_used.single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0)'

# User/Drugs/Search/pregnancy.php
PREGNANCY__QUERY_DRUG___TERAPUTIC = 'SELECT sub_heading,single_drug_id,(\n    SELECT drug_Name\n    FROM drug___single_drug\n    WHERE id=single_drug_id) DRUG_NAME FROM `drug___pharmacovigilance` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) AND `index_sort`=7  '

# User/Drugs/Search/side_effect.php
SIDE_EFFECT__QUERY_DRUG___TERAPUTIC = 'SELECT sub_heading,single_drug_id,(\n    SELECT drug_Name\n    FROM drug___single_drug\n    WHERE id=single_drug_id) DRUG_NAME FROM `drug___pharmacovigilance` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) AND `index_sort`=0  '

# User/Drugs/Search/site_of_theraputi_action.php
SITE_OF_THERAPUTI_ACTION__QUERY_DRUG___TERAPUTIC = 'SELECT sub_heading,single_drug_id,(\n    SELECT drug_Name\n    FROM drug___single_drug\n    WHERE id=single_drug_id) DRUG_NAME FROM `drug___pharmacodynamics` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) AND `index_sort`=1  '
# Queries PHP built by pasting a value into the SQL text (mysqli_query); here the value is a "?" placeholder.

# User/Drugs/front_end/drugs.php: SELECT * FROM drug___single_drug WHERE id='$singleDrug_id'
DRUGS__ROW_SINGLE_DRUG = "SELECT * FROM drug___single_drug WHERE id=? "

# User/Drugs/front_end/General_drugs/section_general_drugs.php: $qry0 .. $qry6, language '0' .. '6'
SECTION_GENERAL_DRUGS__QRY_NAMES = "SELECT name FROM drug___single_drug_names WHERE language=? and drug_id=?"

# User/Drugs/front_end/Important_Formulations/section_Important_formulations.php: ... WHERE `name`= '$formul_name'
SECTION_IMPORTANT_FORMULATIONS__FORMULA_ID = "SELECT id FROM `for___general` WHERE `name`= ?"

# Decision record 0003, section 7 (ai_research/decisions/0003-context/parts_used.md): the Adulterants table under Parts
# Used. One row per adulterant with its note's id (the icon opens the note's sources) and whether the note has anything to
# show (a heading, text, a photo or a source).
SECTION_ADULTERANTS__QUERY_SELECT = (
    "SELECT a.id, a.single_drug_id, a.adulterant_name, a.scientific_name, a.common_name, a.part_used,"
    " a.adulterant_description, n.id AS NOTE_ID,"
    " IF(n.id IS NULL, 0, IF(IFNULL(n.heading, '') = '' AND IFNULL(n.notes, '') = ''"
    " AND IFNULL(n.photo, '../images/No_Image.png') = '../images/No_Image.png' AND IFNULL(n.link, '') = '', 0, 1))"
    " AS NOTE_EXIST"
    " FROM drug___adulterants a LEFT JOIN notes n ON n.ref_id = a.id AND n.ref_tableName = 'drug___adulterants'"
    " AND n.context = 'ADULTERANTS' WHERE a.single_drug_id = ? ORDER BY a.id, n.id")

# User/Drugs/Search/adulterants.php (new): one row per adulterant of a Drug that is not hidden
ADULTERANTS__QUERY_DRUG___ = (
    "SELECT a.*, (SELECT drug_Name FROM drug___single_drug WHERE id = a.single_drug_id) AS DRUG_NAME"
    " FROM drug___adulterants a"
    " WHERE a.single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) ORDER BY a.single_drug_id, a.id")
