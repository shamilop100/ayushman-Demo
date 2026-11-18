 <!--AJAX FOR EDITING SINGLE DRUG  -->






 <?php


if(isset($_REQUEST['id_content'])){
   

    include '../../../dbConnect.php';
        $formula_id= $_REQUEST['id_content'];

    
$query_select_single_drug= $con->prepare("SELECT * 
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.conditions DMU_USE_CONDT,DMU.`category` DMU_CATEG,
	DMU.theraputic_class DMU_THER_CALS,DMU.generic_name DMU_GEN_NAME,DMU.dosage DMU_DOSAGE,DMU.dosage_form DMU_DOSAGE_FRM,DMU.roa DMU_ROA,DMU.legal_status DMU_LEGA_ST
FROM disease___modern_medicine DMU
WHERE DMU.id=?) AS  FORMULA
LEFT OUTER
JOIN
	(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
	disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___modern_medicine
WHERE disease___modern_medicine.id=?) AND disease___notes.context='MODERN MEDICINE' AND disease___notes.ref_tableName='disease___modern_medicine'
	) AS DIS_NOTES ON DIS_NOTES.NOTE_REF_ID=FORMULA.DMU_ID");
$query_select_single_drug->bind_param("ii",$formula_id,$formula_id);

 

$query_select_single_drug->execute();
    $result_single_drug = $query_select_single_drug->get_result();


 

    
    while($row_formula = $result_single_drug->fetch_assoc()) {

?>



 <input type="hidden" name="edit_id" value="<?php echo $formula_id; ?>">

 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">
         <div class="col-md-6">
             <label> Diseases Condition </label>
             <input type="text" name="modern_dis_con" class="form-control" value="<?php echo $row_formula['DMU_USE_CONDT']; ?>">
         </div>
         <div class="col-md-6">
             <label> Category </label>
             <input type="text" name="modern_cat" class="form-control" value="<?php echo $row_formula['DMU_CATEG']; ?>">
         </div>


     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">
         <div class="col-md-6">
             <label> Theraputic Class </label>
             <input type="text" name="modern_ther" class="form-control" value="<?php echo $row_formula['DMU_THER_CALS']; ?>">
         </div>

         <div class="col-md-6">
             <label> Generic Name </label>
             <input type="text" name="modern_genme" class="form-control" value="<?php echo $row_formula['DMU_GEN_NAME']; ?>">
         </div>
     </div>
 </div>

 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">
         <div class="col-md-6">
             <label> Dosage </label>
             <input type="text" name="modern_dosag" class="form-control" value="<?php echo $row_formula['DMU_DOSAGE']; ?>">
         </div>
         <div class="col-md-6">
             <label> Dosage Form</label>
             <input type="text" name="modern_dos_form" class="form-control" value="<?php echo $row_formula['DMU_DOSAGE_FRM']; ?>" >
         </div>

     </div>
 </div>


 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">
         <div class="col-md-6">
             <label> R O A </label>
             <input type="text" name="modern_roa" class="form-control" value="<?php echo $row_formula['DMU_ROA']; ?>">
         </div>
         <div class="col-md-6">
             <label> Legal Status</label>
             <input type="text" name="modern_legal_sta" class="form-control" value="<?php echo $row_formula['DMU_LEGA_ST']; ?>">
         </div>

     </div>
 </div>


 <?php include '../modal_edit_without_form.php';  ?>
 <?php
echo generate_names_modal($row_formula['NOTE_HEADING'],$row_formula['NOTE_NOTES'],$row_formula['NOTE_LINK'],$row_formula['NOTE_LINK_WORD'],$row_formula['NOTE_PHOTO'],$row_formula['NOTE_PHOTO_TAG'],$row_formula['NOTE_REF_ID'],$row_formula['NOTE_ID']);
?>


 <?php
    }
}

?>






 <!-- section for ajax. when change formula name -->
 <?php

if(isset($_REQUEST['formula_id'])){
		 
	
         include '../../../dbConnect.php';
              $formula_id=$_REQUEST['formula_id'];
           
     
           
     //		selecting data from the table notes using prepaid statement
         
     $query_select_name= $con->prepare("SELECT division,dosage_form,dosage_form_under FROM for___general WHERE id=?");
     $query_select_name->bind_param("i", $formula_id);
     $query_select_name->execute();
             $result_names = $query_select_name->get_result();
                     
                 while($row_names = $result_names->fetch_assoc()) {
                       
      ?>


 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">
         <div class="col-md-6">
             <label> Dosage Form Under </label>
             <input type="text" class="form-control" value="<?php echo $row_names['dosage_form_under']; ?>">
         </div>
         <div class="col-md-6">
             <label> Dosage Form SOM</label>
             <input type="text" class="form-control" value="<?php echo $row_names['dosage_form']; ?>">
         </div>

     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">
         <div class="col-md-12">
             <label>Division</label>
             <input type="text" class="form-control" value="<?php echo $row_names['division']; ?>">

         </div>


     </div>
 </div>




 <?php
                 }
     }
         
     
     ?>





 <!-- section for ajax. when change formula name  in edit-->
 <?php

if(isset($_REQUEST['formula_id_edit'])){
		 
	
         include '../../../dbConnect.php';
              $formula_id=$_REQUEST['formula_id_edit'];
           
     
           
     //		selecting data from the table notes using prepaid statement
         
     $query_select_name= $con->prepare("SELECT division,dosage_form,dosage_form_under FROM for___general WHERE id=?");
     $query_select_name->bind_param("i", $formula_id);
     $query_select_name->execute();
             $result_names = $query_select_name->get_result();
                     
                 while($row_names = $result_names->fetch_assoc()) {
                       
      ?>


 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">
         <div class="col-md-6">
             <label> Dosage Form Under </label>
             <input type="text" class="form-control" value="<?php echo $row_names['dosage_form_under']; ?>">
         </div>
         <div class="col-md-6">
             <label> Dosage Form SOM</label>
             <input type="text" class="form-control" value="<?php echo $row_names['dosage_form']; ?>">
         </div>

     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">
         <div class="col-md-12">
             <label>Division</label>
             <input type="text" class="form-control" value="<?php echo $row_names['division']; ?>">

         </div>


     </div>
 </div>




 <?php
                 }
     }
         
     
     ?>