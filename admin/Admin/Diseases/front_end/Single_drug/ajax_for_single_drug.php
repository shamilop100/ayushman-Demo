 <!--AJAX FOR EDITING SINGLE DRUG  -->






 <?php


if(isset($_REQUEST['id_content'])){

    include '../../../dbConnect.php';
      $single_drug_id= $_REQUEST['id_content'];

    
$query_select_single_drug= $con->prepare("SELECT *,(SELECT drug_Name FROM drug___single_drug WHERE id= SINGLE_DRUG.DMU_DRUG_ID) DRUG_NAME
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.conditions DMU_USE_CONDT,DMU.`drug_id` DMU_DRUG_ID,DMU.parts_used DMU_PARTS,DMU.dosage_form DMU_DOSAGE_F,
	DMU.roa DMU_ROA,DMU.dosage DMU_DOSAGE,DMU.usages DMU_USAGE,DMU.reference DMU_REF
FROM disease___single_drug DMU
WHERE DMU.id=?) AS SINGLE_DRUG
LEFT OUTER
JOIN
	(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
	disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___single_drug
WHERE disease___single_drug.id=?) AND disease___notes.context='SINGLE DRUGS' AND disease___notes.ref_tableName='disease___single_drug'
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
WHERE disease___single_drug.id=?) AND CONTEXT='SINGLE DRUGS' AND ref_tableName='disease___single_drug') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID
	
");
$query_select_single_drug->bind_param("iii",$single_drug_id,$single_drug_id, $single_drug_id);

 

$query_select_single_drug->execute();
    $result_single_drug = $query_select_single_drug->get_result();



// select for single drug
$query_select_drug_Name= $con->prepare("SELECT DISTINCT drug_Name,id FROM drug___single_drug ");
$query_select_drug_Name->execute();
$result_drug_Name= $query_select_drug_Name->get_result();


// function for selecting option efficency set / Reliability set
function select_options(){

    if(!isset($con)){
        $con = mysqli_connect(HOST,USER,PASS,DB);
    
    }
    $id_content=$_REQUEST['id_content'];




$query_select_efficency_set= $con->prepare("SELECT DISTINCT efficency_id FROM `efficency_set_map` WHERE `ref_id`='$id_content' and `ref_tableName`='disease___single_drug' and `context`='SINGLE DRUGS' ");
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



    
    while($row_single_drug = $result_single_drug->fetch_assoc()) {

?>



 <input type="hidden" name="edit_id" value="<?php echo $single_drug_id; ?>">
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row" id="suppliments_result">
         <div class="col-md-6">
             <label> Condition </label>
             <input type="text" name="dis_condition" class="form-control" value="<?php echo $row_single_drug['DMU_USE_CONDT']; ?>">
         </div>
         <div class="col-md-6">
             <label> Single Drug </label>
             <select name="dis_drug" class="form-control" required="">
                 <option value="<?php echo $row_single_drug['DMU_DRUG_ID']; ?>"><?php echo $row_single_drug['DRUG_NAME']; ?></option>
                 <?php
												
                                                while($result_drug=mysqli_fetch_array($result_drug_Name))
                                                {
                                                    $name=$result_drug['drug_Name'];
                                                 ?>

                 <option value="<?php echo $result_drug['id']; ?>">
                     <?php echo $name; ?>
                 </option>
                 <?php } ?>


             </select>
         </div>

     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row" id="suppliments_result">
         <div class="col-md-6">
             <label> Parts Used </label>
             <input type="text" name="dis_part_used" class="form-control" value="<?php echo $row_single_drug['DMU_PARTS']; ?>">
         </div>
         <div class="col-md-6">
             <label> Dosage Forms</label>
             <input type="text" name="dis_dosage_form" class="form-control" value="<?php echo $row_single_drug['DMU_DOSAGE_F']; ?>">
         </div>

     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9;  " >
     <div class="row" id="suppliments_result">
         <div class="col-md-6">
             <label>ROA</label>
             <input type="text" name="dis_roa" class="form-control" value="<?php echo $row_single_drug['DMU_ROA']; ?>">
         </div>
         <div class="col-md-6">
             <label> Dosage</label>
             <input type="text" name="dis_dosage" class="form-control" value="<?php echo $row_single_drug['DMU_DOSAGE']; ?>">
         </div>

     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row" id="suppliments_result">
         <div class="col-md-6">
             <label> Usage </label>
             <input type="text" name="dis_usage" class="form-control" value="<?php echo $row_single_drug['DMU_USAGE']; ?>">
         </div>
         <div class="col-md-6">
             <div class="form-group label-floating">
                 <label class="control-label">
                     Reference</label>

                 <input type="text" name="dis_reference" class="form-control" value="<?php echo $row_single_drug['DMU_REF']; ?>">
             </div>
         </div>

     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row"  >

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
echo generate_names_modal($row_single_drug['NOTE_HEADING'],$row_single_drug['NOTE_NOTES'],$row_single_drug['NOTE_LINK'],$row_single_drug['NOTE_LINK_WORD'],$row_single_drug['NOTE_PHOTO'],$row_single_drug['NOTE_PHOTO_TAG'],$row_single_drug['NOTE_REF_ID'],$row_single_drug['NOTE_ID']);
?>


 <?php
    }
}

?>





