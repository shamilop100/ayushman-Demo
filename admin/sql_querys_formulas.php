

<!--   sql for selecting General notes of Formulas ------------------------------------------------->

<?php

$stmt_selct_general_notes = $con->prepare("SELECT * FROM for___notes WHERE ref_tableName=? and ref_id=? and context=? order by heading");
$stmt_selct_general_notes->bind_param("sis", $ref_table_name, $formula_id, $context);

$ref_table_name = "for___general";
$context = "GENERAL NOTES";

$stmt_selct_general_notes->execute();
$result_gen_notes = $stmt_selct_general_notes->get_result();






// <!-- sql for content section ------------------------------------------------------------------>



$query_select_for___contetnt= $con->prepare("SELECT * FROM `for___contents` where for_id=?");
$query_select_for___contetnt->bind_param("i", $formula_id);

 
$query_select_for___contetnt->execute();
$result_reference_content = $query_select_for___contetnt->get_result();

$numberofrows____note_content = $result_reference_content->num_rows;



$query_select_for___reference= $con->prepare("SELECT * FROM `for___references` where for_id=?");
$query_select_for___reference->bind_param("i", $formula_id);

 
$query_select_for___reference->execute();
$result_reference = $query_select_for___reference->get_result();






// select for contents detailes of drugs


$query_select_for___contents = $con->prepare("SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(SELECT drug_Name FROM drug___single_drug WHERE drug___single_drug.id=for___contents.content_id) AS DRUG_NAME,(SELECT legal_status FROM drug___legal_status WHERE drug___legal_status.id=for___contents.legal_status_id) AS LEGAL_STATUS
FROM for___contents
INNER JOIN for___notes ON for___contents.id= for___notes.ref_id AND for___notes.ref_tableName=? AND for___notes.context=? AND for___contents.for_id=? AND for___contents.type_of_contetnts=0 AND for___contents.content_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0)");
$query_select_for___contents->bind_param("ssi",$for___contents,$SOURCES, $formula_id);

$for___contents="for___contents";
$SOURCES="CONTENTS FORMULA";
$query_select_for___contents->execute();
$result_content = $query_select_for___contents->get_result();


// select for contents detailes of Suppliments

$query_select_for___contents_suppl = $con->prepare("SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(SELECT name FROM suppliments___general WHERE suppliments___general.id=for___contents.content_id) AS SUPPLIMENT_NAME,(SELECT legal_status FROM suppliments___legal_status WHERE suppliments___legal_status.id=for___contents.legal_status_id) AS LEGAL_STATUS
FROM for___contents
INNER JOIN for___notes ON for___contents.id= for___notes.ref_id AND for___notes.ref_tableName=? AND for___notes.context=? AND for___contents.for_id=? AND for___contents.type_of_contetnts=1");
$query_select_for___contents_suppl->bind_param("ssi",$for___contents,$SOURCES, $formula_id);

$for___contents="for___contents";
$SOURCES="CONTENTS FORMULA";
$query_select_for___contents_suppl->execute();
$result_content_suppl = $query_select_for___contents_suppl->get_result();



// select for contents detailes of Suppliments

$query_select_for___contents_form = $con->prepare("SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(SELECT name FROM for___general WHERE for___general.id=for___contents.content_id) AS FORMULA_NAME,(SELECT legal_status FROM for___legal_status WHERE for___legal_status.id=for___contents.legal_status_id) AS LEGAL_STATUS
FROM for___contents
INNER JOIN for___notes ON for___contents.id= for___notes.ref_id AND for___notes.ref_tableName=? AND for___notes.context=? AND for___contents.for_id=? AND for___contents.type_of_contetnts=2");
$query_select_for___contents_form->bind_param("ssi",$for___contents,$SOURCES, $formula_id);

$for___contents="for___contents";
$SOURCES="CONTENTS FORMULA";
$query_select_for___contents_form->execute();
$result_content_formula = $query_select_for___contents_form->get_result();





// ---------------------------ection for  Manufacturing Process -----------------



$stmt_selct_general_notes_manufacture = $con->prepare("SELECT * FROM for___notes WHERE ref_tableName=? and ref_id=? and context=?");
$stmt_selct_general_notes_manufacture->bind_param("sis", $ref_table_name, $formula_id, $context);

$ref_table_name = "for___contents";
$context = "MANUFACTURING PROCESS";

$stmt_selct_general_notes_manufacture->execute();
$result_gen_notes_manufacture = $stmt_selct_general_notes_manufacture->get_result();

$numberofrows____note_manufacture = $result_gen_notes_manufacture->num_rows;




// -------------------section dosage ------------------------------------------------


$query_select_for___dosage_form = $con->prepare("SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST FROM for___dosage_form   INNER JOIN for___notes ON for___dosage_form.id= for___notes.ref_id AND for___notes.ref_tableName=?  AND for___notes.context=? AND for___dosage_form.for_id=? order by for___dosage_form.id");
$query_select_for___dosage_form->bind_param("ssi",$for___dosage_form,$SOURCES, $formula_id);

$for___dosage_form="for___dosage_form";
$SOURCES="DOSAGE FORMS";
$query_select_for___dosage_form->execute();
$result_dosage = $query_select_for___dosage_form->get_result();

$numberofrows____dosage = $result_dosage->num_rows;




// --------------- section Nutrision Fact ---------------------------------


$query_select_nutritional = $con->prepare("SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST FROM for___nurtitional_fact   INNER JOIN for___notes ON for___nurtitional_fact.id= for___notes.ref_id AND for___notes.ref_tableName=?  AND for___notes.context=? AND for___nurtitional_fact.for_id=? AND  for___nurtitional_fact.type=0 order by for___nurtitional_fact.type");
$query_select_nutritional->bind_param("ssi", $for___nutri,$context,$formula_id);
$for___nutri="for___nurtitional_fact";
$context="NUTRITIONAL FACT";
$query_select_nutritional->execute();
$result_nutritional= $query_select_nutritional->get_result();

$nutrision_count = $result_nutritional->num_rows;





$query_select_nutritional_phyto = $con->prepare("SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST FROM for___nurtitional_fact   INNER JOIN for___notes ON for___nurtitional_fact.id= for___notes.ref_id AND for___notes.ref_tableName=?  AND for___notes.context=? AND for___nurtitional_fact.for_id=? AND  for___nurtitional_fact.type=1 order by for___nurtitional_fact.type");
$query_select_nutritional_phyto->bind_param("ssi", $for___nutri,$context,$formula_id);
$for___nutri="for___nurtitional_fact";
$context="NUTRITIONAL FACT";
$query_select_nutritional_phyto->execute();
$result_nutritional_phyto= $query_select_nutritional_phyto->get_result();
$nutrision_phyto_count = $result_nutritional_phyto->num_rows;


$stmt_selct_general_notes_nutrision = $con->prepare("SELECT * FROM for___notes WHERE ref_tableName=? and ref_id=? and context=?");
$stmt_selct_general_notes_nutrision->bind_param("sis", $ref_table_name, $formula_id, $context);

$ref_table_name = "for___nurtitional_fact";
$context = "NUTRITIONAL FACT NOTES";

$stmt_selct_general_notes_nutrision->execute();
$result_gen_nutrision= $stmt_selct_general_notes_nutrision->get_result();






$query_select_for___nutrision_fact= $con->prepare("SELECT * FROM `for___nurtitional_fact` where for_id=?");
$query_select_for___nutrision_fact->bind_param("i", $formula_id);

 
$query_select_for___nutrision_fact->execute();
$result_nurtitional_fact = $query_select_for___nutrision_fact->get_result();

$numberofrows____nutrision = $result_nurtitional_fact->num_rows;
 




// ---------medical uses --------------------------------------------------------


$query_select_medical_users = $con->prepare("SELECT * ,if(NOTES_HEADING = '' AND NOTES_NOTES ='' AND NOTES_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM(
SELECT DMU.for_id DMU_for_id,DMU.id DMU_ID,DMU.`type` DMU_TYPE,DMU.medical_use_Type AS DMU_USE_TYPE, DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,
DMU.ROA DMU_ROA,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE
FROM for___medical_uses DMU
WHERE DMU.for_id=? AND DMU.medical_use_Type=0) AS MEDICAL_USES
LEFT OUTER
JOIN
(
SELECT for___notes.ID NOTES_ID,for___notes.link NOTES_LINK,for___notes.heading NOTES_HEADING,for___notes.notes NOTES_NOTES,for___notes.link_word NOTES_LINK_WORD,
for___notes.photo NOTES_PHOTO, for___notes.photo_tag NOTES_PHOTO_TAG,for___notes.ref_id for___notes_REF_ID
FROM for___notes
WHERE for___notes.REF_ID IN (
SELECT ID
FROM for___medical_uses
WHERE for___medical_uses.for_id=?) AND for___notes.context='MEDICAL USERS FORMULA' AND for___notes.ref_tableName='for___medical_uses') AS MEDICAL_USES_for___notes ON MEDICAL_USES.DMU_ID = MEDICAL_USES_for___notes.for___notes_REF_ID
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
FROM for___medical_uses
WHERE for___medical_uses.for_id=?) AND context='MEDICAL USERS FORMULA' AND ref_tableName='for___medical_uses') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID
");
$query_select_medical_users->bind_param("iii", $formula_id,$formula_id,$formula_id);
$query_select_medical_users->execute();
$result_query_select_medical_users = $query_select_medical_users->get_result();




$query_select_medical_users_pharmaco = $con->prepare("SELECT * ,if(NOTES_HEADING = '' AND NOTES_NOTES ='' AND NOTES_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM(
SELECT DMU.for_id DMU_for_id,DMU.id DMU_ID,DMU.`type` DMU_TYPE,DMU.medical_use_Type as DMU_USE_TYPE, DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,
DMU.ROA DMU_ROA,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE
FROM for___medical_uses DMU
WHERE DMU.for_id=? AND DMU.medical_use_Type=1) AS MEDICAL_USES
LEFT OUTER
JOIN
(
SELECT for___notes.ID NOTES_ID,for___notes.link NOTES_LINK,for___notes.heading NOTES_HEADING,for___notes.notes NOTES_NOTES,for___notes.link_word NOTES_LINK_WORD,
for___notes.photo NOTES_PHOTO, for___notes.photo_tag NOTES_PHOTO_TAG,for___notes.ref_id for___notes_REF_ID
FROM for___notes
WHERE for___notes.REF_ID IN (
SELECT ID
FROM for___medical_uses
WHERE for___medical_uses.for_id=?) AND for___notes.context='MEDICAL USERS FORMULA' AND for___notes.ref_tableName='for___medical_uses') AS MEDICAL_USES_for___notes ON MEDICAL_USES.DMU_ID = MEDICAL_USES_for___notes.for___notes_REF_ID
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
FROM for___medical_uses
WHERE for___medical_uses.for_id=?) AND context='MEDICAL USERS FORMULA' AND ref_tableName='for___medical_uses') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID
");
$query_select_medical_users_pharmaco->bind_param("iii", $formula_id,$formula_id,$formula_id);
$query_select_medical_users_pharmaco->execute();
$result_query_select_medical_users_pharmao = $query_select_medical_users_pharmaco->get_result();




$stmt_selct_general_medical_uses = $con->prepare("SELECT * FROM for___notes WHERE ref_tableName=? and ref_id=? and context=? order by heading");
$stmt_selct_general_medical_uses->bind_param("sis", $ref_table_name, $formula_id, $context);

$ref_table_name = "for___medical_uses";
$context = "MEDICAL USES NOTES FORMULA";

$stmt_selct_general_medical_uses->execute();
$result_gen_medical= $stmt_selct_general_medical_uses->get_result();





$stmt_selct_medical = $con->prepare("SELECT * FROM for___medical_uses WHERE   for_id=?  ");
$stmt_selct_medical->bind_param("i",   $formula_id);

 
$stmt_selct_medical->execute();
$result_selct_medical= $stmt_selct_medical->get_result();

// numb rows of total medical usesrs
$numberofrows____medical_uses= $result_selct_medical->num_rows;

// numb rows of classical indication
$numberofrows__class= $result_query_select_medical_users->num_rows;

// numb rows of Pharmacological Action
$numberofrows__pharmaco= $result_query_select_medical_users_pharmao->num_rows;




// ------------------ Experimental pharmacology -----------------------------------

$query_select_exp= $con->prepare("SELECT * FROM for___experimental_pharmacology INNER JOIN for___notes ON for___notes.ref_id=for___experimental_pharmacology.id WHERE  for___experimental_pharmacology.for_id=? AND for___notes.ref_tableName=? AND for___notes.context=? order by for___experimental_pharmacology.main_heading,for___experimental_pharmacology.id");
$query_select_exp->bind_param("iss", $formula_id,$ref_table___experiment,$context_exp);

$ref_table___experiment="for___experimental_pharmacology";
$context_exp="EXPERIMENTAL PHARMACOLOGY";
$query_select_exp->execute();
$result_select_exp = $query_select_exp->get_result();

$numberofrows___exp_pharmacos= $result_select_exp->num_rows;




// ---------------- Clinical Pharmacology ========================================

$query_select_clinical= $con->prepare("SELECT * FROM for___clinical_pharmacology INNER JOIN for___notes ON for___notes.ref_id=for___clinical_pharmacology.id WHERE  for___clinical_pharmacology.for_id=? AND for___notes.ref_tableName=? AND for___notes.context=? order by for___clinical_pharmacology.main_heading");
$query_select_clinical->bind_param("iss", $formula_id,$ref_table___clinical,$context_clinical);
$ref_table___clinical="for___clinical_pharmacology";
$context_clinical="CLINICAL PHARMACOLOGY";
$query_select_clinical->execute();
$result_select_clinical = $query_select_clinical->get_result();

  

$numberofrows___clinical_pharmacology= $result_select_clinical->num_rows;





// ====================== Basic Pharmacology ===========================================

$query_select_basic= $con->prepare("SELECT * FROM for___basic_pharmacology INNER JOIN for___notes ON for___notes.ref_id=for___basic_pharmacology.id WHERE  for___basic_pharmacology.for_id=? AND for___notes.ref_tableName=? AND for___notes.context=? order by index_sort");
$query_select_basic->bind_param("iss", $formula_id,$ref_table___basic,$context_basic);
$ref_table___basic="for___basic_pharmacology";
$context_basic="BASIC PHARMACOLOGY";
$query_select_basic->execute();
$result_select_basic = $query_select_basic->get_result();


$numberofrows___basic_pharmacology= $result_select_basic->num_rows;

  

//  =================== Pharmaco Kynetics


$query_select_pharmacokine= $con->prepare("SELECT * FROM for___pharmacokinetics INNER JOIN for___notes ON for___notes.ref_id=for___pharmacokinetics.id WHERE  for___pharmacokinetics.for_id=? AND for___notes.ref_tableName=? AND for___notes.context=? order by index_sort,for___pharmacokinetics.id");
$query_select_pharmacokine->bind_param("iss", $formula_id,$ref_table___kinet,$context_kinet);
$ref_table___kinet="for___pharmacokinetics";
$context_kinet="PHARMACOKINETICS";
$query_select_pharmacokine->execute();
$result_select_pharmaco_ikn = $query_select_pharmacokine->get_result();

  
$numberofrows___pharmacokinetics= $result_select_pharmaco_ikn->num_rows;






// ================= pharmaco Dynamics  ==================================

$query_select_dynamics= $con->prepare("SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM for___pharmacodynamics
INNER JOIN for___notes ON for___notes.ref_id=for___pharmacodynamics.id
WHERE for___pharmacodynamics.for_id=? AND for___notes.ref_tableName=? AND for___notes.context=?
ORDER BY index_sort,for___pharmacodynamics.id");
$query_select_dynamics->bind_param("iss", $formula_id,$ref_table___dynamics,$context_dynamics);
$ref_table___dynamics="for___pharmacodynamics";
$context_dynamics="PHARMACODYNAMICS";
$query_select_dynamics->execute();
$result_select_dynamics = $query_select_dynamics->get_result();

$numberofrows___pharmacodynamics= $result_select_dynamics->num_rows;



//  ================ Pharmaco vigialiance ===================================

$query_select_pharmaco_vig= $con->prepare("SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM for___pharmacovigilance
INNER JOIN for___notes ON for___notes.ref_id=for___pharmacovigilance.id
WHERE for___pharmacovigilance.for_id=? AND for___notes.ref_tableName=? AND for___notes.context=?
ORDER BY index_sort,for___pharmacovigilance.id");
$query_select_pharmaco_vig->bind_param("iss", $formula_id,$ref_table___vigal,$context_vigal);
$ref_table___vigal="for___pharmacovigilance";
$context_vigal="PHARMACOVIGILANCE";
$query_select_pharmaco_vig->execute();
$result_select_pharmacovig= $query_select_pharmaco_vig->get_result();

$numberofrows___pharmacovigilance= $result_select_pharmacovig->num_rows;


// ================== Lab Values ==========================================

$query_select_for___lab_values= $con->prepare(" SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(
SELECT `name`
FROM `for___general`
WHERE id=for___lab_values.for_id) NAME_DRUG
FROM `for___lab_values`
INNER JOIN for___notes ON for___notes.ref_id=for___lab_values.id
WHERE for___lab_values.for_id=? AND for___notes.ref_tableName=? AND for___notes.context=?
ORDER BY for___lab_values.index_sort,for___lab_values.type");
$ref_table___labVall="for___lab_values";
$query_select_for___lab_values->bind_param("iss", $formula_id,$ref_table___labVall,$context_labVall);
$ref_table___labVall="for___lab_values";
$context_labVall="LAB VALUES";
$query_select_for___lab_values->execute();
$result_lab_values = $query_select_for___lab_values->get_result();

$numberofrows___lab_values= $result_lab_values->num_rows;


//  ======================== Legal Status ==========================

$query_select_LEGAL_STATUS = $con->prepare(" SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(SELECT `name` FROM `for___general` WHERE id=for___legal_status.for_id) NAME_DRUG FROM `for___legal_status`  INNER JOIN for___notes on for___notes.ref_id=for___legal_status.id  WHERE for___legal_status.for_id=? AND for___notes.ref_tableName=? AND for___notes.context=? order by for___legal_status.id");
$query_select_LEGAL_STATUS->bind_param("iss", $formula_id,$ref_table___legal,$context_legal);
$ref_table___legal="for___legal_status";
$context_legal="LEGAL STATUS";
$query_select_LEGAL_STATUS->execute();
$result_LEGAL_STATUS = $query_select_LEGAL_STATUS->get_result();

$numberofrows___LEGAL_STATUS= $result_LEGAL_STATUS->num_rows;

?>
