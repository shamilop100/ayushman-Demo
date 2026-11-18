<!-- edit note on general drugs on add drugs -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	        $medical_use=$_REQUEST['id_of_table_edited'];
	 
 


// selecting datalist data 
$qry2_contra_indication = $con->prepare("SELECT DISTINCT contra_indication  FROM modal___contra_indication ");
$qry2_contra_indication->execute();
$qry2_contra_indications = $qry2_contra_indication->get_result();



// selecting datalist data 
$qry2_reference = $con->prepare("SELECT DISTINCT reference  FROM modal___contra_indication ");
$qry2_reference->execute();
$qry2_qry2_reference = $qry2_reference->get_result();
 

 

//		selecting data from the table notes using prepaid statement
    
$query_select_medical_users= $con->prepare("SELECT * FROM `modal___contra_indication`  INNER JOIN modal___notes on modal___notes.ref_id=modal___contra_indication.id  WHERE modal___contra_indication.id=? AND modal___notes.ref_tableName='modal___contra_indication' AND modal___notes.context='CONTRA INDICATIONS' order by modal___contra_indication.id");
$query_select_medical_users->bind_param("i", $medical_use);
$query_select_medical_users->execute();
		$result_medical_users = $query_select_medical_users->get_result();
				
            while($row_contra_indication = $result_medical_users->fetch_assoc()) {
               
                
if($row_contra_indication['type']==0){ $type="Classical";}else{
    $type="Other";
}
                
 ?>

<input type="hidden" value="<?php echo $medical_use; ?>" name="contra_indication_id">


<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Type</label>

                <select class="form-control" name="contra_inc_type">
                    <option value="<?php echo $row_contra_indication['type']; ?>"><?php echo $type; ?></option>
                    <option value="<?php echo CLASSICAL ?>">Classical</option>
                    <option value="<?php echo OTHER  ?>">
                        Other</option>
                </select>

            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Contra Indication</label>

                <input type="text" name="contra_inc_name" class="form-control" list="contra_name" value="<?php echo $row_contra_indication['contra_indication']; ?>">
                <datalist id="contra_name" <?php echo $row_contra_indication['contra_indication']; ?>>
                    <?php
												
													while($qry2_indica=mysqli_fetch_array($qry2_contra_indications))
													{
														$contra_indication=$qry2_indica['contra_indication'];
													 ?>

                    <option value="<?php echo $contra_indication; ?>" />
                    <?php } ?>
                </datalist>

            </div>
        </div>
    </div>


    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Diseases Condition</label>

                <input type="text" name="contra_inc_disease" class="form-control" list="diseases_mu" value="<?php echo $row_contra_indication['desease_condition']; ?>">


            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Reference</label>

                <input type="text" name="contra_inc_ref" class="form-control" list="contra_ref" value="<?php echo $row_contra_indication['reference']; ?>">
                <datalist id="contra_ref">
                    <?php
												
													while($refer=mysqli_fetch_array($qry2_qry2_reference))
													{
														$reference=$refer['reference'];
													 ?>

                    <option value="<?php echo $reference; ?>" />
                    <?php } ?>
                </datalist>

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
echo generate_names_modal($row_contra_indication['heading'],$row_contra_indication['notes'],$row_contra_indication['link'],$row_contra_indication['link_word'],$row_contra_indication['photo'],$row_contra_indication['photo_tag'],$row_contra_indication['ref_id'],$row_contra_indication['id']);
?>
<!--	drug general names end-->
<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>





<!-- delete image  -->