<!-- edit note on general drugs on add drugs -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
    INCLUDE '../../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	       $medical_use=$_REQUEST['id_of_table_edited'];
	 
 

// selecting datalist data drug___medaical_users
$qry2_diseasess = $con->prepare("SELECT DISTINCT diseases FROM drug___medical_uses ");
$qry2_diseasess->execute();
$qry2_diseases = $qry2_diseasess->get_result();


// function for selecting option efficency set / Reliability set
           function select_options(){

            if(!isset($con)){
                $con = mysqli_connect(HOST,USER,PASS,DB);
            
            }
            $medical_use=$_REQUEST['id_of_table_edited'];


 

$query_select_efficency_set= $con->prepare("SELECT efficency_id FROM `efficency_set_map` WHERE `ref_id`='$medical_use' and `ref_tableName`='suppliments___medical_uses' and `context`='MEDICAL USERS SUPPLIMENTS' ");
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


//		selecting data from the table notes using prepaid statement
    
$query_select_medical_users= $con->prepare("SELECT *
FROM(
SELECT DMU.suppl_id DMU_suppl_id,DMU.id DMU_ID,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,
DMU.ROA DMU_ROA,DMU.dosage_form DMU_DOSAGE_FORM,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE
FROM suppliments___medical_uses DMU
WHERE DMU.id=?) AS MEDICAL_USES
LEFT OUTER
JOIN
(
SELECT suppliments___note.ID NOTES_ID,suppliments___note.link NOTES_LINK,suppliments___note.heading NOTES_HEADING,suppliments___note.notes NOTES_NOTES,suppliments___note.link_word NOTES_LINK_WORD,
suppliments___note.photo NOTES_PHOTO, suppliments___note.photo_tag NOTES_PHOTO_TAG,suppliments___note.ref_id suppliments___note_REF_ID
FROM suppliments___note
WHERE suppliments___note.REF_ID IN (
SELECT ID
FROM suppliments___medical_uses
WHERE suppliments___medical_uses.id=?) AND suppliments___note.context='MEDICAL USERS' AND suppliments___note.ref_tableName='suppliments___medical_uses') AS MEDICAL_USES_suppliments___note ON MEDICAL_USES.DMU_ID = MEDICAL_USES_suppliments___note.suppliments___note_REF_ID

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
WHERE suppliments___medical_uses.id=?) AND context='MEDICAL USERS SUPPLIMENTS' AND ref_tableName='suppliments___medical_uses') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID");
$query_select_medical_users->bind_param("iii", $medical_use,$medical_use,$medical_use);
$query_select_medical_users->execute();
		$result_medical_users = $query_select_medical_users->get_result();
				
            while($row_medical_uses = $result_medical_users->fetch_assoc()) {
                  
 ?>

<input type="hidden" value="<?php echo $medical_use; ?>" name="medical_users_content_id">


<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        
                <?php
 

// check type
if($row_medical_uses['DMU_TYPE']==0){
    $type= "Theraputic action  ";
    $type_val= THERAPUTIC_ACTION;
}else if($row_medical_uses['DMU_TYPE']==1){
    $type= "In desease  ";
    $type_val= IN_DISEASE;
}else{
    $type= "In Signs &
    Items  ";
    $type_val= IN_SIGNS_AND_SYMPTOMS;
}


?>
          



        <div class="col-md-12">
            <div class="form-group label-floating">
                <label class="control-label">Type 2</label>

                <select class="form-control" name="type2_medical_users">
                    <option value="<?php echo $type_val; ?>"><?php echo $type; ?></option>
                    <option value="<?php echo THERAPUTIC_ACTION ?>">Theraputic Action
                    </option>
                    <option value="<?php echo IN_DISEASE ?>">In Disease</option>
                    <option value="<?php echo IN_SIGNS_AND_SYMPTOMS ?>">In Signs &
                        Sypmtoms</option>


                </select>
            </div>
        </div>


    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Diseases</label>

                <input type="text" id="disease_medical_users" name="disease_medical_users" class="form-control"
                    list="diseases_mu" value="<?php echo $row_medical_uses['DMU_DISEASE']; ?>">
                <datalist id="diseases_mu">
                    <?php
												
													while($qry2_diseasess=mysqli_fetch_array($qry2_diseases))
													{
														$diseases=$qry2_diseasess['diseases'];
													 ?>

                    <option value="<?php echo $diseases; ?>" />
                    <?php } ?>
                </datalist>

            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Diseases Condition</label>

                <input type="text" class="form-control" name="diseaseCondition_medical_users"
                    value="<?php echo $row_medical_uses['DMU_CONDITION']; ?>"></input>
            </div>
        </div>
    </div>


    <div class="row">
        
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">R O A</label>

                <input type="text" class="form-control" name="roa_medical_users"
                    value="<?php echo $row_medical_uses['DMU_ROA']; ?>"></input>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Dosage Form</label>

                <input type="text" class="form-control" name="dosage_form_medical_users"
                    value="<?php echo $row_medical_uses['DMU_DOSAGE_FORM']; ?>"></input>

            </div>
        </div>
    </div>


    <div class="row">
      
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Dosage</label>

                <input type="text" class="form-control" name="dosage_medical_users"
                    value="<?php echo $row_medical_uses['DMU_DOSAGE']; ?>"></input>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Reference</label>

                <input type="text" class="form-control" name="Reference_medical_users"
                    value="<?php echo $row_medical_uses['DMU_REFRENCE']; ?>"></input>

            </div>
        </div>
    </div>
    <div class="row">
     
        <div class="col-md-12">
            <div class="form-group label-floating">
                <label class="control-label">Reliability</label>

                <div class="panel-body">
                    <select class="tokenize-sample-demo1 form-group" multiple id="eff_set_select"
                        name="eff_set_select[]">
                        <option></option>

                        <?php echo select_options() ?>
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>
<input type="hidden" name="ref_table_name" value="drug___medical_uses" />
<script>
$('.tokenize-sample-demo1').chosen({

    width: "95%"
})
</script>

<!---------------------	section 	for notes ---------------------------->
<?php include '../modal_edit_without_form_suppliments.php';  ?>

<?php
echo generate_names_modal($row_medical_uses['NOTES_HEADING'],$row_medical_uses['NOTES_NOTES'],$row_medical_uses['NOTES_LINK'],$row_medical_uses['NOTES_LINK_WORD'],$row_medical_uses['NOTES_PHOTO'],$row_medical_uses['NOTES_PHOTO_TAG'],$row_medical_uses['suppliments___note_REF_ID'],$row_medical_uses['NOTES_ID']);
?>
<!--	drug general names end-->
<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>





<!-- delete image  -->