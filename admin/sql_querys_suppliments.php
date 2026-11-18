   <!--			general detailest-->
   <?php

$stmt_selct_general_notes = $con->prepare("SELECT * FROM suppliments___note WHERE ref_tableName=? and ref_id=? and context=? ORDER BY  heading asc");
$stmt_selct_general_notes->bind_param("sis", $ref_table_name, $suppliments_id, $context);

$ref_table_name = "suppliments___general";
$context = "GENERAL NOTES";

$stmt_selct_general_notes->execute();
$result_gen_notes = $stmt_selct_general_notes->get_result()
?>
   <!--			general detailes end-->







   <!-- Basic Note -->
   <?php
$query_suppliments___notebasic= $con->prepare("SELECT * FROM suppliments___note WHERE ref_tableName=? AND CONTEXT=? AND ref_id=? order by heading ");
$query_suppliments___notebasic->bind_param("ssi", $ref_table_name, $context, $suppliments_id);

$ref_table_name = "no_table";
$context = "Basic Note";

$query_suppliments___notebasic->execute();
$result_suppliments___note_basic = $query_suppliments___notebasic->get_result();

  
$numberofrows____note_basic = $result_suppliments___note_basic->num_rows;

?>

   <!--  Basic Note  end -->






   <!-- Source -->
   <?php
 

 $query_select_suppliments___sources = $con->prepare("SELECT * ,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST FROM suppliments___sources   INNER JOIN suppliments___note ON suppliments___sources.id= suppliments___note.ref_id AND suppliments___note.ref_tableName=?  AND suppliments___note.context=? AND suppliments___sources.suppl_id=? order by suppliments___sources.id");
 $query_select_suppliments___sources->bind_param("iss",$suppliments___sources,$SOURCES, $suppliments_id);
 
 $suppliments___sources="suppliments___sources";
 $SOURCES="SOURCES";
 $query_select_suppliments___sources->execute();
 $result_sources = $query_select_suppliments___sources->get_result();

 $numberofrows____sources = $result_sources->num_rows;
 ?>

   <!-- Source end -->



   <!-- Dosage Forms -->
   <?php
 

 $query_select_suppliments___dosage_forms_single = $con->prepare("SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST FROM suppliments___dosage_forms_single   INNER JOIN suppliments___note ON suppliments___dosage_forms_single.id= suppliments___note.ref_id AND suppliments___note.ref_tableName=?  AND suppliments___note.context=? AND suppliments___dosage_forms_single.suppl_id=? order by suppliments___dosage_forms_single.id");
 $query_select_suppliments___dosage_forms_single->bind_param("iss",$suppliments___dosage_forms_single,$SOURCES, $suppliments_id);
 
 $suppliments___dosage_forms_single="suppliments___dosage_forms_single";
 $SOURCES="DOSAGE FORM SINGLE";
 $query_select_suppliments___dosage_forms_single->execute();
 $result_dosage_form= $query_select_suppliments___dosage_forms_single->get_result();

 $numberofrows____dosage_form = $result_dosage_form->num_rows;
 ?>

   <!-- Dosage Formsend -->



   <!-- Dosage Forms Formulation -->
   <?php
 

 $query_select_suppliments___dosage_forms = $con->prepare("SELECT formula_name,id FROM suppliments___dosage_forms_  where suppl_id=? ");
 $query_select_suppliments___dosage_forms->bind_param("i",  $suppliments_id);
 
 
 $query_select_suppliments___dosage_forms->execute();
 $result_dosage_formula= $query_select_suppliments___dosage_forms->get_result();

 $numberofrows____dosage_formula = $result_dosage_formula->num_rows;
 ?>

   <!-- Dosage Formsend Formulation-->





   <!-- Medical Users -->
   <?php
$query_select_medical_users = $con->prepare("SELECT *,if(NOTES_HEADING = '' AND NOTES_NOTES ='' AND NOTES_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM(
SELECT DMU.suppl_id DMU_suppl_id,DMU.id DMU_ID,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,
DMU.ROA DMU_ROA,DMU.dosage_form DMU_DOSAGE_FORM,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE
FROM suppliments___medical_uses DMU
WHERE DMU.suppl_id=?) AS MEDICAL_USES
LEFT OUTER
JOIN
(
SELECT suppliments___note.ID NOTES_ID,suppliments___note.link NOTES_LINK,suppliments___note.heading NOTES_HEADING,suppliments___note.notes NOTES_NOTES,suppliments___note.link_word NOTES_LINK_WORD,
suppliments___note.photo NOTES_PHOTO, suppliments___note.photo_tag NOTES_PHOTO_TAG,suppliments___note.ref_id suppliments___note_REF_ID
FROM suppliments___note
WHERE suppliments___note.REF_ID IN (
SELECT ID
FROM suppliments___medical_uses
WHERE suppliments___medical_uses.suppl_id=?) AND suppliments___note.context='MEDICAL USERS' AND suppliments___note.ref_tableName='suppliments___medical_uses') AS MEDICAL_USES_suppliments___note ON MEDICAL_USES.DMU_ID = MEDICAL_USES_suppliments___note.suppliments___note_REF_ID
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
FROM suppliments___medical_uses
WHERE suppliments___medical_uses.suppl_id=?) AND context='MEDICAL USERS SUPPLIMENTS' AND ref_tableName='suppliments___medical_uses') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID
");
$query_select_medical_users->bind_param("iii", $suppliments_id,$suppliments_id,$suppliments_id);
$query_select_medical_users->execute();
$result_query_select_medical_users = $query_select_medical_users->get_result();

$numberofrows____medical_users= $result_query_select_medical_users->num_rows;
?>







   <!-- Medical Users end -->



   <!-- Experimental Phrmacology -->
   <?php
$query_select_exp= $con->prepare("SELECT * FROM suppliments___experimental_pharmacology INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___experimental_pharmacology.id WHERE  suppliments___experimental_pharmacology.suppl_id=? AND suppliments___note.ref_tableName='suppliments___experimental_pharmacology' AND suppliments___note.context='EXPERIMENTAL PHARMACOLOGY' order by suppliments___experimental_pharmacology.main_heading,suppliments___experimental_pharmacology.id");
$query_select_exp->bind_param("i", $suppliments_id);
$query_select_exp->execute();
$result_select_exp = $query_select_exp->get_result();

$numberofrows___exp_pharmacos= $result_select_exp->num_rows;


?>

   <!-- Experimental Phrmacology end -->




   <!-- Clinical Pharamacology -->
   <?php
$query_clinical_pharmacology= $con->prepare("SELECT * FROM suppliments___clinical_pharmacology INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___clinical_pharmacology.id WHERE  suppliments___clinical_pharmacology.suppl_id=? AND suppliments___note.ref_tableName='suppliments___clinical_pharmacology' AND suppliments___note.context='CLINICAL PHARMACOLOGY' order by suppliments___clinical_pharmacology.main_heading");
$query_clinical_pharmacology->bind_param("i", $suppliments_id);
$query_clinical_pharmacology->execute();
$result_clinical_pharmacology = $query_clinical_pharmacology->get_result();

  
$numberofrows___clinical_pharmacology= $result_clinical_pharmacology->num_rows;

?>

   <!-- Clinical Pharamacology end -->


   <!-- Basic Pharamacology-->
   <?php
$query_select_basic_pharmacology= $con->prepare("SELECT * FROM suppliments___basic_pharmacology INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___basic_pharmacology.id WHERE  suppliments___basic_pharmacology.suppl_id=? AND suppliments___note.ref_tableName='suppliments___basic_pharmacology' AND suppliments___note.context='BASIC PHARMACOLOGY' order by index_sort,suppliments___basic_pharmacology.id");
$query_select_basic_pharmacology->bind_param("i", $suppliments_id);
$query_select_basic_pharmacology->execute();
$result_basic_pharmacology = $query_select_basic_pharmacology->get_result();

  
$numberofrows___basic_pharmacology= $result_basic_pharmacology->num_rows;

?>

   <!-- Basic Pharamacology end -->




   <!-- pharmacokinetics -->
   <?php
$query_select_pharmacokinetics= $con->prepare("SELECT * FROM suppliments___pharmacokinetics INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___pharmacokinetics.id WHERE  suppliments___pharmacokinetics.suppl_id=? AND suppliments___note.ref_tableName='suppliments___pharmacokinetics' AND suppliments___note.context='PHARMACOKINETICS' order by index_sort,suppliments___pharmacokinetics.id");
$query_select_pharmacokinetics->bind_param("i", $suppliments_id);
$query_select_pharmacokinetics->execute();
$result_select_pharmacokinetics = $query_select_pharmacokinetics->get_result();

  
$numberofrows___pharmacokinetics= $result_select_pharmacokinetics->num_rows;

?>

   <!-- pharmacokinetics end -->




   <!-- Pharamaco Dynamics -->
   <?php


$query_selectpharmacodynamics= $con->prepare("SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM suppliments___pharmacodynamics
INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___pharmacodynamics.id
WHERE suppliments___pharmacodynamics.suppl_id=? AND suppliments___note.ref_tableName='suppliments___pharmacodynamics' AND suppliments___note.context='PHARMACODYNAMICS'
ORDER BY index_sort,suppliments___pharmacodynamics.id");
$query_selectpharmacodynamics->bind_param("i", $suppliments_id);
$query_selectpharmacodynamics->execute();
$result_select_pharmacodynamics = $query_selectpharmacodynamics->get_result();


$numberofrows___pharmacodynamics= $result_select_pharmacodynamics->num_rows;
   ?>

   <!-- Pharamaco Dynamics end -->


   <!-- pharmacovigilance   -->

   <?php
$query_select_pharmacovigilance= $con->prepare("SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM suppliments___pharmacovigilance
INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___pharmacovigilance.id
WHERE suppliments___pharmacovigilance.suppl_id=? AND suppliments___note.ref_tableName='suppliments___pharmacovigilance' AND suppliments___note.context='PHARMACOVIGILANCE'
ORDER BY index_sort,suppliments___pharmacovigilance.id");
$query_select_pharmacovigilance->bind_param("i", $suppliments_id);
$query_select_pharmacovigilance->execute();
$result_select_pharmacovigilance= $query_select_pharmacovigilance->get_result();

$numberofrows___pharmacovigilance= $result_select_pharmacovigilance->num_rows;

   ?>
   <!-- pharmacovigilance  end -->



   <!-- Lab Values -->
   <?php

$query_select_suppliments___lab_values= $con->prepare("  SELECT * ,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(SELECT `name` FROM `suppliments___general` WHERE id=suppliments___lab_values.suppl_id) NAME_DRUG FROM `suppliments___lab_values`  INNER JOIN suppliments___note on suppliments___note.ref_id=suppliments___lab_values.id  WHERE suppliments___lab_values.suppl_id=? AND suppliments___note.ref_tableName='suppliments___lab_values' AND suppliments___note.context='LAB VALUES' ORDER BY index_sort,type ");
$query_select_suppliments___lab_values->bind_param("i", $suppliments_id);
$query_select_suppliments___lab_values->execute();
$result_lab_values = $query_select_suppliments___lab_values->get_result();
$numberofrows___lab_values= $result_lab_values->num_rows;
?>

   <!-- Lab Values end -->



   <!-- Legal Status -->
   <?php
 

$query_select_LEGAL_STATUS = $con->prepare(" SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(SELECT `name` FROM `suppliments___general` WHERE id=suppliments___legal_status.suppl_id) NAME_DRUG FROM `suppliments___legal_status`  INNER JOIN suppliments___note on suppliments___note.ref_id=suppliments___legal_status.id  WHERE suppliments___legal_status.suppl_id=? AND suppliments___note.ref_tableName='suppliments___legal_status' AND suppliments___note.context='LEGAL STATUS' order by suppliments___legal_status.id");
$query_select_LEGAL_STATUS->bind_param("i", $suppliments_id);
$query_select_LEGAL_STATUS->execute();
$result_LEGAL_STATUS = $query_select_LEGAL_STATUS->get_result();

$numberofrows___LEGAL_STATUS= $result_LEGAL_STATUS->num_rows;
?>

   <!-- Legal Status end -->