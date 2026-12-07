<?php
    
    // <!-- query for selecting  for part used-->
	
$query_select_parts_used = $con->prepare("
SELECT *,
/*0. get the part using part_id*/
(
SELECT drug___part.part
FROM drug___part
WHERE drug___part.id=sdpu.part_used_id) part
FROM 
/*1. select the parts_used of the choosen single drug*/
(SELECT * FROM  drug___part_used
WHERE drug___part_used.single_drug_id = ?) sdpu
INNER JOIN 
(
/*2. select the notes that are of the section parts used of every drug*/
SELECT *
FROM notes
WHERE notes.ref_tableName ='drug___part_used' AND notes.context ='PARTS USED NOTES' OR notes.context = 'PARTS USED NOTES ADDITIONAL') nts 
/*3. inner join the results of (1.) and (2.) accordingly*/
ON nts.ref_id = sdpu.id
ORDER BY nts.ref_id, nts.context");
$query_select_parts_used->bind_param("i", $singleDrug_id);
$query_select_parts_used->execute();
$result_parts_used = $query_select_parts_used->get_result();

  $numberofrows_parts_used = $result_parts_used->num_rows;


 

    // <!-- query for selecting  for part used end -->
    






    // query for selecting the natural content

    $query_drug___natural_content= $con->prepare("SELECT * FROM `drug___natural_content` where single_drug_id=?");
    $query_drug___natural_content->bind_param("i", $singleDrug_id);
    $query_drug___natural_content->execute();
    $result_drug___natural_content = $query_drug___natural_content->get_result();
    
      $numberofrows_result_natural_content = $result_drug___natural_content->num_rows;
      // decision record 0002, E14.2: the Natural contents general note shows the section too
      $query_natural_notes = $con->prepare("SELECT id FROM notes WHERE ref_tableName='drug___natural_content' AND context='NATURAL CONTENT NOTES' AND ref_id=?");
      $query_natural_notes->bind_param("i", $singleDrug_id);
      $query_natural_notes->execute();
      $numberofrows_result_natural_content += $query_natural_notes->get_result()->num_rows;
    
    // query for selecting the natural content end





    
    // query for selecting the medical users

    $query_drug___medical_uses= $con->prepare("SELECT * FROM `drug___medical_uses` where single_drug_id=?");
    $query_drug___medical_uses->bind_param("i", $singleDrug_id);
    $query_drug___medical_uses->execute();
    $result_drug___medical_uses = $query_drug___medical_uses->get_result();
    
      $numberofrows_result_medical_uses = $result_drug___medical_uses->num_rows;
    
    // query for selecting the medical users end




    // query for selecting the Experimental pharmacology

    $query_select_exp= $con->prepare("SELECT * FROM drug___experimental_pharmacology INNER JOIN notes ON notes.ref_id=drug___experimental_pharmacology.id WHERE  drug___experimental_pharmacology.single_drug_id=? AND notes.ref_tableName='drug___experimental_pharmacology' AND notes.context='EXPERIMENTAL PHARMACOLOGY' order by drug___experimental_pharmacology.main_heading,drug___experimental_pharmacology.id");
$query_select_exp->bind_param("s", $singleDrug_id);
$query_select_exp->execute();
$result_select_exp = $query_select_exp->get_result();

$numberofrows_result_experimental_pharmacology = $result_select_exp->num_rows;
  
 
       // query for selecting the Experimental pharmacology end






         // query for selecting the Clinical pharmacology

         $query_select_drug___clinical_pharmacology= $con->prepare("SELECT * FROM drug___clinical_pharmacology INNER JOIN notes ON notes.ref_id=drug___clinical_pharmacology.id WHERE  drug___clinical_pharmacology.single_drug_id=? AND notes.ref_tableName='drug___clinical_pharmacology' AND notes.context='CLINICAL PHARMACOLOGY' order by drug___clinical_pharmacology.main_heading,drug___clinical_pharmacology.id ASC");
         $query_select_drug___clinical_pharmacology->bind_param("i", $singleDrug_id);
         $query_select_drug___clinical_pharmacology->execute();
         $result_drug___clinical_pharmacology = $query_select_drug___clinical_pharmacology->get_result();
         
         $numberofrows_result_clinical_pharmacology = $result_drug___clinical_pharmacology->num_rows;
         
         // query for selecting the Clinical pharmacology end






      // query for selecting the Basic pharmacology


      $query_select_drug___basic_pharmacology= $con->prepare("SELECT * FROM drug___basic_pharmacology INNER JOIN notes ON notes.ref_id=drug___basic_pharmacology.id WHERE  drug___basic_pharmacology.single_drug_id=? AND notes.ref_tableName='drug___basic_pharmacology' AND notes.context='BASIC PHARMACOLOGY' order by index_sort");
$query_select_drug___basic_pharmacology->bind_param("i", $singleDrug_id);
$query_select_drug___basic_pharmacology->execute();
$result_select_basic_pharmacology = $query_select_drug___basic_pharmacology->get_result();

$numberofrows_result_basic_pharmacology = $result_select_basic_pharmacology->num_rows;
       // query for selecting the Basic pharmacology end





       // query for selecting the Pharmacokinetics
       $query_select_drug___pharmacokinetics= $con->prepare("SELECT * FROM drug___pharmacokinetics INNER JOIN notes ON notes.ref_id=drug___pharmacokinetics.id WHERE  drug___pharmacokinetics.single_drug_id=? AND notes.ref_tableName='drug___pharmacokinetics' AND notes.context='PHARMACOKINETICS' order by index_sort,drug___pharmacokinetics.id");
       $query_select_drug___pharmacokinetics->bind_param("i", $singleDrug_id);
       $query_select_drug___pharmacokinetics->execute();
       $result_select_pharmacokinetics = $query_select_drug___pharmacokinetics->get_result();
       
         
       $numberofrows_result_pharmacokinetics = $result_select_pharmacokinetics->num_rows;
         
        
       
       // query for selecting the Pharmacokinetics end



// query for selecting the pharmacodynamics



       $query_select_drug___pharmacodynamics= $con->prepare("SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM drug___pharmacodynamics
INNER JOIN notes ON notes.ref_id=drug___pharmacodynamics.id
WHERE drug___pharmacodynamics.single_drug_id=? AND notes.ref_tableName='drug___pharmacodynamics' AND notes.context='PHARMACODYNAMICS'
ORDER BY index_sort,drug___pharmacodynamics.id");
$query_select_drug___pharmacodynamics->bind_param("i", $singleDrug_id);
$query_select_drug___pharmacodynamics->execute();
$result_select_pharmacodynamics = $query_select_drug___pharmacodynamics->get_result();

$numberofrows_result_pharmacodynamics = $result_select_pharmacodynamics->num_rows;
  

// query for selecting the pharmacodynamics end
 







// query for selecting the Pharmacovigilance

$query_select_drug___pharmacovigilance= $con->prepare("SELECT * FROM drug___pharmacovigilance INNER JOIN notes ON notes.ref_id=drug___pharmacovigilance.id WHERE  drug___pharmacovigilance.single_drug_id=? AND notes.ref_tableName='drug___pharmacovigilance' AND notes.context='PHARMACOVIGILANCE'  order by index_sort,drug___pharmacovigilance.id");
$query_select_drug___pharmacovigilance->bind_param("i", $singleDrug_id);
$query_select_drug___pharmacovigilance->execute();
$result_select_pharmacovigilance = $query_select_drug___pharmacovigilance->get_result();

$numberofrows_result_pharmacovigilance = $result_select_pharmacovigilance->num_rows;
 
  
// query for selecting the Pharmacovigilance end







// query for selecting the Dosage Forms


 
$query_select_drug___dosage_form = $con->prepare("SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(
SELECT `drug_Name`
FROM `drug___single_drug`
WHERE id=drug___dosage_form.single_drug_id) NAME_DRUG
FROM `drug___dosage_form`
INNER JOIN notes ON notes.ref_id=drug___dosage_form.id
WHERE drug___dosage_form.single_drug_id=? AND notes.ref_tableName='drug___dosage_form' AND notes.context='DOSAGE FORM'
ORDER BY drug___dosage_form.id");
$query_select_drug___dosage_form->bind_param("i", $singleDrug_id);
$query_select_drug___dosage_form->execute();
$result_dosage_form = $query_select_drug___dosage_form->get_result();


$numberofrows_dosage_form = $result_dosage_form->num_rows;
 
// query for selecting the Dosage Forms end







// query for selecting the Food Form Used

$query_select_drug___food_form_used = $con->prepare("  SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(
SELECT `drug_Name`
FROM `drug___single_drug`
WHERE id=drug___food_form_used.single_drug_id) NAME_DRUG
FROM `drug___food_form_used`
INNER JOIN notes ON notes.ref_id=drug___food_form_used.id
WHERE drug___food_form_used.single_drug_id=? AND notes.ref_tableName='drug___food_form_used' AND notes.context='FOOD FORM USED'
ORDER BY drug___food_form_used.id");
$query_select_drug___food_form_used->bind_param("i", $singleDrug_id);
$query_select_drug___food_form_used->execute();
$result_food_form_used = $query_select_drug___food_form_used->get_result();



$numberofrows_food_form_used= $result_food_form_used->num_rows;
 

// query for selecting the Food Form Used end




 // query for selecting the important_formulations

$query_select_important_formulations = $con->prepare(" SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(
SELECT `drug_Name`
FROM `drug___single_drug`
WHERE id=drug___important_formulations.single_drug_id) NAME_DRUG
FROM `drug___important_formulations`
INNER JOIN notes ON notes.ref_id=drug___important_formulations.id
WHERE drug___important_formulations.single_drug_id=?
 AND notes.ref_tableName='drug___important_formulations' AND notes.context='IMPORTANT FORMULATION'
ORDER BY drug___important_formulations.system_of_medicine,drug___important_formulations.id");
$query_select_important_formulations->bind_param("i", $singleDrug_id);
$query_select_important_formulations->execute();
$result_important_formulations = $query_select_important_formulations->get_result();


$numberofrows_important_formulations= $result_important_formulations->num_rows;

 // query for selecting the important_formulations end 






 // query for selecting the Lab Values

 $query_drug___lab_values= $con->prepare("SELECT * FROM `drug___lab_values` where single_drug_id=?");
 $query_drug___lab_values->bind_param("i", $singleDrug_id);
 $query_drug___lab_values->execute();
 $result_drug___lab_values = $query_drug___lab_values->get_result();
 
   $numberofrows_result_lab_values = $result_drug___lab_values->num_rows;
 

   // query for selecting the Lab Values end




 // query for selecting the Legal Status

   $query_select_LEGAL_STATUS = $con->prepare(" SELECT *,if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST,(
SELECT `drug_Name`
FROM `drug___single_drug`
WHERE id=drug___legal_status.single_drug_id) NAME_DRUG
FROM `drug___legal_status`
INNER JOIN notes ON notes.ref_id=drug___legal_status.id
WHERE drug___legal_status.single_drug_id=? AND notes.ref_tableName='drug___legal_status' AND notes.context='LEGAL STATUS'
ORDER BY drug___legal_status.id");
$query_select_LEGAL_STATUS->bind_param("i", $singleDrug_id);
$query_select_LEGAL_STATUS->execute();
$result_LEGAL_STATUS = $query_select_LEGAL_STATUS->get_result();


$numberofrows_result_legal_status = $result_LEGAL_STATUS->num_rows;
 // query for selecting the Legal Status end
