<!-- edit note on general drugs on add drugs -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	         $medical_use=$_REQUEST['id_of_table_edited'];
	 
 


// selecting datalist data  system_of_medicine
$qry2_system_of_medicine = $con->prepare("SELECT DISTINCT system_of_medicine  FROM modal___medicine_used ");
$qry2_system_of_medicine->execute();
$qry2_qry2_system_of_medicines = $qry2_system_of_medicine->get_result();

// selecting datalist data  roa
$qry2_roa = $con->prepare("SELECT DISTINCT roa  FROM modal___medicine_used ");
$qry2_roa->execute();
$qry2_qry2_roas = $qry2_roa->get_result();
 

// selecting datalist data  dosage_form
$qry2_dosage_form= $con->prepare("SELECT DISTINCT dosage_form  FROM modal___medicine_used ");
$qry2_dosage_form->execute();
$qry2_qry2_dosage_form = $qry2_dosage_form->get_result();

// selecting datalist data  dosage_form
$qry2_dosage_from_som= $con->prepare("SELECT DISTINCT dosage_from_som  FROM modal___medicine_used ");
$qry2_dosage_from_som->execute();
$qry2_qry2_dosage_from_som = $qry2_dosage_from_som->get_result();

// selecting datalist data  reference
$qry2_reference= $con->prepare("SELECT DISTINCT reference  FROM modal___medicine_used ");
$qry2_reference->execute();
$qry2_qry2_reference = $qry2_reference->get_result();


// function for selecting option efficency set / Reliability set
           function select_options(){

            if(!isset($con)){
                $con = mysqli_connect(HOST,USER,PASS,DB);
            
            }
            $medical_use=$_REQUEST['id_of_table_edited'];


 

$query_select_efficency_set= $con->prepare("SELECT efficency_id FROM `efficency_set_map` WHERE `ref_id`='$medical_use' and `ref_tableName`='modal___medicine_used' and `context`='MEDICINE USED MODALITY' ");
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
SELECT DMU.mod_id DMU_MODA_ID,DMU.id DMU_ID,DMU.medicine_used MED_USED, DMU.system_of_medicine SYSTEM_OF_MEDICINE, DMU.roa ROA, DMU.dosage_form DOASGE_FORM, DMU.dosage_from_som DOSAGE_SOM,DMU.dosage DOSAGE, DMU.reference REFERENCE
FROM modal___medicine_used DMU
WHERE DMU.id=?) AS MEDICAL_USES
LEFT OUTER
JOIN
(
SELECT modal___notes.ID modal___notes_ID,modal___notes.link modal___notes_LINK,modal___notes.heading modal___notes_HEADING,modal___notes.notes  modal___notes_NOTES,modal___notes.link_word modal___notes_LINK_WORD,
modal___notes.photo modal___notes_PHOTO, modal___notes.photo_tag modal___notes_PHOTO_TAG,modal___notes.ref_id modal___notes_REF_ID
FROM modal___notes
WHERE modal___notes.REF_ID IN (
SELECT ID
FROM modal___medicine_used
WHERE modal___medicine_used.id=?) AND modal___notes.context='MEDICINE USED' AND modal___notes.ref_tableName='modal___medicine_used') AS MEDICAL_USES_modal___notes ON MEDICAL_USES.DMU_ID = MEDICAL_USES_modal___notes.modal___notes_REF_ID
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
WHERE modal___medicine_used.id=?) AND context='MEDICINE USED MODALITY' AND ref_tableName='modal___medicine_used') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID");
$query_select_medical_users->bind_param("iii", $medical_use,$medical_use,$medical_use);
$query_select_medical_users->execute();
		$result_medical_users = $query_select_medical_users->get_result();
				
            while($row_medicine_used = $result_medical_users->fetch_assoc()) {
                  
 ?>

<input type="hidden" value="<?php echo $medical_use; ?>" name="medicine_uses_content_id">


<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div class="form-group label-floating">
                <label class="control-label">Medicine Used</label>

                <input type="text" class="form-control" name="medicine_used_name"
                    value="<?php echo $row_medicine_used['MED_USED']; ?>"></input>

            </div>
        </div>

    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">System Of Medicine</label>


                <input type="text" name="medicine_used_sysm_med" class="form-control" list="system_medince"
                    value="<?php echo $row_medicine_used['SYSTEM_OF_MEDICINE']; ?>">
                <datalist id="system_medince">
                    <?php
												
													while($system_of_medicines=mysqli_fetch_array($qry2_qry2_system_of_medicines))
													{
														$system_of_medicine=$system_of_medicines['system_of_medicine'];
													 ?>

                    <option value="<?php echo $system_of_medicine; ?>" />
                    <?php } ?>
                </datalist>

            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">R O A</label>


                <input type="text" name="medicine_used_roa" class="form-control" list="roa"
                    value="<?php echo $row_medicine_used['ROA']; ?>">
                <datalist id="roa">
                    <?php
												
													while($qry2_roa=mysqli_fetch_array($qry2_qry2_roas))
													{
														$roa=$qry2_roa['roa'];
													 ?>

                    <option value="<?php echo $roa; ?>" />
                    <?php } ?>
                </datalist>
            </div>
        </div>

    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Dosage Form</label>


                <input type="text" name="medicine_used_dosage_form" class="form-control" list="dosag_form"
                    value="<?php echo $row_medicine_used['DOASGE_FORM']; ?>">
                <datalist id="dosag_form">
                    <?php
												
													while($dosage_form=mysqli_fetch_array($qry2_qry2_dosage_form))
													{
														$dosage_form=$dosage_form['dosage_form'];
													 ?>

                    <option value="<?php echo $dosage_form; ?>" />
                    <?php } ?>
                </datalist>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Dosage Form SOM</label>

                <input type="text" name="medicine_used_dosage_form_som" class="form-control" list="dosage_som"
                    value="<?php echo $row_medicine_used['DOSAGE_SOM']; ?>">
                <datalist id="dosage_som">
                    <?php
												
													while($qry2_dosage_from_som=mysqli_fetch_array($qry2_qry2_dosage_from_som))
													{
														$dosage_from_som=$qry2_dosage_from_som['DOSAGE_SOM'];
													 ?>

                    <option value="<?php echo $dosage_from_som; ?>" />
                    <?php } ?>
                </datalist>
            </div>
        </div>

    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Medicine Dosage</label>

                <input type="text" class="form-control" name="medicine_used_dosage"
                    value="<?php echo $row_medicine_used['DOSAGE']; ?>"></input>

            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Reference</label>

                <input type="text" name="medicine_used_reference" class="form-control" list="refernce"
                    value="<?php echo $row_medicine_used['REFERENCE']; ?>">
                <datalist id="refernce">
                    <?php
												
													while($qry2_reference=mysqli_fetch_array($qry2_qry2_reference))
													{
														$reference=$qry2_reference['REFERENCE'];
													 ?>

                    <option value="<?php echo $reference; ?>" />
                    <?php } ?>
                </datalist>
            </div>
        </div>

    </div>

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
<input type="hidden" name="ref_table_name" value="drug___medical_uses" />
<script>
$('.tokenize-sample-demo1').chosen({

    width: "95%"
})
</script>

<!---------------------	section 	for notes ---------------------------->
<?php include '../modal_edit_without_form_modality.php';  ?>

<?php
echo generate_names_modal($row_medicine_used['modal___notes_HEADING'],$row_medicine_used['modal___notes_NOTES'],$row_medicine_used['modal___notes_LINK'],$row_medicine_used['modal___notes_LINK_WORD'],$row_medicine_used['modal___notes_PHOTO'],$row_medicine_used['modal___notes_PHOTO_TAG'],$row_medicine_used['modal___notes_REF_ID'],$row_medicine_used['modal___notes_ID']);
?>
<!--	drug general names end-->
<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>





<!-- delete image  -->