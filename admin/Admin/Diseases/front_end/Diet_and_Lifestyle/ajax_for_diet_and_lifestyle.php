 



 <?php


if(isset($_REQUEST['id_diet_edit'])){
   

    include '../../../dbConnect.php';
       $formula_id= $_REQUEST['id_diet_edit'];

    




$query_select= $con->prepare("SELECT *
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.type DMU_USE_TYPE,DMU.`remedy` DMU_REM,DMU.status DMU_STATS
FROM disease___diet_life_cycle_table DMU
WHERE DMU.id=?) AS DES_DIET
LEFT OUTER
JOIN
(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___diet_life_cycle_table
WHERE disease___diet_life_cycle_table.id=?) AND disease___notes.context='DIET AND LIFESTYLE TABLE' AND disease___notes.ref_tableName='disease___diet_life_cycle_table'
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
WHERE disease___diet_life_cycle_table.id=?) AND CONTEXT='DIET AND LIFESTYLE TABLE' AND ref_tableName='disease___diet_life_cycle_table') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID ORDER BY DMU_USE_TYPE ASC");
$query_select->bind_param("iii",$formula_id,$formula_id, $formula_id);

 

$query_select->execute();
    $result = $query_select->get_result();


 
// function for selecting option efficency set / Reliability set
function select_options(){

    if(!isset($con)){
        $con = mysqli_connect(HOST,USER,PASS,DB);
    
    }
    $id_content=$_REQUEST['id_diet_edit'];




$query_select_efficency_set= $con->prepare("SELECT DISTINCT efficency_id FROM `efficency_set_map` WHERE `ref_id`='$id_content' and `ref_tableName`='disease___diet_life_cycle_table' and `context`='DIET AND LIFESTYLE TABLE' ");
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



    
    while($row_formula = $result->fetch_assoc()) {

        if($row_formula['DMU_USE_TYPE']==0){
            $type='Diet';
        }else{
            $type='Lifestyle';
        }
?>



 <input type="hidden" name="edit_id" value="<?php echo $formula_id; ?>">

 <div class="well" style="background-color: #f9fcf9;">
     <div class="row">
         <div class="col-md-12">
             <div class="form-group">
                 <label class="control-label">Type</label>
                 <select   name="life_type" class="form-control">
                     <option value="<?php echo $row_formula['DMU_USE_TYPE']; ?>"><?php echo $type; ?></option>
                     <option value="0">Diet</option>
                     <option value="1">Lifestyle</option>
                 </select>
                 <span class="material-input"></span></div>
         </div>
     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9;">
     <div class="row">
         <div class="col-md-12">
             <div class="form-group">
                 <label class="control-label">Home Remedy</label>
                 <input type="text" name="life_remedy" class="form-control" value="<?php echo $row_formula['DMU_REM']; ?>">
                 </span></div>
         </div>
     </div>
 </div>

 <div class="well" style="background-color: #f9fcf9;">
     <div class="row">
         <div class="col-md-12">
             <div class="form-group">
                 <label class="control-label">Status</label>
                 <input type="text" name="life_status" class="form-control" value="<?php echo $row_formula['DMU_STATS']; ?>">
                 </span></div>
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