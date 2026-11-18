<!-- general detailes  -->

<?php
$stmt_selct_general_notes = $con->prepare("SELECT * FROM modal___notes WHERE ref_tableName=? and ref_id=? and context=? order by heading");
$stmt_selct_general_notes->bind_param("sis", $ref_table_name, $modality_id, $context);

$ref_table_name = "modal___general";
$context = "GENERAL NOTES";

$stmt_selct_general_notes->execute();
$result_gen_notes = $stmt_selct_general_notes->get_result();






// section for basic notes


$query_select_basicnotes= $con->prepare("SELECT * FROM modal___basic_note INNER JOIN modal___notes ON modal___notes.ref_id=modal___basic_note.id WHERE  modal___basic_note.mod_id=? AND modal___notes.ref_tableName=? AND modal___notes.context=? order by modal___basic_note.id,modal___notes.ref_id");
$query_select_basicnotes->bind_param("iss", $modality_id,$ref_table___experiment,$context_exp);

$ref_table___experiment="modal___basic_note";
$context_exp="BASIC NOTES";
$query_select_basicnotes->execute();
$result_basic_notes = $query_select_basicnotes->get_result();


$numberofrows____basicnotes = $result_basic_notes->num_rows;


//  Procedures
$query_select_Procedures= $con->prepare("SELECT * FROM modal___procedure INNER JOIN modal___notes ON modal___notes.ref_id=modal___procedure.id WHERE  modal___procedure.mod_id=? AND modal___notes.ref_tableName=? AND modal___notes.context=? order by  modal___procedure.main_heading");
$query_select_Procedures->bind_param("iss", $modality_id,$ref_table___experiment,$context_exp);

$ref_table___experiment="modal___procedure";
$context_exp="PROCEDURES";
$query_select_Procedures->execute();
$result_Procedures = $query_select_Procedures->get_result();


$numberofrows____Procedures = $result_Procedures->num_rows;

// indications


// for classical indication

$query_select_medical_users = $con->prepare("SELECT *,if(modal___notes_HEADING = '' AND modal___notes_modal___notes ='' AND modal___notes_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM(
SELECT DMU.mod_id DMU_MODA_ID,DMU.id DMU_ID,DMU.medical_use_Type DMU_USE_TYPE,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,
DMU.referene DMU_REFRENCE,DMU.procedures DMU_PROC
FROM modal___indications DMU
WHERE DMU.mod_id=? AND DMU.medical_use_Type=0) AS MEDICAL_USES
LEFT OUTER
JOIN
(
SELECT modal___notes.ID modal___notes_ID,modal___notes.link modal___notes_LINK,modal___notes.heading modal___notes_HEADING,modal___notes.notes modal___notes_modal___notes,modal___notes.link_word modal___notes_LINK_WORD,
modal___notes.photo modal___notes_PHOTO, modal___notes.photo_tag modal___notes_PHOTO_TAG,modal___notes.ref_id modal___notes_REF_ID
FROM modal___notes
WHERE modal___notes.REF_ID IN (
SELECT ID
FROM modal___indications
WHERE modal___indications.mod_id=?) AND modal___notes.context='INDICATION MODALITY' AND modal___notes.ref_tableName='modal___indications') AS MEDICAL_USES_modal___notes ON MEDICAL_USES.DMU_ID = MEDICAL_USES_modal___notes.modal___notes_REF_ID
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
FROM modal___indications
WHERE modal___indications.mod_id=?) AND context='INDICATION MODALITY' AND ref_tableName='modal___indications') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID
ORDER BY DMU_USE_TYPE");
$query_select_medical_users->bind_param("iii", $modality_id,$modality_id,$modality_id);
$query_select_medical_users->execute();
$result_query_select_medical_users = $query_select_medical_users->get_result();

$numberofrows____with_classification_ind = $result_query_select_medical_users->num_rows;

// for other


$query_select_medical_users_other = $con->prepare("SELECT *,if(modal___notes_HEADING = '' AND modal___notes_modal___notes ='' AND modal___notes_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM(
SELECT DMU.mod_id DMU_MODA_ID,DMU.id DMU_ID,DMU.medical_use_Type DMU_USE_TYPE,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,
DMU.referene DMU_REFRENCE,DMU.procedures DMU_PROC
FROM modal___indications DMU
WHERE DMU.mod_id=? AND DMU.medical_use_Type=1) AS MEDICAL_USES
LEFT OUTER
JOIN
(
SELECT modal___notes.ID modal___notes_ID,modal___notes.link modal___notes_LINK,modal___notes.heading modal___notes_HEADING,modal___notes.notes modal___notes_modal___notes,modal___notes.link_word modal___notes_LINK_WORD,
modal___notes.photo modal___notes_PHOTO, modal___notes.photo_tag modal___notes_PHOTO_TAG,modal___notes.ref_id modal___notes_REF_ID
FROM modal___notes
WHERE modal___notes.REF_ID IN (
SELECT ID
FROM modal___indications
WHERE modal___indications.mod_id=?) AND modal___notes.context='INDICATION MODALITY' AND modal___notes.ref_tableName='modal___indications') AS MEDICAL_USES_modal___notes ON MEDICAL_USES.DMU_ID = MEDICAL_USES_modal___notes.modal___notes_REF_ID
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
FROM modal___indications
WHERE modal___indications.mod_id=?) AND context='INDICATION MODALITY' AND ref_tableName='modal___indications') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID
ORDER BY DMU_USE_TYPE");
$query_select_medical_users_other->bind_param("iii", $modality_id,$modality_id,$modality_id);
$query_select_medical_users_other->execute();
$result_query_select_other = $query_select_medical_users_other->get_result();

$numberofrows____with_other_ind = $result_query_select_other->num_rows;





$stmt_selct_medicine_used = $con->prepare("SELECT * FROM modal___notes WHERE ref_tableName=? and ref_id=? and context=? order by heading");
$stmt_selct_medicine_used->bind_param("sis", $ref_table_name, $modality_id, $context);

$ref_table_name = "modal___notes";
$context = "INDICATIONS NOTES";

$stmt_selct_medicine_used->execute();
$result_medicine_used = $stmt_selct_medicine_used->get_result();

$numberofrows____notes_ind = $result_medicine_used->num_rows;





// section for Medicine Used

$query_select_medicine_used = $con->prepare("SELECT *,if(modal___notes_HEADING = '' AND modal___notes_modal___notes ='' AND modal___notes_PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM(
SELECT DMU.mod_id DMU_MODA_ID,DMU.id DMU_ID,DMU.medicine_used MED_USED, DMU.system_of_medicine SYSTEM_OF_MEDICINE, DMU.roa ROA, DMU.dosage_form DOASGE_FORM, DMU.dosage_from_som DOSAGE_SOM,DMU.dosage DOSAGE, DMU.reference REFERENCE
FROM modal___medicine_used DMU
WHERE DMU.mod_id=?) AS MEDICAL_USES
LEFT OUTER
JOIN
(
SELECT modal___notes.ID modal___notes_ID,modal___notes.link modal___notes_LINK,modal___notes.heading modal___notes_HEADING,modal___notes.notes modal___notes_modal___notes,modal___notes.link_word modal___notes_LINK_WORD,
modal___notes.photo modal___notes_PHOTO, modal___notes.photo_tag modal___notes_PHOTO_TAG,modal___notes.ref_id modal___notes_REF_ID
FROM modal___notes
WHERE modal___notes.REF_ID IN (
SELECT ID
FROM modal___medicine_used
WHERE modal___medicine_used.mod_id=?) AND modal___notes.context='MEDICINE USED' AND modal___notes.ref_tableName='modal___medicine_used') AS MEDICAL_USES_modal___notes ON MEDICAL_USES.DMU_ID = MEDICAL_USES_modal___notes.modal___notes_REF_ID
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
FROM modal___medicine_used
WHERE modal___medicine_used.mod_id=?) AND context='MEDICINE USED MODALITY' AND ref_tableName='modal___medicine_used') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID
ORDER BY SYSTEM_OF_MEDICINE DESC
 ");
$query_select_medicine_used->bind_param("iii", $modality_id,$modality_id,$modality_id);
$query_select_medicine_used->execute();
$result_query_medicine_used = $query_select_medicine_used->get_result();




$numberofrows____medicine_used = $result_query_medicine_used->num_rows;



// CONTRA INDICATION


// for classical
$query_select_contra_indication = $con->prepare("SELECT MCI.id ID,MCI.mod_id MOD_ID,MCI.`type` TYPE, MCI.contra_indication CONTRA_IND,MCI.desease_condition DESES_COND,MCI.reference REF,MNOTES.ID NOTE_ID,MNOTES.heading NOTE_HEAD,MNOTES.notes NOTES,MNOTES.link LINK, MNOTES.link_word LINK_WORD,MNOTES.photo PHOTO,MNOTES.photo_tag PHOTO_TAG , if(MNOTES.notes = '' AND NOTES ='' AND PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM modal___contra_indication MCI
INNER JOIN modal___notes MNOTES
WHERE MCI.id=MNOTES.ref_id AND MNOTES.ref_tableName='modal___contra_indication' AND MNOTES.context='CONTRA INDICATIONS' AND MCI.mod_id=? AND MCI.type =0
ORDER BY MCI.id");
$query_select_contra_indication->bind_param("i", $modality_id);
$query_select_contra_indication->execute();
$result_contra_indication = $query_select_contra_indication->get_result();

$numberofrows____contra_indication_classical = $result_contra_indication->num_rows;


// for other
$query_select_contra_indication_other = $con->prepare("SELECT MCI.id ID,MCI.mod_id MOD_ID,MCI.`type` TYPE, MCI.contra_indication CONTRA_IND,MCI.desease_condition DESES_COND,MCI.reference REF ,MNOTES.ID NOTE_ID,MNOTES.heading NOTE_HEAD,MNOTES.notes NOTES,MNOTES.link LINK, MNOTES.link_word LINK_WORD,MNOTES.photo PHOTO,MNOTES.photo_tag PHOTO_TAG , if(MNOTES.notes = '' AND NOTES ='' AND PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM modal___contra_indication MCI
INNER JOIN modal___notes MNOTES WHERE MCI.id=MNOTES.ref_id AND MNOTES.ref_tableName='modal___contra_indication' AND MNOTES.context='CONTRA INDICATIONS' AND MCI.mod_id=? AND MCI.type =1 order by MCI.id");
$query_select_contra_indication_other->bind_param("i", $modality_id);
$query_select_contra_indication_other->execute();
$result_contra_other = $query_select_contra_indication_other->get_result();

$numberofrows____contra_indication_other = $result_contra_other->num_rows;

// pregnecy Category

$query_select_pregnency= $con->prepare("SELECT MCI.id ID,MCI.mod_id MOD_ID,MCI.`pregnancy_category` PREG_CAT, MCI.roa ROA,MCI.reference REF,MNOTES.ID NOTE_ID,MNOTES.heading NOTE_HEAD,MNOTES.notes NOTES,MNOTES.link LINK, MNOTES.link_word LINK_WORD,MNOTES.photo PHOTO,MNOTES.photo_tag PHOTO_TAG ,if(MNOTES.notes = '' AND NOTES ='' AND PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM modal___pregnency_conditions MCI
INNER JOIN modal___notes MNOTES
WHERE MCI.id=MNOTES.ref_id AND MNOTES.ref_tableName='modal___pregnency_conditions' AND MNOTES.context='PREGNENCY CONDITION' AND MCI.mod_id=?
ORDER BY MCI.id");
$query_select_pregnency->bind_param("i", $modality_id);
$query_select_pregnency->execute();
$result_query_select_preg = $query_select_pregnency->get_result();

$numberofrows____pregnency = $result_query_select_preg->num_rows;



// Breast Feeding
$query_select_breestfeed = $con->prepare("SELECT MCI.id ID,MCI.mod_id MOD_ID,MCI.`breastfeeding_category` PREG_CAT, MCI.roa ROA,MCI.reference REF,MNOTES.ID NOTE_ID,MNOTES.heading NOTE_HEAD,MNOTES.notes NOTES,MNOTES.link LINK, MNOTES.link_word LINK_WORD,MNOTES.photo PHOTO,MNOTES.photo_tag PHOTO_TAG , if(MNOTES.notes = '' AND NOTES ='' AND PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM modal___breastfeeding MCI
INNER JOIN modal___notes MNOTES
WHERE MCI.id=MNOTES.ref_id AND MNOTES.ref_tableName='modal___breastfeeding' AND MNOTES.context='BREASTFEEDING' AND MCI.mod_id=?
ORDER BY MCI.id");
$query_select_breestfeed->bind_param("i", $modality_id);
$query_select_breestfeed->execute();
$result_query_breestfeed= $query_select_breestfeed->get_result();

$numberofrows____breestfeed = $result_query_breestfeed->num_rows;



// section Complications
$query_select_exp= $con->prepare("SELECT * FROM `modal___complications` WHERE `mod_id`=?");
$query_select_exp->bind_param("i", $modality_id);
 
$query_select_exp->execute();
$result_select_exp = $query_select_exp->get_result();

$numberofrows____complication = $result_select_exp->num_rows;


// legal status
 
$query_select_legal_status = $con->prepare("SELECT MCI.id ID,MCI.mod_id MOD_ID,MCI.`legals_status` LEGAL_STATUS, MCI.reference REFERENCE,MNOTES.ID NOTE_ID,MNOTES.heading NOTE_HEAD,MNOTES.notes NOTES,MNOTES.link LINK, MNOTES.link_word LINK_WORD,MNOTES.photo PHOTO,MNOTES.photo_tag PHOTO_TAG,  if(MNOTES.notes = '' AND NOTES ='' AND PHOTO ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM modal___legal_status MCI
INNER JOIN modal___notes MNOTES
WHERE MCI.id=MNOTES.ref_id AND MNOTES.ref_tableName='modal___legal_status' AND MNOTES.context='LEGAL STATUS' AND MCI.mod_id=?
ORDER BY MCI.id");
$query_select_legal_status->bind_param("i", $modality_id);
$query_select_legal_status->execute();
$result_query_legal_status = $query_select_legal_status->get_result();

$numberofrows____legal_status = $result_query_legal_status->num_rows;

?>