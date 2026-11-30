
<?php

// Classic
$query_select_classic= $con->prepare("SELECT * FROM disease___classic INNER JOIN disease___notes ON disease___notes.ref_id=disease___classic.id WHERE  disease___classic.dis_id=? AND disease___notes.ref_tableName='disease___classic' AND disease___notes.context='CLASSIC' ORDER by  disease___classic.id     ,disease___notes.ref_id");
$query_select_classic->bind_param("i", $Diseases_id);
$query_select_classic->execute();
$result_select_class = $query_select_classic->get_result();
$numberofrows_class = $result_select_class->num_rows;


// Basic Notes
$query_select_basic_note= $con->prepare("SELECT * FROM disease___basic_notes INNER JOIN disease___notes ON disease___notes.ref_id=disease___basic_notes.id WHERE  disease___basic_notes.dis_id=? AND disease___notes.ref_tableName='disease___basic_notes' AND disease___notes.context='BASIC NOTES' ORDER by  disease___basic_notes.id     ,disease___notes.ref_id");
$query_select_basic_note->bind_param("i", $Diseases_id);
$query_select_basic_note->execute();
$result_select__bas_nt= $query_select_basic_note->get_result();
$numberofrows_bas_nt = $result_select__bas_nt->num_rows;




// Etiology/Pathology
$query_select_ethiology= $con->prepare("SELECT * FROM disease___etiology INNER JOIN disease___notes ON disease___notes.ref_id=disease___etiology.id WHERE  disease___etiology.dis_id=? AND disease___notes.ref_tableName='disease___etiology' AND disease___notes.context='ETHIOLOGY' ORDER by  disease___etiology.id     ,disease___notes.ref_id");
$query_select_ethiology->bind_param("i", $Diseases_id);
$query_select_ethiology->execute();
$result_select_eth = $query_select_ethiology->get_result();
$numberofrows_eth = $result_select_eth->num_rows;



// Signs & Symptoms
$query_select_for___sign= $con->prepare("SELECT *,if(   notes ='' AND photo ='../images/No_Image.png'  ,0,1 ) AS NOTE_EXIST,(
    SELECT `name`
    FROM `for___general`
    WHERE id=MAIN.dis_id) NAME_DRUG
    FROM (
    SELECT *
    FROM (
    SELECT main_heading AS MAIN_HEAD, id AS MIAN_ID, dis_id AS DIS_ID_MAIN
    FROM `disease___sign_symptoms`) AS SIGN
    INNER JOIN
    (
    SELECT *
    FROM disease___sign_symptoms_description) AS DISCRIPTION ON DISCRIPTION.sign_id=SIGN.MIAN_ID
    ) AS MAIN
    INNER JOIN
    (
    SELECT *
    FROM disease___notes) AS NOTES ON NOTES.ref_id=MAIN.id
    WHERE MAIN.DIS_ID=? AND NOTES.ref_tableName=? AND NOTES.context=?
    ORDER BY MAIN.MIAN_ID,NOTES.heading,NOTES.id");
 
$query_select_for___sign->bind_param("iss", $Diseases_id,$ref_table___labVall,$context_labVall);
$ref_table___labVall="disease___sign_symptoms";
$context_labVall="SIGN_AND_SYMPTOMS";
$query_select_for___sign->execute();
$result_sign = $query_select_for___sign->get_result();
$numberofrows_sign = $result_sign->num_rows;



// Differential Diagnosis
$query_select_for___diffrencial_d= $con->prepare("SELECT *,if(  notes ='' AND photo ='../images/No_Image.png'  ,0,1 ) AS NOTE_EXIST,(
    SELECT `name`
    FROM `for___general`
    WHERE id=MAIN.dis_id) NAME_DRUG
    FROM (
    SELECT *
    FROM (
    SELECT main_heading AS MAIN_HEAD, id AS MIAN_ID, dis_id AS DIS_ID_MAIN
    FROM `disease___differential_diagnosis`) AS SIGN
    INNER JOIN
    (
    SELECT *
    FROM disease___differential_diagnosis_description) AS DISCRIPTION ON DISCRIPTION.sign_id=SIGN.MIAN_ID
    ) AS MAIN
    INNER JOIN
    (
    SELECT *
    FROM disease___notes) AS NOTES ON NOTES.ref_id=MAIN.id
    WHERE MAIN.DIS_ID=? AND NOTES.ref_tableName=? AND NOTES.context=?
    ORDER BY MAIN.MIAN_ID,NOTES.heading,NOTES.id");
 
$query_select_for___diffrencial_d->bind_param("iss", $Diseases_id,$ref_table___labVall,$context_labVall);
$ref_table___labVall="disease___differential_diagnosis";
$context_labVall="DEFFERENTIAL DIAGNOSIS";
$query_select_for___diffrencial_d->execute();
$result_lab_diffre = $query_select_for___diffrencial_d->get_result();
$numberofrows_diffre = $result_lab_diffre->num_rows;
  



// Lab / Imaging
$query_select_lab_imaging= $con->prepare("SELECT * FROM disease___lab INNER JOIN disease___notes ON disease___notes.ref_id=disease___lab.id WHERE  disease___lab.dis_id=? AND disease___notes.ref_tableName='disease___lab' AND disease___notes.context='LAB_IMAGING'  ORDER by  disease___lab.id     ,disease___notes.ref_id");
$query_select_lab_imaging->bind_param("i", $Diseases_id);
$query_select_lab_imaging->execute();
$result_lab_imaging = $query_select_lab_imaging->get_result();
$numberofrows_imaging = $result_lab_imaging->num_rows;



// Treatment Aim/Protocol
$query_select_for___treatment= $con->prepare("SELECT *,if(   notes ='' AND photo ='../images/No_Image.png'  ,0,1 ) AS NOTE_EXIST,(
    SELECT `name`
    FROM `for___general`
    WHERE id=MAIN.dis_id) NAME_DRUG
    FROM (
    SELECT *
    FROM (
    SELECT main_heading AS MAIN_HEAD, id AS MIAN_ID, dis_id AS DIS_ID_MAIN
    FROM `disease___aim_protocol`) AS SIGN
    INNER JOIN
    (
    SELECT *
    FROM disease___aim_protocol_description) AS DISCRIPTION ON DISCRIPTION.sign_id=SIGN.MIAN_ID
    ) AS MAIN
    INNER JOIN
    (
    SELECT *
    FROM disease___notes) AS NOTES ON NOTES.ref_id=MAIN.id
    WHERE MAIN.dis_id=? AND NOTES.ref_tableName=? AND NOTES.context=?
    ORDER BY MAIN.MIAN_ID,NOTES.heading,NOTES.id");
 
$query_select_for___treatment->bind_param("iss", $Diseases_id,$ref_table___labVall,$context_labVall);
$ref_table___labVall="disease___aim_protocol";
$context_labVall="TREATMENT AIM/PROTOCOL";
$query_select_for___treatment->execute();
$result_lab_treatment = $query_select_for___treatment->get_result();
$numberofrows_treatment = $result_lab_treatment->num_rows;


// Single Drug
$query_select_for___single_drug = $con->prepare("SELECT *,if(NOTE_HEADING = '' AND NOTE_NOTES ='' AND NOTE_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST,(SELECT drug_Name FROM drug___single_drug WHERE id= SINGLE_DRUG.DMU_DRUG_ID) DRUG_NAME
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.conditions DMU_USE_CONDT,DMU.`drug_id` DMU_DRUG_ID,DMU.parts_used DMU_PARTS,DMU.dosage_form DMU_DOSAGE_F,
DMU.roa DMU_ROA,DMU.dosage DMU_DOSAGE,DMU.usages DMU_USAGE,DMU.reference DMU_REF
FROM disease___single_drug DMU
WHERE DMU.dis_id=? AND DMU.drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0)) AS SINGLE_DRUG
LEFT OUTER
JOIN
(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___single_drug
WHERE disease___single_drug.dis_id=?) AND disease___notes.context='SINGLE DRUGS' AND disease___notes.ref_tableName='disease___single_drug'
) AS DIS_NOTES ON DIS_NOTES.NOTE_REF_ID=SINGLE_DRUG.DMU_ID
LEFT OUTER
JOIN
(
SELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR ', ') EFF_EFFICENCY
FROM(
SELECT *,(
SELECT efficency_indicator
FROM efficency_set
WHERE id=efficency_set_map.efficency_id) AS efficiency
FROM efficency_set_map
WHERE ref_id IN (
SELECT ID
FROM disease___single_drug
WHERE disease___single_drug.dis_id=?) AND CONTEXT='SINGLE DRUGS' AND ref_tableName='disease___single_drug') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID

");
$query_select_for___single_drug->bind_param("iii",$Diseases_id,$Diseases_id, $Diseases_id);
 
$query_select_for___single_drug->execute();
$result_content_single_drug = $query_select_for___single_drug->get_result();
$numberofrows_single_drug = $result_content_single_drug->num_rows;







// Formulations
$query_select_for___formulation = $con->prepare("SELECT *,if(NOTE_HEADING = '' AND NOTE_NOTES ='' AND NOTE_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST,(
    SELECT NAME
    FROM for___general
    WHERE id= FORMULA.DMU_FORM_ID) FORMULA_NAME,(
    SELECT division
    FROM for___general
    WHERE id= FORMULA.DMU_FORM_ID) DIVISION,(
    SELECT dosage_form
    FROM for___general
    WHERE id= FORMULA.DMU_FORM_ID) DOSAGE_FORM,(
    SELECT dosage_form_under
    FROM for___general
    WHERE id= FORMULA.DMU_FORM_ID) DOSAGE_FORM_UNDER
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.conditions DMU_USE_CONDT,DMU.`formula_id` DMU_FORM_ID,
	DMU.roa DMU_ROA,DMU.dosage DMU_DOSAGE,DMU.company DMU_COMPANY
FROM disease___formulations DMU
WHERE DMU.dis_id=?) AS  FORMULA
LEFT OUTER
JOIN
	(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
	disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___formulations
WHERE disease___formulations.dis_id=?) AND disease___notes.context='FORMULATIONS' AND disease___notes.ref_tableName='disease___formulations'
	) AS DIS_NOTES ON DIS_NOTES.NOTE_REF_ID=FORMULA.DMU_ID
LEFT OUTER
JOIN
	(
SELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR ', ') EFF_EFFICENCY
FROM(
SELECT *,(
SELECT efficency_indicator
FROM efficency_set
WHERE id=efficency_set_map.efficency_id) AS efficiency
FROM efficency_set_map
WHERE ref_id IN (
SELECT ID
FROM disease___formulations
WHERE disease___formulations.dis_id=?) AND CONTEXT='FORMULATIONS' AND ref_tableName='disease___formulations') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID

");
$query_select_for___formulation->bind_param("iii",$Diseases_id,$Diseases_id, $Diseases_id);
 
$query_select_for___formulation->execute();
$result_formulation = $query_select_for___formulation->get_result();
$numberofrows_formulation = $result_formulation->num_rows;





// Panacea
$query_select_for___Panacea = $con->prepare("SELECT *,if(NOTE_HEADING = '' AND NOTE_NOTES ='' AND NOTE_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.penacea DMU_USE_PENA,DMU.`roa` DMU_ROA,
	DMU.dosage_form DMU_DOSA_F,DMU.dosage DMU_DOSAGE,DMU.reference DMU_REF
FROM disease___anonymous_formulations DMU
WHERE DMU.dis_id=?) AS FORMULA
LEFT OUTER
JOIN
	(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
	disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___anonymous_formulations
WHERE disease___anonymous_formulations.dis_id=?) AND disease___notes.context='ANONYMOUS FORMULATIONS' AND disease___notes.ref_tableName='disease___anonymous_formulations'
	) AS DIS_NOTES ON DIS_NOTES.NOTE_REF_ID=FORMULA.DMU_ID
LEFT OUTER
JOIN
	(
SELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR ', ') EFF_EFFICENCY
FROM(
SELECT *,(
SELECT efficency_indicator
FROM efficency_set
WHERE id=efficency_set_map.efficency_id) AS efficiency
FROM efficency_set_map
WHERE ref_id IN (
SELECT ID
FROM disease___anonymous_formulations
WHERE disease___anonymous_formulations.dis_id=?) AND CONTEXT='ANONYMOUS FORMULATIONS' AND ref_tableName='disease___anonymous_formulations') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID");
$query_select_for___Panacea->bind_param("iii",$Diseases_id,$Diseases_id, $Diseases_id);
 
$query_select_for___Panacea->execute();
$result____Panacea = $query_select_for___Panacea->get_result();
$numberofrows_Panacea = $result____Panacea->num_rows;

 
 

// Suppliments
$query_select_for___suppliments = $con->prepare("SELECT *,if(NOTE_HEADING = '' AND NOTE_NOTES ='' AND NOTE_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST,(
    SELECT category
    FROM suppliments___general
    WHERE id= FORMULA.DMU_SUPPL_ID) CATEGORY,(
    SELECT sub_category
    FROM suppliments___general
    WHERE id= FORMULA.DMU_SUPPL_ID) SUB_CATEGORY  ,
    (
    SELECT name
    FROM suppliments___general
    WHERE id= FORMULA.DMU_SUPPL_ID) NAME  
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.conditions DMU_USE_CONDT,DMU.`suppl_id` DMU_SUPPL_ID,
	DMU.roa DMU_ROA,DMU.dosage DMU_DOSAGE,DMU.reference DMU_REF,DMU.dosage_form DMU_USAGE
FROM disease___suppliments DMU
WHERE DMU.dis_id=?) AS  FORMULA
LEFT OUTER
JOIN
	(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
	disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___suppliments
WHERE disease___suppliments.dis_id=?) AND disease___notes.context='SUPPLIMENTS' AND disease___notes.ref_tableName='disease___suppliments'
	) AS DIS_NOTES ON DIS_NOTES.NOTE_REF_ID=FORMULA.DMU_ID
LEFT OUTER
JOIN
	(
SELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR ', ') EFF_EFFICENCY
FROM(
SELECT *,(
SELECT efficency_indicator
FROM efficency_set
WHERE id=efficency_set_map.efficency_id) AS efficiency
FROM efficency_set_map
WHERE ref_id IN (
SELECT ID
FROM disease___suppliments
WHERE disease___suppliments.dis_id=?) AND CONTEXT='SUPPLIMENTS' AND ref_tableName='disease___suppliments') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID");
$query_select_for___suppliments->bind_param("iii",$Diseases_id,$Diseases_id, $Diseases_id);
 
$query_select_for___suppliments->execute();
$result_suppliments = $query_select_for___suppliments->get_result();
$numberofrows_suppliments= $result_suppliments->num_rows;

 
 
  

// Modern Medicine
$query_select_for___modern= $con->prepare("SELECT * ,if(NOTE_HEADING = '' AND NOTE_NOTES ='' AND NOTE_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.conditions DMU_USE_CONDT,DMU.`category` DMU_CATEG,
	DMU.theraputic_class DMU_THER_CALS,DMU.generic_name DMU_GEN_NAME,DMU.dosage DMU_DOSAGE,DMU.dosage_form DMU_DOSAGE_FRM,DMU.roa DMU_ROA,DMU.legal_status DMU_LEGA_ST
FROM disease___modern_medicine DMU
WHERE DMU.dis_id=?) AS  FORMULA
LEFT OUTER
JOIN
	(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
	disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___modern_medicine
WHERE disease___modern_medicine.dis_id=?) AND disease___notes.context='MODERN MEDICINE' AND disease___notes.ref_tableName='disease___modern_medicine'
	) AS DIS_NOTES ON DIS_NOTES.NOTE_REF_ID=FORMULA.DMU_ID
 ");
$query_select_for___modern->bind_param("ii",$Diseases_id,$Diseases_id );
 
$query_select_for___modern->execute();
$result_content_modern = $query_select_for___modern->get_result();
$numberofrows_modern= $result_content_modern->num_rows;

 


// Modalities
$query_select_for___modalities = $con->prepare("SELECT *, if(NOTE_HEADING = '' AND NOTE_NOTES ='' AND NOTE_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST,(
    SELECT id
    FROM modal___general
    WHERE name=FORMULA.DMU_SUPPL_MODALITY) MOD_ID
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.conditions DMU_USE_CONDT,DMU.`modality` DMU_SUPPL_MODALITY,
	DMU.modality_under DMU_MOD_UNDER,DMU.procedures DMU_PROCEDURES,DMU.reference DMU_REF
FROM disease___modalities DMU
WHERE DMU.dis_id=?) AS  FORMULA
LEFT OUTER
JOIN
	(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
	disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___modalities
WHERE disease___modalities.dis_id=?) AND disease___notes.context='MODALITY' AND disease___notes.ref_tableName='disease___modalities'
	) AS DIS_NOTES ON DIS_NOTES.NOTE_REF_ID=FORMULA.DMU_ID
LEFT OUTER
JOIN
	(
SELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR ', ') EFF_EFFICENCY
FROM(
SELECT *,(
SELECT efficency_indicator
FROM efficency_set
WHERE id=efficency_set_map.efficency_id) AS efficiency
FROM efficency_set_map
WHERE ref_id IN (
SELECT ID
FROM disease___modalities
WHERE disease___modalities.dis_id=?) AND CONTEXT='MODALITY' AND ref_tableName='disease___modalities') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID");
$query_select_for___modalities->bind_param("iii",$Diseases_id,$Diseases_id, $Diseases_id);
 
$query_select_for___modalities->execute();
$result_modalities = $query_select_for___modalities->get_result();
$numberofrows_modalities= $result_modalities->num_rows;




// Diet & Lifestyle notes
$query_select_for___dietand= $con->prepare("SELECT * 
FROM `disease___diet_life_cycle`
INNER JOIN disease___notes ON disease___notes.ref_id=disease___diet_life_cycle.id
WHERE disease___diet_life_cycle.dis_id=? AND disease___notes.ref_tableName=? AND disease___notes.context=?
ORDER BY disease___diet_life_cycle.main_heading,disease___notes.heading");
 
$query_select_for___dietand->bind_param("iss", $Diseases_id,$ref_table___labVall,$context_labVall);
$ref_table___labVall="disease___diet_life_cycle";
$context_labVall="DIET AND LIFESTYLE";
$query_select_for___dietand->execute();
$resultdietand = $query_select_for___dietand->get_result();
$numberofrows_dietand= $resultdietand->num_rows;



//Diet & Lifestyle Table 
$query_select_Lifestyle= $con->prepare("SELECT *, if(NOTE_HEADING = '' AND NOTE_NOTES ='' AND NOTE_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.type DMU_USE_TYPE,DMU.`remedy` DMU_REM,DMU.status DMU_STATS
FROM disease___diet_life_cycle_table DMU
WHERE DMU.dis_id=?) AS DES_DIET
LEFT OUTER
JOIN
(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___diet_life_cycle_table
WHERE disease___diet_life_cycle_table.dis_id=?) AND disease___notes.context='DIET AND LIFESTYLE TABLE' AND disease___notes.ref_tableName='disease___diet_life_cycle_table'
) AS DIS_NOTES ON DIS_NOTES.NOTE_REF_ID=DES_DIET.DMU_ID
LEFT OUTER
JOIN
(
SELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR ', ') EFF_EFFICENCY
FROM(
SELECT *,(
SELECT efficency_indicator
FROM efficency_set
WHERE id=efficency_set_map.efficency_id) AS efficiency
FROM efficency_set_map
WHERE ref_id IN (
SELECT ID
FROM disease___diet_life_cycle_table
WHERE disease___diet_life_cycle_table.dis_id=?) AND CONTEXT='DIET AND LIFESTYLE TABLE' AND ref_tableName='disease___diet_life_cycle_table') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID
ORDER BY DMU_USE_TYPE ASC");

$query_select_Lifestyle->bind_param("iii", $Diseases_id,$Diseases_id,$Diseases_id);
 
$query_select_Lifestyle->execute();
$result_life = $query_select_Lifestyle->get_result();
$numberofrows__life= $result_life->num_rows;





// Research Papers
$query_select_reserch= $con->prepare("SELECT * FROM disease___reserch_paper INNER JOIN disease___notes ON disease___notes.ref_id=disease___reserch_paper.id WHERE  disease___reserch_paper.dis_id=? AND disease___notes.ref_tableName='disease___reserch_paper' AND disease___notes.context='RESERCH PAPER' order by disease___reserch_paper.main_heading,disease___reserch_paper.id");
$query_select_reserch->bind_param("i", $Diseases_id);
$query_select_reserch->execute();
$result_select_reserch = $query_select_reserch->get_result();
$numberofrows__reserch= $result_select_reserch->num_rows;



// Prognosis
$query_select_Prognosis= $con->prepare("SELECT * FROM disease___prognosis INNER JOIN disease___notes ON disease___notes.ref_id=disease___prognosis.id WHERE  disease___prognosis.dis_id=? AND disease___notes.ref_tableName='disease___prognosis' AND disease___notes.context='PROGNOSIS' order by disease___prognosis.main_heading,disease___prognosis.id");
$query_select_Prognosis->bind_param("i", $Diseases_id);
$query_select_Prognosis->execute();
$result_select_Prognosis = $query_select_Prognosis->get_result();
$numberofrows__Prognosis= $result_select_Prognosis->num_rows;
  