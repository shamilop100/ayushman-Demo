<!-- edit note on general drugs on add drugs -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	       $medical_use=$_REQUEST['id_of_table_edited'];
	 

// selecting datalist data drug___part
$query_select_parts_used = $con->prepare("SELECT DISTINCT part,id FROM drug___part ");
$query_select_parts_used->execute();
$result_parts_used = $query_select_parts_used->get_result();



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


 

$query_select_efficency_set= $con->prepare("SELECT efficency_id FROM `efficency_set_map` WHERE `ref_id`='$medical_use' and `ref_tableName`='drug___medical_uses' and `context`='MEDICAL USERS' ");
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
SELECT DMU.single_drug_id DMU_SINGLE_DRUG_ID,DMU.id DMU_ID,DMU.medical_use_Type DMU_USE_TYPE,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,
DMU.part_used_id DMU_PART_USED_ID,DMU.ROA DMU_ROA,DMU.dosage_form DMU_DOSAGE_FORM,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE
FROM drug___medical_uses DMU
WHERE DMU.id=?) AS MEDICAL_USES
LEFT OUTER
JOIN
(
SELECT notes.ID NOTES_ID,notes.link NOTES_LINK,notes.heading NOTES_HEADING,notes.notes NOTES_NOTES,notes.link_word NOTES_LINK_WORD,
notes.photo NOTES_PHOTO, notes.photo_tag NOTES_PHOTO_TAG,notes.ref_id NOTES_REF_ID
FROM notes
WHERE notes.REF_ID IN (
SELECT ID
FROM drug___medical_uses
WHERE drug___medical_uses.id=?) AND notes.context='MEDICAL USERS' AND notes.ref_tableName='drug___medical_uses') AS MEDICAL_USES_NOTES ON MEDICAL_USES.DMU_ID = MEDICAL_USES_NOTES.NOTES_REF_ID
INNER JOIN drug___part DRUG_PART ON DMU_PART_USED_ID = DRUG_PART.id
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
FROM drug___medical_uses
WHERE drug___medical_uses.id=?) AND context='MEDICAL USERS' AND ref_tableName='drug___medical_uses') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID");
$query_select_medical_users->bind_param("iii", $medical_use,$medical_use,$medical_use);
$query_select_medical_users->execute();
		$result_medical_users = $query_select_medical_users->get_result();
				
            while($row_natural_content = $result_medical_users->fetch_assoc()) {
                  
 ?>

<input type="hidden" value="<?php echo $medical_use; ?>" name="medical_users_content_id">


<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Type</label>
                <?php
// check selected classic or other
if($row_natural_content['DMU_USE_TYPE']==0){
    $type_mu= "classic ";
    $type_mu_val= CLASSICAL;
}else{
    $type_mu= "Pharmacological Action ";
    $type_mu_val= PHARMACOLOGICAL_STUDY;
}


// check type
if($row_natural_content['DMU_TYPE']==0){
    $type= "Theraputic action  ";
    $type_val= THERAPUTIC_ACTION;
}else if($row_natural_content['DMU_TYPE']==1){
    $type= "In desease  ";
    $type_val= IN_DISEASE;
}else{
    $type= "In Signs &
    Items  ";
    $type_val= IN_SIGNS_AND_SYMPTOMS;
}


?>
                <select class="form-control" name="type_medical_users">
                    <option value="<?php echo $type_mu_val; ?>"><?php echo $type_mu; ?></option>
                    <option value="<?php echo CLASSICAL?>">Classical</option>
                    <option value="<?php echo PHARMACOLOGICAL_STUDY?>">Pharmacological Action</option>
                </select>

            </div>
        </div>



        <div class="col-md-6">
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
                    list="diseases_mu" value="<?php echo $row_natural_content['DMU_DISEASE']; ?>">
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
                    value="<?php echo $row_natural_content['DMU_CONDITION']; ?>"></input>
            </div>
        </div>
    </div>


    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Parts Used</label>

                <input type="text" id="parts_used_medical_users" name="parts_used_medical_users" class="form-control"
                    list="parts_useds" value="<?php echo $row_natural_content['part']; ?>">
                <datalist id="parts_useds">
                    <?php
												
                                                while($result_parts_useds=mysqli_fetch_array($result_parts_used))
                                                {
                                                    $part=$result_parts_useds['part'];
                                                 ?>

                    <option value="<?php echo $result_parts_useds['id']; ?>" />
                    <?php } ?>



                </datalist>

            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">R O A</label>

                <input type="text" class="form-control" name="roa_medical_users"
                    value="<?php echo $row_natural_content['DMU_ROA']; ?>"></input>
            </div>
        </div>
    </div>


    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Dosage Form</label>

                <input type="text" class="form-control" name="dosage_form_medical_users"
                    value="<?php echo $row_natural_content['DMU_DOSAGE_FORM']; ?>"></input>

            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Dosage</label>

                <input type="text" class="form-control" name="dosage_medical_users"
                    value="<?php echo $row_natural_content['DMU_DOSAGE']; ?>"></input>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Reference</label>

                <input type="text" class="form-control" name="Reference_medical_users"
                    value="<?php echo $row_natural_content['DMU_REFRENCE']; ?>"></input>

            </div>
        </div>
        <div class="col-md-6">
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
<?php include '../modal_edit_without_form.php';  ?>

<?php
echo generate_names_modal($row_natural_content['NOTES_HEADING'],$row_natural_content['NOTES_NOTES'],$row_natural_content['NOTES_LINK'],$row_natural_content['NOTES_LINK_WORD'],$row_natural_content['NOTES_PHOTO'],$row_natural_content['NOTES_PHOTO_TAG'],$row_natural_content['NOTES_REF_ID'],$row_natural_content['NOTES_ID']);
?>
<!--	drug general names end-->
<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>





<!-- delete image  -->