 <!--AJAX FOR EDITING SINGLE DRUG  -->






 <?php


if(isset($_REQUEST['id_content'])){
   

    include '../../../dbConnect.php';
      $formula_id= $_REQUEST['id_content'];

    
$query_select_single_drug= $con->prepare(" SELECT *,(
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
WHERE DMU.id=?) AS  FORMULA
LEFT OUTER
JOIN
	(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
	disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___suppliments
WHERE disease___suppliments.id=?) AND disease___notes.context='SUPPLIMENTS' AND disease___notes.ref_tableName='disease___suppliments'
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
WHERE disease___suppliments.id=?) AND CONTEXT='SUPPLIMENTS' AND ref_tableName='disease___suppliments') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID");
$query_select_single_drug->bind_param("iii",$formula_id,$formula_id, $formula_id);

 

$query_select_single_drug->execute();
    $result_single_drug = $query_select_single_drug->get_result();



// select for single drug
$query_select_drug_Name= $con->prepare("SELECT DISTINCT name,id FROM suppliments___general ");
$query_select_drug_Name->execute();
$result__Name= $query_select_drug_Name->get_result();


// function for selecting option efficency set / Reliability set
function select_options(){

    if(!isset($con)){
        $con = mysqli_connect(HOST,USER,PASS,DB);
    
    }
    $id_content=$_REQUEST['id_content'];




$query_select_efficency_set= $con->prepare("SELECT DISTINCT efficency_id FROM `efficency_set_map` WHERE `ref_id`='$id_content' and `ref_tableName`='disease___suppliments' and `context`='SUPPLIMENTS' ");
$query_select_efficency_set->execute();
$selected = $query_select_efficency_set->get_result();
$selected_efficency_ids = array();
while($selected_id = $selected->fetch_assoc())
{
array_push($selected_efficency_ids,$selected_id['efficency_id']);
}
                      
        $query_select_single_drug= $con->prepare("SELECT efficency_indicator,id FROM efficency_set ");
        $query_select_single_drug->execute();
                 $result_single_drug = $query_select_single_drug->get_result();
                        
                   
                    $output = '';
                    foreach($result_single_drug as $item){
                        
                        $output.= '<option value="' . $item['id'] . '"' . (in_array($item['id'], $selected_efficency_ids) ? ' selected' : '') . '>' . $item['efficency_indicator'] . '</option>';
                    }
                    return $output;
                }



    
    while($row_formula = $result_single_drug->fetch_assoc()) {

?>



 <input type="hidden" name="edit_id" value="<?php echo $formula_id; ?>">
 
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">
         <div class="col-md-6">
             <label> Condition </label>
             <input type="text" name="suppl_condition" class="form-control" value="<?php echo $row_formula['DMU_USE_CONDT']; ?>">
         </div>
         <div class="col-md-6">
             <label> Suppliments </label>
             <select name="sup_id" class="form-control" required="" onchange="change_suppliments_edit(this.value);">
                 <option value="<?php echo $row_formula['DMU_SUPPL_ID']; ?>"><?php echo $row_formula['NAME']; ?></option>
                 <?php
												
                                                while($result_nme=mysqli_fetch_array($result__Name))
                                                {
                                                    $name=$result_nme['name'];
                                                 ?>

                 <option value="<?php echo $result_nme['id']; ?>">
                     <?php echo $name; ?>
                 </option>
                 <?php } ?>


             </select>
         </div>

     </div>
 </div>
 <div id="change_section_sippli_edit">
     <div class="well" style="background-color: #f9fcf9;  ">
         <div class="row">
             <div class="col-md-6">
                 <label> Category </label>
                 <input type="text" class="form-control" value="<?php echo $row_formula['CATEGORY']; ?>">
             </div>
             <div class="col-md-6">
                 <label> Sub Category</label>
                 <input type="text" class="form-control" value="<?php echo $row_formula['SUB_CATEGORY']; ?>">
             </div>

         </div>
     </div>

 </div>
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">

         <div class="col-md-6">
             <label> Dosage Form</label>
             <input type="text" name="suppl_dosage" class="form-control" value="<?php echo $row_formula['DMU_DOSAGE']; ?>">
         </div>
         <div class="col-md-6">
             <label> ROA </label>
             <input type="text" name="suppl_roa" class="form-control" value="<?php echo $row_formula['DMU_ROA']; ?>">
         </div>

     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">
         <div class="col-md-6">
             <label> Dosage </label>
             <input type="text" name="suppl_usage" class="form-control" value="<?php echo $row_formula['DMU_USAGE']; ?>">
         </div>
         <div class="col-md-6">
             <div class="form-group label-floating">
                 <label class="control-label">
                     Reference</label>

                 <input type="text" name="suppl_ref" class="form-control" value="<?php echo $row_formula['DMU_REF']; ?>">
             </div>
         </div>

     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">

         <div class="col-md-12">
             <div class="form-group label-floating">
                 <label class="control-label">
                     Reliability</label>

                 <div class="panel-body">
                     <select class="tokenize-sample-demo1 form-group" multiple id="eff_set_select"
                         name="eff_set_select[]">

                         <?php echo select_options() ?>
                     </select>
                 </div>
             </div>
         </div>

     </div>
 </div>
 <script>
$('.tokenize-sample-demo1').chosen({

    width: "95%"
})
</script>
 <?php include '../modal_edit_without_form.php';  ?>
 <?php
echo generate_names_modal($row_formula['NOTE_HEADING'],$row_formula['NOTE_NOTES'],$row_formula['NOTE_LINK'],$row_formula['NOTE_LINK_WORD'],$row_formula['NOTE_PHOTO'],$row_formula['NOTE_PHOTO_TAG'],$row_formula['NOTE_REF_ID'],$row_formula['NOTE_ID']);
?>


 <?php
    }
}

?>






 <!-- section for ajax. when change supplay name -->
 <?php

if(isset($_REQUEST['suppl_id'])){
		 
	
         include '../../../dbConnect.php';
              $suppl_id=$_REQUEST['suppl_id'];
           
     
           
     //		selecting data from the table notes using prepaid statement
         
     $query_select_name= $con->prepare("SELECT category,sub_category FROM suppliments___general WHERE id=?");
     $query_select_name->bind_param("i", $suppl_id);
     $query_select_name->execute();
             $result_names = $query_select_name->get_result();
                     
                 while($row_names = $result_names->fetch_assoc()) {
                       
      ?>


 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">
         <div class="col-md-6">
             <label> Category </label>
             <input type="text" class="form-control" value="<?php echo $row_names['category']; ?>">
         </div>
         <div class="col-md-6">
             <label> Sub Category</label>
             <input type="text" class="form-control" value="<?php echo $row_names['sub_category']; ?>">
         </div>

     </div>
 </div>





 <?php
                 }
     }
         
     
     ?>





 <!-- section for ajax. when change formula name  in edit-->
 <?php

if(isset($_REQUEST['suppl_id_edit'])){
		 
	
         include '../../../dbConnect.php';
              $suppl_id_edit=$_REQUEST['suppl_id_edit'];
           
     
           
     //		selecting data from the table notes using prepaid statement
         
     $query_select_name= $con->prepare("SELECT category,sub_category FROM suppliments___general  WHERE id=?");
     $query_select_name->bind_param("i", $suppl_id_edit);
     $query_select_name->execute();
             $result_names = $query_select_name->get_result();
                     
                 while($row_names = $result_names->fetch_assoc()) {
                       
      ?>


<div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">
         <div class="col-md-6">
             <label> Category </label>
             <input type="text" class="form-control" value="<?php echo $row_names['category']; ?>">
         </div>
         <div class="col-md-6">
             <label> ub Category</label>
             <input type="text" class="form-control" value="<?php echo $row_names['sub_category']; ?>">
         </div>

     </div>
 </div>




 <?php
                 }
     }
         
     
     ?>